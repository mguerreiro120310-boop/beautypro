<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Super-Admin · BeautyPro</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>
<div class="login-screen">
  <div class="login-art" style="background-image:linear-gradient(155deg, rgba(43,32,36,.95), rgba(183,110,121,.82)), url('https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=1400&q=80')">
    <div>
      <span class="login-tag">BeautyPro SaaS</span>
      <h1>Gestão Multi-Salão</h1>
      <p>Cadastre novos salões clientes, personalize cores e acesse qualquer unidade com um clique.</p>
    </div>
  </div>
  <div class="login-form-wrap">
    <form method="post" class="login-form form">
      <h2>Super-Admin</h2>
      <p class="muted">Acesso exclusivo do proprietário da plataforma.</p>
      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <label>
        <span class="lbl-row">E-mail <small class="char-count" data-for="sp-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
        <input type="email" id="sp-email" name="email" value="<?= old('email') ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required autofocus>
      </label>
      <label>
        <span class="lbl-row">Senha <small class="char-count" data-for="sp-pass">0/<?= LOGIN_PASS_MAX ?></small></span>
        <input type="password" id="sp-pass" name="password" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
      </label>
      <button class="btn btn-primary btn-block">Entrar na plataforma</button>
      <a href="<?= url() ?>" class="muted small center">← Voltar à página inicial</a>
    </form>
  </div>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
