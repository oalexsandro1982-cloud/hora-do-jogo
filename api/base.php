<?php
// Hora do Jogo: funções comuns do servidor (PHP + MySQL da hospedagem)
declare(strict_types=1);
$C = require __DIR__ . '/config.php';

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
ini_set('session.gc_maxlifetime', (string)(60 * 60 * 24 * 90));
session_name('hora_sessao');
session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 90, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function resp($dados, int $codigo = 200): void {
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function entrada(): array {
    $j = json_decode(file_get_contents('php://input') ?: 'null', true);
    return is_array($j) ? $j : [];
}

// Pedidos que mudam algo: só POST e só vindos do próprio jogo
function exigir_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') resp(['erro' => 'Use POST'], 405);
    if (($_SERVER['HTTP_X_HORA'] ?? '') !== '1') resp(['erro' => 'Origem não permitida'], 403);
}

function agora(): string { return gmdate('Y-m-d H:i:s'); }

function db(): PDO {
    static $p = null;
    global $C;
    if ($p) return $p;
    $p = new PDO($C['dsn'], $C['db_usuario'] ?? null, $C['db_senha'] ?? null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    criar_tabelas($p);
    return $p;
}

// Cria as tabelas sozinho na primeira vez (não precisa rodar SQL na mão)
function criar_tabelas(PDO $p): void {
    $mysql = $p->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $id = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $texto = $mysql ? 'MEDIUMTEXT' : 'TEXT';
    $fim = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    $p->exec("CREATE TABLE IF NOT EXISTS clientes (
        id $id,
        usuario VARCHAR(30) NOT NULL UNIQUE,
        email VARCHAR(255) NOT NULL UNIQUE,
        telefone VARCHAR(20) NOT NULL,
        senha_hash VARCHAR(255) NOT NULL,
        admin INT NOT NULL DEFAULT 0,
        criado_em DATETIME NOT NULL,
        visto_em DATETIME,
        situacao VARCHAR(20) NOT NULL DEFAULT 'gratis',
        pago_ate DATETIME NULL,
        progresso $texto,
        salvo_em DATETIME NULL
    )$fim");
    $p->exec("CREATE TABLE IF NOT EXISTS tentativas (
        ip VARCHAR(64) NOT NULL,
        tipo VARCHAR(20) NOT NULL,
        quando DATETIME NOT NULL
    )$fim");
    $p->exec("CREATE TABLE IF NOT EXISTS config (
        id INT PRIMARY KEY,
        preco DECIMAL(6,2) NOT NULL DEFAULT 4.90,
        fases_gratis INT NOT NULL DEFAULT 12
    )$fim");
    $p->exec($mysql ? "INSERT IGNORE INTO config (id) VALUES (1)" : "INSERT OR IGNORE INTO config (id) VALUES (1)");
}

function config_jogo(): array {
    $c = db()->query('SELECT preco, fases_gratis FROM config WHERE id = 1')->fetch();
    return ['preco' => (float)$c['preco'], 'fases_gratis' => (int)$c['fases_gratis']];
}

function cliente_logado(): ?array {
    if (empty($_SESSION['cliente'])) return null;
    $s = db()->prepare('SELECT * FROM clientes WHERE id = ?');
    $s->execute([$_SESSION['cliente']]);
    $c = $s->fetch();
    return $c ?: null;
}

function eh_admin(?array $c): bool {
    return $c !== null && (int)$c['admin'] === 1;
}

// Limite de tentativas erradas por IP (contra quem tenta adivinhar senhas)
function ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '?'), 0, 64); }
function checar_limite(string $tipo, int $max = 10, int $minutos = 15): void {
    $s = db()->prepare('SELECT COUNT(*) FROM tentativas WHERE ip = ? AND tipo = ? AND quando > ?');
    $s->execute([ip(), $tipo, gmdate('Y-m-d H:i:s', time() - $minutos * 60)]);
    if ((int)$s->fetchColumn() >= $max) resp(['erro' => 'Muitas tentativas. Espere alguns minutos e tente de novo.'], 429);
}
function anotar_erro(string $tipo): void {
    db()->prepare('INSERT INTO tentativas (ip, tipo, quando) VALUES (?, ?, ?)')->execute([ip(), $tipo, agora()]);
    db()->prepare('DELETE FROM tentativas WHERE quando < ?')->execute([gmdate('Y-m-d H:i:s', time() - 86400)]);
}
function entrar_como(int $id): void {
    session_regenerate_id(true);
    $_SESSION['cliente'] = $id;
    db()->prepare('UPDATE clientes SET visto_em = ? WHERE id = ?')->execute([agora(), $id]);
}

// Assinante em dia: situação "assinante" e a data de validade ainda não passou
function assinante(array $c): bool {
    if ($c['situacao'] !== 'assinante') return false;
    return empty($c['pago_ate']) || strtotime($c['pago_ate'] . ' UTC') >= time();
}

function dados_cliente(array $c): array {
    return [
        'usuario' => $c['usuario'], 'email' => $c['email'], 'telefone' => $c['telefone'],
        'situacao' => $c['situacao'], 'pago_ate' => $c['pago_ate'],
        'assinante' => assinante($c), 'admin' => eh_admin($c),
        'progresso' => $c['progresso'] ? json_decode($c['progresso'], true) : null,
        'salvo_em' => $c['salvo_em'],
    ];
}
