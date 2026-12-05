<?php
// POST /coupon  { code, items[] }  — confere um cupom e devolve o desconto (público)

require_once __DIR__ . '/../lib/coupon.php';

if ($method !== 'POST') json_err('Method not allowed', 405);

$d    = body();
$code = strtoupper(trim((string)($d['code'] ?? '')));
if (!preg_match('/^[A-Z0-9]{3,20}$/D', $code)) json_err('Cupom não encontrado.', 404);
if (!is_array($d['items'] ?? null) || !$d['items'] || count($d['items']) > 100) json_err('Sua sacola está vazia.');

usleep(300000); // dificulta adivinhar códigos
$pdo = db();
[$subtotal, $base] = coupon_cart_totals($pdo, $d['items']);
$r = coupon_apply($pdo, $code, $subtotal, $base);
if (isset($r['error'])) json_err($r['error'], 422);
json_ok(['code' => $code, 'discount_cents' => $r['discount_cents']]);
