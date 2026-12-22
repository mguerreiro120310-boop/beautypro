<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Área do Profissional · BeautyPro</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style id="bp-theme-vars"><?= theme_style_vars() ?></style>
</head>
<body>
<div class="login-screen">
  <div class="login-art" style="background-image:linear-gradient(155deg, rgba(var(--dark-rgb),.95), rgba(var(--primary-rgb),.82)), url('https://images.unsplash.com/photo-1521590832167-7bcbfaa6381f?w=1400&q=80')">
    <div>
      <span class="login-tag">Portal da Equipe</span>
      <h1>Área do Profissional</h1>
      <p>Cadastre seus serviços, configure seus horários disponíveis, personalize o visual e mantenha o endereço do seu salão atualizado.</p>
      <?php if ($salons): ?>
      <div style="margin-top:24px;font-size:13.5px;opacity:.92">
        <strong>Acessar um salão específico:</strong>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
          <?php foreach ($salons as $sl): ?>
            <a href="<?= url($sl['slug'] . '/profissional/entrar') ?>" style="background:rgba(255,255,255,.16);color:#fff;padding:6px 14px;border-radius:999px"><?= e($sl['name']) ?> →</a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="login-form-wrap">
    <div style="width:min(440px,100%)">
      <div class="tabs" style="width:100%;margin-bottom:22px">
        <a href="#entrar" id="tab-login" class="active" style="flex:1;text-align:center" onclick="switchMode('login');return false">Entrar</a>
        <a href="#novo" id="tab-new" style="flex:1;text-align:center" onclick="switchMode('new');return false">Cadastrar Novo Salão</a>
      </div>

      <?php if (!empty($ident)): ?>
        <div class="flash flash-info" style="margin-bottom:16px;font-size:13px">
          <strong>Verificação de segurança:</strong> você está conectado(a) como <strong><?= e($ident['role_label']) ?> (<?= e($ident['name']) ?>)</strong>.
          Autentique-se abaixo com sua conta profissional ou <a href="<?= e($ident['logout_url'] . '?voltar=' . urlencode(url('profissional'))) ?>">encerre a sessão atual</a>.
        </div>
      <?php endif; ?>

      <?php if ($error): ?><div class="flash flash-error" style="margin-bottom:16px"><?= e($error) ?></div><?php endif; ?>

      <form method="post" class="form" id="box-login">
        <?= csrf_field() ?><input type="hidden" name="mode" value="login">
        <h2>Login do Profissional</h2>
        <p class="muted">Informe seu e-mail e senha de acesso.</p>
        <label>
          <span class="lbl-row">E-mail <small class="char-count" data-for="gl-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
          <input type="email" id="gl-email" name="email" value="<?= old('email') ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required autofocus>
        </label>
        <label>
          <span class="lbl-row">Senha <small class="char-count" data-for="gl-pass">0/<?= LOGIN_PASS_MAX ?></small></span>
          <input type="password" id="gl-pass" name="password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
        </label>
        <button type="submit" class="btn btn-primary btn-block">Entrar como Profissional</button>
        <a href="<?= url('cadastro.php?tipo=profissional') ?>" class="btn btn-outline btn-block">+ Cadastrar (Profissional, Salão ou Cliente)</a>
      </form>

      <form method="post" class="form" id="box-new" hidden data-wizard>
        <?= csrf_field() ?><input type="hidden" name="mode" value="new_studio">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <h2>Novo Salão e Perfil</h2>
          <span class="tag" data-wlabel>Etapa 1 de 3</span>
        </div>

        <ol class="wiz-steps">
          <li class="active" data-wstep="1"><span>1</span>Perfil</li>
          <li data-wstep="2"><span>2</span>Salão</li>
          <li data-wstep="3"><span>3</span>Acesso</li>
        </ol>

        <div class="wiz-pane active" data-wpane="1">
          <label>
            <span class="lbl-row">Seu nome completo* <small class="char-count" data-for="gn-name">0/<?= LOGIN_NAME_MAX ?></small></span>
            <input id="gn-name" name="name" maxlength="<?= LOGIN_NAME_MAX ?>" data-counter required>
          </label>
          <label>Especialidade principal*<input name="role_title" maxlength="80" required placeholder="Ex.: Hair Stylist, Manicure"></label>
          <label>
            <span class="lbl-row">Telefone / WhatsApp <small class="char-count" data-for="gn-phone">0/<?= LOGIN_PHONE_MAX ?></small></span>
            <input id="gn-phone" name="phone" maxlength="<?= LOGIN_PHONE_MAX ?>" data-mask="phone" data-counter>
          </label>
          <button type="button" class="btn btn-primary btn-block" data-wnext="2">Continuar →</button>
        </div>

        <div class="wiz-pane" data-wpane="2">
          <label>Nome do salão ou espaço*<input name="salon_name" maxlength="60" required placeholder="Ex.: Studio Ana Clara"></label>
          <label>Endereço do salão*<input name="work_location" maxlength="160" required placeholder="Rua, número e sala"></label>
          <label>Bairro e Cidade*<input name="location_city" maxlength="80" required></label>
          <div class="wiz-nav">
            <button type="button" class="btn btn-outline btn-sm" data-wprev="1">← Voltar</button>
            <button type="button" class="btn btn-primary" data-wnext="3">Continuar →</button>
          </div>
        </div>

        <div class="wiz-pane" data-wpane="3">
          <label>
            <span class="lbl-row">E-mail de login* <small class="char-count" data-for="gn-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
            <input type="email" id="gn-email" name="email" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required>
          </label>
          <label>
            <span class="lbl-row">Senha (<?= LOGIN_PASS_MIN ?>–<?= LOGIN_PASS_MAX ?> caract.)* <small class="char-count" data-for="gn-pass">0/<?= LOGIN_PASS_MAX ?></small></span>
            <input type="password" id="gn-pass" name="password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
          </label>
          <div class="wiz-nav">
            <button type="button" class="btn btn-outline btn-sm" data-wprev="2">← Voltar</button>
            <button type="submit" class="btn btn-primary">Criar Salão e Perfil</button>
          </div>
        </div>
      </form>

      <a href="<?= url() ?>" class="muted small center" style="margin-top:18px">← Voltar à página inicial</a>
    </div>
  </div>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
<script>
function switchMode(m) {
  document.getElementById('box-login').hidden = m !== 'login';
  document.getElementById('box-new').hidden = m !== 'new';
  document.getElementById('tab-login').classList.toggle('active', m === 'login');
  document.getElementById('tab-new').classList.toggle('active', m === 'new');
}
if (location.hash === '#novo') switchMode('new');
</script>
</body>
</html>
