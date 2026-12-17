<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Área do Profissional · <?= e($s['name']) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style id="bp-theme-vars"><?= theme_style_vars($s) ?></style>
</head>
<body>
<div class="login-screen">
  <div class="login-art" style="background-image:linear-gradient(160deg, rgba(var(--dark-rgb),.92), rgba(var(--primary-rgb),.78)), url('<?= e(img_src($s['hero_image'], 'https://images.unsplash.com/photo-1521590832167-7bcbfaa6381f?w=1400&q=80')) ?>')">
    <div>
      <span class="login-tag">Equipe · <?= e($s['name']) ?></span>
      <h1>Área do Profissional</h1>
      <p>Acesso verificado exclusivo para profissionais gerenciarem serviços, horários, perfil e visual.</p>
    </div>
  </div>
  <div class="login-form-wrap">
    <form method="post" class="login-form form" style="width:min(420px,100%)">
      <h2>Login do Profissional</h2>
      <p class="muted">Salão: <?= e($s['name']) ?></p>

      <?php if (!empty($ident)): ?>
        <div class="flash flash-info" style="font-size:13px">
          <strong>Verificação de segurança:</strong> você está conectado(a) como <strong><?= e($ident['role_label']) ?> (<?= e($ident['name']) ?>)</strong>.
          Para entrar na Área do Profissional, autentique-se abaixo com uma conta profissional ou <a href="<?= e($ident['logout_url'] . '?voltar=' . urlencode(s_url('profissional/entrar'))) ?>">encerre a sessão atual</a>.
        </div>
      <?php endif; ?>

      <?php foreach (flashes() as $m): ?><div class="flash flash-<?= e($m['type']) ?>"><?= e($m['msg']) ?></div><?php endforeach; ?>
      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <label>
        <span class="lbl-row">E-mail profissional <small class="char-count" data-for="pr-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
        <input type="email" id="pr-email" name="email" value="<?= old('email') ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required autofocus>
      </label>
      <label>
        <span class="lbl-row">Senha <small class="char-count" data-for="pr-pass">0/<?= LOGIN_PASS_MAX ?></small></span>
        <input type="password" id="pr-pass" name="password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
      </label>
      <button type="submit" class="btn btn-primary btn-block">Entrar como Profissional</button>
      <p class="small center muted">Novo na equipe? <a href="<?= s_url('profissional/cadastro') ?>">Criar perfil profissional</a></p>
      <a href="<?= s_url() ?>" class="muted small center">← Voltar ao site do salão</a>
    </form>
  </div>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
