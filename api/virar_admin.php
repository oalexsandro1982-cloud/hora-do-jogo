<?php
// Transforma a conta logada em administrador, com o código secreto guardado no GitHub (ADMIN_CODIGO)
require __DIR__ . '/base.php';
exigir_post();
checar_limite('admin', 5, 60);
$c = cliente_logado();
if (!$c) resp(['erro' => 'Entre no jogo com a sua conta primeiro.'], 401);
$codigo = (string)(entrada()['codigo'] ?? '');
$certo = (string)($C['admin_codigo'] ?? '');
if (strlen($certo) < 8 || !hash_equals($certo, $codigo)) {
    anotar_erro('admin');
    resp(['erro' => 'Código incorreto.'], 403);
}
db()->prepare('UPDATE clientes SET admin = 1 WHERE id = ?')->execute([$c['id']]);
resp(['ok' => true]);
