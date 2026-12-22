<?php
// Criar conta: usuário, e-mail, telefone com DDD e senha
require __DIR__ . '/base.php';
exigir_post();
checar_limite('cadastro', 8, 60);
$e = entrada();
$usuario = strtolower(trim((string)($e['usuario'] ?? '')));
$email = strtolower(trim((string)($e['email'] ?? '')));
$tel = preg_replace('/\D/', '', (string)($e['telefone'] ?? ''));
$senha = (string)($e['senha'] ?? '');
if (strlen($tel) > 11 && str_starts_with($tel, '55')) $tel = substr($tel, 2);

if (!preg_match('/^[a-z0-9_.]{3,20}$/', $usuario)) resp(['erro' => 'O usuário deve ter de 3 a 20 letras, números, ponto ou sublinhado, sem espaço.', 'campo' => 'usuario'], 400);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) resp(['erro' => 'Confira o e-mail.', 'campo' => 'email'], 400);
if (!preg_match('/^[1-9]{2}9?\d{8}$/', $tel)) resp(['erro' => 'Coloque o telefone com DDD, por exemplo (11) 91234-5678.', 'campo' => 'telefone'], 400);
if (strlen($senha) < 6 || strlen($senha) > 200) resp(['erro' => 'A senha precisa ter pelo menos 6 caracteres.', 'campo' => 'senha'], 400);

$p = db();
$s = $p->prepare('SELECT usuario, email FROM clientes WHERE usuario = ? OR email = ?');
$s->execute([$usuario, $email]);
foreach ($s->fetchAll() as $x) {
    if ($x['usuario'] === $usuario) resp(['erro' => 'Esse usuário já existe. Escolha outro.', 'campo' => 'usuario'], 409);
    if ($x['email'] === $email) resp(['erro' => 'Já existe uma conta com esse e-mail. Use "Entrar".', 'campo' => 'email'], 409);
}
$p->prepare('INSERT INTO clientes (usuario, email, telefone, senha_hash, criado_em, visto_em) VALUES (?, ?, ?, ?, ?, ?)')
  ->execute([$usuario, $email, $tel, password_hash($senha, PASSWORD_DEFAULT), agora(), agora()]);
$id = (int)$p->lastInsertId();
anotar_erro('cadastro'); // conta cadastros por IP, para evitar contas em massa
entrar_como($id);
resp(['ok' => true, 'cliente' => dados_cliente(cliente_logado())]);
