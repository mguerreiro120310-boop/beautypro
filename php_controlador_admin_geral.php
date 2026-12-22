<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
// BeautyPro - Controlador do Admin Geral (/admin) com Poder Total sobre todo o site e todos os salões

function master_admin_route(array $seg): void
{
    $page = $seg[0] ?? '';
    if ($page === 'entrar') {
        master_login();
        return;
    }
    if ($page === 'sair') {
        auth_logout();
        flash('info', 'Sessão administrativa encerrada.');
        redirect(url('admin/entrar'));
    }

    if (!current_super()) {
        $ident = active_identity();
        if ($ident) {
            flash('info', "Acesso exclusivo do Admin Geral. Sua sessão atual ({$ident['role_label']}) não possui essa permissão.");
        }
        redirect(url('admin/entrar'));
    }

    if (is_post()) csrf_check();

    match ($page) {
        ''              => master_dashboard(),
        'saloes'        => master_salons(),
        'profissionais' => master_professionals(),
        'servicos'      => master_services(),
        'clientes'      => master_clients(),
        'agendamentos'  => master_appointments(),
        'conta'         => master_account(),
        default         => not_found(),
    };
}

function master_view(string $name, array $data = []): void
{
    $data['super'] = current_super();
    view("master/$name", $data, 'master');
}

function master_login(): void
{
    if (current_super()) redirect(url('admin'));
    $ident = active_identity();
    $error = null;
    if (is_post()) {
        csrf_check();
        $email = strtolower((string)input('email'));
        $pass  = (string)input('password');
        $error = login_rate_blocked('master_admin') ?? validate_login_input($email, $pass);
        if (!$error) {
            $u = one("SELECT * FROM users WHERE role='superadmin' AND LOWER(email)=?", [$email]);
            if ($u && password_verify($pass, (string)$u['password_hash'])) {
                login_rate_clear('master_admin');
                auth_login('super', (int)$u['id'], null, (string)$u['password_hash']);
                flash('success', 'Bem-vindo ao Painel de Controle Total!');
                redirect(url('admin'));
            }
            login_rate_fail('master_admin');
            $error = 'E-mail ou senha de Admin Geral incorretos.';
        }
    }
    view('master/login', compact('error', 'ident'));
}

// ------------------------------------------------------------------ 1. Início (Visão Geral + Controle Direto dos Salões)
function master_dashboard(): void
{
    $kpi = [
        'salons'         => (int)one('SELECT COUNT(*) c FROM salons')['c'],
        'salons_active'  => (int)one('SELECT COUNT(*) c FROM salons WHERE active=1')['c'],
        'pros'           => (int)one('SELECT COUNT(*) c FROM professionals')['c'],
        'pros_active'    => (int)one('SELECT COUNT(*) c FROM professionals WHERE active=1')['c'],
        'services'       => (int)one('SELECT COUNT(*) c FROM services')['c'],
        'clients'        => (int)one('SELECT COUNT(*) c FROM clients')['c'],
        'appts_total'    => (int)one('SELECT COUNT(*) c FROM appointments')['c'],
        'appts_done'     => (int)one("SELECT COUNT(*) c FROM appointments WHERE status='concluido'")['c'],
        'appts_pending'  => (int)one("SELECT COUNT(*) c FROM appointments WHERE status IN ('agendado','confirmado')")['c'],
        'revenue_done'   => (float)one("SELECT COALESCE(SUM(price),0) v FROM appointments WHERE status='concluido'")['v'],
        'revenue_future' => (float)one("SELECT COALESCE(SUM(price),0) v FROM appointments WHERE status IN ('agendado','confirmado')")['v'],
    ];

    $salonsOverview = all(
        "SELECT s.*,
            (SELECT COUNT(*) FROM professionals p WHERE p.salon_id=s.id) pros_count,
            (SELECT COUNT(*) FROM services sv WHERE sv.salon_id=s.id) services_count,
            (SELECT COUNT(*) FROM clients c WHERE c.salon_id=s.id) clients_count,
            (SELECT COUNT(*) FROM appointments a WHERE a.salon_id=s.id) appts_count,
            (SELECT COALESCE(SUM(price),0) FROM appointments a WHERE a.salon_id=s.id AND a.status='concluido') revenue
         FROM salons s ORDER BY s.id ASC"
    );

    $topPros = all(
        "SELECT p.id, p.name, p.role_title, p.active, s.name salon_name, s.slug salon_slug,
                COUNT(DISTINCT CASE WHEN a.status<>'cancelado' THEN a.client_id END) unique_clients,
                COUNT(DISTINCT ps.service_id) services_count,
                COUNT(a.id) total_appts,
                SUM(a.status='concluido') done_appts,
                COALESCE(SUM(CASE WHEN a.status='concluido' THEN a.price END),0) revenue
         FROM professionals p
         JOIN salons s ON s.id = p.salon_id
         LEFT JOIN professional_services ps ON ps.professional_id = p.id
         LEFT JOIN appointments a ON a.professional_id = p.id
         GROUP BY p.id
         ORDER BY unique_clients DESC, revenue DESC, total_appts DESC
         LIMIT 8"
    );

    $recentActivity = all(
        "SELECT a.*, c.name client_name, p.name pro_name, sv.name service_name, s.name salon_name
         FROM appointments a
         JOIN clients c ON c.id = a.client_id
         JOIN professionals p ON p.id = a.professional_id
         JOIN services sv ON sv.id = a.service_id
         JOIN salons s ON s.id = a.salon_id
         ORDER BY a.start_at DESC, a.id DESC
         LIMIT 10"
    );

    master_view('dashboard', compact('kpi', 'salonsOverview', 'topPros', 'recentActivity'));
}

// ------------------------------------------------------------------ 2. Salões (Criar, Editar, Pausar, Entrar e Excluir)
function master_salons(): void
{
    $reserved = ['admin', 'plataforma', 'profissional', 'cliente', 'login', 'dashboard', 'logout', 'cadastro', 'conexao', 'assets', 'uploads', 'api-busca', 'encerrar-sessao'];

    if (is_post()) {
        $action = (string)input('action');
        $id     = (int)input('id', 0);

        if ($action === 'toggle' && $id > 0) {
            q('UPDATE salons SET active = IF(active=1, 0, 1) WHERE id=?', [$id]);
            flash('success', 'Status do salão alterado com sucesso.');
            redirect(url('admin/saloes'));
        }

        if ($action === 'delete' && $id > 0) {
            q('DELETE FROM salons WHERE id=?', [$id]);
            flash('success', 'Salão e todos os seus dados vinculados foram excluídos permanentemente.');
            redirect(url('admin/saloes'));
        }

        if ($action === 'save') {
            $name      = trim((string)input('name'));
            $rawSlug   = trim((string)input('slug'));
            $slug      = slugify($rawSlug !== '' ? $rawSlug : $name);
            $slogan    = trim((string)input('slogan')) ?: 'Sua beleza, nosso cuidado.';
            $address   = trim((string)input('address'));
            $phone     = trim((string)input('phone'));
            $whatsapp  = preg_replace('/\D/', '', (string)input('whatsapp', $phone));
            $primary   = valid_color((string)input('primary_color'), '#b76e79');
            $secondary = valid_color((string)input('secondary_color'), '#2b2024');
            $openTime  = ((string)input('open_time', '09:00')) . ':00';
            $closeTime = ((string)input('close_time', '19:00')) . ':00';
            $active    = (int)input('active', 1) ? 1 : 0;

            $admName  = trim((string)input('admin_name'));
            $admEmail = mb_strtolower(trim((string)input('admin_email')));
            $admPass  = (string)($_POST['admin_password'] ?? '');

            if (mb_strlen($name) < 2 || $slug === '' || in_array($slug, $reserved, true)) {
                flash('error', 'Informe um nome e endereço (slug) válidos para o salão.');
                redirect(url('admin/saloes' . ($id ? "?editar=$id" : '?novo=1')));
            }
            if (one('SELECT id FROM salons WHERE slug=? AND id<>?', [$slug, $id])) {
                flash('error', "O endereço /$slug já está sendo usado por outro salão.");
                redirect(url('admin/saloes' . ($id ? "?editar=$id" : '?novo=1')));
            }

            if ($id > 0) {
                q(
                    'UPDATE salons SET name=?, slug=?, slogan=?, address=?, phone=?, whatsapp=?, primary_color=?, secondary_color=?, open_time=?, close_time=?, active=? WHERE id=?',
                    [$name, $slug, $slogan, $address ?: null, $phone ?: null, $whatsapp ?: null, $primary, $secondary, substr($openTime, 0, 8), substr($closeTime, 0, 8), $active, $id]
                );
                $sid = $id;
                $msg = "Dados do salão \"$name\" atualizados.";
            } else {
                q(
                    'INSERT INTO salons (slug, name, slogan, subtitle, address, phone, whatsapp, primary_color, secondary_color, open_time, close_time, active, hero_image)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [
                        $slug, $name, $slogan,
                        'Realce sua beleza com profissionais especializados e agendamento online.',
                        $address ?: null, $phone ?: null, $whatsapp ?: null,
                        $primary, $secondary, substr($openTime, 0, 8), substr($closeTime, 0, 8), $active,
                        'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=1800&q=80',
                    ]
                );
                $sid = (int)db()->lastInsertId();
                if (!empty($_POST['seed_services'])) {
                    require_once ROOT . '/php_controlador_plataforma.php';
                    seed_starter_services($sid);
                }
                $msg = "Novo salão \"$name\" criado com sucesso!";
            }

            // Cria ou atualiza o gestor local do salão se informado
            if ($admEmail !== '' && filter_var($admEmail, FILTER_VALIDATE_EMAIL)) {
                $existingAdm = one("SELECT * FROM users WHERE salon_id=? AND role='admin' ORDER BY id ASC LIMIT 1", [$sid]);
                if ($existingAdm) {
                    q('UPDATE users SET name=?, email=? WHERE id=?', [$admName ?: $existingAdm['name'], $admEmail, $existingAdm['id']]);
                    if ($admPass !== '' && mb_strlen($admPass) >= LOGIN_PASS_MIN) {
                        q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($admPass, PASSWORD_DEFAULT), $existingAdm['id']]);
                    }
                } elseif ($admPass !== '' && mb_strlen($admPass) >= LOGIN_PASS_MIN) {
                    q("INSERT INTO users (salon_id, name, email, password_hash, role) VALUES (?,?,?,?, 'admin')",
                        [$sid, $admName ?: "Gestor $name", $admEmail, password_hash($admPass, PASSWORD_DEFAULT)]);
                }
            }

            flash('success', $msg);
            redirect(url('admin/saloes'));
        }
    }

    $editId = (int)input('editar', 0);
    $showForm = $editId > 0 || (int)input('novo', 0) === 1;
    $editSalon = null;
    if ($editId > 0) {
        $editSalon = one('SELECT * FROM salons WHERE id=?', [$editId]);
        if ($editSalon) {
            $adm = one("SELECT name, email FROM users WHERE salon_id=? AND role='admin' ORDER BY id ASC LIMIT 1", [$editId]);
            $editSalon['admin_name']  = $adm['name'] ?? '';
            $editSalon['admin_email'] = $adm['email'] ?? '';
        }
    }

    $salons = all(
        "SELECT s.*,
            (SELECT email FROM users u WHERE u.salon_id=s.id AND u.role='admin' ORDER BY u.id LIMIT 1) admin_email,
            (SELECT COUNT(*) FROM professionals p WHERE p.salon_id=s.id) pros_count,
            (SELECT COUNT(*) FROM services sv WHERE sv.salon_id=s.id) services_count,
            (SELECT COUNT(*) FROM clients c WHERE c.salon_id=s.id) clients_count,
            (SELECT COUNT(*) FROM appointments a WHERE a.salon_id=s.id) appts_count,
            (SELECT COALESCE(SUM(price),0) FROM appointments a WHERE a.salon_id=s.id AND a.status='concluido') revenue
         FROM salons s ORDER BY s.id ASC"
    );
    master_view('salons', compact('salons', 'editSalon', 'showForm'));
}

// ------------------------------------------------------------------ 3. Profissionais (Criar, Editar, Senha, Pausar e Excluir)
function master_professionals(): void
{
    if (is_post()) {
        $action = (string)input('action');
        $id     = (int)input('id', 0);

        if ($action === 'toggle' && $id > 0) {
            q('UPDATE professionals SET active = IF(active=1, 0, 1) WHERE id=?', [$id]);
            flash('success', 'Status do profissional atualizado.');
            redirect(url('admin/profissionais'));
        }

        if ($action === 'delete' && $id > 0) {
            q('DELETE FROM professionals WHERE id=?', [$id]);
            flash('success', 'Perfil do profissional excluído permanentemente.');
            redirect(url('admin/profissionais'));
        }

        if ($action === 'save') {
            $sid    = (int)input('salon_id');
            $name   = trim((string)input('name'));
            $role   = trim((string)input('role_title')) ?: 'Especialista';
            $spec   = trim((string)input('specialties'));
            $loc    = trim((string)input('work_location'));
            $city   = trim((string)input('location_city'));
            $phone  = trim((string)input('phone'));
            $email  = mb_strtolower(trim((string)input('email')));
            $pass   = (string)($_POST['password'] ?? '');
            $comm   = max(0, min(100, (float)input('commission', 50)));
            $start  = ((string)input('start_time', '09:00')) . ':00';
            $end    = ((string)input('end_time', '19:00')) . ':00';
            $active = (int)input('active', 1) ? 1 : 0;

            if (!$sid || !one('SELECT id FROM salons WHERE id=?', [$sid])) {
                flash('error', 'Selecione um salão válido.');
                redirect(url('admin/profissionais' . ($id ? "?editar=$id" : '?novo=1')));
            }
            if (mb_strlen($name) < 2) {
                flash('error', 'Informe o nome do profissional.');
                redirect(url('admin/profissionais' . ($id ? "?editar=$id" : '?novo=1')));
            }
            if ($email !== '' && one('SELECT id FROM professionals WHERE salon_id=? AND LOWER(email)=? AND id<>?', [$sid, $email, $id])) {
                flash('error', 'Já existe outro profissional com este e-mail neste salão.');
                redirect(url('admin/profissionais' . ($id ? "?editar=$id" : '?novo=1')));
            }
            if ($pass !== '' && (mb_strlen($pass) < LOGIN_PASS_MIN || mb_strlen($pass) > LOGIN_PASS_MAX)) {
                flash('error', 'A senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.');
                redirect(url('admin/profissionais' . ($id ? "?editar=$id" : '?novo=1')));
            }

            if ($id > 0) {
                q(
                    'UPDATE professionals SET salon_id=?, name=?, email=?, role_title=?, specialties=?, work_location=?, location_city=?, phone=?, commission=?, start_time=?, end_time=?, active=? WHERE id=?',
                    [$sid, $name, $email ?: null, $role, $spec ?: null, $loc ?: null, $city ?: null, $phone ?: null, $comm, substr($start, 0, 8), substr($end, 0, 8), $active, $id]
                );
                if ($pass !== '') {
                    q('UPDATE professionals SET password_hash=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
                }
                flash('success', "Profissional \"$name\" atualizado com sucesso.");
            } else {
                $hash = $pass !== '' ? password_hash($pass, PASSWORD_DEFAULT) : null;
                q(
                    'INSERT INTO professionals (salon_id, name, email, password_hash, role_title, specialties, work_location, location_city, phone, commission, start_time, end_time, active)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$sid, $name, $email ?: null, $hash, $role, $spec ?: null, $loc ?: null, $city ?: null, $phone ?: null, $comm, substr($start, 0, 8), substr($end, 0, 8), $active]
                );
                $newProId = (int)db()->lastInsertId();
                if (!empty($_POST['link_all_services'])) {
                    foreach (all('SELECT id FROM services WHERE salon_id=? AND active=1', [$sid]) as $sv) {
                        q('INSERT IGNORE INTO professional_services (professional_id, service_id) VALUES (?,?)', [$newProId, $sv['id']]);
                    }
                }
                flash('success', "Profissional \"$name\" cadastrado com sucesso!");
            }
            redirect(url('admin/profissionais'));
        }
    }

    $salonF   = (int)input('salao', 0);
    $search   = (string)input('busca');
    $editId   = (int)input('editar', 0);
    $showForm = $editId > 0 || (int)input('novo', 0) === 1;
    $editPro  = $editId > 0 ? one('SELECT * FROM professionals WHERE id=?', [$editId]) : null;

    $where  = '1=1';
    $params = [];
    if ($salonF) { $where .= ' AND p.salon_id=?'; $params[] = $salonF; }
    if ($search !== '') {
        $where .= ' AND (p.name LIKE ? OR p.email LIKE ? OR p.role_title LIKE ? OR p.specialties LIKE ?)';
        array_push($params, "%$search%", "%$search%", "%$search%", "%$search%");
    }

    $pros = all(
        "SELECT p.*, s.name salon_name, s.slug salon_slug,
                COUNT(DISTINCT CASE WHEN a.status<>'cancelado' THEN a.client_id END) unique_clients,
                COUNT(DISTINCT ps.service_id) services_count,
                COUNT(a.id) total_appts,
                SUM(a.status='concluido') done_appts,
                COALESCE(SUM(CASE WHEN a.status='concluido' THEN a.price END),0) revenue
         FROM professionals p
         JOIN salons s ON s.id = p.salon_id
         LEFT JOIN professional_services ps ON ps.professional_id = p.id
         LEFT JOIN appointments a ON a.professional_id = p.id
         WHERE $where
         GROUP BY p.id
         ORDER BY unique_clients DESC, revenue DESC, p.name",
        $params
    );
    $salons = all('SELECT id, name FROM salons ORDER BY name');
    master_view('professionals', compact('pros', 'salons', 'salonF', 'search', 'editPro', 'showForm'));
}

// ------------------------------------------------------------------ 4. Serviços e Preços (Criar, Editar, Pausar e Excluir)
function master_services(): void
{
    if (is_post()) {
        $action = (string)input('action');
        $id     = (int)input('id', 0);

        if ($action === 'toggle' && $id > 0) {
            q('UPDATE services SET active = IF(active=1, 0, 1) WHERE id=?', [$id]);
            flash('success', 'Status do serviço atualizado.');
            redirect(url('admin/servicos'));
        }

        if ($action === 'delete' && $id > 0) {
            q('DELETE FROM services WHERE id=?', [$id]);
            flash('success', 'Serviço excluído permanentemente.');
            redirect(url('admin/servicos'));
        }

        if ($action === 'save') {
            $sid    = (int)input('salon_id');
            $cat    = trim((string)input('category')) ?: 'Cabelo';
            $name   = mb_substr(trim((string)input('name')), 0, 120);
            $desc   = mb_substr(trim((string)input('description')), 0, 255);
            $price  = max(0, parse_money(input('price', '0')));
            $dur    = max(5, min(480, (int)input('duration_min', 60)));
            $active = (int)input('active', 1) ? 1 : 0;

            if (!$sid || $name === '') {
                flash('error', 'Informe o salão e o nome do serviço.');
                redirect(url('admin/servicos' . ($id ? "?editar=$id" : '?novo=1')));
            }

            if ($id > 0) {
                q(
                    'UPDATE services SET salon_id=?, category=?, name=?, description=?, price=?, duration_min=?, active=? WHERE id=?',
                    [$sid, $cat, $name, $desc ?: null, $price, $dur, $active, $id]
                );
                $svId = $id;
                flash('success', "Serviço \"$name\" atualizado.");
            } else {
                q(
                    'INSERT INTO services (salon_id, category, name, description, price, duration_min, active) VALUES (?,?,?,?,?,?,?)',
                    [$sid, $cat, $name, $desc ?: null, $price, $dur, $active]
                );
                $svId = (int)db()->lastInsertId();
                flash('success', "Serviço \"$name\" cadastrado!");
            }

            if (!empty($_POST['link_all_pros'])) {
                foreach (all('SELECT id FROM professionals WHERE salon_id=?', [$sid]) as $p) {
                    q('INSERT IGNORE INTO professional_services (professional_id, service_id) VALUES (?,?)', [$p['id'], $svId]);
                }
            }
            redirect(url('admin/servicos'));
        }
    }

    $salonF      = (int)input('salao', 0);
    $search      = (string)input('busca');
    $editId      = (int)input('editar', 0);
    $showForm    = $editId > 0 || (int)input('novo', 0) === 1;
    $editService = $editId > 0 ? one('SELECT * FROM services WHERE id=?', [$editId]) : null;

    $where  = '1=1';
    $params = [];
    if ($salonF) { $where .= ' AND sv.salon_id=?'; $params[] = $salonF; }
    if ($search !== '') {
        $where .= ' AND (sv.name LIKE ? OR sv.category LIKE ? OR sv.description LIKE ?)';
        array_push($params, "%$search%", "%$search%", "%$search%");
    }

    $services = all(
        "SELECT sv.*, s.name salon_name, pr.name creator_name,
                COUNT(DISTINCT ps.professional_id) pros_count,
                COUNT(a.id) total_appts,
                COALESCE(SUM(CASE WHEN a.status='concluido' THEN a.price END),0) revenue
         FROM services sv
         JOIN salons s ON s.id = sv.salon_id
         LEFT JOIN professionals pr ON pr.id = sv.created_by_pro_id
         LEFT JOIN professional_services ps ON ps.service_id = sv.id
         LEFT JOIN appointments a ON a.service_id = sv.id AND a.status<>'cancelado'
         WHERE $where
         GROUP BY sv.id
         ORDER BY total_appts DESC, sv.name",
        $params
    );
    $salons = all('SELECT id, name FROM salons ORDER BY name');
    master_view('services', compact('services', 'salons', 'salonF', 'search', 'editService', 'showForm'));
}

// ------------------------------------------------------------------ 5. Clientes (Criar, Editar, Senha e Excluir)
function master_clients(): void
{
    if (is_post()) {
        $action = (string)input('action');
        $id     = (int)input('id', 0);

        if ($action === 'delete' && $id > 0) {
            q('DELETE FROM clients WHERE id=?', [$id]);
            flash('success', 'Perfil de cliente excluído permanentemente.');
            redirect(url('admin/clientes'));
        }

        if ($action === 'save') {
            $sid   = (int)input('salon_id');
            $name  = mb_substr(trim((string)input('name')), 0, LOGIN_NAME_MAX);
            $email = mb_strtolower(trim((string)input('email')));
            $phone = mb_substr(trim((string)input('phone')), 0, LOGIN_PHONE_MAX);
            $birth = (string)input('birthdate') ?: null;
            $notes = mb_substr(trim((string)input('notes')), 0, 500);
            $pass  = (string)($_POST['password'] ?? '');

            if (!$sid || mb_strlen($name) < 2) {
                flash('error', 'Informe o salão base e o nome do cliente.');
                redirect(url('admin/clientes' . ($id ? "?editar=$id" : '?novo=1')));
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'Informe um e-mail válido.');
                redirect(url('admin/clientes' . ($id ? "?editar=$id" : '?novo=1')));
            }
            if ($email !== '' && one('SELECT id FROM clients WHERE salon_id=? AND LOWER(email)=? AND id<>?', [$sid, $email, $id])) {
                flash('error', 'Já existe cliente com este e-mail neste salão.');
                redirect(url('admin/clientes' . ($id ? "?editar=$id" : '?novo=1')));
            }
            if ($pass !== '' && (mb_strlen($pass) < LOGIN_PASS_MIN || mb_strlen($pass) > LOGIN_PASS_MAX)) {
                flash('error', 'A senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.');
                redirect(url('admin/clientes' . ($id ? "?editar=$id" : '?novo=1')));
            }

            if ($id > 0) {
                q(
                    'UPDATE clients SET salon_id=?, name=?, email=?, phone=?, birthdate=?, notes=? WHERE id=?',
                    [$sid, $name, $email ?: null, $phone ?: null, $birth, $notes ?: null, $id]
                );
                if ($pass !== '') {
                    q('UPDATE clients SET password_hash=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
                }
                flash('success', "Dados do cliente \"$name\" atualizados.");
            } else {
                $hash = $pass !== '' ? password_hash($pass, PASSWORD_DEFAULT) : null;
                q(
                    'INSERT INTO clients (salon_id, name, email, phone, birthdate, notes, password_hash) VALUES (?,?,?,?,?,?,?)',
                    [$sid, $name, $email ?: null, $phone ?: null, $birth, $notes ?: null, $hash]
                );
                flash('success', "Cliente \"$name\" cadastrado com sucesso!");
            }
            redirect(url('admin/clientes'));
        }
    }

    $salonF     = (int)input('salao', 0);
    $search     = (string)input('busca');
    $editId     = (int)input('editar', 0);
    $showForm   = $editId > 0 || (int)input('novo', 0) === 1;
    $editClient = $editId > 0 ? one('SELECT * FROM clients WHERE id=?', [$editId]) : null;

    $where  = '1=1';
    $params = [];
    if ($salonF) { $where .= ' AND c.salon_id=?'; $params[] = $salonF; }
    if ($search !== '') {
        $where .= ' AND (c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)';
        array_push($params, "%$search%", "%$search%", "%$search%");
    }

    $clients = all(
        "SELECT c.*, s.name salon_name,
                COUNT(a.id) total_appts,
                MAX(a.start_at) last_appt,
                COALESCE(SUM(CASE WHEN a.status='concluido' THEN a.price END),0) spent
         FROM clients c
         JOIN salons s ON s.id = c.salon_id
         LEFT JOIN appointments a ON a.client_id = c.id
         WHERE $where
         GROUP BY c.id
         ORDER BY total_appts DESC, spent DESC, c.name",
        $params
    );
    $salons = all('SELECT id, name FROM salons ORDER BY name');
    master_view('clients', compact('clients', 'salons', 'salonF', 'search', 'editClient', 'showForm'));
}

// ------------------------------------------------------------------ 6. Agendamentos (Criar, Status em 1 clique e Excluir)
function master_appointments(): void
{
    if (is_post()) {
        $action = (string)input('action');
        $id     = (int)input('id', 0);

        if ($action === 'status' && $id > 0) {
            $st = (string)input('status');
            if (in_array($st, ['agendado', 'confirmado', 'concluido', 'cancelado', 'faltou'], true)) {
                q('UPDATE appointments SET status=? WHERE id=?', [$st, $id]);
                flash('success', 'Status do agendamento atualizado para "' . status_label($st) . '".');
            }
            redirect(url('admin/agendamentos'));
        }

        if ($action === 'delete' && $id > 0) {
            q('DELETE FROM appointments WHERE id=?', [$id]);
            flash('success', 'Agendamento excluído permanentemente.');
            redirect(url('admin/agendamentos'));
        }

        if ($action === 'create') {
            $sid       = (int)input('salon_id');
            $clientId  = (int)input('client_id');
            $proId     = (int)input('professional_id');
            $serviceId = (int)input('service_id');
            $date      = (string)input('date');
            $time      = (string)input('time');
            $status    = (string)input('status', 'confirmado');
            $notes     = mb_substr(trim((string)input('notes')), 0, 255);

            $sv  = one('SELECT * FROM services WHERE id=? AND salon_id=?', [$serviceId, $sid]);
            $pro = one('SELECT * FROM professionals WHERE id=? AND salon_id=?', [$proId, $sid]);
            $cl  = one('SELECT * FROM clients WHERE id=?', [$clientId]);

            if (!$sv || !$pro || !$cl || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) {
                flash('error', 'Selecione salão, cliente, profissional, serviço, data e horário pertencentes à mesma unidade.');
                redirect(url('admin/agendamentos?novo=1'));
            }

            $start = "$date $time:00";
            $end   = date('Y-m-d H:i:s', strtotime($start) + (int)$sv['duration_min'] * 60);
            if (!in_array($status, ['agendado', 'confirmado', 'concluido', 'cancelado', 'faltou'], true)) {
                $status = 'confirmado';
            }

            q(
                'INSERT INTO appointments (salon_id, client_id, professional_id, service_id, start_at, end_at, price, status, notes)
                 VALUES (?,?,?,?,?,?,?,?,?)',
                [$sid, $cl['id'], $pro['id'], $sv['id'], $start, $end, $sv['price'], $status, $notes ?: null]
            );
            flash('success', 'Novo agendamento registrado com sucesso!');
            redirect(url('admin/agendamentos'));
        }
    }

    $salonF   = (int)input('salao', 0);
    $statusF  = (string)input('status', '');
    $search   = (string)input('busca', '');
    $showForm = (int)input('novo', 0) === 1;

    $where  = '1=1';
    $params = [];
    if ($salonF) { $where .= ' AND a.salon_id=?'; $params[] = $salonF; }
    if ($statusF !== '') { $where .= ' AND a.status=?'; $params[] = $statusF; }
    if ($search !== '') {
        $where .= ' AND (c.name LIKE ? OR p.name LIKE ? OR sv.name LIKE ?)';
        array_push($params, "%$search%", "%$search%", "%$search%");
    }

    $rows = all(
        "SELECT a.*, c.name client_name, p.name pro_name, sv.name service_name, s.name salon_name
         FROM appointments a
         JOIN clients c ON c.id = a.client_id
         JOIN professionals p ON p.id = a.professional_id
         JOIN services sv ON sv.id = a.service_id
         JOIN salons s ON s.id = a.salon_id
         WHERE $where
         ORDER BY a.start_at DESC
         LIMIT 150",
        $params
    );
    $salons   = all('SELECT id, name FROM salons ORDER BY name');
    $allPros  = $showForm ? all('SELECT id, salon_id, name, role_title FROM professionals ORDER BY salon_id, name') : [];
    $allServs = $showForm ? all('SELECT id, salon_id, name, price, duration_min FROM services ORDER BY salon_id, name') : [];
    $allCls   = $showForm ? all('SELECT id, salon_id, name, email FROM clients ORDER BY name') : [];

    master_view('appointments', compact('rows', 'salons', 'salonF', 'statusF', 'search', 'showForm', 'allPros', 'allServs', 'allCls'));
}

// ------------------------------------------------------------------ 7. Minha Senha / Conta do Admin Geral
function master_account(): void
{
    $super = current_super();
    if (is_post()) {
        $name  = mb_substr(trim((string)input('name')), 0, LOGIN_NAME_MAX);
        $email = mb_strtolower(trim((string)input('email')));
        $newPw = (string)($_POST['new_password'] ?? '');
        $curPw = (string)($_POST['current_password'] ?? '');

        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Informe um nome e e-mail válidos.');
            redirect(url('admin/conta'));
        }
        if (!password_verify($curPw, (string)$super['password_hash'])) {
            flash('error', 'Informe sua senha atual corretamente para confirmar a alteração.');
            redirect(url('admin/conta'));
        }
        if (one("SELECT id FROM users WHERE role='superadmin' AND LOWER(email)=? AND id<>?", [$email, $super['id']])) {
            flash('error', 'Este e-mail já está em uso.');
            redirect(url('admin/conta'));
        }

        q('UPDATE users SET name=?, email=? WHERE id=?', [$name, $email, $super['id']]);
        if ($newPw !== '') {
            if (mb_strlen($newPw) < LOGIN_PASS_MIN || mb_strlen($newPw) > LOGIN_PASS_MAX) {
                flash('error', 'A nova senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.');
                redirect(url('admin/conta'));
            }
            $hash = password_hash($newPw, PASSWORD_DEFAULT);
            q('UPDATE users SET password_hash=? WHERE id=?', [$hash, $super['id']]);
            auth_refresh_sig('super', (int)$super['id'], null, $hash);
        }

        flash('success', 'Credenciais do Admin Geral atualizadas com sucesso!');
        redirect(url('admin/conta'));
    }

    master_view('account');
}
