<?php
// Confirmação dos avisos (webhooks) da Pagar.me.
// O endereço do webhook é público, então o conteúdo recebido nunca é aceito como prova:
// ele só indica qual pedido conferir. A situação real vem sempre da consulta à Pagar.me.

/**
 * Diz se a situação do pedido na Pagar.me confirma a mudança que o webhook pede.
 *
 * @param string     $paymentStatus paid | failed | refunded
 * @param array|null $gateway       Retorno de PagarMe::findOrderByCode()
 */
function webhook_confirmed(string $paymentStatus, ?array $gateway): bool {
    if (!$gateway) return false;
    $order  = $gateway['status'] ?? '';
    $charge = $gateway['charge_status'] ?? '';

    return match ($paymentStatus) {
        'paid'     => $order === 'paid' || $charge === 'paid',
        'failed'   => $order !== 'paid' && $charge !== 'paid'
                      && (in_array($order, ['failed', 'canceled'], true) || in_array($charge, ['failed', 'canceled'], true)),
        'refunded' => in_array($charge, ['refunded', 'canceled'], true) || $order === 'canceled',
        default    => false,
    };
}
