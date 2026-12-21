# Plantão da Cerveja

Sistema de delivery de bebidas com loja para celular, painel administrativo e API própria.

**No ar:** [plantaodacerveja.com.br](https://plantaodacerveja.com.br)

<!-- Coloque aqui 2 ou 3 capturas: loja no celular, sacola e painel. Não mostre dados reais de clientes. -->

## O que o sistema faz

**Loja**
- Catálogo por categorias, com variações de produto
- Entrega com taxa por bairro ou retirada no local
- Pagamento por PIX e cartão
- Cupons de desconto e promoção de segunda unidade
- Acompanhamento do pedido

**Painel administrativo**
- Pedidos, produtos, categorias e estoque
- Dashboard por período, com comparativo e itens mais vendidos
- Relatórios e configurações da loja
- Notificação push quando entra um pedido

## Decisões técnicas

- **Preço calculado no servidor.** A API busca os preços no banco e aplica promoção, cupom e taxa de entrega, sem confiar no total enviado pelo navegador.
- **Conferência de pagamentos.** Se o webhook da Pagar.me atrasar ou falhar, `api/lib/reconcile.php` consulta os pedidos pendentes direto no gateway.
- **Webhook sem confiança cega.** O aviso de pagamento só muda um pedido depois que a API confirma a situação na Pagar.me.
- **Autenticação do painel.** As rotas administrativas exigem um token JWT (HS256) e confirmam no banco se o usuário continua ativo.
- **Web Push sem biblioteca externa.** A implementação de VAPID fica em `api/lib/webpush.php`.

## Tecnologias

PHP 8.1+, MySQL (PDO), JavaScript, Service Worker, Pagar.me e Apache.

## Estrutura

```
app.html          loja
admin/            painel administrativo
api/index.php     roteador da API
api/routes/       rotas (pedidos, produtos, pagamento, cupom...)
api/lib/          regras de negócio e integrações
api/migrations/   migrações do banco
sql/              esquema inicial
```

## Como rodar

Requisitos: PHP 8.1 ou superior com `pdo_mysql`, `curl` e `openssl`, MySQL e Apache com `mod_rewrite`.

1. Clone o repositório:
   ```bash
   git clone https://github.com/flpeduardo87/plantao-da-cerveja.git
   ```
2. Crie um banco MySQL, importe `sql/schema.sql` e aplique as migrações de `sql/` e `api/migrations/` em ordem numérica.
3. Copie `api/config/local.example.php` para `api/config/local.php` e preencha os dados do banco. As chaves da Pagar.me estão descritas em `api/config/config.example.php`.
4. Ajuste as URLs em `api/config/config.php` para o seu ambiente.
5. Crie o primeiro administrador seguindo as instruções no fim de `sql/schema.sql`.

## Testes

```bash
php tests/webhook_test.php
```

Cobrem o webhook de pagamento, com banco em memória e gateway simulado.

## Segurança

O arquivo `local.php` está no `.gitignore` e não deve ser enviado ao repositório.

## Autor

Felipe, da [Webfun](https://webfun.com.br). Desenvolvido com apoio de ferramentas de IA (Claude e Codex).
