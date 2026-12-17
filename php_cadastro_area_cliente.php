<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<section class="auth-wrap">
  <div class="auth-card">
    <span class="eyebrow" id="wiz-label">Etapa 1 de 2</span>
    <h1>Criar conta</h1>
    <p class="muted">Preencha seus dados para agendar e consultar horários.</p>
    <?php if ($errors): ?><div class="alert alert-error"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>

    <form method="post" class="form" data-wizard>
      <?= csrf_field() ?>
      <ol class="mini-steps">
        <li class="active" data-wstep="1"><span>1</span>Dados pessoais</li>
        <li data-wstep="2"><span>2</span>Dados de acesso</li>
      </ol>

      <div class="wiz-pane active" data-wpane="1">
        <label>
          <span class="lbl-row">Nome completo* <small class="char-count" data-for="rg-name">0/<?= LOGIN_NAME_MAX ?></small></span>
          <input id="rg-name" name="name" value="<?= old('name') ?>" maxlength="<?= LOGIN_NAME_MAX ?>" data-counter required>
        </label>
        <label>
          <span class="lbl-row">Telefone / WhatsApp* <small class="char-count" data-for="rg-phone">0/<?= LOGIN_PHONE_MAX ?></small></span>
          <input id="rg-phone" name="phone" value="<?= old('phone') ?>" placeholder="(11) 99999-9999" maxlength="<?= LOGIN_PHONE_MAX ?>" data-mask="phone" data-counter required>
        </label>
        <button type="button" class="btn btn-primary btn-block" data-wnext="2">Continuar →</button>
      </div>

      <div class="wiz-pane" data-wpane="2">
        <label>
          <span class="lbl-row">E-mail* <small class="char-count" data-for="rg-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
          <input type="email" id="rg-email" name="email" value="<?= old('email') ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required>
        </label>
        <div class="form-row">
          <label>
            <span class="lbl-row">Senha* <small class="char-count" data-for="rg-pass">0/<?= LOGIN_PASS_MAX ?></small></span>
            <input type="password" id="rg-pass" name="password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
          </label>
          <label>
            <span class="lbl-row">Confirmar senha* <small class="char-count" data-for="rg-pass2">0/<?= LOGIN_PASS_MAX ?></small></span>
            <input type="password" id="rg-pass2" name="password_confirm" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
          </label>
        </div>
        <div class="step-nav" style="margin-top:8px">
          <button type="button" class="btn btn-outline btn-sm" data-wprev="1">← Voltar</button>
          <button type="submit" class="btn btn-primary">Finalizar Cadastro</button>
        </div>
      </div>
    </form>

    <p class="auth-alt">Já possui conta? <a href="<?= s_url('entrar') ?>">Entrar</a></p>
  </div>
</section>
