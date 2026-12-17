<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } if ($edit): ?>
<section class="panel">
  <div class="panel-head"><h2><?= $edit['id'] ? 'Editar profissional' : 'Novo profissional' ?></h2><a href="<?= s_url('admin/profissionais') ?>" class="btn btn-sm btn-link">← Voltar</a></div>
  <form method="post" enctype="multipart/form-data" class="form form-cols">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <div class="form">
      <div class="photo-pick">
        <div class="avatar-xl" id="pro-preview"><?php if ($edit['photo']): ?><img src="<?= e(img_src($edit['photo'])) ?>" alt=""><?php else: ?><span><?= e(initials($edit['name'] ?: 'N P')) ?></span><?php endif; ?></div>
        <div class="form">
          <label>Foto (upload)<input type="file" name="photo_file" accept="image/*" data-preview="pro-preview"></label>
          <label>ou URL da foto<input name="photo" value="<?= e($edit['photo']) ?>" placeholder="https://…"></label>
        </div>
      </div>
      <div class="form-row">
        <label>Nome*<input name="name" value="<?= e($edit['name']) ?>" maxlength="<?= LOGIN_NAME_MAX ?>" required></label>
        <label>Função<input name="role_title" value="<?= e($edit['role_title']) ?>" maxlength="120" placeholder="Ex.: Cabeleireira"></label>
      </div>
      <div class="form-row">
        <label>O que faz (especialidades)<input name="specialties" value="<?= e($edit['specialties'] ?? '') ?>" maxlength="255" placeholder="Cortes, escova, mechas…"></label>
        <label>Local do salão / atendimento<input name="work_location" value="<?= e($edit['work_location'] ?? '') ?>" maxlength="255"></label>
      </div>
      <label>Mini bio (aparece no site)<textarea name="bio" rows="3"><?= e($edit['bio']) ?></textarea></label>
      <div class="form-row">
        <label>Telefone<input name="phone" value="<?= e($edit['phone']) ?>" maxlength="<?= LOGIN_PHONE_MAX ?>" data-mask="phone"></label>
        <label>Comissão (%)<input type="number" name="commission" min="0" max="100" step="0.5" value="<?= e($edit['commission']) ?>"></label>
      </div>
      <div class="form-row">
        <label>E-mail de acesso (Área do Profissional)<input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>"></label>
        <label>Definir/trocar senha (<?= LOGIN_PASS_MIN ?>–<?= LOGIN_PASS_MAX ?> caract.)<input type="password" name="new_password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" placeholder="<?= $edit['id'] ? 'Em branco = manter' : 'Opcional' ?>"></label>
      </div>
    </div>
    <div class="form">
      <fieldset>
        <legend>Jornada de trabalho</legend>
        <div class="form-row">
          <label>Início<input type="time" name="start_time" value="<?= e(substr($edit['start_time'], 0, 5)) ?>"></label>
          <label>Fim<input type="time" name="end_time" value="<?= e(substr($edit['end_time'], 0, 5)) ?>"></label>
        </div>
        <div class="days-pick">
          <?php $wd = days_list($edit['work_days']); for ($d = 0; $d <= 6; $d++): ?>
            <label><input type="checkbox" name="work_days[]" value="<?= $d ?>" <?= in_array($d, $wd, true) ? 'checked' : '' ?>><span><?= weekday_name($d, true) ?></span></label>
          <?php endfor; ?>
        </div>
      </fieldset>
      <fieldset>
        <legend>Serviços que realiza</legend>
        <div class="svc-pick">
          <?php foreach ($services as $sv): ?>
            <label class="check"><input type="checkbox" name="services[]" value="<?= $sv['id'] ?>" <?= in_array($sv['id'], $editServices) ? 'checked' : '' ?>> <?= e($sv['name']) ?> <small class="muted"><?= e($sv['category']) ?></small></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <label class="check"><input type="checkbox" name="active" value="1" <?= $edit['active'] ? 'checked' : '' ?>> Ativo(a) – aparece no site e na agenda</label>
      <button class="btn btn-primary btn-block">Salvar profissional</button>
    </div>
  </form>
  <?php if ($edit['id']): ?>
    <form method="post" onsubmit="return confirm('Remover este profissional?')" class="mt-sm">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
      <button class="btn btn-link danger btn-sm">Remover profissional</button>
    </form>
  <?php endif; ?>
</section>
<?php else: ?>
<div class="toolbar">
  <p class="muted">Gerencie a equipe, horários de trabalho e serviços de cada profissional.</p>
  <a class="btn btn-primary" href="?editar=novo">+ Novo profissional</a>
</div>
<div class="pro-cards">
  <?php foreach ($pros as $p): ?>
    <div class="pro-card <?= $p['active'] ? '' : 'inactive' ?>">
      <div class="avatar-xl"><?php if ($p['photo']): ?><img src="<?= e(img_src($p['photo'])) ?>" alt=""><?php else: ?><span><?= e(initials($p['name'])) ?></span><?php endif; ?></div>
      <h3><?= e($p['name']) ?> <?php if (!$p['active']): ?><small class="tag">inativo</small><?php endif; ?></h3>
      <span class="muted"><?= e($p['role_title']) ?></span>
      <div class="pro-meta">
        <div><b><?= (int)$p['month_count'] ?></b><span>atend. no mês</span></div>
        <div><b><?= money($p['month_rev']) ?></b><span>faturado</span></div>
      </div>
      <p class="small muted"><?= e(days_label($p['work_days'])) ?> · <?= substr($p['start_time'], 0, 5) ?>–<?= substr($p['end_time'], 0, 5) ?></p>
      <a class="btn btn-outline btn-sm" href="?editar=<?= $p['id'] ?>">Editar</a>
    </div>
  <?php endforeach; ?>
  <?php if (!$pros): ?><p class="empty">Nenhum profissional cadastrado.</p><?php endif; ?>
</div>
<?php endif; ?>
