<?php
// Painel do administrador: lista os clientes, muda assinatura e bloqueio, e muda preço e fases grátis
require __DIR__ . '/base.php';
$eu = cliente_logado();
if (!eh_admin($eu)) resp(['erro' => 'Somente o administrador'], 403);
$p = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post();
    $e = entrada();
    $acao = $e['acao'] ?? '';
    if ($acao === 'config') {
        $preco = round((float)($e['preco'] ?? 0), 2);
        $fases = (int)($e['fases_gratis'] ?? 12);
        if ($preco < 0 || $preco > 9999 || $fases < 0 || $fases > 100000) resp(['erro' => 'Valores inválidos'], 400);
        $p->prepare('UPDATE config SET preco = ?, fases_gratis = ? WHERE id = 1')->execute([$preco, $fases]);
    } elseif ($acao === 'mudar') {
        $id = (int)($e['id'] ?? 0);
        $sit = (string)($e['situacao'] ?? '');
        if (!in_array($sit, ['gratis', 'assinante', 'bloqueado'], true)) resp(['erro' => 'Situação inválida'], 400);
        $s = $p->prepare('SELECT * FROM clientes WHERE id = ?');
        $s->execute([$id]);
        $c = $s->fetch();
        if (!$c) resp(['erro' => 'Cliente não encontrado'], 404);
        $ate = $c['pago_ate'];
        if ($sit === 'assinante') {
            $dias = max(1, min(3650, (int)($e['dias'] ?? 30)));
            // soma os dias a partir de hoje, ou a partir da validade atual se ainda estiver em dia
            $inicio = ($ate && strtotime($ate . ' UTC') > time()) ? strtotime($ate . ' UTC') : time();
            $ate = gmdate('Y-m-d H:i:s', $inicio + $dias * 86400);
        }
        $p->prepare('UPDATE clientes SET situacao = ?, pago_ate = ? WHERE id = ?')->execute([$sit, $ate, $id]);
    } elseif ($acao === 'senha') {
        // gera uma senha nova para o cliente que esqueceu a dele
        $id = (int)($e['id'] ?? 0);
        $letras = 'abcdefghjkmnpqrstuvwxyz23456789';
        $nova = '';
        for ($i = 0; $i < 8; $i++) $nova .= $letras[random_int(0, strlen($letras) - 1)];
        $s = $p->prepare('UPDATE clientes SET senha_hash = ? WHERE id = ?');
        $s->execute([password_hash($nova, PASSWORD_DEFAULT), $id]);
        if (!$s->rowCount()) resp(['erro' => 'Cliente não encontrado'], 404);
        $senha_nova = ['id' => $id, 'senha' => $nova];
    } else {
        resp(['erro' => 'Ação desconhecida'], 400);
    }
}

$lista = [];

foreach ($p->query('SELECT id, usuario, email, telefone, admin, criado_em, visto_em, situacao, pago_ate, progresso, salvo_em FROM clientes ORDER BY visto_em DESC LIMIT 2000') as $c) {
    $pg = $c['progresso'] ? json_decode($c['progresso'], true) : [];
    $c['assinante'] = assinante($c);
    $c['fase_beira_mar'] = (int)($pg['m']['n'] ?? 1);
    $c['moedas'] = (int)($pg['coins'] ?? 0);
    unset($c['progresso']);
    $lista[] = $c;
}
resp(['config' => config_jogo(), 'clientes' => $lista, 'agora' => agora(), 'senha_nova' => $senha_nova ?? null]);
