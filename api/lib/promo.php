<?php
// Promoção "leve 2": a 2ª unidade sai por um preço promocional. Configurada no admin (store_settings.promos).
//   rule 'pair'  → a cada par (1ª normal, 2ª promo; 4 un = 2 pares)
//   rule 'once'  → só a 2ª unidade do pedido tem o preço promo
//   rule 'all'   → 1ª normal e todas as demais pelo preço promo

/** Retorna [product_id => ['rule' => ..., 'second_cents' => int]] só das promoções ativas e válidas. */
function promos_load(PDO $pdo): array {
    $q = $pdo->prepare("SELECT setting_value FROM store_settings WHERE setting_key = 'promos'");
    $q->execute();
    $raw = $q->fetchColumn();
    $list = $raw ? json_decode((string)$raw, true) : [];
    $out = [];
    if (is_array($list)) {
        foreach ($list as $p) {
            if (!is_array($p) || empty($p['product_id']) || empty($p['active'])) continue;
            $rule = in_array($p['rule'] ?? '', ['pair', 'once', 'all'], true) ? $p['rule'] : 'pair';
            $second = (int)($p['second_cents'] ?? 0);
            if ($second > 0) $out[(int)$p['product_id']] = ['rule' => $rule, 'second_cents' => $second];
        }
    }
    return $out;
}

/**
 * Divide $qty unidades em [qtd a preço normal, qtd a preço promo].
 * O preço promo nunca passa do preço normal.
 */
function promo_split(int $qty, ?array $promo): array {
    if (!$promo || $qty < 2) return [$qty, 0];
    $promoQty = match ($promo['rule']) {
        'once'  => 1,
        'all'   => $qty - 1,
        default => intdiv($qty, 2),
    };
    return [$qty - $promoQty, $promoQty];
}
