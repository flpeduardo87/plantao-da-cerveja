<?php
// Autenticação do painel admin: token JWT (HS256) emitido no login e exigido nas rotas administrativas.

function admin_secret(): string {
    if (defined('ADMIN_TOKEN_SECRET') && ADMIN_TOKEN_SECRET !== '') return ADMIN_TOKEN_SECRET;
    // Sem segredo dedicado: deriva das credenciais do banco (que nunca saem do servidor)
    return hash('sha256', 'plantao-admin|' . (defined('DB_PASS') ? DB_PASS : '') . '|' . (defined('DB_NAME') ? DB_NAME : '') . '|' . (defined('DB_USER') ? DB_USER : ''));
}

function b64u_enc(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function b64u_dec(string $s): string { return (string)base64_decode(strtr($s, '-_', '+/')); }

function admin_token_issue(array $user, int $ttl = 2592000): string {   // 30 dias
    $h = b64u_enc(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $p = b64u_enc(json_encode(['uid' => (int)$user['id'], 'email' => $user['email'], 'iat' => time(), 'exp' => time() + $ttl]));
    $s = b64u_enc(hash_hmac('sha256', "$h.$p", admin_secret(), true));
    return "$h.$p.$s";
}

function admin_token_verify(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    [$h, $p, $s] = $parts;
    $calc = b64u_enc(hash_hmac('sha256', "$h.$p", admin_secret(), true));
    if (!hash_equals($calc, $s)) return null;
    $payload = json_decode(b64u_dec($p), true);
    if (!is_array($payload) || empty($payload['uid']) || ($payload['exp'] ?? 0) < time()) return null;
    return $payload;
}

function bearer_token(): string {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($h === '' && function_exists('apache_request_headers')) {
        foreach (apache_request_headers() as $k => $v) {
            if (strcasecmp($k, 'Authorization') === 0) { $h = $v; break; }
        }
    }
    return preg_match('/^Bearer\s+(\S+)$/i', $h, $m) ? $m[1] : '';
}

/** Encerra com 401 se a requisição não trouxer um token de admin válido (e usuário ainda ativo). */
function require_admin(): void {
    $payload = admin_token_verify(bearer_token());
    if (!$payload) json_err('Não autorizado', 401);
    $q = db()->prepare('SELECT active FROM admin_users WHERE id = ?');
    $q->execute([$payload['uid']]);
    if ((int)$q->fetchColumn() !== 1) json_err('Não autorizado', 401);
}
