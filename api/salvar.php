<?php
// Guarda o progresso do jogo na conta do cliente
require __DIR__ . '/base.php';
exigir_post();
$c = cliente_logado();
if (!$c) resp(['erro' => 'Entre para salvar'], 401);
if ($c['situacao'] === 'bloqueado') resp(['erro' => 'Conta bloqueada'], 403);
$e = entrada();
if (!isset($e['progresso']) || !is_array($e['progresso'])) resp(['erro' => 'Progresso inválido'], 400);
$json = json_encode($e['progresso'], JSON_UNESCAPED_UNICODE);
if (strlen($json) > 400000) resp(['erro' => 'Progresso grande demais'], 413);
db()->prepare('UPDATE clientes SET progresso = ?, salvo_em = ?, visto_em = ? WHERE id = ?')
    ->execute([$json, agora(), agora(), $c['id']]);
resp(['ok' => true, 'salvo_em' => agora()]);
