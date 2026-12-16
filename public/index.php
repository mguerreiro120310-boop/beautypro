<?php
// BeautyPro - Front controller / roteador
declare(strict_types=1);

// Servidor embutido do PHP: entrega arquivos estáticos diretamente
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) return false;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$base = base_path();
if ($base !== '' && str_starts_with($path, $base)) $path = substr($path, strlen($base));
$path = trim(rawurldecode($path), '/');
if ($path === 'index.php') $path = '';
$seg = $path === '' ? [] : explode('/', $path);

try {
    // ------------------------------------------------ Plataforma (SaaS)
    if (!$seg) {
        require APP . '/controllers/platform.php';
        platform_landing();
        exit;
    }
    if ($seg[0] === 'api-busca') {
        json_out(smart_search((string)input('q'), null, 12));
    }
    if ($seg[0] === 'encerrar-sessao') {
        auth_logout();
        flash('info', 'Sessão encerrada com segurança.');
        redirect($_GET['voltar'] ?? url());
    }
    if ($seg[0] === 'plataforma') {
        require APP . '/controllers/platform.php';
        platform_route(array_slice($seg, 1));
        exit;
    }
    if ($seg[0] === 'profissional') {
        require APP . '/controllers/professional.php';
        pro_global_entry();
        exit;
    }
    if ($seg[0] === 'cliente') {
        require APP . '/controllers/site.php';
        client_global_entry();
        exit;
    }

    // ------------------------------------------------ Salão (tenant)
    $salon = one('SELECT * FROM salons WHERE slug=?', [$seg[0]]);
    if (!$salon) not_found('Salão não encontrado.');
    $GLOBALS['salon'] = $salon;

    $section = $seg[1] ?? '';
    $rest = array_slice($seg, 2);

    if ($section === 'admin') {
        require APP . '/controllers/admin.php';
        admin_route($rest);
        exit;
    }
    if ($section === 'profissional') {
        require APP . '/controllers/professional.php';
        pro_route($rest);
        exit;
    }

    if (!$salon['active']) {
        http_response_code(503);
        view('errors/404', ['msg' => 'Este salão está temporariamente indisponível.'], 'plain');
        exit;
    }

    require APP . '/controllers/site.php';
    match ($section) {
        ''            => site_home(),
        'servicos'    => site_services(),
        'equipe'      => site_professional($rest[0] ?? ''),
        'agendar'     => site_booking(),
        'api'         => site_api($rest[0] ?? ''),
        'entrar'      => site_login(),
        'cadastro'    => site_register(),
        'sair'        => site_logout(),
        'minha-conta' => site_account($rest[0] ?? ''),
        default       => not_found(),
    };
} catch (PDOException $ex) {
    http_response_code(500);
    $msg = str_contains($ex->getMessage(), 'Unknown database') || str_contains($ex->getMessage(), 'refused')
        ? 'Banco de dados não configurado. Rode "php database/install.php" e verifique config/config.php.'
        : 'Erro no banco de dados.';
    error_log((string)$ex);
    view('errors/404', ['msg' => $msg], 'plain');
}
