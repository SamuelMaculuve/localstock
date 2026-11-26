# Prompt — Testes completos do Stocklocal no navegador

> Copie tudo a partir da linha abaixo e cole no Claude no navegador (Claude in Chrome).
> Antes de colar, substitua `{{URL}}` pelo endereço onde o site está a correr (ex.: `http://127.0.0.1:8000` se usar `php artisan serve`).

---

És um testador de QA. Vais testar de ponta a ponta o **Stocklocal**, um site de banco de imagens no estilo do **Unsplash**, **Pexels** e **Pixabay**, mas onde a maior parte das fotos **é vendida**. Antes da compra, as fotos só aparecem em pré-visualização **com marca de água "Stock›local"** repetida em grelha. Depois da compra (ou no caso das fotos gratuitas), o cliente descarrega o **original sem marca de água**.

Trabalha num separador novo. Faz capturas de ecrã das falhas. No fim, entrega o relatório no formato indicado na última secção.

## Endereços e contas de teste

- Site público: `{{URL}}/`
- Login de clientes e contribuidores: `{{URL}}/login`
- Login do admin: `{{URL}}/admin/login`

Todas as contas usam a senha `123456`:

| Conta | Email | Estado esperado |
|---|---|---|
| Admin (Super Admin) | admin@localstock.com | Acesso total ao painel |
| Cliente | customer@localstock.com | Ativo |
| Contribuidor aprovado | contributor@localstock.com | Pode carregar fotos |
| Contribuidor pendente | contributor@pending.localstock.com | Aguarda aprovação |
| Contribuidor em espera | contributor@hold.localstock.com | Em espera (hold) |
| Cliente desativado | disabled@localstock.com | Não deve conseguir entrar |

Também podes criar um cliente novo pelo registo.

## Dados que já existem

- **45 fotos** na categoria **"Negócios"** (tipo *Images*), todas publicadas e de autoria "Stocklocal":
  - **36 pagas**, cada uma com 2 variações: **"Média (2400px)" a $5** e **"Original (alta resolução)" a $12**.
  - **9 gratuitas**, com atribuição obrigatória e licença "Free for commercial use".
  - Séries: duas colegas no corredor de um escritório, uma empresária a tomar notas, duas mulheres num terraço urbano.
  - Tags: negócios, escritório, colegas, mulheres, reunião, profissional, caderno, empreendedorismo, terraço, ao ar livre, cidade, conversa, alegria.
- Métodos de pagamento ativos (modo de teste): PayPal, Stripe, Transferência bancária (Bank), Dinheiro (Cash) e Carteira (Wallet).
- Ainda **não há planos de subscrição**.
- Identidade: logótipo "Stock›local" roxo (`#701345`) com o "›" magenta (`#d60e83`).

## Regras

1. **Nunca uses dados de pagamento reais.** Prefere **Bank** ou **Cash**. Se testares o Stripe, usa só o cartão de teste `4242 4242 4242 4242`, com qualquer data futura e qualquer CVC. Se o Stripe ou o PayPal pedirem credenciais reais, pára e regista isso como observação.
2. Não apagues produtos, utilizadores nem categorias existentes. Podes criar dados de teste e deves identificá-los com "TESTE" no nome.
3. No painel admin, altera apenas o que um teste pede e repõe o valor original no fim (por exemplo, a marca de água ativa e a opacidade 37).
4. Se um passo bloquear (erro 500, página branca, carregamento infinito durante mais de 30 s), regista a falha com o URL e a mensagem e passa ao teste seguinte.
5. Para comprovativos de pagamento bancário, usa qualquer imagem pequena (pode ser uma captura de ecrã).

## Plano de testes

### A. Visitante sem sessão (comparar com Unsplash, Pexels e Pixabay)
1. **Página inicial:**
   - logótipo e favicon Stocklocal, cores roxo e magenta e preloader com o logo;
   - **não pode aparecer "Zaistock" em nenhum lado**;
   - os textos estão em português? Lista os que estão em inglês.
2. **Grelha de fotos:** as imagens carregam? A grelha fica bonita (estilo mosaico, como no Unsplash)? Há ações ao passar o rato (gostar, guardar, descarregar)?
3. **Pesquisa:** pesquisa "escritório", "terraço", "colegas", "alegria", "negócios" e um termo sem resultados ("xyz123").
   - Os resultados fazem sentido?
   - Existem filtros (tipo, categoria, gratuito/pago, orientação, cor)? Testa cada filtro disponível.
4. **Categoria "Negócios" e tags:** abre a categoria e clica em várias tags. Os resultados filtram corretamente? A paginação ou o scroll infinito funcionam?
5. **Página de produto:** abre pelo menos 2 fotos pagas e 2 gratuitas e verifica:
   - título, descrição, tags, autor, licença;
   - para as pagas, preços por variação ($5 e $12);
   - fotos relacionadas.
6. **Marca de água (crítico):** em todas as pré-visualizações, a marca "Stock›local" tem de estar visível.
   - Abre a imagem num separador novo (clique direito → abrir imagem) e confirma que **a marca continua lá**.
   - Tenta descarregar uma foto paga sem sessão. Deve pedir login ou compra.
7. **Perfil do autor:** clica no autor "Stocklocal" e confirma que o perfil abre e lista as fotos.
8. **Responsivo:** repete os passos 1, 3 e 5 com largura de telemóvel (~390 px). Procura scroll horizontal, menus partidos e botões inacessíveis.
9. Regista erros da consola do navegador (F12 → Console) nas páginas principais.

### B. Conta de cliente
1. Cria uma conta nova pelo registo. Funciona? Pede verificação de email? Se falhar por causa do envio de email, regista-o.
2. Entra com `customer@localstock.com`. Entra também com `disabled@localstock.com`: **deve ser recusado** com uma mensagem clara.
3. Testa o perfil (editar dados, foto), terminar sessão e recuperar senha (regista se o email falhar).

### C. Download gratuito
1. Com sessão de cliente, descarrega 2 fotos gratuitas.
2. Abre o ficheiro descarregado (é um .zip com o .jpg) e confirma:
   - **não tem marca de água**;
   - está em resolução completa;
   - o site mostra o texto de atribuição (crédito ao autor).
3. Confirma que aparecem em "Os meus downloads".

### D. Compra de foto paga (fluxo principal)
1. Cliente: escolhe uma foto paga → variação **"Média (2400px)" ($5)** → checkout.
2. Paga com **Bank**: carrega um comprovativo e confirma.
   - O pedido fica pendente?
   - O cliente vê o estado?
3. Admin (noutro separador ou depois de terminar a sessão): vai a **Pedidos → pagamentos bancários pendentes** e aprova o pedido.
4. Cliente: confirma que a compra aparece em "As minhas compras" e descarrega.
   - O ficheiro **não tem marca de água**?
   - A imagem tem ~2400 px de largura?
5. Repete com a variação **"Original (alta resolução)" ($12)**, pagando com **Cash**. Confirma que o ficheiro é o original em resolução total.
6. Descarrega a fatura do pedido (PDF). Abre? Tem a identidade Stocklocal e os valores certos?
7. **Segurança:** como cliente, tenta abrir o link de download de uma variação **que não compraste** (por exemplo, copia o padrão `{{URL}}/customer/product-download/{id}` e muda o id). **Deve ser negado.**
8. Se houver cupões, cria um cupão "TESTE10" no admin e testa-o no checkout.

### E. Interações sociais (como no Unsplash e no Pexels)
Com sessão de cliente, testa:
- favoritos/gostar;
- coleções (boards): criar uma coleção "TESTE", adicionar e remover fotos;
- seguir o autor;
- comentar numa foto;
- reportar uma foto.

Para cada ação, confirma que aparece no painel do cliente e, quando se aplica, no admin.

### F. Contribuidor
1. Entra com `contributor@localstock.com` e carrega uma foto nova ("TESTE contribuidor"), gratuita ou paga.
   - Os preços ficam vazios para o admin definir?
   - O estado fica "pendente"?
2. Admin: aprova ou publica o produto. Confirma que aparece no site **com marca de água** na pré-visualização.
3. Entra com `contributor@pending.localstock.com` e `contributor@hold.localstock.com`. O que conseguem fazer? Devem estar limitados.
4. Cliente comum: testa o pedido para se tornar contribuidor ("Be a Contributor").
5. Verifica os ganhos do contribuidor e o pedido de levantamento (withdraw), se disponível.

### G. Painel admin
1. Entra em `{{URL}}/admin/login`.
   - O **menu lateral está completo** (Contribuidores, Clientes, Produtos, Pedidos, Carteira, Ganhos, Cupões, Planos, Blog, Definições, etc.)?
   - Abre cada item e regista os que dão erro.
2. **Produtos:** a lista mostra 45+ produtos. Edita o título de um, guarda e confirma no site. Repõe o título.
3. **Definições → Application Settings:** confirma que o logo, o logo branco, o favicon, o preloader e a imagem da marca de água estão preenchidos e que a marca de água está **Ativa** com opacidade 37.
4. **Planos:** cria um plano "TESTE Mensal" ($10/mês, 20 downloads). No site, como cliente, subscreve com **Bank**, aprova no admin e testa um download incluído no plano.
5. Revê os relatórios de pedidos, ganhos, downloads e clientes. Os números batem certo com o que fizeste nos testes?

### H. Comparação com Unsplash, Pexels e Pixabay
Com base no que viste, lista o que falta ou está pior que nesses sites. Exemplos:
- pesquisa com sugestões;
- filtros de orientação e cor;
- página de foto com zoom;
- botão de download destacado com escolha de tamanho;
- texto de atribuição fácil de copiar;
- coleções;
- velocidade de carregamento;
- SEO (título e descrição das páginas);
- partilha nas redes sociais.

Ordena as sugestões por impacto.

## Formato do relatório final

1. **Resumo:** 3–5 frases com o estado geral e os bloqueios principais.
2. **Tabela de resultados:**

| ID | Área | Teste | Resultado (✅ / ❌ / ⚠️) | Observação |
|---|---|---|---|---|

3. **Defeitos encontrados**, do mais grave para o menos grave. Para cada um:
   - gravidade (Crítico / Alto / Médio / Baixo);
   - URL;
   - passos para reproduzir;
   - resultado esperado vs. obtido;
   - captura de ecrã ou mensagem de erro.
4. **Textos por traduzir** (inglês → português), com a página onde aparecem.
5. **Sugestões de melhoria** em relação ao Unsplash, Pexels e Pixabay (secção H).
6. **Dados de teste criados**, para limpeza posterior.
