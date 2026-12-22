<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
// Site público do salão + Portal verificado do cliente

function salon_data(): array
{
    return $GLOBALS['salon'];
}

/** Portal global do cliente (/cliente): login verificado de cliente ou escolha de salão */
function client_global_entry(): void
{
    $ident = active_identity();
    if ($ident && $ident['role'] === 'client') {
        redirect($ident['panel_url']);
    }

    $error  = null;
    $salons = all('SELECT id, slug, name, address, primary_color FROM salons WHERE active=1 ORDER BY name');

    if (is_post()) {
        csrf_check();
        $email = strtolower((string)input('email'));
        $pass  = (string)input('password');
        $error = validate_login_input($email, $pass);
        if (!$error) {
            $matches = all(
                'SELECT c.*, s.slug salon_slug FROM clients c
                 JOIN salons s ON s.id = c.salon_id
                 WHERE c.email=? AND s.active=1',
                [$email]
            );
            foreach ($matches as $c) {
                if (!empty($c['password_hash']) && password_verify($pass, $c['password_hash'])) {
                    auth_login('client', (int)$c['id'], (int)$c['salon_id'], (string)$c['password_hash'], $c['theme_preference'] ?? null);
                    flash('success', 'Bem-vindo(a), ' . explode(' ', $c['name'])[0] . '!');
                    redirect(url($c['salon_slug'] . '/minha-conta'));
                }
            }
            $error = 'E-mail ou senha de cliente inválidos.';
        }
    }
    view('site/client_global', compact('salons', 'error', 'ident'));
}

function site_home(): void
{
    $s = salon_data();
    $services = all('SELECT * FROM services WHERE salon_id=? AND active=1 ORDER BY category, price', [$s['id']]);
    $pros = all('SELECT * FROM professionals WHERE salon_id=? AND active=1 ORDER BY id', [$s['id']]);
    $photos = all('SELECT * FROM salon_photos WHERE salon_id=? ORDER BY sort_order, id', [$s['id']]);
    $categories = [];
    foreach ($services as $sv) $categories[$sv['category']][] = $sv;
    view('site/home', compact('s', 'services', 'pros', 'photos', 'categories'), 'site');
}

function site_services(): void
{
    $s = salon_data();
    $services = all('SELECT * FROM services WHERE salon_id=? AND active=1 ORDER BY category, price', [$s['id']]);
    $categories = [];
    foreach ($services as $sv) $categories[$sv['category']][] = $sv;
    view('site/services', compact('s', 'categories'), 'site');
}

function site_professional(string $id): void
{
    $s = salon_data();
    $pro = one('SELECT * FROM professionals WHERE id=? AND salon_id=? AND active=1', [(int)$id, $s['id']]);
    if (!$pro) {
        not_found('Profissional não encontrado.');
    }
    $services = all(
        'SELECT sv.* FROM services sv
         JOIN professional_services ps ON ps.service_id = sv.id
         WHERE ps.professional_id=? AND sv.salon_id=? AND sv.active=1
         ORDER BY sv.category, sv.price',
        [$pro['id'], $s['id']]
    );
    $categories = [];
    foreach ($services as $sv) $categories[$sv['category']][] = $sv;
    $title = $pro['name'] . ' · ' . $s['name'];
    view('site/professional', compact('s', 'pro', 'services', 'categories', 'title'), 'site');
}

function site_booking(): void
{
    $s = salon_data();
    $client = current_client();

    if (is_post()) {
        csrf_check();
        $data = [
            'service_id' => input('service_id'),
            'professional_id' => input('professional_id', 0),
            'date' => input('date'),
            'time' => input('time'),
            'reschedule_id' => input('reschedule_id', 0),
        ];
        if (!$client) {
            $_SESSION['pending_booking'][$s['id']] = $data;
            flash('info', 'Entre ou crie sua conta de cliente para confirmar o serviço solicitado.');
            redirect(s_url('entrar'));
        }
        [$ok, $msg] = book_appointment($s, $client, $data);
        flash($ok ? 'success' : 'error', $msg);
        redirect($ok ? s_url('minha-conta') : s_url('agendar'));
    }

    $services = all('SELECT * FROM services WHERE salon_id=? AND active=1 ORDER BY category, price', [$s['id']]);
    $categories = [];
    foreach ($services as $sv) $categories[$sv['category']][] = $sv;

    $reschedule = null;
    if ($rid = (int)input('remarcar', 0)) {
        if (!$client) redirect(s_url('entrar'));
        $reschedule = one(
            "SELECT a.*, sv.name service_name FROM appointments a JOIN services sv ON sv.id=a.service_id
             WHERE a.id=? AND a.salon_id=? AND a.client_id=? AND a.status IN ('agendado','confirmado')",
            [$rid, $s['id'], $client['id']]
        );
        if (!$reschedule) {
            flash('error', 'Solicitação de agendamento não encontrada.');
            redirect(s_url('minha-conta'));
        }
    }
    $preService = (int)input('servico', $reschedule['service_id'] ?? 0);
    $prePro     = (int)input('profissional', $reschedule['professional_id'] ?? 0);
    view('site/booking', compact('s', 'categories', 'reschedule', 'preService', 'prePro', 'client'), 'site');
}

function site_api(string $action): void
{
    $s = salon_data();
    if ($action === 'busca') {
        json_out(smart_search((string)input('q'), (int)$s['id'], 12));
    }
    $serviceId = (int)input('service', 0);
    $service = one('SELECT * FROM services WHERE id=? AND salon_id=? AND active=1', [$serviceId, $s['id']]);
    if (!$service) json_out(['error' => 'Serviço inválido'], 404);

    if ($action === 'profissionais') {
        $pros = array_map(fn($p) => [
            'id' => (int)$p['id'], 'name' => $p['name'], 'role' => $p['role_title'],
            'location' => trim(($p['work_location'] ?: '') . ($p['location_city'] ? ' · ' . $p['location_city'] : '')),
            'photo' => img_src($p['photo']), 'initials' => initials($p['name']),
        ], pros_for_service((int)$s['id'], $serviceId));
        json_out(['professionals' => $pros]);
    }

    if ($action === 'horarios') {
        $date = (string)input('date');
        $proId = (int)input('professional', 0);
        $ignore = (int)input('ignore', 0);
        $pros = pros_for_service((int)$s['id'], $serviceId);
        if ($proId) $pros = array_filter($pros, fn($p) => (int)$p['id'] === $proId);
        $slots = [];
        foreach ($pros as $p) {
            $slots = array_merge($slots, available_slots($s, $p, (int)$service['duration_min'], $date, $ignore));
        }
        $slots = array_values(array_unique($slots));
        sort($slots);
        json_out(['slots' => $slots]);
    }

    if ($action === 'dias') {
        $proId = (int)input('professional', 0);
        $pros  = pros_for_service((int)$s['id'], $serviceId);
        if ($proId) $pros = array_values(array_filter($pros, fn($p) => (int)$p['id'] === $proId));
        $openDays = [];
        foreach ($pros as $p) {
            $openDays = array_merge($openDays, $p['work_days'] !== '' ? days_list($p['work_days']) : days_list($s['open_days']));
        }
        $openDays = $openDays ? array_values(array_unique($openDays)) : days_list($s['open_days']);
        $days = [];
        for ($i = 0; $i < 30; $i++) {
            $t = strtotime("+$i day");
            $days[] = [
                'date' => date('Y-m-d', $t), 'day' => date('d', $t),
                'wd' => weekday_name((int)date('w', $t), true),
                'month' => ['jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'][(int)date('n', $t) - 1],
                'open' => in_array((int)date('w', $t), $openDays, true),
            ];
        }
        json_out(['days' => $days]);
    }
    json_out(['error' => 'Ação inválida'], 404);
}

function complete_pending_booking(array $s, array $client): void
{
    $pending = $_SESSION['pending_booking'][$s['id']] ?? null;
    if (!$pending) redirect(s_url('minha-conta'));
    unset($_SESSION['pending_booking'][$s['id']]);
    [$ok, $msg] = book_appointment($s, $client, $pending);
    flash($ok ? 'success' : 'error', $msg);
    redirect($ok ? s_url('minha-conta') : s_url('agendar'));
}

function site_login(): void
{
    $s = salon_data();
    if (current_client()) redirect(s_url('minha-conta'));
    $ident = active_identity();
    $error = null;
    if (is_post()) {
        csrf_check();
        $email = strtolower((string)input('email'));
        $pass  = (string)input('password');
        $error = login_rate_blocked('client_' . $s['id']) ?? validate_login_input($email, $pass);
        if (!$error) {
            $c = one('SELECT * FROM clients WHERE salon_id=? AND LOWER(email)=? AND password_hash IS NOT NULL', [$s['id'], $email])
              ?: one('SELECT * FROM clients WHERE LOWER(email)=? AND password_hash IS NOT NULL ORDER BY id ASC LIMIT 1', [$email]);
            if ($c && $c['password_hash'] && password_verify($pass, $c['password_hash'])) {
                login_rate_clear('client_' . $s['id']);
                auth_login('client', (int)$c['id'], (int)$c['salon_id'], (string)$c['password_hash'], $c['theme_preference'] ?? null);
                $localClient = current_client() ?: $c;
                flash('success', 'Olá, ' . explode(' ', $c['name'])[0] . '! Sua conta vale em todos os salões.');
                complete_pending_booking($s, $localClient);
            }
            login_rate_fail('client_' . $s['id']);
            $error = 'E-mail ou senha de cliente inválidos.';
        }
    }
    view('site/login', compact('s', 'error', 'ident'), 'site');
}

function site_register(): void
{
    $s = salon_data();
    if (current_client()) redirect(s_url('minha-conta'));
    $ident  = active_identity();
    $errors = [];
    if (is_post()) {
        csrf_check();
        $name  = (string)input('name');
        $email = strtolower((string)input('email'));
        $phone = (string)input('phone');
        $pass  = (string)input('password');
        if (mb_strlen($name) < 3 || mb_strlen($name) > LOGIN_NAME_MAX) $errors[] = 'Informe seu nome (3 a ' . LOGIN_NAME_MAX . ' caracteres).';
        if (mb_strlen($email) > LOGIN_EMAIL_MAX || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'E-mail inválido (máx. ' . LOGIN_EMAIL_MAX . ' caracteres).';
        if (strlen(preg_replace('/\D/', '', $phone)) < 10 || mb_strlen($phone) > LOGIN_PHONE_MAX) $errors[] = 'Telefone inválido (com DDD).';
        if (mb_strlen($pass) < LOGIN_PASS_MIN || mb_strlen($pass) > LOGIN_PASS_MAX) $errors[] = 'A senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.';
        if ($pass !== input('password_confirm')) $errors[] = 'As senhas não conferem.';

        if (!$errors) {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $globalExisting = one('SELECT * FROM clients WHERE LOWER(email)=? AND password_hash IS NOT NULL LIMIT 1', [$email]);
            $existing = one('SELECT * FROM clients WHERE salon_id=? AND LOWER(email)=?', [$s['id'], $email]);
            if ($globalExisting) {
                $errors[] = 'Já existe uma conta com este e-mail (ela já funciona em todos os salões). Clique em Entrar.';
            } elseif ($existing) {
                q('UPDATE clients SET name=?, phone=?, password_hash=? WHERE id=?', [$name, $phone, $hash, $existing['id']]);
                $id = (int)$existing['id'];
            } else {
                q('INSERT INTO clients (salon_id, name, email, phone, password_hash) VALUES (?,?,?,?,?)', [$s['id'], $name, $email, $phone, $hash]);
                $id = (int)db()->lastInsertId();
            }
            if (!$errors) {
                auth_login('client', $id, (int)$s['id'], $hash);
                flash('success', 'Conta de cliente criada com sucesso!');
                complete_pending_booking($s, one('SELECT * FROM clients WHERE id=?', [$id]));
            }
        }
    }
    view('site/register', compact('s', 'errors', 'ident'), 'site');
}

function site_logout(): void
{
    auth_logout();
    flash('info', 'Você saiu da sua conta.');
    redirect(s_url());
}

function site_account(string $action): void
{
    $s = salon_data();
    $client = current_client();
    if (!$client) {
        $ident = active_identity();
        if ($ident) {
            flash('info', "Você está conectado(a) como {$ident['role_label']} ({$ident['name']}). Entre com sua conta de cliente para acessar seus agendamentos.");
        } else {
            flash('info', 'Faça login como cliente para acessar seu perfil e serviços solicitados.');
        }
        redirect(s_url('entrar'));
    }

    $baseClient = authenticated_client_base() ?: $client;
    $clientIds  = client_account_ids($baseClient);
    $inPh       = implode(',', array_fill(0, count($clientIds), '?'));

    if ($action === 'cancelar' && is_post()) {
        csrf_check();
        $a = one(
            "SELECT * FROM appointments WHERE id=? AND client_id IN ($inPh) AND status IN ('agendado','confirmado')",
            array_merge([(int)input('id')], $clientIds)
        );
        if ($a && strtotime($a['start_at']) > time()) {
            q("UPDATE appointments SET status='cancelado' WHERE id=?", [$a['id']]);
            flash('success', 'Serviço solicitado cancelado.');
        } else {
            flash('error', 'Não foi possível cancelar esta solicitação.');
        }
        redirect(s_url('minha-conta?aba=servicos'));
    }

    if ($action === 'perfil' && is_post()) {
        csrf_check();
        $name  = mb_substr((string)input('name'), 0, LOGIN_NAME_MAX);
        $email = mb_substr(strtolower((string)input('email')), 0, LOGIN_EMAIL_MAX);
        $phone = mb_substr((string)input('phone'), 0, LOGIN_PHONE_MAX);
        $birth = (string)input('birthdate') ?: null;
        $notes = mb_substr((string)input('notes'), 0, 500);

        if (mb_strlen($name) < 3) {
            flash('error', 'Informe seu nome completo (mínimo 3 caracteres).');
            redirect(s_url('minha-conta?aba=perfil'));
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Informe um e-mail válido.');
            redirect(s_url('minha-conta?aba=perfil'));
        }
        $conflict = one("SELECT id FROM clients WHERE LOWER(email)=? AND id NOT IN ($inPh) LIMIT 1", array_merge([$email], $clientIds));
        if ($conflict) {
            flash('error', 'Este e-mail já está vinculado a outro cadastro.');
            redirect(s_url('minha-conta?aba=perfil'));
        }

        try {
            $photo = handle_upload('photo_file', "s{$s['id']}") ?: $client['photo'];
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
            redirect(s_url('minha-conta?aba=perfil'));
        }

        q(
            "UPDATE clients SET name=?, email=?, phone=?, birthdate=?, photo=?, notes=? WHERE id IN ($inPh)",
            array_merge([$name, $email, $phone, $birth, $photo, $notes], $clientIds)
        );

        $np = (string)input('new_password');
        if ($np !== '') {
            $cur = (string)input('current_password');
            if (!password_verify($cur, (string)$baseClient['password_hash'])) {
                flash('error', 'Para alterar a senha, informe sua senha atual corretamente.');
                redirect(s_url('minha-conta?aba=perfil'));
            }
            if (mb_strlen($np) < LOGIN_PASS_MIN || mb_strlen($np) > LOGIN_PASS_MAX) {
                flash('error', 'A nova senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.');
                redirect(s_url('minha-conta?aba=perfil'));
            }
            $newHash = password_hash($np, PASSWORD_DEFAULT);
            q("UPDATE clients SET password_hash=? WHERE id IN ($inPh)", array_merge([$newHash], $clientIds));
            auth_refresh_sig('client', (int)$baseClient['id'], (int)$baseClient['salon_id'], $newHash);
        }

        flash('success', 'Informações do seu perfil atualizadas em todos os salões!');
        redirect(s_url('minha-conta?aba=perfil'));
    }

    if ($action === 'tema' && is_post()) {
        csrf_check();
        $themeKey = (string)input('theme', 'padrao');
        $themes   = site_themes();
        if (!isset($themes[$themeKey])) $themeKey = 'padrao';
        $dbVal = $themeKey === 'padrao' ? null : $themeKey;
        q("UPDATE clients SET theme_preference=? WHERE id IN ($inPh)", array_merge([$dbVal], $clientIds));
        $_SESSION['theme'] = $themeKey;
        flash('success', 'Visual do site atualizado para "' . $themes[$themeKey]['label'] . '"!');
        redirect(s_url('minha-conta?aba=configuracoes'));
    }

    $rows = all(
        "SELECT a.*, sl.name salon_name, sl.slug salon_slug, sl.address salon_address,
                sv.name service_name, sv.category service_category, sv.duration_min,
                p.name pro_name, p.role_title pro_role, p.photo pro_photo, p.work_location pro_location, p.location_city pro_city
         FROM appointments a
         JOIN salons sl ON sl.id=a.salon_id
         JOIN services sv ON sv.id=a.service_id
         JOIN professionals p ON p.id=a.professional_id
         WHERE a.client_id IN ($inPh) ORDER BY a.start_at DESC",
        $clientIds
    );
    $upcoming = array_reverse(array_values(array_filter($rows, fn($a) =>
        in_array($a['status'], ['agendado', 'confirmado'], true) && strtotime($a['end_at']) >= time())));
    $history = array_values(array_filter($rows, fn($a) => !in_array($a, $upcoming, true)));
    $activeTab = (string)input('aba', 'servicos');
    $themes = site_themes();
    $currentTheme = active_theme_key();
    $allSalons = all('SELECT id, slug, name, address, primary_color FROM salons WHERE active=1 ORDER BY id');

    // Recarrega dados frescos do cliente
    $client = one('SELECT * FROM clients WHERE id=?', [$client['id']]) ?: $client;
    view('site/account', compact('s', 'client', 'upcoming', 'history', 'rows', 'activeTab', 'themes', 'currentTheme', 'allSalons'), 'site');
}
