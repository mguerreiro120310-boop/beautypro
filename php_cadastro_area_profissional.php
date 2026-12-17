<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cadastro Profissional · <?= e($s['name']) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style>:root{--primary:<?= e($s['primary_color']) ?>;--primary-rgb:<?= hex_rgb($s['primary_color']) ?>;--dark:<?= e($s['secondary_color']) ?>;--dark-rgb:<?= hex_rgb($s['secondary_color']) ?>}</style>
</head>
<body>
<div class="login-screen">
  <div class="login-art" style="background-image:linear-gradient(160deg, rgba(var(--dark-rgb),.92), rgba(var(--primary-rgb),.78)), url('<?= e(img_src($s['hero_image'], 'https://images.unsplash.com/photo-1521590832167-7bcbfaa6381f?w=1400&q=80')) ?>')">
    <div>
      <span class="login-tag"><?= e($s['name']) ?></span>
      <h1>Cadastro de Profissional</h1>
      <p>Preencha em 3 etapas rápidas: especialidades, local de atendimento e dados de acesso.</p>
    </div>
  </div>
  <div class="login-form-wrap">
    <form method="post" class="login-form form" style="width:min(440px,100%)" data-wizard>
      <div style="display:flex;justify-content:space-between;align-items:center">
        <h2>Novo Profissional</h2>
        <span class="tag" data-wlabel>Etapa 1 de 3</span>
      </div>
      <?php if ($errors): ?><div class="flash flash-error"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
      <?= csrf_field() ?>

      <ol class="wiz-steps">
        <li class="active" data-wstep="1"><span>1</span>Perfil</li>
        <li data-wstep="2"><span>2</span>Local</li>
        <li data-wstep="3"><span>3</span>Acesso</li>
      </ol>

      <div class="wiz-pane active" data-wpane="1">
        <label>
          <span class="lbl-row">Nome completo* <small class="char-count" data-for="pc-name">0/<?= LOGIN_NAME_MAX ?></small></span>
          <input id="pc-name" name="name" value="<?= old('name') ?>" maxlength="<?= LOGIN_NAME_MAX ?>" data-counter required>
        </label>
        <label>Cargo / Especialidade*
          <input name="role_title" value="<?= old('role_title') ?>" maxlength="80" placeholder="Ex.: Hair Stylist, Nail Designer" required>
        </label>
        <label>O que você faz (serviços principais)
          <input name="specialties" value="<?= old('specialties') ?>" maxlength="160" placeholder="Ex.: Cortes, coloração, escova…">
        </label>
        <button type="button" class="btn btn-primary btn-block" data-wnext="2">Continuar →</button>
      </div>

      <div class="wiz-pane" data-wpane="2">
        <label>Endereço / Sala de atendimento
          <input name="work_location" value="<?= old('work_location', $s['address']) ?>" maxlength="160">
        </label>
        <label>Bairro e Cidade
          <input name="location_city" value="<?= old('location_city') ?>" maxlength="80">
        </label>
        <label>
          <span class="lbl-row">Telefone / WhatsApp <small class="char-count" data-for="pc-phone">0/<?= LOGIN_PHONE_MAX ?></small></span>
          <input id="pc-phone" name="phone" value="<?= old('phone') ?>" maxlength="<?= LOGIN_PHONE_MAX ?>" data-mask="phone" data-counter>
        </label>
        <div class="wiz-nav">
          <button type="button" class="btn btn-outline btn-sm" data-wprev="1">← Voltar</button>
          <button type="button" class="btn btn-primary" data-wnext="3">Continuar →</button>
        </div>
      </div>

      <div class="wiz-pane" data-wpane="3">
        <label>
          <span class="lbl-row">E-mail de login* <small class="char-count" data-for="pc-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
          <input type="email" id="pc-email" name="email" value="<?= old('email') ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required>
        </label>
        <div class="form-row">
          <label>
            <span class="lbl-row">Senha* <small class="char-count" data-for="pc-pass">0/<?= LOGIN_PASS_MAX ?></small></span>
            <input type="password" id="pc-pass" name="password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
          </label>
          <label>
            <span class="lbl-row">Confirmar* <small class="char-count" data-for="pc-pass2">0/<?= LOGIN_PASS_MAX ?></small></span>
            <input type="password" id="pc-pass2" name="password_confirm" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
          </label>
        </div>
        <div class="wiz-nav">
          <button type="button" class="btn btn-outline btn-sm" data-wprev="2">← Voltar</button>
          <button type="submit" class="btn btn-primary">Concluir Cadastro</button>
        </div>
      </div>

      <p class="small center muted">Já possui cadastro? <a href="<?= s_url('profissional/entrar') ?>">Entrar</a></p>
    </form>
  </div>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
