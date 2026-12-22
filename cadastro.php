<?php
// BeautyPro - cadastro.php (Central unificada para cadastrar Cliente, Profissional ou Salão)
declare(strict_types=1);

defined('BEAUTYPRO') || define('BEAUTYPRO', true);
require_once __DIR__ . '/php_funcoes_gerais.php';

$ident  = active_identity();
$salons = all('SELECT id, slug, name, address, primary_color FROM salons WHERE active=1 ORDER BY id ASC');

$tipo = (string)input('tipo', 'cliente');
if (!in_array($tipo, ['cliente', 'profissional', 'salao'], true)) {
    $tipo = 'cliente';
}

$salaoSlugParam = trim((string)input('salao', ''));
$salaoAtual = null;
foreach ($salons as $sl) {
    if ($sl['slug'] === $salaoSlugParam) {
        $salaoAtual = $sl;
        break;
    }
}
if (!$salaoAtual && $salons) {
    $salaoAtual = $salons[0];
}

$errors = [];
$reservedSlugs = ['admin', 'plataforma', 'profissional', 'cliente', 'login', 'dashboard', 'logout', 'cadastro', 'conexao', 'assets', 'uploads', 'api-busca', 'encerrar-sessao'];

if (is_post()) {
    csrf_check();

    if ($tipo === 'cliente') {
        $name  = trim((string)input('name'));
        $email = mb_strtolower(trim((string)input('email')));
        $phone = trim((string)input('phone'));
        $pass  = (string)($_POST['password'] ?? '');
        $pass2 = (string)($_POST['password_confirm'] ?? '');

        if (mb_strlen($name) < 3 || mb_strlen($name) > LOGIN_NAME_MAX) {
            $errors[] = 'Informe seu nome completo (3 a ' . LOGIN_NAME_MAX . ' caracteres).';
        }
        if (mb_strlen($email) > LOGIN_EMAIL_MAX || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Informe um e-mail válido (máx. ' . LOGIN_EMAIL_MAX . ' caracteres).';
        }
        if (strlen((string)preg_replace('/\D/', '', $phone)) < 10 || mb_strlen($phone) > LOGIN_PHONE_MAX) {
            $errors[] = 'Informe um telefone/WhatsApp válido com DDD.';
        }
        if (mb_strlen($pass) < LOGIN_PASS_MIN || mb_strlen($pass) > LOGIN_PASS_MAX) {
            $errors[] = 'A senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.';
        } elseif ($pass !== $pass2) {
            $errors[] = 'A confirmação de senha não confere.';
        }
        if (!$salaoAtual) {
            $errors[] = 'Cadastre primeiro um salão na aba "Salão" para habilitar contas de clientes.';
        }

        if (!$errors && $salaoAtual) {
            $globalExisting = one('SELECT id FROM clients WHERE LOWER(email)=? AND password_hash IS NOT NULL LIMIT 1', [$email]);
            if ($globalExisting) {
                $errors[] = 'Já existe uma conta de cliente com este e-mail (ela já vale em todos os salões). Clique em "Entrar".';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $sid  = (int)$salaoAtual['id'];
                $existingLocal = one('SELECT * FROM clients WHERE salon_id=? AND LOWER(email)=?', [$sid, $email]);
                if ($existingLocal) {
                    q('UPDATE clients SET name=?, phone=?, password_hash=? WHERE id=?', [$name, $phone, $hash, $existingLocal['id']]);
                    $cid = (int)$existingLocal['id'];
                } else {
                    q('INSERT INTO clients (salon_id, name, email, phone, password_hash) VALUES (?,?,?,?,?)', [$sid, $name, $email, $phone, $hash]);
                    $cid = (int)db()->lastInsertId();
                }

                auth_login('client', $cid, $sid, $hash);

                // Se havia um agendamento pendente neste salão, conclui automaticamente
                $pending = $_SESSION['pending_booking'][$sid] ?? null;
                if ($pending) {
                    unset($_SESSION['pending_booking'][$sid]);
                    $fullSalon = one('SELECT * FROM salons WHERE id=?', [$sid]);
                    $clientRow = one('SELECT * FROM clients WHERE id=?', [$cid]);
                    if ($fullSalon && $clientRow) {
                        require_once ROOT . '/php_regras_agendamento.php';
                        [$ok, $msg] = book_appointment($fullSalon, $clientRow, $pending);
                        flash($ok ? 'success' : 'error', $msg);
                        redirect(url($salaoAtual['slug'] . '/minha-conta'));
                    }
                }

                flash('success', 'Cadastro concluído! Sua conta de cliente já funciona em todos os salões.');
                redirect($salaoSlugParam !== '' ? url($salaoAtual['slug']) : url());
            }
        }
    } elseif ($tipo === 'profissional') {
        $sid   = (int)input('salon_id', $salaoAtual['id'] ?? 0);
        $name  = trim((string)input('name'));
        $role  = trim((string)input('role_title'));
        $spec  = trim((string)input('specialties'));
        $loc   = trim((string)input('work_location'));
        $email = mb_strtolower(trim((string)input('email')));
        $phone = trim((string)input('phone'));
        $pass  = (string)($_POST['password'] ?? '');

        $targetSalon = $sid ? one('SELECT * FROM salons WHERE id=? AND active=1', [$sid]) : null;
        if (!$targetSalon) {
            $errors[] = 'Selecione um salão válido (ou cadastre um novo na opção "Salão").';
        }
        if (mb_strlen($name) < 3 || mb_strlen($name) > LOGIN_NAME_MAX) {
            $errors[] = 'Informe seu nome completo (3 a ' . LOGIN_NAME_MAX . ' caracteres).';
        }
        if (mb_strlen($role) < 2) {
            $errors[] = 'Informe sua função/cargo (ex.: Cabeleireira, Barbeiro, Manicure).';
        }
        if (mb_strlen($email) > LOGIN_EMAIL_MAX || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Informe um e-mail válido.';
        }
        if (mb_strlen($pass) < LOGIN_PASS_MIN || mb_strlen($pass) > LOGIN_PASS_MAX) {
            $errors[] = 'A senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.';
        }

        if (!$errors && $targetSalon) {
            if (one('SELECT id FROM professionals WHERE salon_id=? AND LOWER(email)=?', [$targetSalon['id'], $email])) {
                $errors[] = 'Já existe um profissional com este e-mail neste salão. Faça login.';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                q(
                    'INSERT INTO professionals (salon_id, name, email, password_hash, role_title, specialties, phone, work_location)
                     VALUES (?,?,?,?,?,?,?,?)',
                    [$targetSalon['id'], $name, $email, $hash, $role, $spec ?: null, $phone ?: null, $loc ?: ($targetSalon['address'] ?? null)]
                );
                $pid = (int)db()->lastInsertId();
                auth_login('pro', $pid, (int)$targetSalon['id'], $hash);
                flash('success', 'Perfil profissional criado em ' . $targetSalon['name'] . '! Adicione ou vincule seus serviços abaixo.');
                redirect(url($targetSalon['slug'] . '/profissional/servicos'));
            }
        }
    } elseif ($tipo === 'salao') {
        $salonName = trim((string)input('salon_name'));
        $slogan    = trim((string)input('slogan')) ?: 'Sua beleza, nosso cuidado.';
        $address   = trim((string)input('address'));
        $city      = trim((string)input('city'));
        $phone     = trim((string)input('phone'));
        $color     = valid_color((string)input('primary_color'), '#b76e79');
        $adminName = trim((string)input('name'));
        $email     = mb_strtolower(trim((string)input('email')));
        $pass      = (string)($_POST['password'] ?? '');
        $alsoPro   = !empty($_POST['also_pro']);
        $roleTitle = trim((string)input('role_title')) ?: 'Especialista & Responsável';

        $slug = slugify($salonName);
        if (mb_strlen($salonName) < 2 || $slug === '' || in_array($slug, $reservedSlugs, true)) {
            $errors[] = 'Informe um nome válido para o salão.';
        }
        if (mb_strlen($adminName) < 3 || mb_strlen($adminName) > LOGIN_NAME_MAX) {
            $errors[] = 'Informe o nome do responsável (3 a ' . LOGIN_NAME_MAX . ' caracteres).';
        }
        if (mb_strlen($email) > LOGIN_EMAIL_MAX || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Informe um e-mail válido para administrar o salão.';
        }
        if (mb_strlen($pass) < LOGIN_PASS_MIN || mb_strlen($pass) > LOGIN_PASS_MAX) {
            $errors[] = 'A senha deve ter entre ' . LOGIN_PASS_MIN . ' e ' . LOGIN_PASS_MAX . ' caracteres.';
        }

        if (!$errors) {
            if (one('SELECT id FROM salons WHERE slug=?', [$slug])) {
                $slug .= '-' . random_int(10, 99);
            }
            $fullAddr = trim($address . ($city ? ' - ' . $city : ''), ' -');
            $hash = password_hash($pass, PASSWORD_DEFAULT);

            db()->beginTransaction();
            try {
                q(
                    'INSERT INTO salons (slug, name, slogan, subtitle, phone, whatsapp, email, address, primary_color, hero_image)
                     VALUES (?,?,?,?,?,?,?,?,?,?)',
                    [
                        $slug, $salonName, $slogan,
                        'Realce sua beleza com profissionais especializados e agendamento online.',
                        $phone ?: null, $phone ? preg_replace('/\D/', '', $phone) : null,
                        $email, $fullAddr ?: null, $color,
                        'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=1800&q=80',
                    ]
                );
                $newSid = (int)db()->lastInsertId();

                q("INSERT INTO users (salon_id, name, email, password_hash, role) VALUES (?,?,?,?, 'admin')",
                    [$newSid, $adminName, $email, $hash]);
                $admId = (int)db()->lastInsertId();

                $proId = 0;
                if ($alsoPro) {
                    q(
                        'INSERT INTO professionals (salon_id, name, email, password_hash, role_title, phone, work_location, location_city, commission)
                         VALUES (?,?,?,?,?,?,?,?, 100)',
                        [$newSid, $adminName, $email, $hash, $roleTitle, $phone ?: null, $address ?: null, $city ?: null]
                    );
                    $proId = (int)db()->lastInsertId();
                }

                db()->commit();

                auth_login('admin', $admId, $newSid, $hash);
                flash('success', 'Salão "' . $salonName . '" cadastrado com sucesso! Configure seus serviços e equipe.');
                redirect(url($slug . '/admin'));
            } catch (Throwable $ex) {
                db()->rollBack();
                $errors[] = 'Não foi possível criar o salão: ' . $ex->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cadastrar · Cliente, Profissional ou Salão · BeautyPro</title>
  <link rel="icon" href="<?= asset('icon.svg') ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style id="bp-theme-vars"><?= theme_style_vars($salaoAtual) ?></style>
  <style>
    body.reg-page { background: var(--bg); min-height: 100vh; margin: 0; }
    .reg-topbar { background: #fff; border-bottom: 1px solid var(--line); padding: 14px 22px; position: sticky; top: 0; z-index: 20; }
    .reg-topbar-inner { max-width: 980px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .reg-brand { font-family: 'Playfair Display', serif; font-weight: 700; font-size: 22px; letter-spacing: .06em; color: var(--dark); text-decoration: none; }
    .reg-shell { max-width: 820px; margin: 0 auto; padding: 34px 20px 64px; }
    .reg-head { text-align: center; margin-bottom: 26px; }
    .reg-head h1 { font-size: clamp(28px, 4vw, 38px); margin: 6px 0 8px; }
    .reg-type-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 26px; }
    @media (max-width: 680px) { .reg-type-grid { grid-template-columns: 1fr; } }
    .reg-type-btn { background: #fff; border: 2px solid var(--line); border-radius: var(--radius); padding: 18px 16px; text-align: left; cursor: pointer; transition: all .16s ease; display: flex; flex-direction: column; gap: 6px; font-family: inherit; }
    .reg-type-btn:hover { border-color: var(--primary); transform: translateY(-2px); }
    .reg-type-btn.active { border-color: var(--primary); background: var(--soft); box-shadow: var(--shadow); }
    .reg-type-tag { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .08em; color: var(--primary); }
    .reg-type-btn strong { font-size: 18px; color: var(--dark); }
    .reg-type-btn span { font-size: 13px; color: var(--muted); line-height: 1.4; }
    .reg-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius); padding: 28px; box-shadow: var(--shadow); }
    .reg-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    @media (max-width: 620px) { .reg-grid-2 { grid-template-columns: 1fr; } }
  </style>
</head>
<body class="reg-page">
<header class="reg-topbar">
  <div class="reg-topbar-inner">
    <a href="<?= url() ?>" class="reg-brand">BEAUTYPRO</a>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <a href="<?= url() ?>#saloes" class="btn btn-outline btn-sm">← Escolher Salão</a>
      <?php if ($ident): ?>
        <a href="<?= url('dashboard.php') ?>" class="btn btn-primary btn-sm">Meu Dashboard</a>
      <?php else: ?>
        <a href="<?= url('login.php') ?>" class="btn btn-primary btn-sm">Já tenho conta · Entrar</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main class="reg-shell">
  <div class="reg-head">
    <span class="eyebrow" style="color:var(--primary);font-weight:600;font-size:12px;text-transform:uppercase;letter-spacing:.1em">Criar Novo Cadastro</span>
    <h1>Como você deseja se cadastrar?</h1>
    <p class="muted">Escolha abaixo entre <strong>Cliente</strong>, <strong>Profissional</strong> ou <strong>Salão</strong>.</p>
  </div>

  <div class="reg-type-grid" role="tablist" aria-label="Tipo de cadastro">
    <button type="button" class="reg-type-btn <?= $tipo === 'cliente' ? 'active' : '' ?>" data-reg-switch="cliente">
      <small class="reg-type-tag">Opção 1 · Uso Pessoal</small>
      <strong>Cadastrar Cliente</strong>
      <span>Crie uma única conta e acesse todos os salões para agendar horários.</span>
    </button>
    <button type="button" class="reg-type-btn <?= $tipo === 'profissional' ? 'active' : '' ?>" data-reg-switch="profissional">
      <small class="reg-type-tag">Opção 2 · Equipe</small>
      <strong>Cadastrar Profissional</strong>
      <span>Divulgue seus serviços, configure seus horários e gerencie sua agenda.</span>
    </button>
    <button type="button" class="reg-type-btn <?= $tipo === 'salao' ? 'active' : '' ?>" data-reg-switch="salao">
      <small class="reg-type-tag">Opção 3 · Estabelecimento</small>
      <strong>Cadastrar Salão</strong>
      <span>Crie a vitrine completa de um novo salão com serviços, equipe e gestão.</span>
    </button>
  </div>

  <?php if ($errors): ?>
    <div class="alert alert-err" style="margin-bottom:20px">
      <?php foreach ($errors as $er): ?><div>• <?= e($er) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- FORMULÁRIO 1: CLIENTE -->
  <section class="reg-card" data-reg-pane="cliente" <?= $tipo === 'cliente' ? '' : 'hidden' ?>>
    <form method="post" action="<?= url('cadastro.php') ?>" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="tipo" value="cliente">
      <input type="hidden" name="salao" value="<?= e($salaoSlugParam) ?>">

      <div style="margin-bottom:6px">
        <h2 style="margin:0 0 4px">Cadastro de Cliente</h2>
        <p class="muted small" style="margin:0">Com um único cadastro você pode navegar, escolher qualquer salão e agendar seus serviços.</p>
      </div>

      <label>Nome completo *
        <input type="text" name="name" required minlength="3" maxlength="<?= LOGIN_NAME_MAX ?>" value="<?= $tipo === 'cliente' ? old('name') : '' ?>" placeholder="Ex.: Ana Clara Souza">
      </label>

      <div class="reg-grid-2">
        <label>E-mail de acesso *
          <input type="email" name="email" required maxlength="<?= LOGIN_EMAIL_MAX ?>" value="<?= $tipo === 'cliente' ? old('email') : '' ?>" placeholder="seu@email.com">
        </label>
        <label>Telefone / WhatsApp com DDD *
          <input type="tel" name="phone" required maxlength="<?= LOGIN_PHONE_MAX ?>" data-mask="phone" value="<?= $tipo === 'cliente' ? old('phone') : '' ?>" placeholder="(11) 99999-9999">
        </label>
      </div>

      <div class="reg-grid-2">
        <label>Criar senha (<?= LOGIN_PASS_MIN ?> a <?= LOGIN_PASS_MAX ?> caracteres) *
          <input type="password" name="password" required minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" placeholder="Mínimo 6 caracteres">
        </label>
        <label>Confirmar senha *
          <input type="password" name="password_confirm" required minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" placeholder="Repita a senha">
        </label>
      </div>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top:6px">Concluir Cadastro de Cliente</button>
    </form>
  </section>

  <!-- FORMULÁRIO 2: PROFISSIONAL -->
  <section class="reg-card" data-reg-pane="profissional" <?= $tipo === 'profissional' ? '' : 'hidden' ?>>
    <form method="post" action="<?= url('cadastro.php') ?>" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="tipo" value="profissional">

      <div style="margin-bottom:6px">
        <h2 style="margin:0 0 4px">Cadastro de Profissional</h2>
        <p class="muted small" style="margin:0">Vincule-se a um salão existente para publicar seus serviços e horários. Se o seu salão ainda não está na lista, clique em <a href="#salao" onclick="selectRegType('salao');return false"><strong>Cadastrar Salão</strong></a>.</p>
      </div>

      <label>Salão onde você atende *
        <select name="salon_id" required>
          <?php foreach ($salons as $sl): ?>
            <option value="<?= (int)$sl['id'] ?>" <?= ($salaoAtual && (int)$salaoAtual['id'] === (int)$sl['id']) ? 'selected' : '' ?>>
              <?= e($sl['name']) ?><?= $sl['address'] ? ' — ' . e($sl['address']) : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>

      <div class="reg-grid-2">
        <label>Seu nome completo *
          <input type="text" name="name" required minlength="3" maxlength="<?= LOGIN_NAME_MAX ?>" value="<?= $tipo === 'profissional' ? old('name') : '' ?>" placeholder="Ex.: Camila Andrade">
        </label>
        <label>Função / Cargo *
          <input type="text" name="role_title" required maxlength="80" value="<?= $tipo === 'profissional' ? old('role_title') : '' ?>" placeholder="Ex.: Hair Stylist, Barbeiro, Manicure">
        </label>
      </div>

      <div class="reg-grid-2">
        <label>Especialidades principais
          <input type="text" name="specialties" maxlength="160" value="<?= $tipo === 'profissional' ? old('specialties') : '' ?>" placeholder="Ex.: Cortes, mechas, esmaltação em gel">
        </label>
        <label>Local / Sala de atendimento (opcional)
          <input type="text" name="work_location" maxlength="160" value="<?= $tipo === 'profissional' ? old('work_location') : '' ?>" placeholder="Ex.: Estação 02 / Sala VIP">
        </label>
      </div>

      <div class="reg-grid-2">
        <label>E-mail profissional *
          <input type="email" name="email" required maxlength="<?= LOGIN_EMAIL_MAX ?>" value="<?= $tipo === 'profissional' ? old('email') : '' ?>" placeholder="voce@salao.com">
        </label>
        <label>Telefone / WhatsApp
          <input type="tel" name="phone" maxlength="<?= LOGIN_PHONE_MAX ?>" data-mask="phone" value="<?= $tipo === 'profissional' ? old('phone') : '' ?>" placeholder="(11) 99999-9999">
        </label>
      </div>

      <label>Senha de acesso ao Painel do Profissional (<?= LOGIN_PASS_MIN ?> a <?= LOGIN_PASS_MAX ?> caracteres) *
        <input type="password" name="password" required minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" placeholder="Mínimo 6 caracteres">
      </label>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top:6px">Concluir Cadastro de Profissional</button>
    </form>
  </section>

  <!-- FORMULÁRIO 3: SALÃO -->
  <section class="reg-card" data-reg-pane="salao" <?= $tipo === 'salao' ? '' : 'hidden' ?>>
    <form method="post" action="<?= url('cadastro.php') ?>" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="tipo" value="salao">

      <div style="margin-bottom:6px">
        <h2 style="margin:0 0 4px">Cadastro de Novo Salão</h2>
        <p class="muted small" style="margin:0">Crie a página pública e o painel administrativo do seu estabelecimento na plataforma BeautyPro.</p>
      </div>

      <div class="reg-grid-2">
        <label>Nome do Salão / Estúdio *
          <input type="text" name="salon_name" required minlength="2" maxlength="90" value="<?= $tipo === 'salao' ? old('salon_name') : '' ?>" placeholder="Ex.: Espaço Lumière Beauty">
        </label>
        <label>Frase / Slogan da vitrine
          <input type="text" name="slogan" maxlength="140" value="<?= $tipo === 'salao' ? old('slogan') : '' ?>" placeholder="Ex.: Sua beleza, nosso cuidado.">
        </label>
      </div>

      <div class="reg-grid-2">
        <label>Endereço (Rua, número e bairro)
          <input type="text" name="address" maxlength="160" value="<?= $tipo === 'salao' ? old('address') : '' ?>" placeholder="Ex.: Av. Brasil, 500 - Centro">
        </label>
        <label>Cidade / UF
          <input type="text" name="city" maxlength="80" value="<?= $tipo === 'salao' ? old('city') : '' ?>" placeholder="Ex.: São Paulo/SP">
        </label>
      </div>

      <div class="reg-grid-2">
        <label>WhatsApp / Telefone do Salão
          <input type="tel" name="phone" maxlength="<?= LOGIN_PHONE_MAX ?>" data-mask="phone" value="<?= $tipo === 'salao' ? old('phone') : '' ?>" placeholder="(11) 99999-9999">
        </label>
        <label>Cor principal da identidade visual
          <input type="color" name="primary_color" value="#b76e79" style="height:44px;padding:4px">
        </label>
      </div>

      <hr style="border:0;border-top:1px solid var(--line);margin:6px 0">

      <div class="reg-grid-2">
        <label>Nome do Responsável (Administrador) *
          <input type="text" name="name" required minlength="3" maxlength="<?= LOGIN_NAME_MAX ?>" value="<?= $tipo === 'salao' ? old('name') : '' ?>" placeholder="Seu nome completo">
        </label>
        <label>Sua especialidade (caso também atenda clientes)
          <input type="text" name="role_title" maxlength="80" value="<?= $tipo === 'salao' ? old('role_title') : '' ?>" placeholder="Ex.: Hair Stylist & Proprietária">
        </label>
      </div>

      <div class="reg-grid-2">
        <label>E-mail de acesso do Administrador *
          <input type="email" name="email" required maxlength="<?= LOGIN_EMAIL_MAX ?>" value="<?= $tipo === 'salao' ? old('email') : '' ?>" placeholder="admin@seusalao.com">
        </label>
        <label>Senha de acesso (<?= LOGIN_PASS_MIN ?> a <?= LOGIN_PASS_MAX ?> caracteres) *
          <input type="password" name="password" required minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" placeholder="Mínimo 6 caracteres">
        </label>
      </div>

      <label style="display:flex;align-items:center;gap:10px;flex-direction:row;font-weight:500;cursor:pointer">
        <input type="checkbox" name="also_pro" value="1" checked style="width:18px;height:18px">
        <span>Também criar meu perfil na equipe de profissionais deste salão</span>
      </label>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top:6px">Criar Salão e Acessar Painel</button>
    </form>
  </section>

  <p class="small center muted" style="margin-top:22px">
    Já possui cadastro? <a href="<?= url('login.php') ?>"><strong>Entrar na minha conta</strong></a> ·
    <a href="<?= url() ?>#saloes">Voltar para escolha de salão</a>
  </p>
</main>

<script src="<?= asset('js/admin.js') ?>"></script>
<script>
  function selectRegType(tipo) {
    document.querySelectorAll('[data-reg-switch]').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.regSwitch === tipo);
    });
    document.querySelectorAll('[data-reg-pane]').forEach(pane => {
      pane.hidden = pane.dataset.regPane !== tipo;
    });
    const u = new URL(window.location.href);
    u.searchParams.set('tipo', tipo);
    window.history.replaceState({}, '', u);
  }
  document.querySelectorAll('[data-reg-switch]').forEach(btn => {
    btn.addEventListener('click', () => selectRegType(btn.dataset.regSwitch));
  });
</script>
</body>
</html>
