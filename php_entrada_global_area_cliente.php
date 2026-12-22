<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Área do Cliente · BeautyPro</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style id="bp-theme-vars"><?= theme_style_vars() ?></style>
</head>
<body>
<div class="login-screen">
  <div class="login-art" style="background-image:linear-gradient(155deg, rgba(var(--dark-rgb),.93), rgba(var(--primary-rgb),.8)), url('https://images.unsplash.com/photo-1560066984-138dadb4c035?w=1400&q=80')">
    <div>
      <span class="login-tag">Portal do Cliente</span>
      <h1>Área do Cliente</h1>
      <p>Consulte seus serviços solicitados, atualize informações do seu perfil e personalize o visual do site.</p>
      <?php if ($salons): ?>
      <div style="margin-top:24px;font-size:13.5px;opacity:.92">
        <strong>Criar conta de cliente em um salão:</strong>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
          <?php foreach ($salons as $sl): ?>
            <a href="<?= url($sl['slug'] . '/cadastro') ?>" style="background:rgba(255,255,255,.18);color:#fff;padding:6px 14px;border-radius:999px"><?= e($sl['name']) ?> →</a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="login-form-wrap">
    <form method="post" class="login-form form" style="width:min(430px,100%)">
      <h2>Login do Cliente</h2>
      <p class="muted">Informe seu e-mail e senha de cliente.</p>

      <?php if (!empty($ident)): ?>
        <div class="flash flash-info" style="font-size:13px">
          <strong>Verificação de sessão:</strong> você está conectado(a) como <strong><?= e($ident['role_label']) ?> (<?= e($ident['name']) ?>)</strong>.
          Ao entrar abaixo, sua sessão anterior será encerrada com segurança, ou <a href="<?= e($ident['logout_url'] . '?voltar=' . urlencode(url('cliente'))) ?>">saia agora</a>.
        </div>
      <?php endif; ?>

      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <label>
        <span class="lbl-row">E-mail <small class="char-count" data-for="cg-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
        <input type="email" id="cg-email" name="email" value="<?= old('email') ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required autofocus>
      </label>
      <label>
        <span class="lbl-row">Senha <small class="char-count" data-for="cg-pass">0/<?= LOGIN_PASS_MAX ?></small></span>
        <input type="password" id="cg-pass" name="password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
      </label>
      <button type="submit" class="btn btn-primary btn-block">Entrar na Minha Conta</button>
      <a href="<?= url('cadastro.php?tipo=cliente') ?>" class="btn btn-outline btn-block">+ Cadastrar (Cliente, Profissional ou Salão)</a>
      <a href="<?= url() ?>#saloes" class="muted small center">← Voltar para escolha de salão</a>
    </form>
  </div>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
