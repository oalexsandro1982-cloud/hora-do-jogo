<?php
// Entrar com Google: confere o token direto no Google e cria ou atualiza o cliente
require __DIR__ . '/base.php';
exigir_post();
$e = entrada();

if (!empty($C['modo_teste']) && !empty($e['teste_email'])) {
    // Só para testes locais. A configuração da hospedagem nunca liga este modo.
    $info = ['sub' => 'teste-' . md5($e['teste_email']), 'email' => $e['teste_email'], 'name' => 'Teste', 'picture' => ''];
} else {
    $token = (string)($e['credencial'] ?? '');
    if ($token === '' || strlen($token) > 4096) resp(['erro' => 'Login inválido'], 400);
    $ch = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($token));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    $r = curl_exec($ch);
    $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $info = $codigo === 200 ? json_decode((string)$r, true) : null;
    $ok = is_array($info)
        && ($info['aud'] ?? '') === ($C['google_client_id'] ?? '-')
        && in_array($info['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
        && (($info['email_verified'] ?? '') === 'true' || ($info['email_verified'] ?? false) === true)
        && (int)($info['exp'] ?? 0) > time();
    if (!$ok) resp(['erro' => 'Não foi possível confirmar o login com o Google'], 401);
}

$p = db();
$s = $p->prepare('SELECT id FROM clientes WHERE google_id = ?');
$s->execute([$info['sub']]);
$id = $s->fetchColumn();
if ($id) {
    $p->prepare('UPDATE clientes SET email = ?, nome = ?, foto = ?, visto_em = ? WHERE id = ?')
      ->execute([$info['email'], $info['name'] ?? null, $info['picture'] ?? null, agora(), $id]);
} else {
    $p->prepare('INSERT INTO clientes (google_id, email, nome, foto, criado_em, visto_em) VALUES (?, ?, ?, ?, ?, ?)')
      ->execute([$info['sub'], $info['email'], $info['name'] ?? null, $info['picture'] ?? null, agora(), agora()]);
    $id = $p->lastInsertId();
}
session_regenerate_id(true);
$_SESSION['cliente'] = (int)$id;
resp(['ok' => true, 'cliente' => dados_cliente(cliente_logado())]);
