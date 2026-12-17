<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administração Geral · BeautyPro</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>
<div class="login-screen">
  <div class="login-art" style="background-image:linear-gradient(155deg, rgba(35,24,28,.95), rgba(183,110,121,.82)), url('https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=1400&q=80')">
    <div>
      <span class="login-tag">Administração Geral (/admin)</span>
      <h1>Controle Total do Sistema</h1>
      <p>Acompanhe rankings de profissionais, clientes, serviços, faturamento e gerencie todas as contas e unidades.</p>
    </div>
  </div>
  <div class="login-form-wrap">
    <form method="post" class="login-form form" style="width:min(420px,100%)">
      <h2>Entrar no Controle Geral</h2>
      <p class="muted">Acesso exclusivo do administrador do sistema.</p>

      <?php if (!empty($ident)): ?>
        <div class="flash flash-info" style="font-size:13px">
          <strong>Sessão atual:</strong> <?= e($ident['role_label']) ?> (<?= e($ident['name']) ?>).
          Entre com suas credenciais de administrador geral ou <a href="<?= e($ident['logout_url'] . '?voltar=' . urlencode(url('admin/entrar'))) ?>">encerre a sessão</a>.
        </div>
      <?php endif; ?>

      <?php foreach (flashes() as $m): ?><div class="flash flash-<?= e($m['type']) ?>"><?= e($m['msg']) ?></div><?php endforeach; ?>
      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>

      <?= csrf_field() ?>
      <label>
        <span class="lbl-row">E-mail administrativo <small class="char-count" data-for="ma-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
        <input type="email" id="ma-email" name="email" value="<?= old('email') ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required autofocus>
      </label>
      <label>
        <span class="lbl-row">Senha <small class="char-count" data-for="ma-pass">0/<?= LOGIN_PASS_MAX ?></small></span>
        <input type="password" id="ma-pass" name="password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
      </label>
      <button type="submit" class="btn btn-primary btn-block">Acessar Painel Geral</button>
      <a href="<?= url() ?>" class="muted small center">← Retornar ao site</a>
    </form>
  </div>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
