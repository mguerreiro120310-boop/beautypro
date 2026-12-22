<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Geral · Controle Total · BeautyPro</title>
  <link rel="icon" href="<?= asset('icon.svg') ?>" type="image/svg+xml">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style>
    body.adm-login-page { background: radial-gradient(circle at top, rgba(183,110,121,.10), transparent 52%), var(--bg); min-height: 100vh; margin: 0; }
    .adm-topbar { background: #fff; border-bottom: 1px solid var(--line); padding: 14px 22px; }
    .adm-topbar-inner { max-width: 980px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .adm-brand { font-family: 'Playfair Display', serif; font-weight: 700; font-size: 22px; letter-spacing: .06em; color: var(--dark); text-decoration: none; }
    .adm-shell { max-width: 480px; margin: 0 auto; padding: 44px 20px 64px; }
    .adm-head { text-align: center; margin-bottom: 22px; }
    .adm-head span { color: var(--primary); font-weight: 600; font-size: 12px; text-transform: uppercase; letter-spacing: .12em; }
    .adm-head h1 { font-family: 'Playfair Display', serif; font-size: 32px; margin: 6px 0 8px; }
    .adm-card { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 30px 28px; box-shadow: 0 12px 34px rgba(30,20,25,.07); }
  </style>
</head>
<body class="adm-login-page">
<header class="adm-topbar">
  <div class="adm-topbar-inner">
    <a href="<?= url() ?>" class="adm-brand">BEAUTYPRO</a>
    <a href="<?= url() ?>" class="btn btn-outline btn-sm">← Voltar ao Site</a>
  </div>
</header>

<main class="adm-shell">
  <div class="adm-head">
    <span>Acesso Master (/admin)</span>
    <h1>Admin Geral</h1>
    <p class="muted">Controle total sobre todos os salões, profissionais, serviços, clientes e agendamentos.</p>
  </div>

  <section class="adm-card">
    <?php if (!empty($ident)): ?>
      <div class="flash flash-info" style="margin-bottom:16px;font-size:13px">
        Sessão atual: <strong><?= e($ident['role_label']) ?> (<?= e($ident['name']) ?>)</strong>.
        Entre abaixo como Admin Geral ou <a href="<?= e($ident['logout_url'] . '?voltar=' . urlencode(url('admin/entrar'))) ?>">encerre a sessão</a>.
      </div>
    <?php endif; ?>

    <?php foreach (flashes() as $m): ?>
      <div class="flash flash-<?= e($m['type'] === 'ok' || $m['type'] === 'success' ? 'success' : ($m['type'] === 'err' || $m['type'] === 'error' ? 'error' : 'info')) ?>" style="margin-bottom:16px"><?= e($m['msg']) ?></div>
    <?php endforeach; ?>

    <?php if ($error): ?><div class="flash flash-error" style="margin-bottom:16px"><?= e($error) ?></div><?php endif; ?>

    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>
        <span class="lbl-row">E-mail do Admin Geral <small class="char-count" data-for="ma-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
        <input type="email" id="ma-email" name="email" value="<?= old('email') ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required autofocus placeholder="super@beautypro.com">
      </label>
      <label>
        <span class="lbl-row">Senha <small class="char-count" data-for="ma-pass">0/<?= LOGIN_PASS_MAX ?></small></span>
        <input type="password" id="ma-pass" name="password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required placeholder="••••••">
      </label>
      <button type="submit" class="btn btn-primary btn-block" style="padding:12px 18px;font-size:14.5px;margin-top:4px">Entrar no Painel Geral</button>
    </form>
  </section>
</main>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
