<?php
// BeautyPro - logout.php (Encerramento seguro de sessão)
declare(strict_types=1);

defined('BEAUTYPRO') || define('BEAUTYPRO', true);
require_once __DIR__ . '/php_funcoes_gerais.php';

auth_logout();
flash('info', 'Sessão encerrada com segurança.');

$destino = safe_redirect_target($_GET['voltar'] ?? $_POST['voltar'] ?? '', url('login.php'));
redirect($destino);
