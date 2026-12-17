<?php
// BeautyPro - login.php (Autenticação central unificada para Cliente, Profissional e Admin)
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
            redirect($voltar);
        } elseif (!$error) {
            login_rate_fail('central_login');
            $error = 'E-mail ou senha incorretos para o perfil selecionado.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Entrar · BeautyPro</title>
  <link rel="icon" href="<?= asset('icon.svg') ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style id="bp-theme-vars"><?= theme_style_vars() ?></style>
</head>
<body class="login-body">
<div class="login-wrap">
  <div class="login-art" style="background-image:linear-gradient(160deg, rgba(var(--dark-rgb),.93), rgba(var(--primary-rgb),.80)), url('https://images.unsplash.com/photo-1560066984-138dadb4c035?w=1400&q=80')">
    <div>
      <span class="eyebrow-light">Acesso Unificado</span>
      <h1>BEAUTYPRO</h1>
      <p>Entre com sua conta de cliente, profissional ou administrador para acessar o seu Dashboard e gerenciar seus serviços e horários.</p>
    </div>
  </div>

  <form method="post" action="<?= url('login.php') ?>" class="login-card">
    <?= csrf_field() ?>
    <input type="hidden" name="voltar" value="<?= e($voltar) ?>">

    <div>
      <h2>Entrar no Sistema</h2>
      <p class="muted">Informe suas credenciais para acessar o painel.</p>
    </div>

    <?php if ($f = flashes()): foreach ($f as $m): ?>
      <div class="alert alert-<?= e($m['type'] === 'ok' ? 'ok' : ($m['type'] === 'err' ? 'err' : 'info')) ?>"><?= e($m['msg']) ?></div>
    <?php endforeach; endif; ?>

    <?php if ($ident): ?>
      <div class="alert alert-info">
        Sessão ativa como <strong><?= e($ident['name']) ?></strong> (<?= e($ident['role_label']) ?>).
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
          <a class="btn btn-primary btn-sm" href="<?= url('dashboard.php') ?>">Abrir Dashboard</a>
          <a class="btn btn-outline btn-sm" href="<?= e($ident['panel_url']) ?>">Painel da Área</a>
          <a class="btn btn-outline btn-sm" href="<?= url('logout.php') ?>">Sair</a>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-err"><?= e($error) ?></div>
    <?php endif; ?>

    <label>Tipo de acesso
      <select name="perfil">
        <option value="auto"  <?= $perfil === 'auto' ? 'selected' : '' ?>>Identificar automaticamente</option>
        <option value="client" <?= $perfil === 'client' ? 'selected' : '' ?>>Cliente</option>
        <option value="pro"   <?= $perfil === 'pro' ? 'selected' : '' ?>>Profissional</option>
        <option value="admin" <?= $perfil === 'admin' ? 'selected' : '' ?>>Administrador do Salão</option>
        <option value="super" <?= $perfil === 'super' ? 'selected' : '' ?>>Administrador Geral (/admin)</option>
      </select>
    </label>

    <label>E-mail
      <input type="email" name="email" required maxlength="<?= LOGIN_EMAIL_MAX ?>" value="<?= old('email') ?>" placeholder="seu@email.com" autocomplete="username">
    </label>

    <label>Senha
      <input type="password" name="password" required minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" placeholder="••••••" autocomplete="current-password">
    </label>

    <button class="btn btn-primary btn-block" type="submit">Entrar e abrir Dashboard</button>

    <div class="small center muted" style="display:flex;flex-direction:column;gap:6px;padding-top:6px;border-top:1px solid var(--line)">
      <span>Não tem conta? <a href="<?= url('cliente') ?>">Criar conta de Cliente</a> · <a href="<?= url('profissional') ?>">Sou Profissional</a></span>
      <a href="<?= url('index.php') ?>" class="muted">← Voltar à página inicial</a>
    </div>
  </form>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
