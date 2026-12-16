<?php
// BeautyPro - Área do Profissional (login, serviços, local do salão, o que faz e horários disponíveis)

/** Entrada global (/profissional): encontra o salão do profissional ou permite criar/escolher salão */
function pro_global_entry(): void
{
    $ident = active_identity();
    if ($ident && $ident['role'] === 'pro') {
        redirect($ident['panel_url']);
    }

    $error = null;
    $salons = all('SELECT id, slug, name, address, primary_color FROM salons WHERE active=1 ORDER BY name');

    if (is_post()) {
        csrf_check();
        $mode = (string)input('mode', 'login');

        if ($mode === 'login') {
            $email = strtolower((string)input('email'));
            $pass  = (string)input('password');
            $error = validate_login_input($email, $pass);
            if (!$error) {
                $matches = all(
                    'SELECT p.*, s.slug salon_slug FROM professionals p
                     JOIN salons s ON s.id = p.salon_id
                     WHERE p.email=? AND s.active=1',
                    [$email]
                );
                foreach ($matches as $p) {
                    if ($p['password_hash'] && password_verify($pass, $p['password_hash'])) {
                        auth_login('pro', (int)$p['id'], (int)$p['salon_id'], (string)$p['password_hash'], $p['theme_preference'] ?? null);
                        flash('success', 'Bem-vinda(o), ' . explode(' ', $p['name'])[0] . '!');
                        redirect(url($p['salon_slug'] . '/profissional'));
                    }
                }
                $error = 'E-mail ou senha de profissional inválidos.';
            }
        } elseif ($mode === 'new_studio') {
            // Cria espaço próprio + conta profissional de uma vez
            $name      = (string)input('name');
            $salonName = (string)input('salon_name') ?: ('Espaço ' . $name);
            $slug      = slugify($salonName);
            $email     = strtolower((string)input('email'));
            $pass      = (string)input('password');
            $phone     = (string)input('phone');
            $role      = (string)input('role_title');
            $location  = (string)input('work_location');
            $city      = (string)input('location_city');

            if (mb_strlen($name) < 3 || mb_strlen($name) > LOGIN_NAME_MAX) {
                $error = 'Informe seu nome (3 a ' . LOGIN_NAME_MAX . ' caracteres).';
            } elseif (mb_strlen($email) > LOGIN_EMAIL_MAX || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'E-mail inválido (máx. ' . LOGIN_EMAIL_MAX . ' caracteres).';
            } elseif (mb_strlen($pass) < LOGIN_PASS_MIN || mb_strlen($pass) > LOGIN_PASS_MAX) {
                $error = 'A senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.';
            } elseif ($slug === '' || in_array($slug, ['plataforma', 'profissional', 'assets', 'uploads'], true)) {
                $error = 'Nome do salão/espaço inválido.';
            } else {
                if (one('SELECT id FROM salons WHERE slug=?', [$slug])) {
                    $slug .= '-' . random_int(10, 99);
                }
                $fullAddr = trim($location . ($city ? ' - ' . $city : ''), ' -');
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                db()->beginTransaction();
                try {
                    q(
                        'INSERT INTO salons (slug, name, slogan, subtitle, phone, whatsapp, email, address, hero_image)
                         VALUES (?,?,?,?,?,?,?,?,?)',
                        [
                            $slug, $salonName, 'Sua beleza, nosso cuidado.',
                            'Atendimento especializado com agendamento online.',
                            $phone, preg_replace('/\D/', '', $phone), $email, $fullAddr,
                            'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=1800&q=80',
                        ]
                    );
                    $sid = (int)db()->lastInsertId();
                    q("INSERT INTO users (salon_id, name, email, password_hash, role) VALUES (?,?,?,?, 'admin')",
                        [$sid, $name, $email, $hash]);
                    q(
                        'INSERT INTO professionals (salon_id, name, email, password_hash, role_title, phone, work_location, location_city, commission)
                         VALUES (?,?,?,?,?,?,?,?, 100)',
                        [$sid, $name, $email, $hash, $role ?: 'Especialista em Beleza', $phone, $location, $city]
                    );
                    $pid = (int)db()->lastInsertId();
                    db()->commit();

                    auth_login('pro', $pid, $sid, $hash);
                    flash('success', 'Seu espaço e perfil profissional foram criados! Cadastre seus serviços abaixo.');
                    redirect(url("$slug/profissional/servicos"));
                } catch (Throwable $ex) {
                    db()->rollBack();
                    $error = 'Não foi possível criar o espaço: ' . $ex->getMessage();
                }
            }
        }
    }

    view('pro/global_entry', compact('salons', 'error', 'ident'));
}

/** Rotas dentro de um salão: /{slug}/profissional/... */
function pro_route(array $seg): void
{
    $page = $seg[0] ?? '';
    if ($page === 'entrar')   { pro_login(); return; }
    if ($page === 'cadastro') { pro_register(); return; }
    if ($page === 'sair') {
        auth_logout();
        flash('info', 'Você saiu da Área do Profissional.');
        redirect(s_url('profissional/entrar'));
    }

    if (!current_pro()) {
        $ident = active_identity();
        if ($ident) {
            flash('info', "Acesso bloqueado: você está conectado(a) como {$ident['role_label']} ({$ident['name']}). Faça login com uma conta de profissional para continuar.");
        }
        redirect(s_url('profissional/entrar'));
    }
    if (is_post()) csrf_check();

    match ($page) {
        ''              => pro_dashboard(),
        'servicos'      => pro_services(),
        'horarios'      => pro_schedule(),
        'perfil'        => pro_profile(),
        'configuracoes' => pro_settings(),
        default         => not_found(),
    };
}

function pro_view(string $name, array $data = []): void
{
    $data['s']   = $GLOBALS['salon'];
    $data['pro'] = one('SELECT * FROM professionals WHERE id=? AND salon_id=?', [current_pro()['id'], $GLOBALS['salon']['id']]);
    view("pro/$name", $data, 'pro');
}

// ------------------------------------------------------------------ Login & Cadastro (com limites de caracteres)
function pro_login(): void
{
    $s = $GLOBALS['salon'];
    if (current_pro()) redirect(s_url('profissional'));
    $ident = active_identity();
    $error = null;
    if (is_post()) {
        csrf_check();
        $email = strtolower((string)input('email'));
        $pass  = (string)input('password');
        $error = validate_login_input($email, $pass);
        if (!$error) {
            $p = one('SELECT * FROM professionals WHERE salon_id=? AND email=?', [$s['id'], $email]);
            if ($p && $p['password_hash'] && password_verify($pass, $p['password_hash'])) {
                auth_login('pro', (int)$p['id'], (int)$s['id'], (string)$p['password_hash'], $p['theme_preference'] ?? null);
                flash('success', 'Olá, ' . explode(' ', $p['name'])[0] . '!');
                redirect(s_url('profissional'));
            }
            $error = 'E-mail ou senha de profissional inválidos.';
        }
    }
    view('pro/login', compact('s', 'error', 'ident'));
}

function pro_register(): void
{
    $s = $GLOBALS['salon'];
    if (current_pro()) redirect(s_url('profissional'));
    $errors = [];

    if (is_post()) {
        csrf_check();
        $name     = (string)input('name');
        $email    = strtolower((string)input('email'));
        $phone    = (string)input('phone');
        $role     = (string)input('role_title');
        $spec     = (string)input('specialties');
        $location = (string)input('work_location') ?: (string)$s['address'];
        $city     = (string)input('location_city');
        $pass     = (string)input('password');

        if (mb_strlen($name) < 3 || mb_strlen($name) > LOGIN_NAME_MAX) {
            $errors[] = 'Informe seu nome (3 a ' . LOGIN_NAME_MAX . ' caracteres).';
        }
        if (mb_strlen($email) > LOGIN_EMAIL_MAX || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Informe um e-mail válido (máx. ' . LOGIN_EMAIL_MAX . ' caracteres).';
        }
        if (mb_strlen($phone) > LOGIN_PHONE_MAX) {
            $errors[] = 'Telefone inválido (máx. ' . LOGIN_PHONE_MAX . ' caracteres).';
        }
        if (mb_strlen($pass) < LOGIN_PASS_MIN || mb_strlen($pass) > LOGIN_PASS_MAX) {
            $errors[] = 'A senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.';
        }
        if ($pass !== (string)input('password_confirm')) {
            $errors[] = 'As senhas não conferem.';
        }
        if (!$errors && one('SELECT id FROM professionals WHERE salon_id=? AND email=?', [$s['id'], $email])) {
            $errors[] = 'Já existe um profissional com este e-mail neste salão.';
        }

        if (!$errors) {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            q(
                'INSERT INTO professionals (salon_id, name, email, password_hash, role_title, specialties, phone, work_location, location_city, start_time, end_time, work_days, commission, active)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?, 50, 1)',
                [
                    $s['id'], $name, $email, $hash,
                    mb_substr($role ?: 'Especialista', 0, 120),
                    mb_substr($spec, 0, 255),
                    $phone,
                    mb_substr($location, 0, 255),
                    mb_substr($city, 0, 120),
                    $s['open_time'], $s['close_time'], $s['open_days'],
                ]
            );
            $pid = (int)db()->lastInsertId();
            auth_login('pro', $pid, (int)$s['id'], $hash);
            flash('success', 'Conta profissional criada! Agora adicione seus serviços e ajuste seus horários.');
            redirect(s_url('profissional/servicos'));
        }
    }
    view('pro/register', compact('s', 'errors'));
}

// ------------------------------------------------------------------ Minha Agenda & Visão Geral
function pro_dashboard(): void
{
    $sid = $GLOBALS['salon']['id'];
    $pro = current_pro();
    $pid = (int)$pro['id'];

    if (is_post() && input('action') === 'status') {
        $status = (string)input('status');
        if (in_array($status, ['agendado', 'confirmado', 'concluido', 'cancelado', 'faltou'], true)) {
            q(
                'UPDATE appointments SET status=?, payment_method=COALESCE(NULLIF(?,""), payment_method)
                 WHERE id=? AND salon_id=? AND professional_id=?',
                [$status, (string)input('payment_method'), (int)input('id'), $sid, $pid]
            );
            flash('success', 'Atendimento atualizado para "' . status_label($status) . '".');
        }
        redirect(s_url('profissional'));
    }

    $today = date('Y-m-d');
    $monthStart = date('Y-m-01');
    $monthRev = (float)one(
        "SELECT COALESCE(SUM(price),0) v FROM appointments WHERE salon_id=? AND professional_id=? AND status='concluido' AND start_at>=?",
        [$sid, $pid, $monthStart]
    )['v'];
    $commPct = (float)$pro['commission'] ?: 100;

    $stats = [
        'today'      => (int)one("SELECT COUNT(*) c FROM appointments WHERE salon_id=? AND professional_id=? AND DATE(start_at)=? AND status<>'cancelado'", [$sid, $pid, $today])['c'],
        'month_rev'  => $monthRev,
        'month_earn' => $monthRev * ($commPct / 100),
        'comm_pct'   => $commPct,
        'services'   => (int)one('SELECT COUNT(*) c FROM professional_services ps JOIN services sv ON sv.id=ps.service_id WHERE ps.professional_id=? AND sv.active=1', [$pid])['c'],
    ];

    $todayList = all(
        'SELECT a.*, c.name client_name, c.phone client_phone, sv.name service_name
         FROM appointments a JOIN clients c ON c.id=a.client_id JOIN services sv ON sv.id=a.service_id
         WHERE a.salon_id=? AND a.professional_id=? AND DATE(a.start_at)=? ORDER BY a.start_at',
        [$sid, $pid, $today]
    );
    $upcoming = all(
        "SELECT a.*, c.name client_name, c.phone client_phone, sv.name service_name
         FROM appointments a JOIN clients c ON c.id=a.client_id JOIN services sv ON sv.id=a.service_id
         WHERE a.salon_id=? AND a.professional_id=? AND DATE(a.start_at)>? AND a.status IN ('agendado','confirmado')
         ORDER BY a.start_at LIMIT 15",
        [$sid, $pid, $today]
    );

    pro_view('dashboard', compact('stats', 'todayList', 'upcoming'));
}

// ------------------------------------------------------------------ Meus Serviços
function pro_services(): void
{
    $sid = $GLOBALS['salon']['id'];
    $pro = current_pro();
    $pid = (int)$pro['id'];

    if (is_post()) {
        $action = (string)input('action');

        if ($action === 'save_service') {
            $id    = (int)input('id', 0);
            $name  = mb_substr((string)input('name'), 0, 120);
            $cat   = mb_substr((string)input('category') ?: 'Outros', 0, 60);
            $desc  = mb_substr((string)input('description'), 0, 255);
            $price = max(0, parse_money(input('price', '0')));
            $dur   = max(5, min(480, (int)input('duration_min', 60)));
            $act   = input('active') ? 1 : 0;

            if ($name === '') {
                flash('error', 'Informe o nome do serviço.');
            } elseif ($id) {
                $own = one('SELECT * FROM services WHERE id=? AND salon_id=?', [$id, $sid]);
                if ($own && ((int)$own['created_by_pro_id'] === $pid || one('SELECT 1 FROM professional_services WHERE professional_id=? AND service_id=?', [$pid, $id]))) {
                    q('UPDATE services SET category=?, name=?, description=?, price=?, duration_min=?, active=? WHERE id=? AND salon_id=?',
                        [$cat, $name, $desc, $price, $dur, $act, $id, $sid]);
                    flash('success', 'Serviço atualizado!');
                }
            } else {
                q(
                    'INSERT INTO services (salon_id, created_by_pro_id, category, name, description, price, duration_min, active)
                     VALUES (?,?,?,?,?,?,?,?)',
                    [$sid, $pid, $cat, $name, $desc, $price, $dur, $act]
                );
                $newId = (int)db()->lastInsertId();
                q('INSERT INTO professional_services (professional_id, service_id) VALUES (?,?)', [$pid, $newId]);
                flash('success', 'Serviço adicionado ao seu catálogo e liberado para agendamento!');
            }
        } elseif ($action === 'toggle_bind') {
            q('DELETE FROM professional_services WHERE professional_id=?', [$pid]);
            foreach ((array)($_POST['services'] ?? []) as $svId) {
                if (one('SELECT id FROM services WHERE id=? AND salon_id=?', [(int)$svId, $sid])) {
                    q('INSERT INTO professional_services (professional_id, service_id) VALUES (?,?)', [$pid, (int)$svId]);
                }
            }
            flash('success', 'Lista de serviços que você realiza atualizada!');
        } elseif ($action === 'delete_service') {
            $id = (int)input('id', 0);
            $own = one('SELECT * FROM services WHERE id=? AND salon_id=? AND created_by_pro_id=?', [$id, $sid, $pid]);
            if ($own) {
                if (one('SELECT id FROM appointments WHERE service_id=? LIMIT 1', [$id])) {
                    q('UPDATE services SET active=0 WHERE id=?', [$id]);
                    q('DELETE FROM professional_services WHERE professional_id=? AND service_id=?', [$pid, $id]);
                    flash('info', 'Serviço já possui histórico e foi desativado.');
                } else {
                    q('DELETE FROM services WHERE id=?', [$id]);
                    flash('success', 'Serviço excluído.');
                }
            }
        }
        redirect(s_url('profissional/servicos'));
    }

    $allServices = all('SELECT * FROM services WHERE salon_id=? ORDER BY category, name', [$sid]);
    $myIds = array_map('intval', array_column(all('SELECT service_id FROM professional_services WHERE professional_id=?', [$pid]), 'service_id'));
    $categories = array_values(array_unique(array_merge(
        ['Cabelo', 'Unhas', 'Maquiagem', 'Tratamentos', 'Sobrancelhas', 'Estética'],
        array_column($allServices, 'category')
    )));
    $edit = ($eid = (int)input('editar', 0)) ? one('SELECT * FROM services WHERE id=? AND salon_id=?', [$eid, $sid]) : null;

    pro_view('services', compact('allServices', 'myIds', 'categories', 'edit'));
}

// ------------------------------------------------------------------ Horários Disponíveis
function pro_schedule(): void
{
    $s   = $GLOBALS['salon'];
    $pro = current_pro();
    $pid = (int)$pro['id'];

    if (is_post()) {
        $days  = array_values(array_filter(array_map('intval', (array)($_POST['work_days'] ?? [])), fn($d) => $d >= 0 && $d <= 6));
        $start = (string)input('start_time', '09:00');
        $end   = (string)input('end_time', '19:00');
        $bStart = (string)input('break_start') ?: null;
        $bEnd   = (string)input('break_end') ?: null;
        $active = input('active') ? 1 : 0;

        if ($start >= $end) {
            flash('error', 'O horário de início deve ser anterior ao horário de término.');
        } elseif (($bStart && !$bEnd) || (!$bStart && $bEnd) || ($bStart && $bEnd && $bStart >= $bEnd)) {
            flash('error', 'Informe início e fim válidos para o intervalo de pausa (ou deixe ambos em branco).');
        } else {
            q(
                'UPDATE professionals SET work_days=?, start_time=?, end_time=?, break_start=?, break_end=?, active=?
                 WHERE id=? AND salon_id=?',
                [implode(',', $days), $start, $end, $bStart, $bEnd, $active, $pid, $s['id']]
            );
            flash('success', 'Seus horários disponíveis foram salvos!');
        }
        redirect(s_url('profissional/horarios'));
    }

    // Prévia de slots disponíveis para os próximos 7 dias (base 60 min)
    $freshPro = one('SELECT * FROM professionals WHERE id=?', [$pid]);
    $preview = [];
    for ($i = 0; $i < 7; $i++) {
        $d = date('Y-m-d', strtotime("+$i day"));
        $preview[] = [
            'label' => weekday_name((int)date('w', strtotime($d)), true) . ' ' . date('d/m', strtotime($d)),
            'slots' => available_slots($s, $freshPro, 60, $d),
        ];
    }

    pro_view('schedule', compact('preview'));
}

// ------------------------------------------------------------------ O que faço & Local do Salão
function pro_profile(): void
{
    $s   = $GLOBALS['salon'];
    $sid = (int)$s['id'];
    $pro = current_pro();
    $pid = (int)$pro['id'];

    if (is_post()) {
        $action = (string)input('action', 'profile');

        if ($action === 'password') {
            $cur = (string)input('current_password');
            $new = (string)input('new_password');
            if (mb_strlen($cur) > LOGIN_PASS_MAX || !$pro['password_hash'] || !password_verify($cur, $pro['password_hash'])) {
                flash('error', 'Senha atual incorreta.');
            } elseif (mb_strlen($new) < LOGIN_PASS_MIN || mb_strlen($new) > LOGIN_PASS_MAX) {
                flash('error', 'A nova senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.');
            } else {
                $newHash = password_hash($new, PASSWORD_DEFAULT);
                q('UPDATE professionals SET password_hash=? WHERE id=?', [$newHash, $pid]);
                auth_refresh_sig('pro', $pid, $sid, $newHash);
                flash('success', 'Senha alterada com sucesso!');
            }
            redirect(s_url('profissional/perfil'));
        }

        try {
            $photo = handle_upload('photo_file', "s$sid") ?: ((string)input('photo') ?: $pro['photo']);
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
            redirect(s_url('profissional/perfil'));
        }

        $name  = mb_substr((string)input('name'), 0, LOGIN_NAME_MAX);
        $email = mb_substr(strtolower((string)input('email')), 0, LOGIN_EMAIL_MAX);
        $phone = mb_substr((string)input('phone'), 0, LOGIN_PHONE_MAX);
        $insta = mb_substr((string)input('instagram'), 0, 80);
        $role  = mb_substr((string)input('role_title'), 0, 120);
        $spec  = mb_substr((string)input('specialties'), 0, 255);
        $bio   = mb_substr((string)input('bio'), 0, 800);
        $loc   = mb_substr((string)input('work_location'), 0, 255);
        $city  = mb_substr((string)input('location_city'), 0, 120);
        $notes = mb_substr((string)input('location_notes'), 0, 255);

        if (mb_strlen($name) < 3) {
            flash('error', 'Informe seu nome.');
        } elseif ($email && (!filter_var($email, FILTER_VALIDATE_EMAIL) || one('SELECT id FROM professionals WHERE salon_id=? AND email=? AND id<>?', [$sid, $email, $pid]))) {
            flash('error', 'E-mail inválido ou já utilizado por outro profissional.');
        } else {
            q(
                'UPDATE professionals SET name=?, email=?, phone=?, instagram=?, role_title=?, specialties=?, bio=?, photo=?, work_location=?, location_city=?, location_notes=?
                 WHERE id=? AND salon_id=?',
                [$name, $email ?: null, $phone, $insta, $role, $spec, $bio, $photo, $loc, $city, $notes, $pid, $sid]
            );
            if (input('sync_salon_address') && $loc !== '') {
                $full = trim($loc . ($city ? ' - ' . $city : ''), ' -');
                q('UPDATE salons SET address=? WHERE id=?', [$full, $sid]);
                $GLOBALS['salon']['address'] = $full;
            }
            flash('success', 'Perfil, especialidades e local do salão atualizados!');
        }
        redirect(s_url('profissional/perfil'));
    }

    pro_view('profile');
}


// ------------------------------------------------------------------ Configurações (Visual do Site & Segurança)
function pro_settings(): void
{
    $s   = $GLOBALS['salon'];
    $sid = (int)$s['id'];
    $pro = current_pro();
    $pid = (int)$pro['id'];
    $themes = site_themes();

    if (is_post()) {
        $action = (string)input('action', 'theme');

        if ($action === 'theme') {
            $themeKey = (string)input('theme', 'padrao');
            if (!isset($themes[$themeKey])) $themeKey = 'padrao';
            $dbVal = $themeKey === 'padrao' ? null : $themeKey;
            q('UPDATE professionals SET theme_preference=? WHERE id=? AND salon_id=?', [$dbVal, $pid, $sid]);
            $_SESSION['theme'] = $themeKey;

            if (input('apply_salon') && $themeKey !== 'padrao' && $themes[$themeKey]['primary']) {
                q('UPDATE salons SET primary_color=?, secondary_color=? WHERE id=?', [
                    $themes[$themeKey]['primary'],
                    $themes[$themeKey]['dark'],
                    $sid,
                ]);
                $GLOBALS['salon']['primary_color']   = $themes[$themeKey]['primary'];
                $GLOBALS['salon']['secondary_color'] = $themes[$themeKey]['dark'];
                flash('success', 'Visual "' . $themes[$themeKey]['label'] . '" aplicado ao seu painel e também ao site do salão!');
            } else {
                flash('success', 'Visual atualizado para "' . $themes[$themeKey]['label'] . '"!');
            }
        } elseif ($action === 'password') {
            $cur = (string)input('current_password');
            $new = (string)input('new_password');
            if (mb_strlen($cur) > LOGIN_PASS_MAX || !$pro['password_hash'] || !password_verify($cur, $pro['password_hash'])) {
                flash('error', 'Senha atual incorreta.');
            } elseif (mb_strlen($new) < LOGIN_PASS_MIN || mb_strlen($new) > LOGIN_PASS_MAX) {
                flash('error', 'A nova senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.');
            } else {
                $newHash = password_hash($new, PASSWORD_DEFAULT);
                q('UPDATE professionals SET password_hash=? WHERE id=?', [$newHash, $pid]);
                auth_refresh_sig('pro', $pid, $sid, $newHash);
                flash('success', 'Senha alterada com sucesso!');
            }
        }
        redirect(s_url('profissional/configuracoes'));
    }

    $currentTheme = active_theme_key();
    pro_view('settings', compact('themes', 'currentTheme'));
}
