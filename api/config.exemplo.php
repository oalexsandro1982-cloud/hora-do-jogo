<?php
// Modelo da configuração. O arquivo de verdade (config.php) é criado na hora do envio para a hospedagem,
// com os dados guardados como segredos no GitHub. Nunca coloque senhas neste repositório.
return [
    'dsn' => 'mysql:host=localhost;dbname=NOME_DO_BANCO;charset=utf8mb4',
    'db_usuario' => 'USUARIO_DO_BANCO',
    'db_senha' => 'SENHA_DO_BANCO',
    'admin_codigo' => 'UM_CODIGO_SECRETO_COM_PELO_MENOS_8_CARACTERES',
];
