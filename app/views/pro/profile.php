<?php
$proLoc = trim(($pro['work_location'] ?: $s['address']) . ($pro['location_city'] ? ' · ' . $pro['location_city'] : ''));
?>
<div class="pro-split">
  <!-- Coluna esquerda: Formulário em 3 etapas ocupando o espaço principal -->
  <div class="stack">
    <section class="panel" data-wizard>
      <div class="panel-head">
        <h2>Editar perfil e localização</h2>
        <span class="tag" data-wlabel>Etapa 1 de 3</span>
      </div>

      <ol class="wiz-steps">
        <li class="active" data-wstep="1" data-free="1"><span>1</span>Sobre e especialidades</li>
        <li data-wstep="2" data-free="1"><span>2</span>Local do salão</li>
        <li data-wstep="3" data-free="1"><span>3</span>Contato e acesso</li>
      </ol>

      <form method="post" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?><input type="hidden" name="action" value="profile">

        <div class="wiz-pane active" data-wpane="1">
          <div class="photo-pick">
            <div class="avatar-xl" id="pro-self-preview">
              <?php if ($pro['photo']): ?><img src="<?= e(img_src($pro['photo'])) ?>" alt="">
              <?php else: ?><span><?= e(initials($pro['name'])) ?></span><?php endif; ?>
            </div>
            <div class="form">
              <label>Foto de perfil (upload)<input type="file" name="photo_file" accept="image/*" data-preview="pro-self-preview"></label>
              <label>ou link da imagem<input name="photo" value="<?= e($pro['photo']) ?>" placeholder="https://…"></label>
            </div>
          </div>

          <div class="form-row">
            <label>
              <span class="lbl-row">Nome completo* <small class="char-count" data-for="pf-name">0/<?= LOGIN_NAME_MAX ?></small></span>
              <input id="pf-name" name="name" value="<?= e($pro['name']) ?>" maxlength="<?= LOGIN_NAME_MAX ?>" data-counter required>
            </label>
            <label>
              <span class="lbl-row">Especialidade / Cargo* <small class="char-count" data-for="pf-role">0/80</small></span>
              <input id="pf-role" name="role_title" value="<?= e($pro['role_title']) ?>" maxlength="80" data-counter placeholder="Ex.: Hair Stylist & Visagista" required>
            </label>
          </div>

          <label>
            <span class="lbl-row">O que você faz (principais serviços e técnicas) <small class="char-count" data-for="pf-spec">0/180</small></span>
            <input id="pf-spec" name="specialties" value="<?= e($pro['specialties']) ?>" maxlength="180" data-counter placeholder="Ex.: Corte feminino, mechas, escova modelada e hidratação">
          </label>

          <label>
            <span class="lbl-row">Apresentação profissional <small class="char-count" data-for="pf-bio">0/500</small></span>
            <textarea id="pf-bio" name="bio" rows="3" maxlength="500" data-counter placeholder="Descreva sua experiência e diferenciais…"><?= e($pro['bio']) ?></textarea>
          </label>

          <div class="wiz-nav">
            <button type="submit" class="btn btn-outline btn-sm">Salvar</button>
            <button type="button" class="btn btn-primary" data-wnext="2">Continuar: Local do salão →</button>
          </div>
        </div>

        <div class="wiz-pane" data-wpane="2">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
            <p class="muted small">Endereço exibido para os clientes no site e no agendamento.</p>
            <?php if ($s['address']): ?>
              <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('pf-loc').value=<?= e(json_encode($s['address'])) ?>;document.getElementById('pf-loc').dispatchEvent(new Event('input'))">Usar endereço do salão</button>
            <?php endif; ?>
          </div>

          <label>
            <span class="lbl-row">Endereço, número e sala/estação <small class="char-count" data-for="pf-loc">0/180</small></span>
            <input id="pf-loc" name="work_location" value="<?= e($pro['work_location'] ?: $s['address']) ?>" maxlength="180" data-counter>
          </label>

          <label>
            <span class="lbl-row">Bairro e Cidade <small class="char-count" data-for="pf-city">0/80</small></span>
            <input id="pf-city" name="location_city" value="<?= e($pro['location_city']) ?>" maxlength="80" data-counter>
          </label>

          <label>
            <span class="lbl-row">Ponto de referência ou informações adicionais <small class="char-count" data-for="pf-notes">0/180</small></span>
            <textarea id="pf-notes" name="location_notes" rows="2" maxlength="180" data-counter><?= e($pro['location_notes']) ?></textarea>
          </label>

          <label class="check">
            <input type="checkbox" name="sync_salon_address" value="1">
            Atualizar também o endereço principal do salão (<?= e($s['name']) ?>)
          </label>

          <div class="wiz-nav">
            <button type="button" class="btn btn-outline" data-wprev="1">← Voltar</button>
            <button type="button" class="btn btn-primary" data-wnext="3">Continuar: Contato e acesso →</button>
          </div>
        </div>

        <div class="wiz-pane" data-wpane="3">
          <div class="form-row">
            <label>
              <span class="lbl-row">Telefone / WhatsApp <small class="char-count" data-for="pf-phone">0/<?= LOGIN_PHONE_MAX ?></small></span>
              <input id="pf-phone" name="phone" value="<?= e($pro['phone']) ?>" maxlength="<?= LOGIN_PHONE_MAX ?>" data-mask="phone" data-counter>
            </label>
            <label>Instagram profissional<input name="instagram" value="<?= e($pro['instagram']) ?>" maxlength="60" placeholder="@perfil"></label>
          </div>

          <label>
            <span class="lbl-row">E-mail de login* <small class="char-count" data-for="pf-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
            <input type="email" id="pf-email" name="email" value="<?= e($pro['email']) ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required>
          </label>

          <div class="wiz-nav">
            <button type="button" class="btn btn-outline" data-wprev="2">← Voltar</button>
            <button type="submit" class="btn btn-primary">Salvar Perfil</button>
          </div>
        </div>
      </form>
    </section>

    <section class="panel">
      <details>
        <summary style="cursor:pointer;font-weight:600;color:var(--dark)">Alterar senha de acesso</summary>
        <form method="post" class="filters" style="margin-top:16px">
          <?= csrf_field() ?><input type="hidden" name="action" value="password">
          <label>
            <span class="lbl-row">Senha atual <small class="char-count" data-for="pw-cur">0/<?= LOGIN_PASS_MAX ?></small></span>
            <input type="password" id="pw-cur" name="current_password" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
          </label>
          <label>
            <span class="lbl-row">Nova senha (<?= LOGIN_PASS_MIN ?>–<?= LOGIN_PASS_MAX ?> caract.) <small class="char-count" data-for="pw-new">0/<?= LOGIN_PASS_MAX ?></small></span>
            <input type="password" id="pw-new" name="new_password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
          </label>
          <button type="submit" class="btn btn-outline">Atualizar Senha</button>
        </form>
      </details>
    </section>
  </div>

  <!-- Coluna direita: Prévia em tempo real do cartão público no site -->
  <section class="panel sticky">
    <div class="panel-head">
      <h2>Prévia no site</h2>
      <a class="btn btn-sm btn-link" href="<?= s_url() ?>#equipe" target="_blank">Ver no site ↗</a>
    </div>
    <div class="pro-live-card">
      <div class="avatar-xl" style="width:110px;height:110px;margin:0 auto 14px" id="live-av">
        <?php if ($pro['photo']): ?><img src="<?= e(img_src($pro['photo'])) ?>" alt="">
        <?php else: ?><span><?= e(initials($pro['name'])) ?></span><?php endif; ?>
      </div>
      <h3 id="live-name" style="font-size:21px"><?= e($pro['name']) ?></h3>
      <span id="live-role" style="color:var(--primary);font-weight:600;font-size:14px"><?= e($pro['role_title']) ?></span>
      <p id="live-spec" style="margin-top:10px;font-weight:500;color:var(--dark)"><?= e($pro['specialties'] ?: 'Suas especialidades aparecerão aqui') ?></p>
      <p id="live-bio" class="muted small" style="margin-top:6px"><?= e($pro['bio']) ?></p>
      <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--line);font-size:13px;color:var(--muted);display:grid;gap:4px">
        <span id="live-loc"><?= e($proLoc ?: 'Endereço do salão') ?></span>
        <span><?= e(days_label($pro['work_days'])) ?> · <?= substr($pro['start_time'], 0, 5) ?> às <?= substr($pro['end_time'], 0, 5) ?></span>
      </div>
    </div>
  </section>
</div>
<script>
[['pf-name','live-name'],['pf-role','live-role'],['pf-spec','live-spec'],['pf-bio','live-bio']].forEach(([src,dst]) => {
  const i = document.getElementById(src), o = document.getElementById(dst);
  if (i && o) i.addEventListener('input', () => { o.textContent = i.value; });
});
const syncLoc = () => {
  const l = document.getElementById('pf-loc')?.value || '';
  const c = document.getElementById('pf-city')?.value || '';
  const out = document.getElementById('live-loc');
  if (out) out.textContent = [l, c].filter(Boolean).join(' · ') || 'Endereço do salão';
};
document.getElementById('pf-loc')?.addEventListener('input', syncLoc);
document.getElementById('pf-city')?.addEventListener('input', syncLoc);
</script>
