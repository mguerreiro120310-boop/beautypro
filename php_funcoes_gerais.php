<?php
// BeautyPro - inicialização, conexão e funções auxiliares
declare(strict_types=1);
if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }

define('ROOT', __DIR__);   // tudo fica na raiz; apenas assets/ e uploads/ sao subpastas
define('APP', ROOT);
define('PUBLIC_DIR', ROOT);

$GLOBALS['config'] = require ROOT . '/php_configuracao.php';
date_default_timezone_set($GLOBALS['config']['timezone']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_name('beautypro');
    session_start();
}

// ---------------------------------------------------------------- Banco (módulo base conexao.php)
require_once ROOT . '/conexao.php';

// ---------------------------------------------------------------- URLs
function base_path(): string
{
    static $b = null;
    if ($b === null) {
        $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }
    return $b;
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/** URL dentro do salão atual: s_url('agendar') => /studio-bella/agendar */
function s_url(string $path = ''): string
{
    $s = $GLOBALS['salon'] ?? null;
    return url(($s ? $s['slug'] . '/' : '') . ltrim($path, '/'));
}

function asset(string $path): string
{
    $file = PUBLIC_DIR . '/assets/' . $path;
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . $path) . '?v=' . $v;
}

function img_src(?string $v, string $fallback = ''): string
{
    if (!$v) return $fallback;
    if (preg_match('#^https?://#', $v)) return $v;
    return url($v);
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function back(): never
{
    redirect($_SERVER['HTTP_REFERER'] ?? url());
}

/** Garante que redirecionamentos vindos de query strings sejam apenas caminhos internos */
function safe_redirect_target(?string $target, string $fallback): string
{
    $target = trim((string)$target);
    if ($target === '' || !str_starts_with($target, '/') || str_starts_with($target, '//') || str_starts_with($target, '/\\')) {
        return $fallback;
    }
    return $target;
}

// ---------------------------------------------------------------- Saída
function e(mixed $v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function money(mixed $v): string
{
    return 'R$ ' . number_format((float)$v, 2, ',', '.');
}

function dt_br(string $dt, string $fmt = 'd/m/Y H:i'): string
{
    return date($fmt, strtotime($dt));
}

function weekday_name(int $d, bool $short = false): string
{
    $full = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
    $abbr = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
    return $short ? $abbr[$d] : $full[$d];
}

function days_list(string $csv): array
{
    return array_map('intval', array_values(array_filter(explode(',', $csv), 'strlen')));
}

function days_label(string $csv): string
{
    return implode(', ', array_map(fn($d) => weekday_name($d, true), days_list($csv)));
}

function status_label(string $s): string
{
    return [
        'agendado' => 'Agendado', 'confirmado' => 'Confirmado', 'concluido' => 'Concluído',
        'cancelado' => 'Cancelado', 'faltou' => 'Faltou',
    ][$s] ?? $s;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $i = mb_substr($parts[0] ?? '', 0, 1) . mb_substr(count($parts) > 1 ? end($parts) : '', 0, 1);
    return mb_strtoupper($i);
}

/**
 * MAPA DE TELAS: nome logico usado pelos controladores => arquivo PHP real na raiz.
 * Para achar o arquivo de uma tela, procure aqui o nome usado em view('...').
 */
const MAPA_TELAS = [
    // Site publico e Area do Cliente
    'site/home'          => 'php_pagina_inicial_site',
    'site/services'      => 'php_servicos_precos_site',
    'site/professional'  => 'php_perfil_publico_profissional_site',
    'site/booking'       => 'php_agendamento_site',
    'site/login'         => 'php_login_area_cliente',
    'site/register'      => 'php_cadastro_area_cliente',
    'site/account'       => 'php_minha_conta_area_cliente',
    'site/client_global' => 'php_entrada_global_area_cliente',
    // Area do Profissional
    'pro/login'          => 'php_login_area_profissional',
    'pro/register'       => 'php_cadastro_area_profissional',
    'pro/global_entry'   => 'php_entrada_global_area_profissional',
    'pro/dashboard'      => 'php_agenda_area_profissional',
    'pro/services'       => 'php_servicos_area_profissional',
    'pro/schedule'       => 'php_horarios_area_profissional',
    'pro/profile'        => 'php_perfil_local_area_profissional',
    'pro/settings'       => 'php_configuracoes_area_profissional',
    // Painel Admin do Salao (/{salao}/admin)
    'admin/login'        => 'php_login_admin_salao',
    'admin/dashboard'    => 'php_resumo_admin_salao',
    'admin/appointments' => 'php_agendamentos_admin_salao',
    'admin/clients'      => 'php_clientes_admin_salao',
    'admin/services'     => 'php_servicos_admin_salao',
    'admin/professionals'=> 'php_profissionais_admin_salao',
    'admin/revenue'      => 'php_faturamento_admin_salao',
    'admin/settings'     => 'php_configuracoes_admin_salao',
    // Admin Geral (/admin)
    'master/login'         => 'php_login_admin_geral',
    'master/dashboard'     => 'php_resumo_admin_geral',
    'master/professionals' => 'php_profissionais_admin_geral',
    'master/services'      => 'php_servicos_admin_geral',
    'master/clients'       => 'php_clientes_admin_geral',
    'master/appointments'  => 'php_agendamentos_admin_geral',
    'master/salons'        => 'php_saloes_admin_geral',
    'master/account'       => 'php_conta_admin_geral',
    // Plataforma
    'platform/landing'   => 'php_pagina_inicial_plataforma',
    'platform/login'     => 'php_login_plataforma',
    'platform/dashboard' => 'php_painel_saloes_plataforma',
    // Erros
    'errors/404'         => 'php_pagina_erro',
];

const MAPA_LAYOUTS = [
    'site'   => 'php_layout_site_publico',
    'pro'    => 'php_layout_area_profissional',
    'admin'  => 'php_layout_admin_salao',
    'master' => 'php_layout_admin_geral',
    'plain'  => 'php_layout_simples',
];

function view(string $name, array $data = [], ?string $layout = null): void
{
    $arquivo = MAPA_TELAS[$name] ?? null;
    if ($arquivo === null) {
        throw new RuntimeException("Tela desconhecida: $name (veja MAPA_TELAS em php_funcoes_gerais.php)");
    }
    $arquivoLayout = null;
    if ($layout !== null) {
        $arquivoLayout = MAPA_LAYOUTS[$layout] ?? null;
        if ($arquivoLayout === null) {
            throw new RuntimeException("Layout desconhecido: $layout (veja MAPA_LAYOUTS em php_funcoes_gerais.php)");
        }
    }
    renderizar_tela($arquivo, $arquivoLayout, $data);
}

function renderizar_tela(string $__arquivo, ?string $__arquivoLayout, array $data): void
{
    extract($data);
    ob_start();
    require APP . '/' . $__arquivo . '.php';
    $content = ob_get_clean();
    if ($__arquivoLayout !== null) {
        require APP . '/' . $__arquivoLayout . '.php';
    } else {
        echo $content;
    }
}
function json_out(mixed $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function not_found(string $msg = 'Página não encontrada'): never
{
    http_response_code(404);
    view('errors/404', ['msg' => $msg], 'plain');
    exit;
}

// ---------------------------------------------------------------- Flash / CSRF / Input
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), (string)$t)) {
        http_response_code(419);
        exit('Sessão expirada. Volte e tente novamente.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, mixed $default = ''): mixed
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function old(string $key, mixed $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

// ---------------------------------------------------------------- Autenticação Verificada (Sessão Única por Perfil)
const LOGIN_EMAIL_MAX = 60;
const LOGIN_PASS_MIN  = 6;
const LOGIN_PASS_MAX  = 20;
const LOGIN_NAME_MAX  = 60;
const LOGIN_PHONE_MAX = 15;

// Remove quaisquer chaves legadas de sessões antigas para impedir mistura de perfis
unset($_SESSION['client'], $_SESSION['pro'], $_SESSION['admin'], $_SESSION['super']);

function validate_login_input(string $email, string $password): ?string
{
    if ($email === '' || $password === '') {
        return 'Informe seu e-mail e sua senha.';
    }
    if (mb_strlen($email) > LOGIN_EMAIL_MAX) {
        return 'O e-mail deve ter no máximo ' . LOGIN_EMAIL_MAX . ' caracteres.';
    }
    if (mb_strlen($password) > LOGIN_PASS_MAX) {
        return 'A senha deve ter no máximo ' . LOGIN_PASS_MAX . ' caracteres.';
    }
    return null;
}

function login_rate_blocked(string $scope): ?string
{
    $rec = $_SESSION['login_rate'][$scope] ?? null;
    if (!$rec) return null;
    if (time() - ($rec['first'] ?? 0) > 300) {
        unset($_SESSION['login_rate'][$scope]);
        return null;
    }
    if (($rec['count'] ?? 0) >= 6) {
        $wait = max(1, (int)ceil((300 - (time() - $rec['first'])) / 60));
        return "Muitas tentativas de login. Aguarde {$wait} minuto(s) e tente novamente.";
    }
    return null;
}

function login_rate_fail(string $scope): void
{
    $rec = $_SESSION['login_rate'][$scope] ?? null;
    if (!$rec || time() - ($rec['first'] ?? 0) > 300) {
        $_SESSION['login_rate'][$scope] = ['count' => 1, 'first' => time()];
    } else {
        $_SESSION['login_rate'][$scope]['count']++;
    }
}

function login_rate_clear(string $scope): void
{
    unset($_SESSION['login_rate'][$scope]);
}

function auth_sig(string $role, int $id, ?int $salonId, string $passwordHash): string
{
    return hash('sha256', $role . '|' . $id . '|' . ($salonId ?? 0) . '|' . $passwordHash);
}

function auth_login(string $role, int $id, ?int $salonId, string $passwordHash, ?string $theme = null): void
{
    unset($_SESSION['auth'], $_SESSION['theme'], $_SESSION['client'], $_SESSION['pro'], $_SESSION['admin'], $_SESSION['super']);
    session_regenerate_id(true);
    $_SESSION['auth'] = [
        'role'     => $role,
        'id'       => $id,
        'salon_id' => $salonId,
        'sig'      => auth_sig($role, $id, $salonId, $passwordHash),
        'at'       => time(),
    ];
    if ($theme) {
        $_SESSION['theme'] = $theme;
    }
}

function auth_refresh_sig(string $role, int $id, ?int $salonId, string $passwordHash): void
{
    if (isset($_SESSION['auth']) && $_SESSION['auth']['role'] === $role && (int)$_SESSION['auth']['id'] === $id) {
        $_SESSION['auth']['sig'] = auth_sig($role, $id, $salonId, $passwordHash);
    }
}

function auth_logout(): void
{
    unset($_SESSION['auth'], $_SESSION['theme'], $_SESSION['client'], $_SESSION['pro'], $_SESSION['admin'], $_SESSION['super']);
    session_regenerate_id(true);
}

function auth_verify_row(string $expectedRole, ?int $expectedSalonId, string $sql, array $params): ?array
{
    $a = $_SESSION['auth'] ?? null;
    if (!is_array($a) || ($a['role'] ?? '') !== $expectedRole) return null;
    if ($expectedSalonId !== null && (int)($a['salon_id'] ?? 0) !== $expectedSalonId) return null;

    $row = one($sql, $params);
    if (!$row || empty($row['password_hash'])) {
        auth_logout();
        return null;
    }
    $validSig = auth_sig($expectedRole, (int)$row['id'], $expectedSalonId, (string)$row['password_hash']);
    if (!hash_equals((string)($a['sig'] ?? ''), $validSig)) {
        auth_logout();
        return null;
    }
    return $row;
}

/** Retorna o registro principal autenticado do cliente (válido globalmente em todos os salões) */
function authenticated_client_base(): ?array
{
    $a = $_SESSION['auth'] ?? null;
    if (!is_array($a) || ($a['role'] ?? '') !== 'client' || empty($a['id'])) return null;
    $sid = isset($a['salon_id']) ? (int)$a['salon_id'] : null;
    return auth_verify_row('client', $sid, 'SELECT * FROM clients WHERE id=?', [(int)$a['id']]);
}

/** Retorna todos os IDs vinculados à mesma conta de cliente em todos os salões */
function client_account_ids(array $client): array
{
    $email = mb_strtolower(trim((string)($client['email'] ?? '')));
    if ($email === '') return [(int)$client['id']];
    $rows = all('SELECT id FROM clients WHERE LOWER(email)=?', [$email]);
    $ids  = array_map(static fn($r) => (int)$r['id'], $rows);
    if (!in_array((int)$client['id'], $ids, true)) $ids[] = (int)$client['id'];
    return array_values(array_unique($ids));
}

/**
 * Retorna o cliente autenticado no salão atual (vinculando automaticamente a mesma conta
 * quando o cliente navega entre diferentes salões da plataforma).
 */
function current_client(): ?array
{
    $base = authenticated_client_base();
    if (!$base) return null;
    $s = $GLOBALS['salon'] ?? null;
    if (!$s || (int)$base['salon_id'] === (int)$s['id']) {
        return $base;
    }

    $email = mb_strtolower(trim((string)($base['email'] ?? '')));
    if ($email === '') return $base;

    $local = one('SELECT * FROM clients WHERE salon_id=? AND LOWER(email)=?', [(int)$s['id'], $email]);
    if ($local) {
        if (empty($local['password_hash'])) {
            q(
                'UPDATE clients SET name=?, phone=?, birthdate=?, photo=?, theme_preference=?, password_hash=? WHERE id=?',
                [$base['name'], $base['phone'], $base['birthdate'], $base['photo'], $base['theme_preference'], $base['password_hash'], $local['id']]
            );
            $local = one('SELECT * FROM clients WHERE id=?', [$local['id']]) ?: $local;
        }
        return $local;
    }

    q(
        'INSERT INTO clients (salon_id, name, email, phone, birthdate, photo, theme_preference, password_hash, notes)
         VALUES (?,?,?,?,?,?,?,?,?)',
        [
            (int)$s['id'], $base['name'], $email, $base['phone'], $base['birthdate'],
            $base['photo'], $base['theme_preference'], $base['password_hash'], $base['notes'],
        ]
    );
    $newId = (int)db()->lastInsertId();
    return one('SELECT * FROM clients WHERE id=?', [$newId]) ?: $base;
}

function current_pro(): ?array
{
    $s = $GLOBALS['salon'] ?? null;
    if (!$s) return null;
    $a = $_SESSION['auth'] ?? null;
    if (!$a || ($a['role'] ?? '') !== 'pro') return null;
    return auth_verify_row('pro', (int)$s['id'], 'SELECT * FROM professionals WHERE id=? AND salon_id=?', [(int)$a['id'], (int)$s['id']]);
}

function current_admin(): ?array
{
    // O Admin Geral possui poder total e acesso direto a TODOS os salões sem perder sua sessão
    if ($super = current_super()) {
        $super['is_super_override'] = true;
        return $super;
    }
    $s = $GLOBALS['salon'] ?? null;
    if (!$s) return null;
    $a = $_SESSION['auth'] ?? null;
    if (!$a || ($a['role'] ?? '') !== 'admin') return null;
    return auth_verify_row('admin', (int)$s['id'], 'SELECT * FROM users WHERE id=? AND salon_id=?', [(int)$a['id'], (int)$s['id']]);
}

function current_super(): ?array
{
    $a = $_SESSION['auth'] ?? null;
    if (!$a || ($a['role'] ?? '') !== 'super') return null;
    return auth_verify_row('super', null, "SELECT * FROM users WHERE id=? AND role='superadmin'", [(int)$a['id']]);
}

/** Retorna resumo da conta atualmente autenticada (para avisos de verificação ao trocar de área) */
function active_identity(): ?array
{
    $a = $_SESSION['auth'] ?? null;
    if (!is_array($a) || empty($a['role']) || empty($a['id'])) return null;
    $role = (string)$a['role'];
    $id   = (int)$a['id'];
    $sid  = isset($a['salon_id']) ? (int)$a['salon_id'] : null;
    $salon = $sid ? one('SELECT id, slug, name FROM salons WHERE id=?', [$sid]) : null;

    $row = match ($role) {
        'client' => $sid ? auth_verify_row('client', $sid, 'SELECT * FROM clients WHERE id=? AND salon_id=?', [$id, $sid]) : null,
        'pro'    => $sid ? auth_verify_row('pro', $sid, 'SELECT * FROM professionals WHERE id=? AND salon_id=?', [$id, $sid]) : null,
        'admin'  => $sid ? auth_verify_row('admin', $sid, 'SELECT * FROM users WHERE id=? AND salon_id=?', [$id, $sid]) : null,
        'super'  => auth_verify_row('super', null, "SELECT * FROM users WHERE id=? AND role='superadmin'", [$id]),
        default  => null,
    };
    if (!$row) return null;

    $labels = ['client' => 'Cliente', 'pro' => 'Profissional', 'admin' => 'Administrador do Salão', 'super' => 'Admin Geral (Controle Total)'];
    $panelUrl = match ($role) {
        'client' => $salon ? url($salon['slug'] . '/minha-conta') : url(),
        'pro'    => $salon ? url($salon['slug'] . '/profissional') : url('profissional'),
        'admin'  => $salon ? url($salon['slug'] . '/admin') : url(),
        'super'  => url('admin'),
    };
    return [
        'role'       => $role,
        'role_label' => $labels[$role] ?? $role,
        'id'         => $id,
        'name'       => $row['name'],
        'email'      => $row['email'] ?? '',
        'salon_id'   => $sid,
        'salon_name' => $role === 'client' ? 'Acesso em todos os salões' : ($salon['name'] ?? 'Plataforma'),
        'panel_url'  => $panelUrl,
        'logout_url' => url('logout.php'),
    ];
}

// ---------------------------------------------------------------- Temas Visuais Personalizáveis (Cliente & Profissional)
function site_themes(): array
{
    return [
        'padrao'  => ['label' => 'Padrão do Salão',  'primary' => null,      'dark' => null,      'bg' => '#fffaf8', 'soft' => '#f8efec', 'line' => '#eadfdb'],
        'rosa'    => ['label' => 'Rosa Quartzo',     'primary' => '#c2647a', 'dark' => '#2b1e23', 'bg' => '#fff9fa', 'soft' => '#f9ecef', 'line' => '#ecdbe0'],
        'azul'    => ['label' => 'Azul Oceano',      'primary' => '#2563eb', 'dark' => '#17253b', 'bg' => '#f7faff', 'soft' => '#eaf1fb', 'line' => '#d6e3f5'],
        'verde'   => ['label' => 'Verde Esmeralda',  'primary' => '#248259', 'dark' => '#162921', 'bg' => '#f7fcf9', 'soft' => '#e8f5ee', 'line' => '#d2e8dc'],
        'roxo'    => ['label' => 'Lavanda / Roxo',   'primary' => '#7b4fa3', 'dark' => '#22192e', 'bg' => '#fbf9ff', 'soft' => '#f0ebf8', 'line' => '#dfd6ee'],
        'dourado' => ['label' => 'Dourado Âmbar',    'primary' => '#b78628', 'dark' => '#241e14', 'bg' => '#fffdf7', 'soft' => '#f7f0e0', 'line' => '#e8dcc3'],
        'coral'   => ['label' => 'Coral Terracota',  'primary' => '#d4654c', 'dark' => '#2c1d19', 'bg' => '#fff9f7', 'soft' => '#faece8', 'line' => '#ecd7d0'],
    ];
}

function active_theme_key(): string
{
    $themes = site_themes();
    if ($c = current_client()) {
        $k = (string)($c['theme_preference'] ?? '');
        if ($k && isset($themes[$k])) return $k;
    }
    if ($p = current_pro()) {
        $k = (string)($p['theme_preference'] ?? '');
        if ($k && isset($themes[$k])) return $k;
    }
    $sess = (string)($_SESSION['theme'] ?? '');
    if ($sess && isset($themes[$sess])) return $sess;
    return 'padrao';
}

function theme_style_vars(?array $salon = null): string
{
    $salon  = $salon ?? ($GLOBALS['salon'] ?? null);
    $themes = site_themes();
    $key    = active_theme_key();
    $t      = $themes[$key] ?? $themes['padrao'];

    $p = $t['primary'] ?: ($salon['primary_color'] ?? '#b76e79');
    $d = $t['dark']    ?: ($salon['secondary_color'] ?? '#2b2024');
    $css = '--primary:' . e($p) . ';--primary-rgb:' . hex_rgb($p) . ';--dark:' . e($d) . ';--dark-rgb:' . hex_rgb($d);
    if ($key !== 'padrao') {
        $css .= ';--bg:' . e($t['bg']) . ';--soft:' . e($t['soft']) . ';--line:' . e($t['line']);
    }
    return ":root{{$css}}";
}

// ---------------------------------------------------------------- Upload de imagens
function handle_upload(string $field, string $folder): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Falha no envio da imagem.');
    if ($f['size'] > $GLOBALS['config']['upload_max']) throw new RuntimeException('Imagem muito grande (máx. 4MB).');
    $info = @getimagesize($f['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!$info || !isset($map[$info['mime']])) throw new RuntimeException('Formato inválido. Use JPG, PNG ou WEBP.');
    $dir = PUBLIC_DIR . '/uploads/' . $folder;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = bin2hex(random_bytes(10)) . '.' . $map[$info['mime']];
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('Não foi possível salvar a imagem.');
    return "uploads/$folder/$name";
}

/** Converte "#b76e79" em "183, 110, 121" para uso em rgba() */
function hex_rgb(string $hex): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    return implode(', ', array_map('hexdec', str_split(substr($hex . '000000', 0, 6), 2)));
}

function valid_color(string $c, string $default): string
{
    return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtolower($c) : $default;
}

function slugify(string $s): string
{
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
    $s = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $s));
    return trim($s, '-');
}

/** "1.234,50" | "1234.5" | "45" => float */
function parse_money(mixed $v): float
{
    $v = preg_replace('/[^\d,.\-]/', '', (string)$v);
    if (str_contains($v, ',')) $v = str_replace(['.', ','], ['', '.'], $v);
    return (float)$v;
}

require APP . '/php_regras_agendamento.php';
require APP . '/php_pesquisa_inteligente.php';
