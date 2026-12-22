<?php
// Diz se há alguém logado e devolve o progresso salvo e as regras da assinatura
require __DIR__ . '/base.php';
$c = cliente_logado();
$base = ['config' => config_jogo()];
if (!$c) resp($base + ['logado' => false]);
db()->prepare('UPDATE clientes SET visto_em = ? WHERE id = ?')->execute([agora(), $c['id']]);
resp($base + ['logado' => true, 'cliente' => dados_cliente($c)]);
