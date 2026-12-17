<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Entrar · <?= e($s['name']) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style>:root{--primary:<?= e($s['primary_color']) ?>;--primary-rgb:<?= hex_rgb($s['primary_color']) ?>;--dark:<?= e($s['secondary_color']) ?>;--dark-rgb:<?= hex_rgb($s['secondary_color']) ?>}</style>
</head>
<body>
<div class="login-screen">
  <div class="login-art" style="background-image:linear-gradient(160deg, rgba(var(--dark-rgb),.92), rgba(var(--primary-rgb),.75)), url('<?= e(img_src($s['hero_image'], 'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=1400&q=80')) ?>')">
    <div>
      <span class="login-tag">Painel administrativo</span>
      <h1><?= e($s['name']) ?></h1>
      <p>Agenda, clientes, serviços, equipe e faturamento em um só lugar.</p>
    </div>
  </div>
  <div class="login-form-wrap">
    <form method="post" class="login-form form">
      <h2>Entrar no painel</h2>
      <p class="muted">Use o e-mail de administrador do salão.</p>
      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <label>
        <span class="lbl-row">E-mail <small class="char-count" data-for="ad-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
        <input type="email" id="ad-email" name="email" value="<?= old('email') ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required autofocus>
      </label>
      <label>
        <span class="lbl-row">Senha <small class="char-count" data-for="ad-pass">0/<?= LOGIN_PASS_MAX ?></small></span>
        <input type="password" id="ad-pass" name="password" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
      </label>
      <button class="btn btn-primary btn-block">Entrar</button>
      <a href="<?= s_url('profissional/entrar') ?>" class="muted small center">Sou profissional da equipe →</a>
      <a href="<?= s_url() ?>" class="muted small center">← Voltar ao site</a>
    </form>
  </div>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
