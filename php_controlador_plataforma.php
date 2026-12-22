<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
// BeautyPro - Landing page SaaS + Super-Admin multi-salão

/** Serviços padrão criados automaticamente para cada novo salão */
function seed_starter_services(int $salonId): void
{
    $defaults = [
        ['Cabelo',      'Corte feminino',      'Lavagem, corte personalizado e finalização.', 95.00,  60],
        ['Cabelo',      'Escova',              'Lavagem especial e escova modeladora.',        65.00,  45],
        ['Cabelo',      'Coloração',           'Coloração completa com produtos profissionais.', 180.00, 120],
        ['Tratamentos', 'Hidratação',          'Tratamento nutritivo profundo para fios macios.', 90.00,  50],
        ['Unhas',       'Manicure e pedicure', 'Cutilagem e esmaltação completa mãos e pés.',   75.00,  60],
        ['Maquiagem',   'Maquiagem',           'Maquiagem social ou festa com alta durabilidade.', 160.00, 60],
    ];
    foreach ($defaults as [$cat, $name, $desc, $price, $dur]) {
        q(
            'INSERT INTO services (salon_id, category, name, description, price, duration_min, active)
             VALUES (?,?,?,?,?,?,1)',
            [$salonId, $cat, $name, $desc, $price, $dur]
        );
    }
}

function platform_landing(): void
{
    $salons = all(
        "SELECT s.*,
            (SELECT COUNT(*) FROM professionals p WHERE p.salon_id=s.id AND p.active=1) pros_count,
            (SELECT COUNT(*) FROM services sv WHERE sv.salon_id=s.id AND sv.active=1) services_count
         FROM salons s WHERE s.active=1 ORDER BY s.id"
    );
    view('platform/landing', compact('salons'));
}

function platform_route(array $seg): void
{
    $page = $seg[0] ?? '';
    if ($page === 'entrar') {
        platform_login();
        return;
    }
    if ($page === 'sair') {
        auth_logout();
        redirect(url('plataforma/entrar'));
    }
    if (!current_super()) {
        redirect(url('plataforma/entrar'));
    }
    if (is_post()) csrf_check();

    match ($page) {
        ''       => platform_dashboard(),
        'criar'  => platform_create_salon(),
        'status' => platform_toggle_salon(),
        'acessar'=> platform_impersonate(),
        default  => not_found(),
    };
}

function platform_login(): void
{
    if (current_super()) redirect(url('plataforma'));
    $error = null;
    if (is_post()) {
        csrf_check();
        $email = strtolower((string)input('email'));
        $pass  = (string)input('password');
        $error = validate_login_input($email, $pass);
        if (!$error) {
            $u = one("SELECT * FROM users WHERE role='superadmin' AND email=?", [$email]);
            if ($u && password_verify($pass, $u['password_hash'])) {
                auth_login('super', (int)$u['id'], null, (string)$u['password_hash']);
                redirect(url('plataforma'));
            }
            $error = 'Credenciais inválidas.';
        }
    }
    view('platform/login', compact('error'));
}

function platform_dashboard(): void
{
    $salons = all(
        "SELECT s.*,
            (SELECT email FROM users u WHERE u.salon_id=s.id AND u.role='admin' ORDER BY u.id LIMIT 1) admin_email,
            (SELECT COUNT(*) FROM clients c WHERE c.salon_id=s.id) clients_count,
            (SELECT COUNT(*) FROM professionals p WHERE p.salon_id=s.id) pros_count,
            (SELECT COUNT(*) FROM appointments a WHERE a.salon_id=s.id AND a.status<>'cancelado') appts_count,
            (SELECT COALESCE(SUM(price),0) FROM appointments a WHERE a.salon_id=s.id AND a.status='concluido') revenue
         FROM salons s ORDER BY s.id DESC"
    );
    $totals = [
        'salons'  => count($salons),
        'active'  => count(array_filter($salons, fn($s) => (bool)$s['active'])),
        'clients' => array_sum(array_column($salons, 'clients_count')),
        'revenue' => array_sum(array_column($salons, 'revenue')),
    ];
    view('platform/dashboard', compact('salons', 'totals'));
}

function platform_create_salon(): void
{
    if (!is_post()) redirect(url('plataforma'));
    $name  = (string)input('name');
    $slug  = slugify((string)input('slug') ?: $name);
    $email = strtolower((string)input('admin_email'));
    $pass  = (string)input('admin_password');
    $color = valid_color((string)input('primary_color'), '#b76e79');
    $dark  = valid_color((string)input('secondary_color'), '#2b2024');

    if (mb_strlen($name) < 2 || $slug === '' || in_array($slug, ['admin', 'plataforma', 'profissional', 'cliente', 'login', 'dashboard', 'logout', 'cadastro', 'conexao', 'assets', 'uploads', 'api-busca', 'encerrar-sessao'], true)) {
        flash('error', 'Nome ou endereço (slug) inválido.');
        redirect(url('plataforma'));
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
        flash('error', 'Informe um e-mail válido e senha com no mínimo 6 caracteres.');
        redirect(url('plataforma'));
    }
    if (one('SELECT id FROM salons WHERE slug=?', [$slug])) {
        flash('error', "O endereço /$slug já está em uso por outro salão.");
        redirect(url('plataforma'));
    }

    db()->beginTransaction();
    try {
        q(
            'INSERT INTO salons (slug, name, slogan, subtitle, phone, whatsapp, email, address, primary_color, secondary_color, hero_image)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [
                $slug,
                $name,
                (string)input('slogan') ?: 'Sua beleza, nosso cuidado.',
                (string)input('subtitle') ?: 'Realce sua beleza com profissionais especializados.',
                (string)input('phone'),
                (string)input('whatsapp'),
                $email,
                (string)input('address'),
                $color,
                $dark,
                'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=1800&q=80',
            ]
        );
        $salonId = (int)db()->lastInsertId();

        q(
            "INSERT INTO users (salon_id, name, email, password_hash, role) VALUES (?,?,?,?, 'admin')",
            [$salonId, (string)input('admin_name') ?: "Admin $name", $email, password_hash($pass, PASSWORD_DEFAULT)]
        );

        if (input('seed_services')) {
            seed_starter_services($salonId);
        }

        db()->commit();
        flash('success', "Salão \"$name\" criado! Site pronto em /$slug e painel em /$slug/admin.");
    } catch (Throwable $e) {
        db()->rollBack();
        flash('error', 'Erro ao criar salão: ' . $e->getMessage());
    }
    redirect(url('plataforma'));
}

function platform_toggle_salon(): void
{
    if (is_post()) {
        $id = (int)input('id');
        q('UPDATE salons SET active = IF(active=1, 0, 1) WHERE id=?', [$id]);
        flash('info', 'Status do salão atualizado.');
    }
    redirect(url('plataforma'));
}

function platform_impersonate(): void
{
    if (!is_post()) redirect(url('plataforma'));
    $id = (int)input('id');
    $s = one('SELECT * FROM salons WHERE id=?', [$id]);
    $u = one("SELECT * FROM users WHERE salon_id=? AND role='admin' ORDER BY id LIMIT 1", [$id]);
    if ($s && $u) {
        auth_login('admin', (int)$u['id'], (int)$s['id'], (string)$u['password_hash']);
        redirect(url($s['slug'] . '/admin'));
    }
    flash('error', 'Administrador deste salão não encontrado.');
    redirect(url('plataforma'));
}
