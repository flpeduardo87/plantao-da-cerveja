<?php
// Testes do webhook de pagamento. Rodar com: php tests/webhook_test.php
// Usa SQLite em memória e um gateway falso; não acessa a internet nem o banco real.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$rota = __DIR__ . '/../api/routes/payment.php';

if (($argv[1] ?? '') === '--caso') {
    // Processo filho: executa a rota real uma vez e imprime código HTTP e situação final do pedido.
    $caso = json_decode(base64_decode($argv[2]), true);

    class PagarMe {
        public function isConfigured(): bool { return $GLOBALS['caso']['configurado'] ?? true; }
        public function verifyWebhook(string $b, string $s): bool { return false; }
        public function findOrderByCode(string $c): ?array {
            $g = $GLOBALS['caso']['gateway'];
            if ($g === 'erro') throw new RuntimeException('fora do ar');
            return $g === null ? null : ['status' => $g[0], 'charge_status' => $g[1]];
        }
    }
    class CorpoFalso {   // substitui php://input
        public $context; private int $pos = 0;
        public function stream_open($p, $m, $o, &$x): bool { return true; }
        public function stream_read(int $n): string { $r = substr($GLOBALS['corpo'], $this->pos, $n); $this->pos += strlen($r); return $r; }
        public function stream_eof(): bool { return $this->pos >= strlen($GLOBALS['corpo']); }
        public function stream_stat(): array { return []; }
    }
    $corpo = json_encode(['type' => $caso['evento'], 'data' => str_starts_with($caso['evento'], 'order.')
        ? ['code' => 'P1'] : ['code' => 'ch_1', 'order' => ['code' => 'P1']]]);

    $pdoTeste = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdoTeste->sqliteCreateFunction('IF', fn($c, $a, $b) => $c ? $a : $b);
    $pdoTeste->exec("CREATE TABLE orders (order_number TEXT, payment_method TEXT, payment_status TEXT, status TEXT)");
    $pdoTeste->prepare("INSERT INTO orders VALUES ('P1','pix',?,'new')")->execute([$caso['antes'] ?? 'pending']);
    function db(): PDO { return $GLOBALS['pdoTeste']; }
    function notify_new_order(PDO $p, string $n): void {}
    function terminar(int $c): never {
        echo json_encode([$c, ...array_values($GLOBALS['pdoTeste']->query('SELECT payment_status, status FROM orders')->fetch())]);
        exit;
    }
    function json_ok(mixed $d, int $c = 200): void { terminar($c); }
    function json_err(string $m, int $c = 400): void { terminar($c); }

    // Carrega a rota real, trocando apenas o gateway e o aviso ao lojista pelos falsos acima.
    $src = file_get_contents($rota);
    $src = preg_replace("#require_once __DIR__ \. '/\.\./lib/(pagarme|notify)\.php';#", '', $src);
    $src = str_replace('__DIR__', var_export(dirname(realpath($rota)), true), $src);
    ini_set('error_log', '/dev/null');
    $method = 'POST'; $sub = 'webhook';
    stream_wrapper_unregister('php'); stream_wrapper_register('php', CorpoFalso::class);
    eval('?>' . $src);
    exit;
}

$casos = [
    // nome, dados, [http, payment_status, status] esperado
    ['aviso falso de pagamento não paga o pedido',      ['evento' => 'order.paid',  'gateway' => ['pending', 'pending']], [409, 'pending', 'new']],
    ['aviso falso via charge.paid não paga o pedido',   ['evento' => 'charge.paid', 'gateway' => ['pending', 'pending']], [409, 'pending', 'new']],
    ['pedido desconhecido na Pagar.me não é pago',      ['evento' => 'order.paid',  'gateway' => null],                   [409, 'pending', 'new']],
    ['aviso falso de cancelamento não cancela',         ['evento' => 'order.canceled', 'gateway' => ['paid', 'paid'], 'antes' => 'paid'], [200, 'paid', 'new']],
    ['aviso falso de estorno não estorna',              ['evento' => 'charge.refunded', 'gateway' => ['paid', 'paid'], 'antes' => 'paid'], [409, 'paid', 'new']],
    ['gateway fora do ar pede nova tentativa',          ['evento' => 'order.paid',  'gateway' => 'erro'],                 [503, 'pending', 'new']],
    ['sem chave configurada não confirma nada',         ['evento' => 'order.paid',  'gateway' => ['paid', 'paid'], 'configurado' => false], [503, 'pending', 'new']],
    ['pagamento real é confirmado',                     ['evento' => 'order.paid',  'gateway' => ['paid', 'paid']],       [200, 'paid', 'new']],
    ['pagamento real via charge.paid é confirmado',     ['evento' => 'charge.paid', 'gateway' => ['paid', 'paid']],       [200, 'paid', 'new']],
    ['falha real é registrada',                         ['evento' => 'charge.payment_failed', 'gateway' => ['failed', 'failed']], [200, 'failed', 'new']],
    ['cancelamento real é registrado',                  ['evento' => 'order.canceled', 'gateway' => ['canceled', 'canceled']], [200, 'failed', 'cancelled']],
    ['estorno real é registrado',                       ['evento' => 'charge.refunded', 'gateway' => ['paid', 'refunded'], 'antes' => 'paid'], [200, 'refunded', 'cancelled']],
    ['evento sem relação é ignorado',                   ['evento' => 'customer.created', 'gateway' => null],              [200, 'pending', 'new']],
];
$falhas = 0;
foreach ($casos as [$nome, $dados, $esperado]) {
    $saida = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' --caso ' . escapeshellarg(base64_encode(json_encode($dados))));
    $ok = json_decode((string)$saida, true) === $esperado;
    if (!$ok) $falhas++;
    echo ($ok ? 'ok    ' : 'FALHA ') . $nome . ($ok ? '' : "\n      esperado " . json_encode($esperado) . ', veio ' . trim((string)$saida)) . "\n";
}
echo $falhas ? "\n$falhas falha(s)\n" : "\nTodos os testes passaram\n";
exit($falhas ? 1 : 0);
