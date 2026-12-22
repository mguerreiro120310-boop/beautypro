<?php
// BeautyPro - Roteador Principal (Ponto de entrada único na raiz)
declare(strict_types=1);

// Servidor embutido do PHP (desenvolvimento local / mobile):
// bloqueia acesso direto aos módulos internos e entrega apenas estáticos permitidos
if (PHP_SAPI === 'cli-server') {
    $reqPath = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    $baseName = basename($reqPath);
    if (
        preg_match('/^(conexao\.php|php_.*\.php|.*\.sql|.*\.md|.*\.ya?ml|.*\.sh|.*\.bat|Dockerfile|\..*)$/i', $baseName)
        || str_starts_with(ltrim($reqPath, '/'), '.git')
    ) {
        http_response_code(403);
        exit('Acesso negado.');
    }
    $file = __DIR__ . $reqPath;
    if ($reqPath !== '/' && $baseName !== 'index.php' && is_file($file)) {
        return false;
    }
}

define('BEAUTYPRO', true);
require __DIR__ . '/php_funcoes_gerais.php';

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$base = base_path();
if ($base !== '' && stripos($path, $base) === 0) $path = substr($path, strlen($base));
$path = trim(rawurldecode($path), '/');
if ($path === 'index.php') $path = '';
$seg = $path === '' ? [] : explode('/', $path);

try {
    // ------------------------------------------------ Vitrine & Controle Global
    if (!$seg) {
        require ROOT . '/php_controlador_plataforma.php';
        platform_landing();
        exit;
    }
    if ($seg[0] === 'api-busca') {
        json_out(smart_search((string)input('q'), null, 12));
    }
    if ($seg[0] === 'login') {
        require ROOT . '/login.php';
        exit;
    }
    if ($seg[0] === 'cadastro') {
        require ROOT . '/cadastro.php';
        exit;
    }
    if ($seg[0] === 'dashboard') {
        require ROOT . '/dashboard.php';
        exit;
    }
    if ($seg[0] === 'logout' || $seg[0] === 'encerrar-sessao') {
        require ROOT . '/logout.php';
        exit;
    }
    if ($seg[0] === 'admin') {
        require ROOT . '/php_controlador_admin_geral.php';
        master_admin_route(array_slice($seg, 1));
        exit;
    }
    if ($seg[0] === 'plataforma') {
        require ROOT . '/php_controlador_plataforma.php';
        platform_route(array_slice($seg, 1));
        exit;
    }
    if ($seg[0] === 'profissional') {
        require ROOT . '/php_controlador_area_profissional.php';
        pro_global_entry();
        exit;
    }
    if ($seg[0] === 'cliente') {
        require ROOT . '/php_controlador_site_e_area_cliente.php';
        client_global_entry();
        exit;
    }

    // ------------------------------------------------ Salão (unidade individual)
    $salon = one('SELECT * FROM salons WHERE slug=?', [$seg[0]]);
    if (!$salon) not_found('Salão não encontrado.');
    $GLOBALS['salon'] = $salon;

    $section = $seg[1] ?? '';
    $rest = array_slice($seg, 2);

    if ($section === 'admin') {
        require ROOT . '/php_controlador_admin_salao.php';
        admin_route($rest);
        exit;
    }
    if ($section === 'profissional') {
        require ROOT . '/php_controlador_area_profissional.php';
        pro_route($rest);
        exit;
    }

    if (!$salon['active'] && !current_super()) {
        http_response_code(503);
        view('errors/404', ['msg' => 'Este salão está temporariamente indisponível.'], 'plain');
        exit;
    }

    require ROOT . '/php_controlador_site_e_area_cliente.php';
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
        $msg = 'Tabelas ainda não instaladas no banco. Defina AUTO_INSTALL_DB=1 no Render ou rode "php php_instalador_banco_dados.php".';
    } elseif (str_contains($err, 'Unknown database') || str_contains($err, 'refused') || str_contains($err, 'getaddrinfo')) {
        $msg = 'Não foi possível conectar ao MySQL. No XAMPP Control Panel, certifique-se de que o módulo MySQL esteja iniciado (Start).';
    } elseif (str_contains($err, 'Access denied')) {
        $msg = 'Acesso negado ao MySQL. Verifique DB_USER e DB_PASS nas variáveis de ambiente.';
    } else {
        $msg = 'Erro no banco de dados: ' . $err;
    }
    error_log((string)$ex);
    view('errors/404', ['msg' => $msg], 'plain');
}
