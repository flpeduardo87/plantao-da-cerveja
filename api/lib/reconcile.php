<?php
// Conferência ativa de pagamentos online (PIX/cartão) direto na Pagar.me.
// Garante que o pedido entre no painel mesmo se o webhook atrasar ou falhar.

require_once __DIR__ . '/pagarme.php';
require_once __DIR__ . '/notify.php';

/**
 * Confere pedidos online ainda aguardando pagamento (últimas 3h).
 * $onlyOrderNumber: confere só esse pedido. $throttleSec: intervalo mínimo entre conferências.
 */
function reconcile_online_payments(PDO $pdo, ?string $onlyOrderNumber = null, int $throttleSec = 10): void {
    try {
        $key  = 'plantao_rec_' . md5($onlyOrderNumber ?? 'all');
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $key;
        if (is_file($file) && (time() - (int)@filemtime($file)) < $throttleSec) return;
        @touch($file);

        $pm = new PagarMe();
        if (!$pm->isConfigured()) return;

        $sql = "SELECT order_number FROM orders
                WHERE payment_method IN ('pix','credit_card','debit_card')
                  AND payment_status IN ('pending','processing')
                  AND status = 'new'
                  AND created_at >= (NOW() - INTERVAL 3 HOUR)";
        $vals = [];
        if ($onlyOrderNumber !== null) { $sql .= ' AND order_number = ?'; $vals[] = $onlyOrderNumber; }
        $sql .= ' ORDER BY created_at DESC LIMIT 10';
        $q = $pdo->prepare($sql);
        $q->execute($vals);

        foreach ($q->fetchAll(\PDO::FETCH_COLUMN) as $num) {
            $r = $pm->findOrderByCode($num);
            if (!$r) continue;
            if ($r['status'] === 'paid' || $r['charge_status'] === 'paid') {
                $u = $pdo->prepare("UPDATE orders SET payment_status = 'paid'
                                    WHERE order_number = ? AND payment_status IN ('pending','processing')");
                $u->execute([$num]);
                if ($u->rowCount() > 0) notify_new_order($pdo, $num);
            } elseif (in_array($r['status'], ['failed', 'canceled'], true)
                   || in_array($r['charge_status'], ['failed', 'canceled'], true)) {
                $pdo->prepare("UPDATE orders SET payment_status = 'failed', status = 'cancelled'
                               WHERE order_number = ? AND payment_status IN ('pending','processing')")
                    ->execute([$num]);
            }
        }
    } catch (\Throwable $e) {
        error_log('reconcile pagamentos: ' . $e->getMessage());
    }
}
