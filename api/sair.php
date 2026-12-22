<?php
require __DIR__ . '/base.php';
exigir_post();
$_SESSION = [];
session_destroy();
resp(['ok' => true]);
