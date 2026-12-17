<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<section class="auth-wrap">
  <div class="auth-card">
    <span class="eyebrow">Área do Cliente</span>
    <h1>Login do cliente</h1>
    <p class="muted">Acesse seus serviços solicitados, altere seu perfil e personalize o site em <?= e($s['name']) ?>.</p>

    <?php if (!empty($ident)): ?>
      <div class="alert" style="background:var(--soft);border-left:4px solid var(--primary);font-size:13.5px">
        <strong>Verificação de acesso:</strong> sessão ativa como <strong><?= e($ident['role_label']) ?> (<?= e($ident['name']) ?>)</strong>.
        Para acessar como cliente, entre abaixo com uma conta de cliente ou <a href="<?= e($ident['logout_url'] . '?voltar=' . urlencode(s_url('entrar'))) ?>">encerre a sessão atual</a>.
      </div>
    <?php endif; ?>

    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>
        <span class="lbl-row">E-mail <small class="char-count" data-for="cl-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
        <input type="email" id="cl-email" name="email" value="<?= old('email') ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required autofocus>
      </label>
      <label>
        <span class="lbl-row">Senha <small class="char-count" data-for="cl-pass">0/<?= LOGIN_PASS_MAX ?></small></span>
        <input type="password" id="cl-pass" name="password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
      </label>
      <button type="submit" class="btn btn-primary btn-block">Entrar como Cliente</button>
    </form>
    <p class="auth-alt">Ainda não possui conta? <a href="<?= s_url('cadastro') ?>">Criar conta de cliente</a></p>
    <p class="auth-alt" style="margin-top:8px;font-size:13.5px">Faz parte da equipe? <a href="<?= s_url('profissional/entrar') ?>">Login do Profissional →</a></p>
  </div>
</section>
