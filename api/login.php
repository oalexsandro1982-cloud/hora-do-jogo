<?php
// Entrar com usuário (ou e-mail) e senha
require __DIR__ . '/base.php';
exigir_post();
checar_limite('login');
$e = entrada();
$login = strtolower(trim((string)($e['login'] ?? '')));
$senha = (string)($e['senha'] ?? '');
$s = db()->prepare('SELECT * FROM clientes WHERE usuario = ? OR email = ?');
$s->execute([$login, $login]);
$c = $s->fetch();
if (!$c || !password_verify($senha, $c['senha_hash'])) {
    anotar_erro('login');
    resp(['erro' => 'Usuário ou senha incorretos.'], 401);
}
if (password_needs_rehash($c['senha_hash'], PASSWORD_DEFAULT)) {
    db()->prepare('UPDATE clientes SET senha_hash = ? WHERE id = ?')->execute([password_hash($senha, PASSWORD_DEFAULT), $c['id']]);
}
entrar_como((int)$c['id']);
resp(['ok' => true, 'cliente' => dados_cliente(cliente_logado())]);
