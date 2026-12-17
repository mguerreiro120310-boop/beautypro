<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<div class="center-screen">
  <div class="error-box">
    <div class="error-code">Ops!</div>
    <p><?= e($msg ?? 'Página não encontrada') ?></p>
    <a class="btn btn-primary" href="<?= url() ?>">Voltar ao início</a>
  </div>
</div>
