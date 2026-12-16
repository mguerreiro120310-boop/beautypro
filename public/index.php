<?php
// BeautyPro - Front controller / roteador
declare(strict_types=1);

// Servidor embutido do PHP: entrega arquivos estáticos diretamente
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) return false;
}

require dirname(__DIR__) . '/app/bootstrap.php';

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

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
        redirect(safe_redirect_target($_GET['voltar'] ?? '', url()));
    }
    if ($seg[0] === 'plataforma') {
        require APP . '/controllers/platform.php';
        platform_route(array_slice($seg, 1));
        exit;
    }
    if ($seg[0] === 'admin') {
        require APP . '/controllers/master_admin.php';
        master_admin_route(array_slice($seg, 1));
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
    $err = $ex->getMessage();
    if (str_contains($err, "doesn't exist") || str_contains($err, 'Base table or view not found')) {
        $msg = 'Tabelas ainda não instaladas no banco. Defina AUTO_INSTALL_DB=1 no Render ou rode "php database/install.php".';
    } elseif (str_contains($err, 'Unknown database') || str_contains($err, 'refused') || str_contains($err, 'getaddrinfo')) {
        $msg = 'Não foi possível conectar ao MySQL. Verifique DB_HOST, DB_PORT e DB_NAME nas variáveis de ambiente.';
    } elseif (str_contains($err, 'Access denied')) {
        $msg = 'Acesso negado ao MySQL. Verifique DB_USER e DB_PASS nas variáveis de ambiente.';
    } else {
        $msg = 'Erro no banco de dados: ' . $err;
    }
    error_log((string)$ex);
    view('errors/404', ['msg' => $msg], 'plain');
}
