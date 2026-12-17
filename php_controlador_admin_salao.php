<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
// Painel administrativo do salão

function admin_route(array $seg): void
{
    $page = $seg[0] ?? '';
    if ($page === 'entrar') { admin_login(); return; }
    if ($page === 'sair') {
        auth_logout();
        redirect(s_url('admin/entrar'));
    }
    if (!current_admin()) redirect(s_url('admin/entrar'));
    if (is_post()) csrf_check();

    match ($page) {
        ''              => admin_dashboard(),
        'agendamentos'  => admin_appointments(),
        'clientes'      => admin_clients(),
        'servicos'      => admin_services(),
        'profissionais' => admin_professionals(),
        'faturamento'   => admin_revenue(),
        'configuracoes' => admin_settings(),
        default         => not_found(),
    };
}

function admin_view(string $name, array $data = []): void
{
    $data['s'] = $GLOBALS['salon'];
    $data['admin'] = current_admin();
    view("admin/$name", $data, 'admin');
}

function admin_login(): void
{
    $s = $GLOBALS['salon'];
    if (current_admin()) redirect(s_url('admin'));
    $error = null;
    if (is_post()) {
        csrf_check();
        $email = strtolower((string)input('email'));
        $pass  = (string)input('password');
        $error = validate_login_input($email, $pass);
        if (!$error) {
            $u = one('SELECT * FROM users WHERE salon_id=? AND email=?', [$s['id'], $email]);
            if ($u && password_verify($pass, $u['password_hash'])) {
                auth_login('admin', (int)$u['id'], (int)$s['id'], (string)$u['password_hash']);
                redirect(s_url('admin'));
            }
            $error = 'E-mail ou senha inválidos.';
        }
    }
    view('admin/login', compact('s', 'error'));
}

// ------------------------------------------------------------------ Dashboard
function admin_dashboard(): void
{
    $sid = $GLOBALS['salon']['id'];
    $today = date('Y-m-d');
    $monthStart = date('Y-m-01');
    $stats = [
        'today' => (int)one("SELECT COUNT(*) c FROM appointments WHERE salon_id=? AND DATE(start_at)=? AND status<>'cancelado'", [$sid, $today])['c'],
        'month_revenue' => (float)one("SELECT COALESCE(SUM(price),0) v FROM appointments WHERE salon_id=? AND status='concluido' AND start_at>=?", [$sid, $monthStart])['v'],
        'forecast' => (float)one("SELECT COALESCE(SUM(price),0) v FROM appointments WHERE salon_id=? AND status IN ('agendado','confirmado') AND start_at>=NOW()", [$sid])['v'],
        'clients' => (int)one('SELECT COUNT(*) c FROM clients WHERE salon_id=?', [$sid])['c'],
        'new_clients' => (int)one('SELECT COUNT(*) c FROM clients WHERE salon_id=? AND created_at>=?', [$sid, $monthStart])['c'],
    ];
    $todayList = all(
        "SELECT a.*, c.name client_name, c.phone client_phone, sv.name service_name, p.name pro_name
         FROM appointments a JOIN clients c ON c.id=a.client_id JOIN services sv ON sv.id=a.service_id
         JOIN professionals p ON p.id=a.professional_id
         WHERE a.salon_id=? AND DATE(a.start_at)=? ORDER BY a.start_at", [$sid, $today]
    );
    $upcoming = all(
        "SELECT a.*, c.name client_name, sv.name service_name, p.name pro_name
         FROM appointments a JOIN clients c ON c.id=a.client_id JOIN services sv ON sv.id=a.service_id
         JOIN professionals p ON p.id=a.professional_id
         WHERE a.salon_id=? AND DATE(a.start_at)>? AND a.status IN ('agendado','confirmado')
         ORDER BY a.start_at LIMIT 8", [$sid, $today]
    );
    // Faturamento dos últimos 7 dias (concluídos)
    $chart = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i day"));
        $chart[$d] = ['label' => weekday_name((int)date('w', strtotime($d)), true), 'value' => 0];
    }
    foreach (all("SELECT DATE(start_at) d, SUM(price) v FROM appointments WHERE salon_id=? AND status='concluido'
                  AND start_at >= ? GROUP BY DATE(start_at)", [$sid, date('Y-m-d', strtotime('-6 day'))]) as $r) {
        if (isset($chart[$r['d']])) $chart[$r['d']]['value'] = (float)$r['v'];
    }
    $topServices = all(
        "SELECT sv.name, COUNT(*) qty FROM appointments a JOIN services sv ON sv.id=a.service_id
         WHERE a.salon_id=? AND a.status<>'cancelado' AND a.start_at>=? GROUP BY sv.id ORDER BY qty DESC LIMIT 5",
        [$sid, $monthStart]
    );
    admin_view('dashboard', compact('stats', 'todayList', 'upcoming', 'chart', 'topServices'));
}

// ------------------------------------------------------------------ Agendamentos
function admin_appointments(): void
{
    $s = $GLOBALS['salon'];
    $sid = $s['id'];

    if (is_post()) {
        $action = input('action');
        if ($action === 'status') {
            $status = (string)input('status');
            if (in_array($status, ['agendado', 'confirmado', 'concluido', 'cancelado', 'faltou'], true)) {
                q('UPDATE appointments SET status=?, payment_method=COALESCE(NULLIF(?,""), payment_method) WHERE id=? AND salon_id=?',
                    [$status, (string)input('payment_method'), (int)input('id'), $sid]);
                flash('success', 'Status atualizado para "' . status_label($status) . '".');
            }
        } elseif ($action === 'create') {
            $service = one('SELECT * FROM services WHERE id=? AND salon_id=?', [(int)input('service_id'), $sid]);
            $pro = one('SELECT * FROM professionals WHERE id=? AND salon_id=?', [(int)input('professional_id'), $sid]);
            $client = one('SELECT * FROM clients WHERE id=? AND salon_id=?', [(int)input('client_id'), $sid]);
            $date = (string)input('date');
            $time = (string)input('time');
            if (!$service || !$pro || !$client || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) {
                flash('error', 'Preencha cliente, serviço, profissional, data e horário.');
            } else {
                $start = "$date $time:00";
                $end = date('Y-m-d H:i:s', strtotime($start) + $service['duration_min'] * 60);
                if (has_conflict((int)$sid, (int)$pro['id'], $start, $end)) {
                    flash('error', 'Conflito: ' . $pro['name'] . ' já tem atendimento nesse horário.');
                } else {
                    $price = input('price') !== '' ? parse_money(input('price')) : $service['price'];
                    q("INSERT INTO appointments (salon_id, client_id, professional_id, service_id, start_at, end_at, price, status, notes)
                       VALUES (?,?,?,?,?,?,?, 'confirmado', ?)",
                        [$sid, $client['id'], $pro['id'], $service['id'], $start, $end, $price, (string)input('notes')]);
                    flash('success', 'Agendamento criado.');
                }
            }
        }
        back();
    }

    $view = input('view', 'lista');
    $from = (string)input('de', date('Y-m-d'));
    $to = (string)input('ate', date('Y-m-d', strtotime('+7 day')));
    $proF = (int)input('profissional', 0);
    $statusF = (string)input('status', '');

    $where = 'a.salon_id=? AND DATE(a.start_at) BETWEEN ? AND ?';
    $params = [$sid, $from, $to];
    if ($proF) { $where .= ' AND a.professional_id=?'; $params[] = $proF; }
    if ($statusF) { $where .= ' AND a.status=?'; $params[] = $statusF; }

    $rows = all(
        "SELECT a.*, c.name client_name, c.phone client_phone, sv.name service_name, p.name pro_name
         FROM appointments a JOIN clients c ON c.id=a.client_id JOIN services sv ON sv.id=a.service_id
         JOIN professionals p ON p.id=a.professional_id WHERE $where ORDER BY a.start_at", $params
    );

    // Agenda do dia (grade por profissional)
    $day = (string)input('dia', date('Y-m-d'));
    $pros = all('SELECT * FROM professionals WHERE salon_id=? AND active=1 ORDER BY name', [$sid]);
    $dayRows = all(
        "SELECT a.*, c.name client_name, sv.name service_name FROM appointments a
         JOIN clients c ON c.id=a.client_id JOIN services sv ON sv.id=a.service_id
         WHERE a.salon_id=? AND DATE(a.start_at)=? AND a.status<>'cancelado' ORDER BY a.start_at", [$sid, $day]
    );

    $clients = all('SELECT id, name, phone FROM clients WHERE salon_id=? ORDER BY name', [$sid]);
    $services = all('SELECT * FROM services WHERE salon_id=? AND active=1 ORDER BY category, name', [$sid]);
    admin_view('appointments', compact('rows', 'from', 'to', 'proF', 'statusF', 'pros', 'clients', 'services', 'view', 'day', 'dayRows'));
}

// ------------------------------------------------------------------ Clientes
function admin_clients(): void
{
    $sid = $GLOBALS['salon']['id'];
    if (is_post()) {
        $action = input('action');
        $id = (int)input('id', 0);
        if ($action === 'delete') {
            q('DELETE FROM clients WHERE id=? AND salon_id=?', [$id, $sid]);
            flash('success', 'Cliente removido.');
            redirect(s_url('admin/clientes'));
        }
        $name = (string)input('name');
        $email = strtolower((string)input('email')) ?: null;
        $birth = input('birthdate') ?: null;
        if (mb_strlen($name) < 2) {
            flash('error', 'Informe o nome do cliente.');
        } elseif ($email && one('SELECT id FROM clients WHERE salon_id=? AND email=? AND id<>?', [$sid, $email, $id])) {
            flash('error', 'Já existe cliente com este e-mail.');
        } else {
            if ($id) {
                q('UPDATE clients SET name=?, email=?, phone=?, birthdate=?, notes=? WHERE id=? AND salon_id=?',
                    [$name, $email, input('phone'), $birth, input('notes'), $id, $sid]);
                flash('success', 'Cliente atualizado.');
            } else {
                q('INSERT INTO clients (salon_id, name, email, phone, birthdate, notes) VALUES (?,?,?,?,?,?)',
                    [$sid, $name, $email, input('phone'), $birth, input('notes')]);
                flash('success', 'Cliente cadastrado.');
            }
        }
        redirect(s_url('admin/clientes'));
    }

    $search = (string)input('busca');
    $params = [$sid];
    $where = 'c.salon_id=?';
    if ($search !== '') {
        $where .= ' AND (c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)';
        array_push($params, "%$search%", "%$search%", "%$search%");
    }
    $clients = all(
        "SELECT c.*, COUNT(a.id) visits, MAX(CASE WHEN a.status='concluido' THEN a.start_at END) last_visit,
                COALESCE(SUM(CASE WHEN a.status='concluido' THEN a.price END),0) spent
         FROM clients c LEFT JOIN appointments a ON a.client_id=c.id
         WHERE $where GROUP BY c.id ORDER BY c.name", $params
    );
    $edit = ($eid = (int)input('editar', 0)) ? one('SELECT * FROM clients WHERE id=? AND salon_id=?', [$eid, $sid]) : null;
    admin_view('clients', compact('clients', 'search', 'edit'));
}

// ------------------------------------------------------------------ Serviços
function admin_services(): void
{
    $sid = $GLOBALS['salon']['id'];
    if (is_post()) {
        $id = (int)input('id', 0);
        if (input('action') === 'delete') {
            $used = one('SELECT id FROM appointments WHERE service_id=? LIMIT 1', [$id]);
            if ($used) {
                q('UPDATE services SET active=0 WHERE id=? AND salon_id=?', [$id, $sid]);
                flash('info', 'Serviço possui histórico e foi apenas desativado.');
            } else {
                q('DELETE FROM services WHERE id=? AND salon_id=?', [$id, $sid]);
                flash('success', 'Serviço excluído.');
            }
            redirect(s_url('admin/servicos'));
        }
        $data = [
            (string)input('category') ?: 'Outros', (string)input('name'), (string)input('description'),
            parse_money(input('price', '0')), max(5, (int)input('duration_min', 60)),
            input('active') ? 1 : 0,
        ];
        if ($data[1] === '') {
            flash('error', 'Informe o nome do serviço.');
        } elseif ($id) {
            q('UPDATE services SET category=?, name=?, description=?, price=?, duration_min=?, active=? WHERE id=? AND salon_id=?',
                [...$data, $id, $sid]);
            flash('success', 'Serviço atualizado.');
        } else {
            q('INSERT INTO services (category, name, description, price, duration_min, active, salon_id) VALUES (?,?,?,?,?,?,?)',
                [...$data, $sid]);
            $newId = (int)db()->lastInsertId();
            // Por padrão, todos os profissionais ativos realizam o novo serviço
            q('INSERT INTO professional_services (professional_id, service_id) SELECT id, ? FROM professionals WHERE salon_id=? AND active=1',
                [$newId, $sid]);
            flash('success', 'Serviço cadastrado. Ajuste quem realiza em Profissionais.');
        }
        redirect(s_url('admin/servicos'));
    }
    $services = all('SELECT sv.*, (SELECT COUNT(*) FROM professional_services ps WHERE ps.service_id=sv.id) pros
                     FROM services sv WHERE salon_id=? ORDER BY category, name', [$sid]);
    $categories = array_values(array_unique(array_merge(['Cabelo', 'Unhas', 'Maquiagem', 'Tratamentos'], array_column($services, 'category'))));
    $edit = ($eid = (int)input('editar', 0)) ? one('SELECT * FROM services WHERE id=? AND salon_id=?', [$eid, $sid]) : null;
    admin_view('services', compact('services', 'categories', 'edit'));
}

// ------------------------------------------------------------------ Profissionais
function admin_professionals(): void
{
    $sid = $GLOBALS['salon']['id'];
    if (is_post()) {
        $id = (int)input('id', 0);
        if (input('action') === 'delete') {
            if (one('SELECT id FROM appointments WHERE professional_id=? LIMIT 1', [$id])) {
                q('UPDATE professionals SET active=0 WHERE id=? AND salon_id=?', [$id, $sid]);
                flash('info', 'Profissional possui histórico e foi apenas desativado(a).');
            } else {
                q('DELETE FROM professionals WHERE id=? AND salon_id=?', [$id, $sid]);
                flash('success', 'Profissional removido(a).');
            }
            redirect(s_url('admin/profissionais'));
        }
        try {
            $photo = handle_upload('photo_file', "s$sid") ?: ((string)input('photo') ?: null);
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
            back();
        }
        $days = array_map('intval', (array)($_POST['work_days'] ?? []));
        $email = mb_substr(strtolower((string)input('email')), 0, LOGIN_EMAIL_MAX) ?: null;
        $newPass = (string)input('new_password');
        $data = [
            mb_substr((string)input('name'), 0, LOGIN_NAME_MAX),
            $email,
            (string)input('role_title'),
            (string)input('specialties'),
            (string)input('bio'),
            $photo,
            (string)input('phone'),
            (string)input('work_location'),
            parse_money(input('commission', '0')),
            (string)input('start_time', '09:00'), (string)input('end_time', '19:00'),
            implode(',', array_filter($days, fn($d) => $d >= 0 && $d <= 6)), input('active') ? 1 : 0,
        ];
        if ($data[0] === '') {
            flash('error', 'Informe o nome.');
            back();
        }
        if ($email && one('SELECT id FROM professionals WHERE salon_id=? AND email=? AND id<>?', [$sid, $email, $id])) {
            flash('error', 'Este e-mail já está em uso por outro profissional.');
            back();
        }
        if ($newPass !== '' && (mb_strlen($newPass) < LOGIN_PASS_MIN || mb_strlen($newPass) > LOGIN_PASS_MAX)) {
            flash('error', 'A senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.');
            back();
        }
        if ($id) {
            q('UPDATE professionals SET name=?, email=?, role_title=?, specialties=?, bio=?, photo=?, phone=?, work_location=?, commission=?, start_time=?, end_time=?, work_days=?, active=?
               WHERE id=? AND salon_id=?', [...$data, $id, $sid]);
        } else {
            q('INSERT INTO professionals (name, email, role_title, specialties, bio, photo, phone, work_location, commission, start_time, end_time, work_days, active, salon_id)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [...$data, $sid]);
            $id = (int)db()->lastInsertId();
        }
        if ($newPass !== '') {
            q('UPDATE professionals SET password_hash=? WHERE id=? AND salon_id=?', [password_hash($newPass, PASSWORD_DEFAULT), $id, $sid]);
        }
        q('DELETE FROM professional_services WHERE professional_id=?', [$id]);
        foreach ((array)($_POST['services'] ?? []) as $svId) {
            if (one('SELECT id FROM services WHERE id=? AND salon_id=?', [(int)$svId, $sid])) {
                q('INSERT INTO professional_services (professional_id, service_id) VALUES (?,?)', [$id, (int)$svId]);
            }
        }
        flash('success', 'Profissional salvo(a).');
        redirect(s_url('admin/profissionais'));
    }
    $pros = all("SELECT p.*,
                   (SELECT COUNT(*) FROM appointments a WHERE a.professional_id=p.id AND a.status='concluido' AND a.start_at>=?) month_count,
                   (SELECT COALESCE(SUM(price),0) FROM appointments a WHERE a.professional_id=p.id AND a.status='concluido' AND a.start_at>=?) month_rev
                 FROM professionals p WHERE salon_id=? ORDER BY active DESC, name", [date('Y-m-01'), date('Y-m-01'), $sid]);
    $services = all('SELECT * FROM services WHERE salon_id=? ORDER BY category, name', [$sid]);
    $edit = null;
    $editServices = [];
    $eid = input('editar', '');
    if ($eid === 'novo') {
        $edit = ['id' => 0, 'name' => '', 'email' => '', 'role_title' => '', 'specialties' => '', 'bio' => '', 'photo' => '', 'phone' => '',
                 'work_location' => $GLOBALS['salon']['address'], 'commission' => 40,
                 'start_time' => substr($GLOBALS['salon']['open_time'], 0, 5), 'end_time' => substr($GLOBALS['salon']['close_time'], 0, 5),
                 'work_days' => $GLOBALS['salon']['open_days'], 'active' => 1];
        $editServices = array_column($services, 'id');
    } elseif ((int)$eid) {
        $edit = one('SELECT * FROM professionals WHERE id=? AND salon_id=?', [(int)$eid, $sid]);
        $editServices = array_column(all('SELECT service_id FROM professional_services WHERE professional_id=?', [(int)$eid]), 'service_id');
    }
    admin_view('professionals', compact('pros', 'services', 'edit', 'editServices'));
}

// ------------------------------------------------------------------ Faturamento
function admin_revenue(): void
{
    $sid = $GLOBALS['salon']['id'];
    $from = (string)input('de', date('Y-m-01'));
    $to = (string)input('ate', date('Y-m-t'));
    $p = [$sid, "$from 00:00:00", "$to 23:59:59"];
    $base = "FROM appointments a WHERE a.salon_id=? AND a.start_at BETWEEN ? AND ?";

    $totals = one("SELECT
        COALESCE(SUM(CASE WHEN status='concluido' THEN price END),0) revenue,
        SUM(status='concluido') done,
        COALESCE(SUM(CASE WHEN status IN ('agendado','confirmado') THEN price END),0) forecast,
        SUM(status='cancelado') cancelled, SUM(status='faltou') noshow, COUNT(*) total $base", $p);
    $totals['ticket'] = $totals['done'] ? $totals['revenue'] / $totals['done'] : 0;

    $byService = all("SELECT sv.name, sv.category, COUNT(*) qty, SUM(a.price) total
        FROM appointments a JOIN services sv ON sv.id=a.service_id
        WHERE a.salon_id=? AND a.start_at BETWEEN ? AND ? AND a.status='concluido'
        GROUP BY sv.id ORDER BY total DESC", $p);
    $byPro = all("SELECT pr.name, pr.commission, COUNT(*) qty, SUM(a.price) total
        FROM appointments a JOIN professionals pr ON pr.id=a.professional_id
        WHERE a.salon_id=? AND a.start_at BETWEEN ? AND ? AND a.status='concluido'
        GROUP BY pr.id ORDER BY total DESC", $p);
    $byPayment = all("SELECT COALESCE(payment_method,'Não informado') method, COUNT(*) qty, SUM(price) total
        $base AND status='concluido' GROUP BY method ORDER BY total DESC", $p);
    $byDay = all("SELECT DATE(start_at) d, SUM(price) total $base AND status='concluido' GROUP BY DATE(start_at) ORDER BY d", $p);

    if (input('export') === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=faturamento_{$from}_{$to}.csv");
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Data', 'Cliente', 'Serviço', 'Profissional', 'Status', 'Pagamento', 'Valor'], ';');
        foreach (all("SELECT a.*, c.name cn, sv.name sn, pr.name pn FROM appointments a
                      JOIN clients c ON c.id=a.client_id JOIN services sv ON sv.id=a.service_id JOIN professionals pr ON pr.id=a.professional_id
                      WHERE a.salon_id=? AND a.start_at BETWEEN ? AND ? ORDER BY a.start_at", $p) as $r) {
            fputcsv($out, [dt_br($r['start_at']), $r['cn'], $r['sn'], $r['pn'], status_label($r['status']), $r['payment_method'],
                number_format((float)$r['price'], 2, ',', '')], ';');
        }
        exit;
    }
    admin_view('revenue', compact('from', 'to', 'totals', 'byService', 'byPro', 'byPayment', 'byDay'));
}

// ------------------------------------------------------------------ Configurações (identidade do salão)
function admin_settings(): void
{
    $s = $GLOBALS['salon'];
    $sid = $s['id'];
    if (is_post()) {
        $action = input('action');
        try {
            if ($action === 'photo_add') {
                $path = handle_upload('photo_file', "s$sid") ?: ((string)input('photo_url') ?: null);
                if ($path) {
                    q('INSERT INTO salon_photos (salon_id, path, caption) VALUES (?,?,?)', [$sid, $path, input('caption')]);
                    flash('success', 'Foto adicionada.');
                }
            } elseif ($action === 'photo_delete') {
                q('DELETE FROM salon_photos WHERE id=? AND salon_id=?', [(int)input('id'), $sid]);
                flash('success', 'Foto removida.');
            } elseif ($action === 'password') {
                $u = current_admin();
                if (!password_verify((string)input('current'), $u['password_hash'])) {
                    flash('error', 'Senha atual incorreta.');
                } elseif (strlen((string)input('new')) < 6) {
                    flash('error', 'Nova senha deve ter ao menos 6 caracteres.');
                } else {
                    $newHash = password_hash((string)input('new'), PASSWORD_DEFAULT);
                    q('UPDATE users SET password_hash=? WHERE id=?', [$newHash, $u['id']]);
                    auth_refresh_sig('admin', (int)$u['id'], (int)$sid, $newHash);
                    flash('success', 'Senha alterada.');
                }
            } else {
                $logo = handle_upload('logo_file', "s$sid") ?: ((string)input('logo') ?: null);
                $hero = handle_upload('hero_file', "s$sid") ?: ((string)input('hero_image') ?: null);
                $days = array_map('intval', (array)($_POST['open_days'] ?? []));
                q('UPDATE salons SET name=?, slogan=?, subtitle=?, about=?, phone=?, whatsapp=?, email=?, address=?, instagram=?,
                   primary_color=?, secondary_color=?, logo=?, hero_image=?, open_time=?, close_time=?, open_days=?, slot_interval=?
                   WHERE id=?', [
                    (string)input('name') ?: $s['name'], input('slogan'), input('subtitle'), input('about'), input('phone'),
                    input('whatsapp'), input('email'), input('address'), input('instagram'),
                    valid_color((string)input('primary_color'), $s['primary_color']),
                    valid_color((string)input('secondary_color'), $s['secondary_color']),
                    $logo, $hero, input('open_time', '09:00'), input('close_time', '19:00'),
                    implode(',', $days), max(10, min(120, (int)input('slot_interval', 30))), $sid,
                ]);
                flash('success', 'Configurações salvas.');
            }
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
        }
        redirect(s_url('admin/configuracoes'));
    }
    $photos = all('SELECT * FROM salon_photos WHERE salon_id=? ORDER BY sort_order, id', [$sid]);
    admin_view('settings', compact('photos'));
}
