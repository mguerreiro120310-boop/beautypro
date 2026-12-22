<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>

<section class="panel" style="max-width:620px">
  <div class="panel-head">
    <div>
      <h2 style="font-size:17px">Credenciais do Admin Geral</h2>
      <p class="small muted">Altere seu nome, e-mail de login ou senha de controle total do sistema.</p>
    </div>
  </div>

  <form method="post" action="<?= url('admin/conta') ?>" class="form">
    <?= csrf_field() ?>

    <label>Seu Nome *
      <input name="name" required minlength="2" maxlength="<?= LOGIN_NAME_MAX ?>" value="<?= e($super['name']) ?>">
    </label>

    <label>E-mail de Login do Admin Geral *
      <input type="email" name="email" required maxlength="<?= LOGIN_EMAIL_MAX ?>" value="<?= e($super['email']) ?>">
    </label>

    <hr style="border:0;border-top:1px solid var(--line);margin:6px 0">

    <label>Nova Senha (deixe em branco se não quiser mudar a senha)
      <input type="password" name="new_password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" placeholder="Nova senha (6 a 20 caracteres)">
    </label>

    <label>Confirme sua Senha Atual para Salvar *
      <input type="password" name="current_password" required maxlength="<?= LOGIN_PASS_MAX ?>" placeholder="Digite sua senha atual">
    </label>

    <button type="submit" class="btn btn-primary">Salvar Minhas Credenciais</button>
  </form>
</section>
