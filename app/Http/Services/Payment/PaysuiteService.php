<?php

namespace App\Http\Services\Payment;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * PaySuite (Moçambique): M-Pesa, e-Mola e cartão via checkout alojado.
 * Docs: https://paysuite.tech/docs  (base https://paysuite.tech/api/v1, Bearer token da conta)
 *
 * Configuração do gateway (Admin > Settings > Gateway > Paysuite):
 *   - secret: API Token
 *   - key:    Webhook Secret (para validar o cabeçalho X-Signature)
 *   - url:    Webhook URL (opcional; vazio = webhook do próprio localstock)
 *   - gateway_currency: MZN (a PaySuite só cobra em meticais)
 */
class PaysuiteService extends BasePaymentService
{
    const API_URL = 'https://paysuite.tech/api/v1';

    private function request(string $method, string $path, ?array $body = null): array
    {
        $http = Http::withToken((string) $this->gateway->secret)
            ->acceptJson()
            ->timeout(30);

        $url = self::API_URL . $path;
        $response = $method === 'POST' ? $http->post($url, $body ?? []) : $http->get($url);
        $payload = $response->json();

        if (!$response->successful() || ($payload['status'] ?? null) !== 'success') {
            throw new Exception($payload['message'] ?? ('PaySuite respondeu ' . $response->status()));
        }

        return $payload['data'] ?? [];
    }

    public function makePayment($amount): array
    {
        $this->setAmount($amount);
        $data = [
            'success' => false,
            'redirect_url' => '',
            'payment_id' => '',
            'message' => __(SOMETHING_WENT_WRONG),
        ];

        try {
            // Referência: só letras e dígitos, máx. 50 caracteres, única por conta.
            $reference = 'LS' . now()->format('YmdHis') . Str::upper(Str::random(10));

            $body = [
                'amount' => round($this->amount, 2),
                'reference' => $reference,
                'description' => Str::limit(getOption('app_name', 'LocalStock') . ' - ' . __('Payment'), 120, ''),
                'return_url' => $this->callbackUrl,
                'webhook_url' => $this->gateway->url ?: route('payment.paysuite.webhook'),
            ];

            $payment = $this->request('POST', '/payments', $body);

            if (!empty($payment['id']) && !empty($payment['checkout_url'])) {
                $data['success'] = true;
                $data['payment_id'] = $payment['id'];
                $data['redirect_url'] = $payment['checkout_url'];
            } else {
                $data['message'] = __('PaySuite did not return a checkout link.');
            }
        } catch (Exception $ex) {
            Log::error('PaySuite makePayment error: ' . $ex->getMessage());
            $data['message'] = $ex->getMessage();
        }

        return $data;
    }

    /**
     * Pergunta à PaySuite o estado real do pagamento (nunca confia só no retorno do browser ou no webhook).
     */
    public function paymentConfirmation($paymentId, $payerId = null): array
    {
        $data = ['success' => false, 'data' => null];

        if (empty($paymentId)) {
            return $data;
        }

        try {
            $payment = $this->request('GET', '/payments/' . rawurlencode($paymentId));
            $status = strtolower((string) ($payment['status'] ?? ($payment['transaction']['status'] ?? '')));
            $paid = in_array($status, ['completed', 'paid', 'success'], true);

            $data['success'] = $paid;
            $data['data'] = [
                'amount' => $payment['amount'] ?? null,
                'currency' => 'MZN',
                'payment_status' => $paid ? 'success' : (in_array($status, ['failed', 'cancelled', 'canceled', 'expired'], true) ? 'failed' : 'pending'),
                'payment_method' => PAYSUITE,
                'transaction_id' => $payment['transaction']['transaction_id'] ?? null,
            ];
        } catch (Exception $ex) {
            Log::error('PaySuite paymentConfirmation error: ' . $ex->getMessage());
            $data['message'] = $ex->getMessage();
        }

        return $data;
    }

    /**
     * Valida o cabeçalho X-Signature: HMAC-SHA256 (hex) do corpo bruto com o Webhook Secret.
     */
    public function handleWebhook($request): array
    {
        $secret = (string) $this->gateway->key;
        $signature = strtolower(trim((string) $request->header('X-Signature')));
        $signature = preg_replace('/^sha256=/', '', $signature);
        $payload = $request->getContent();

        if ($secret === '' || $signature === '') {
            return ['success' => false, 'message' => 'Missing signature or webhook secret'];
        }

        if (!hash_equals(hash_hmac('sha256', $payload, $secret), $signature)) {
            return ['success' => false, 'message' => 'Invalid signature'];
        }

        $event = json_decode($payload, true);
        if (!is_array($event)) {
            return ['success' => false, 'message' => 'Invalid JSON'];
        }

        return ['success' => true, 'event' => $event];
    }
}
