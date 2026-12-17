<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
// BeautyPro - Espaço Interno Master (/admin) com controle total da plataforma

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
            flash('info', "Acesso restrito ao Administrador Geral. Sessão atual ({$ident['role_label']}) não possui permissão.");
        }
        redirect(url('admin/entrar'));
    }

    if (is_post()) csrf_check();

    match ($page) {
        ''              => master_dashboard(),
        'profissionais' => master_professionals(),
        'servicos'      => master_services(),
        'clientes'      => master_clients(),
        'agendamentos'  => master_appointments(),
        'saloes'        => master_salons(),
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
            $u = one("SELECT * FROM users WHERE role='superadmin' AND email=?", [$email]);
            if ($u && password_verify($pass, $u['password_hash'])) {
                login_rate_clear('master_admin');
                auth_login('super', (int)$u['id'], null, (string)$u['password_hash']);
                flash('success', 'Acesso ao Controle Geral liberado.');
                redirect(url('admin'));
            }
            login_rate_fail('master_admin');
            $error = 'Credenciais de administrador geral inválidas.';
        }
    }
    view('master/login', compact('error', 'ident'));
}

// ------------------------------------------------------------------ Visão Geral & Analytics Minucioso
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
        'appts_cancel'   => (int)one("SELECT COUNT(*) c FROM appointments WHERE status IN ('cancelado','faltou')")['c'],
        'revenue_done'   => (float)one("SELECT COALESCE(SUM(price),0) v FROM appointments WHERE status='concluido'")['v'],
        'revenue_future' => (float)one("SELECT COALESCE(SUM(price),0) v FROM appointments WHERE status IN ('agendado','confirmado')")['v'],
    ];

    // Ranking de profissionais: clientes únicos, serviços vinculados, agendamentos e faturamento
    $topPros = all(
        "SELECT p.id, p.name, p.role_title, p.active, s.name salon_name, s.slug salon_slug,
                COUNT(DISTINCT CASE WHEN a.status<>'cancelado' THEN a.client_id END) unique_clients,
                COUNT(DISTINCT ps.service_id) services_count,
                COUNT(a.id) total_appts,
                SUM(a.status='concluido') done_appts,
                SUM(a.status IN ('cancelado','faltou')) lost_appts,
                COALESCE(SUM(CASE WHEN a.status='concluido' THEN a.price END),0) revenue
         FROM professionals p
         JOIN salons s ON s.id = p.salon_id
         LEFT JOIN professional_services ps ON ps.professional_id = p.id
         LEFT JOIN appointments a ON a.professional_id = p.id
         GROUP BY p.id
         ORDER BY unique_clients DESC, revenue DESC, total_appts DESC
         LIMIT 10"
    );

    // Ranking de serviços mais procurados
    $topServices = all(
        "SELECT sv.id, sv.name, sv.category, sv.price, s.name salon_name,
                COUNT(a.id) total_appts,
                COUNT(DISTINCT a.client_id) unique_clients,
                COALESCE(SUM(CASE WHEN a.status='concluido' THEN a.price END),0) revenue
         FROM services sv
         JOIN salons s ON s.id = sv.salon_id
         LEFT JOIN appointments a ON a.service_id = sv.id AND a.status<>'cancelado'
         GROUP BY sv.id
         ORDER BY total_appts DESC, revenue DESC
         LIMIT 10"
    );

    // Clientes mais ativos
    $topClients = all(
        "SELECT c.id, c.name, c.email, c.phone, s.name salon_name,
                COUNT(a.id) total_appts,
                COALESCE(SUM(CASE WHEN a.status='concluido' THEN a.price END),0) spent
         FROM clients c
         JOIN salons s ON s.id = c.salon_id
         LEFT JOIN appointments a ON a.client_id = c.id AND a.status<>'cancelado'
         GROUP BY c.id
         ORDER BY total_appts DESC, spent DESC
         LIMIT 8"
    );

    // Linha do tempo recente de agendamentos no sistema
    $recentActivity = all(
        "SELECT a.*, c.name client_name, p.name pro_name, sv.name service_name, s.name salon_name
         FROM appointments a
         JOIN clients c ON c.id = a.client_id
         JOIN professionals p ON p.id = a.professional_id
         JOIN services sv ON sv.id = a.service_id
         JOIN salons s ON s.id = a.salon_id
         ORDER BY a.created_at DESC, a.id DESC
         LIMIT 12"
    );

    master_view('dashboard', compact('kpi', 'topPros', 'topServices', 'topClients', 'recentActivity'));
}

// ------------------------------------------------------------------ Profissionais (Controle Total)
function master_professionals(): void
{
    if (is_post()) {
        $action = (string)input('action');
        $id     = (int)input('id');

        if ($action === 'toggle') {
            q('UPDATE professionals SET active = IF(active=1, 0, 1) WHERE id=?', [$id]);
            flash('success', 'Status do profissional atualizado.');
        } elseif ($action === 'reset_password') {
            $newPass = (string)input('new_password');
            if (mb_strlen($newPass) < LOGIN_PASS_MIN || mb_strlen($newPass) > LOGIN_PASS_MAX) {
                flash('error', 'A senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.');
            } else {
                q('UPDATE professionals SET password_hash=? WHERE id=?', [password_hash($newPass, PASSWORD_DEFAULT), $id]);
                flash('success', 'Senha do profissional redefinida.');
            }
        } elseif ($action === 'delete') {
            q('DELETE FROM professionals WHERE id=?', [$id]);
            flash('success', 'Perfil do profissional excluído permanentemente (junto com vínculos e agendamentos associados).');
        }
        redirect(url('admin/profissionais'));
    }

    $salonF = (int)input('salao', 0);
    $search = (string)input('busca');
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
    master_view('professionals', compact('pros', 'salons', 'salonF', 'search'));
}

// ------------------------------------------------------------------ Serviços (Controle Total)
function master_services(): void
{
    if (is_post()) {
        $action = (string)input('action');
        $id     = (int)input('id');

        if ($action === 'toggle') {
            q('UPDATE services SET active = IF(active=1, 0, 1) WHERE id=?', [$id]);
            flash('success', 'Status do serviço atualizado.');
        } elseif ($action === 'update') {
            $name  = mb_substr((string)input('name'), 0, 120);
            $price = max(0, parse_money(input('price', '0')));
            $dur   = max(5, min(480, (int)input('duration_min', 60)));
            if ($name !== '') {
                q('UPDATE services SET name=?, price=?, duration_min=? WHERE id=?', [$name, $price, $dur, $id]);
                flash('success', 'Serviço atualizado.');
            }
        } elseif ($action === 'delete') {
            q('DELETE FROM services WHERE id=?', [$id]);
            flash('success', 'Serviço excluído permanentemente do sistema.');
        }
        redirect(url('admin/servicos'));
    }

    $salonF = (int)input('salao', 0);
    $search = (string)input('busca');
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
    master_view('services', compact('services', 'salons', 'salonF', 'search'));
}

// ------------------------------------------------------------------ Clientes (Controle Total)
function master_clients(): void
{
    if (is_post()) {
        $action = (string)input('action');
        $id     = (int)input('id');
        if ($action === 'delete') {
            q('DELETE FROM clients WHERE id=?', [$id]);
            flash('success', 'Perfil de cliente excluído permanentemente.');
        }
        redirect(url('admin/clientes'));
    }

    $salonF = (int)input('salao', 0);
    $search = (string)input('busca');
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
    master_view('clients', compact('clients', 'salons', 'salonF', 'search'));
}

// ------------------------------------------------------------------ Agendamentos (Controle Total)
function master_appointments(): void
{
    if (is_post()) {
        $action = (string)input('action');
        $id     = (int)input('id');
        if ($action === 'status') {
            $st = (string)input('status');
            if (in_array($st, ['agendado', 'confirmado', 'concluido', 'cancelado', 'faltou'], true)) {
                q('UPDATE appointments SET status=? WHERE id=?', [$st, $id]);
                flash('success', 'Status do agendamento atualizado.');
            }
        } elseif ($action === 'delete') {
            q('DELETE FROM appointments WHERE id=?', [$id]);
            flash('success', 'Agendamento excluído permanentemente.');
        }
        redirect(url('admin/agendamentos'));
    }

    $salonF  = (int)input('salao', 0);
    $statusF = (string)input('status', '');
    $where   = '1=1';
    $params  = [];
    if ($salonF) { $where .= ' AND a.salon_id=?'; $params[] = $salonF; }
    if ($statusF !== '') { $where .= ' AND a.status=?'; $params[] = $statusF; }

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
    $salons = all('SELECT id, name FROM salons ORDER BY name');
    master_view('appointments', compact('rows', 'salons', 'salonF', 'statusF'));
}

// ------------------------------------------------------------------ Salões / Unidades (Controle Total)
function master_salons(): void
{
    if (is_post()) {
        $action = (string)input('action');
        $id     = (int)input('id');
        if ($action === 'toggle') {
            q('UPDATE salons SET active = IF(active=1, 0, 1) WHERE id=?', [$id]);
            flash('success', 'Status do salão atualizado.');
        } elseif ($action === 'delete') {
            q('DELETE FROM salons WHERE id=?', [$id]);
            flash('success', 'Salão e todos os seus dados excluídos permanentemente.');
        } elseif ($action === 'impersonate') {
            $s = one('SELECT * FROM salons WHERE id=?', [$id]);
            $u = one("SELECT * FROM users WHERE salon_id=? AND role='admin' ORDER BY id LIMIT 1", [$id]);
            if ($s && $u) {
                auth_login('admin', (int)$u['id'], (int)$s['id'], (string)$u['password_hash']);
                redirect(url($s['slug'] . '/admin'));
            }
            flash('error', 'Administrador deste salão não encontrado.');
        }
        redirect(url('admin/saloes'));
    }

    $salons = all(
        "SELECT s.*,
            (SELECT email FROM users u WHERE u.salon_id=s.id AND u.role='admin' ORDER BY u.id LIMIT 1) admin_email,
            (SELECT COUNT(*) FROM professionals p WHERE p.salon_id=s.id) pros_count,
            (SELECT COUNT(*) FROM services sv WHERE sv.salon_id=s.id) services_count,
            (SELECT COUNT(*) FROM clients c WHERE c.salon_id=s.id) clients_count,
            (SELECT COUNT(*) FROM appointments a WHERE a.salon_id=s.id) appts_count,
            (SELECT COALESCE(SUM(price),0) FROM appointments a WHERE a.salon_id=s.id AND a.status='concluido') revenue
         FROM salons s ORDER BY s.id DESC"
    );
    master_view('salons', compact('salons'));
}
