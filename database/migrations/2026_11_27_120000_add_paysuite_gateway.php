<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Regista a PaySuite (M-Pesa, e-Mola, cartão) desactivada: o admin activa depois de configurar o API Token.
    public function up()
    {
        if (DB::table('gateways')->where('gateway_slug', 'paysuite')->exists()) {
            return;
        }

        DB::table('gateways')->insert([
            'gateway_name' => 'PaySuite',
            'gateway_slug' => 'paysuite',
            'image' => 'assets/images/gateway-icon/paysuite.png',
            'gateway_currency' => 'MZN',
            'gateway_type' => 2,
            'conversion_rate' => 1,
            'status' => 0,
            'mode' => 1,
            'wallet_gateway_status' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down()
    {
        DB::table('gateways')->where('gateway_slug', 'paysuite')->delete();
    }
};
