<?php
// Cupons de desconto, cadastrados no admin (store_settings.coupons).
// O desconto vale só sobre os produtos: não entra frete, casco nem produto que já ganhou a promoção da 2ª unidade.

require_once __DIR__ . '/promo.php';

/** Valida e normaliza a lista enviada pelo admin. */
function coupons_clean(mixed $raw): array {
    $list = is_string($raw) ? json_decode($raw, true) : $raw;
    if (!is_array($list) || count($list) > 100) json_err('Cupons inválidos.');
    $clean = [];
    foreach ($list as $c) {
        $code = strtoupper(trim((string)($c['code'] ?? '')));
        if (!preg_match('/^[A-Z0-9]{3,20}$/D', $code)) json_err('O código do cupom deve ter de 3 a 20 letras ou números, sem espaços.');
        if (isset($clean[$code])) json_err("O cupom $code está repetido.");
        $type  = ($c['type'] ?? '') === 'fixed' ? 'fixed' : 'percent';
        $value = (int)($c['value'] ?? 0); // percent: 1–90 · fixed: centavos
        if ($type === 'percent' && ($value < 1 || $value > 90)) json_err('O desconto em % deve ficar entre 1 e 90.');
        if ($type === 'fixed' && ($value < 1 || $value > 99999999)) json_err('Informe o valor do desconto.');
        $expires = (string)($c['expires'] ?? '');
        if ($expires !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $expires)) json_err('Data de validade inválida.');
        $clean[$code] = [
            'code'      => $code,
            'type'      => $type,
            'value'     => $value,
            'min_cents' => max(0, (int)($c['min_cents'] ?? 0)),
            'expires'   => $expires,
            'max_uses'  => max(0, (int)($c['max_uses'] ?? 0)), // 0 = sem limite
            'active'    => !empty($c['active']),
        ];
    }
    return array_values($clean);
}

/** Cria as colunas de cupom em orders (roda ao salvar cupons no admin). */
function coupons_ensure_schema(PDO $pdo): void {
    $has = $pdo->query("SHOW COLUMNS FROM orders LIKE 'coupon_code'")->fetch();
    if (!$has) {
        $pdo->exec('ALTER TABLE orders ADD COLUMN coupon_code VARCHAR(20) NULL, ADD COLUMN discount DECIMAL(10,2) NOT NULL DEFAULT 0');
    }
}

function coupon_find(PDO $pdo, string $code): ?array {
    $q = $pdo->prepare("SELECT setting_value FROM store_settings WHERE setting_key = 'coupons'");
    $q->execute();
    $list = json_decode((string)$q->fetchColumn(), true);
    foreach (is_array($list) ? $list : [] as $c) {
        if (($c['code'] ?? '') === $code) return $c;
    }
    return null;
}

/** Pedidos que já consumiram o cupom (pagamento online abandonado há mais de 1h não conta). */
function coupon_uses(PDO $pdo, string $code): int {
    $q = $pdo->prepare(
        "SELECT COUNT(*) FROM orders WHERE coupon_code = ? AND status <> 'cancelled'
         AND NOT (payment_method IN ('pix','credit_card','debit_card')
                  AND payment_status <> 'paid' AND created_at < NOW() - INTERVAL 1 HOUR)"
    );
    $q->execute([$code]);
    return (int)$q->fetchColumn();
}

/**
 * Calcula o desconto. $subtotalCents = produtos da sacola; $baseCents = parte que aceita cupom.
 * Retorna ['discount_cents' => int] ou ['error' => string].
 */
function coupon_apply(PDO $pdo, string $code, int $subtotalCents, int $baseCents): array {
    $c = coupon_find($pdo, $code);
    if (!$c || empty($c['active'])) return ['error' => 'Cupom não encontrado.'];
    $today = (new DateTime('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');
    if (!empty($c['expires']) && $today > $c['expires']) return ['error' => 'Esse cupom já venceu.'];
    if ($subtotalCents < (int)$c['min_cents']) {
        return ['error' => 'Esse cupom vale para pedidos a partir de R$ ' . number_format($c['min_cents'] / 100, 2, ',', '.') . ' em produtos.'];
    }
    if ((int)$c['max_uses'] > 0 && coupon_uses($pdo, $code) >= (int)$c['max_uses']) return ['error' => 'Esse cupom esgotou.'];
    if ($baseCents <= 0) return ['error' => 'O cupom não acumula com a promoção da 2ª unidade.'];
    $discount = $c['type'] === 'fixed' ? min((int)$c['value'], $baseCents) : (int)round($baseCents * (int)$c['value'] / 100);
    $discount = min($discount, $subtotalCents - 100); // o pedido nunca zera
    return $discount > 0 ? ['discount_cents' => $discount] : ['error' => 'Esse cupom não se aplica à sua sacola.'];
}

/** [subtotal, base do cupom] em centavos, com preços do banco. */
function coupon_cart_totals(PDO $pdo, array $items): array {
    $ids = array_values(array_filter(array_column($items, 'product_id'), 'is_numeric'));
    if (!$ids) return [0, 0];
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $q = $pdo->prepare("SELECT id, price, has_deposit, deposit_value FROM products WHERE id IN ($ph) AND active = 1");
    $q->execute($ids);
    $map = [];
    foreach ($q->fetchAll() as $p) $map[(int)$p['id']] = $p;
    $promos = promos_load($pdo);
    $subtotal = 0;
    $base = 0;
    foreach ($items as $item) {
        $pid = (int)($item['product_id'] ?? 0);
        if (!isset($map[$pid])) continue;
        $qty   = max(1, (int)($item['quantity'] ?? 1));
        $price = (int)round((float)$map[$pid]['price'] * 100);
        $dep   = !empty($map[$pid]['has_deposit']) && ($item['return_container'] ?? false) !== true
            ? (int)round(max(0, (float)$map[$pid]['deposit_value']) * 100) : 0;
        $promo = $promos[$pid] ?? null;
        [, $promoQty] = promo_split($qty, $promo);
        $unitPromo = $promoQty ? min($price, $promo['second_cents']) : 0;
        $subtotal += $price * ($qty - $promoQty) + $unitPromo * $promoQty + $dep * $qty;
        if (!$promoQty) $base += $price * $qty;
    }
    return [$subtotal, $base];
}
