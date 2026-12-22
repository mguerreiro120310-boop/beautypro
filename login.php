<?php
// BeautyPro - login.php (Autenticação central unificada com layout leve e centralizado)
declare(strict_types=1);

defined('BEAUTYPRO') || define('BEAUTYPRO', true);
require_once __DIR__ . '/php_funcoes_gerais.php';

$ident  = active_identity();
$error  = null;
$perfil = (string)input('perfil', 'auto');
if (!in_array($perfil, ['auto', 'client', 'pro', 'admin', 'super'], true)) {
    $perfil = 'auto';
}
$voltar = safe_redirect_target($_GET['voltar'] ?? $_POST['voltar'] ?? '', url('dashboard.php'));

if (is_post()) {
    csrf_check();
    $email = mb_strtolower((string)input('email'));
    $senha = (string)($_POST['password'] ?? '');

    if ($bloqueio = login_rate_blocked('central_login')) {
        $error = $bloqueio;
    } elseif ($msgValidacao = validate_login_input($email, $senha)) {
        $error = $msgValidacao;
    } else {
        $autenticado = false;

        // 1) Super-Admin (/admin)
        if (!$autenticado && in_array($perfil, ['auto', 'super'], true)) {
            $u = one("SELECT * FROM users WHERE LOWER(email)=? AND role='superadmin' LIMIT 1", [$email]);
            if ($u && password_verify($senha, (string)$u['password_hash'])) {
                auth_login('super', (int)$u['id'], null, (string)$u['password_hash']);
                $autenticado = true;
            }
        }

        // 2) Administrador de Salão
        if (!$autenticado && in_array($perfil, ['auto', 'admin'], true)) {
            $admins = all(
                "SELECT u.*, s.name AS salon_name
                 FROM users u
                 JOIN salons s ON s.id = u.salon_id
                 WHERE LOWER(u.email)=? AND u.role IN ('admin','recepcao')
                 ORDER BY s.active DESC, u.id ASC",
                [$email]
            );
            foreach ($admins as $adm) {
                if (password_verify($senha, (string)$adm['password_hash'])) {
                    auth_login('admin', (int)$adm['id'], (int)$adm['salon_id'], (string)$adm['password_hash']);
                    $autenticado = true;
                    break;
                }
            }
        }

        // 3) Profissional
        if (!$autenticado && in_array($perfil, ['auto', 'pro'], true)) {
            $pros = all(
                "SELECT p.*, s.active AS salon_active
                 FROM professionals p
                 JOIN salons s ON s.id = p.salon_id
                 WHERE LOWER(p.email)=? AND p.password_hash IS NOT NULL
                 ORDER BY p.active DESC, s.active DESC, p.id ASC",
                [$email]
            );
            foreach ($pros as $p) {
                if (password_verify($senha, (string)$p['password_hash'])) {
                    if (!(int)$p['active'] || !(int)$p['salon_active']) {
                        $error = 'Este perfil profissional está temporariamente inativo.';
                    } else {
                        auth_login('pro', (int)$p['id'], (int)$p['salon_id'], (string)$p['password_hash'], $p['theme_preference'] ?? null);
                        $autenticado = true;
                    }
                    break;
                }
            }
        }

        // 4) Cliente
        if (!$autenticado && !$error && in_array($perfil, ['auto', 'client'], true)) {
            $clientes = all(
                "SELECT c.*, s.active AS salon_active
                 FROM clients c
                 JOIN salons s ON s.id = c.salon_id
                 WHERE LOWER(c.email)=? AND c.password_hash IS NOT NULL
                 ORDER BY s.active DESC, c.id ASC",
                [$email]
            );
            foreach ($clientes as $c) {
                if (password_verify($senha, (string)$c['password_hash'])) {
                    if (!(int)$c['salon_active']) {
                        $error = 'O salão vinculado a esta conta está temporariamente indisponível.';
                    } else {
                        auth_login('client', (int)$c['id'], (int)$c['salon_id'], (string)$c['password_hash'], $c['theme_preference'] ?? null);
                        $autenticado = true;
                    }
                    break;
                }
            }
        }

        if ($autenticado) {
            login_rate_clear('central_login');
            flash('ok', 'Login realizado com sucesso.');
            $hasCustomVoltar = !empty($_GET['voltar']) || (!empty($_POST['voltar']) && $_POST['voltar'] !== url('dashboard.php'));
            if (!$hasCustomVoltar && current_super()) {
                redirect(url('admin'));
            }
            redirect($voltar);
        } elseif (!$error) {
            login_rate_fail('central_login');
            $error = 'E-mail ou senha incorretos para o perfil selecionado.';
        }
    }
}

$perfisOpcoes = [
    'auto'   => ['Automático',  'Detecta sua conta'],
    'client' => ['Cliente',     'Todos os salões'],
    'pro'    => ['Profissional','Agenda e serviços'],
    'admin'  => ['Salão',       'Gestão da unidade'],
    'super'  => ['Admin Geral', 'Controle total'],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Entrar no Sistema · BeautyPro</title>
  <link rel="icon" href="<?= asset('icon.svg') ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style id="bp-theme-vars"><?= theme_style_vars() ?></style>
  <style>
    body.auth-clean-page {
      background: radial-gradient(circle at top, rgba(var(--primary-rgb), .09), transparent 52%), var(--bg);
      min-height: 100vh;
      margin: 0;
    }
    .auth-topbar {
      background: rgba(255,255,255,.92);
      backdrop-filter: blur(10px);
      border-bottom: 1px solid var(--line);
      padding: 14px 22px;
      position: sticky;
      top: 0;
      z-index: 20;
    }
    .auth-topbar-inner {
      max-width: 980px;
      margin: 0 auto;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }
    .auth-brand {
      font-family: 'Playfair Display', serif;
      font-weight: 700;
      font-size: 22px;
      letter-spacing: .06em;
      color: var(--dark);
      text-decoration: none;
    }
    .auth-shell {
      max-width: 540px;
      margin: 0 auto;
      padding: 38px 20px 64px;
    }
    .auth-head {
      text-align: center;
      margin-bottom: 22px;
    }
    .auth-eyebrow {
      color: var(--primary);
      font-weight: 600;
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: .12em;
    }
    .auth-head h1 {
      font-family: 'Playfair Display', serif;
      font-size: clamp(28px, 4vw, 36px);
      margin: 6px 0 8px;
      color: var(--dark);
    }
    .role-pills {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 8px;
      margin-bottom: 18px;
    }
    @media (max-width: 600px) {
      .role-pills { grid-template-columns: repeat(2, 1fr); }
    }
    .role-pill {
      background: #fff;
      border: 1.5px solid var(--line);
      border-radius: 12px;
      padding: 10px 8px;
      text-align: center;
      cursor: pointer;
      transition: all .16s ease;
      display: flex;
      flex-direction: column;
      gap: 2px;
    }
    .role-pill:hover {
      border-color: var(--primary);
      transform: translateY(-1px);
    }
    .role-pill.active {
      border-color: var(--primary);
      background: var(--soft, rgba(var(--primary-rgb), .1));
      box-shadow: var(--shadow);
    }
    .role-pill strong {
      font-size: 13.5px;
      color: var(--dark);
    }
    .role-pill span {
      font-size: 11px;
      color: var(--muted);
    }
    .auth-box {
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 18px;
      padding: 30px 28px;
      box-shadow: 0 12px 34px rgba(30, 20, 25, .07);
    }
    .pw-wrap {
      position: relative;
      display: flex;
      align-items: center;
    }
    .pw-wrap input {
      width: 100%;
      padding-right: 78px;
    }
    .pw-toggle {
      position: absolute;
      right: 10px;
      background: none;
      border: 0;
      color: var(--muted);
      font-size: 12px;
      font-weight: 500;
      padding: 4px 8px;
      border-radius: 6px;
    }
    .pw-toggle:hover {
      color: var(--primary);
      background: rgba(var(--primary-rgb), .08);
    }
    .auth-divider {
      display: flex;
      align-items: center;
      gap: 12px;
      color: var(--muted);
      font-size: 12px;
      margin: 18px 0 14px;
    }
    .auth-divider::before,
    .auth-divider::after {
      content: '';
      flex: 1;
      height: 1px;
      background: var(--line);
    }
  </style>
</head>
<body class="auth-clean-page">
<header class="auth-topbar">
  <div class="auth-topbar-inner">
    <a href="<?= url() ?>" class="auth-brand">BEAUTYPRO</a>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <a href="<?= url() ?>#saloes" class="btn btn-outline btn-sm">← Escolher Salão</a>
      <?php if (!$ident): ?>
        <a href="<?= url('cadastro.php') ?>" class="btn btn-primary btn-sm">+ Cadastrar</a>
      <?php else: ?>
        <a href="<?= url('dashboard.php') ?>" class="btn btn-primary btn-sm">Meu Dashboard</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main class="auth-shell">
  <div class="auth-head">
    <span class="auth-eyebrow">Acesso Unificado</span>
    <h1>Entrar no Sistema</h1>
    <p class="muted">Entre com sua conta de <strong>Cliente</strong>, <strong>Profissional</strong> ou <strong>Salão</strong>.</p>
  </div>

  <div class="role-pills" role="tablist" aria-label="Tipo de acesso">
    <?php foreach ($perfisOpcoes as $key => [$titulo, $sub]): ?>
      <button type="button" class="role-pill <?= $perfil === $key ? 'active' : '' ?>" data-role-pick="<?= e($key) ?>">
        <strong><?= e($titulo) ?></strong>
        <span><?= e($sub) ?></span>
      </button>
    <?php endforeach; ?>
  </div>

  <section class="auth-box">
    <?php if ($f = flashes()): foreach ($f as $m):
      $fClass = in_array($m['type'], ['ok', 'success'], true) ? 'flash-success' : (in_array($m['type'], ['err', 'error'], true) ? 'flash-error' : 'flash-info');
    ?>
      <div class="flash <?= $fClass ?>" style="margin-bottom:16px"><?= e($m['msg']) ?></div>
    <?php endforeach; endif; ?>

    <?php if ($ident): ?>
      <div class="flash flash-info" style="margin-bottom:16px">
        Sessão ativa como <strong><?= e($ident['name']) ?></strong> (<?= e($ident['role_label']) ?>).
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
          <a class="btn btn-primary btn-sm" href="<?= url('dashboard.php') ?>">Abrir Dashboard</a>
          <a class="btn btn-outline btn-sm" href="<?= e($ident['panel_url']) ?>">Painel da Área</a>
          <a class="btn btn-outline btn-sm" href="<?= url('logout.php') ?>">Sair</a>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="flash flash-error" style="margin-bottom:16px"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= url('login.php') ?>" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="voltar" value="<?= e($voltar) ?>">
      <input type="hidden" name="perfil" id="perfil-input" value="<?= e($perfil) ?>">

      <label>
        <span class="lbl-row">E-mail de acesso <small class="char-count" data-for="lg-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
        <input type="email" id="lg-email" name="email" required maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter value="<?= old('email') ?>" placeholder="seu@email.com" autocomplete="username" autofocus>
      </label>

      <label>
        <span class="lbl-row">Senha <small class="char-count" data-for="lg-pass">0/<?= LOGIN_PASS_MAX ?></small></span>
        <span class="pw-wrap">
          <input type="password" id="lg-pass" name="password" required minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter placeholder="Digite sua senha" autocomplete="current-password">
          <button type="button" class="pw-toggle" id="pw-toggle-btn">Mostrar</button>
        </span>
      </label>

      <button class="btn btn-primary btn-block" type="submit" style="padding:12px 18px;font-size:14.5px;margin-top:4px">
        Entrar no Sistema
      </button>
    </form>

    <div class="auth-divider">ainda não possui conta?</div>

    <div style="display:grid;gap:10px">
      <a href="<?= url('cadastro.php') ?>" class="btn btn-outline btn-block">+ Cadastrar Cliente, Profissional ou Salão</a>
      <a href="<?= url() ?>#saloes" class="small center muted" style="margin-top:4px">← Voltar para a escolha de salão</a>
    </div>
  </section>
</main>

<script src="<?= asset('js/admin.js') ?>"></script>
<script>
  const perfilInput = document.getElementById('perfil-input');
  document.querySelectorAll('[data-role-pick]').forEach(btn => {
    btn.addEventListener('click', () => {
      const val = btn.dataset.rolePick;
      perfilInput.value = val;
      document.querySelectorAll('[data-role-pick]').forEach(b => b.classList.toggle('active', b === btn));
    });
  });

  const pwInput = document.getElementById('lg-pass');
  const pwBtn = document.getElementById('pw-toggle-btn');
  if (pwInput && pwBtn) {
    pwBtn.addEventListener('click', () => {
      const show = pwInput.type === 'password';
      pwInput.type = show ? 'text' : 'password';
      pwBtn.textContent = show ? 'Ocultar' : 'Mostrar';
    });
  }
</script>
</body>
</html>
