<div class="pro-split">
  <!-- Coluna esquerda: Escolha do visual/cores do site -->
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2>Visual e cores do sistema</h2>
        <p class="muted small">Escolha o tema de cores do seu painel e da navegação no site. Clique em uma cor para pré-visualizar na hora.</p>
      </div>
    </div>

    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="theme">

      <div class="theme-grid">
        <?php foreach ($themes as $key => $th):
          $pCol = $th['primary'] ?: $s['primary_color'];
          $dCol = $th['dark']    ?: $s['secondary_color'];
        ?>
          <label class="theme-card <?= $currentTheme === $key ? 'active' : '' ?>"
                 data-theme-preview
                 data-p="<?= e($pCol) ?>" data-prgb="<?= hex_rgb($pCol) ?>"
                 data-d="<?= e($dCol) ?>" data-drgb="<?= hex_rgb($dCol) ?>">
            <input type="radio" name="theme" value="<?= e($key) ?>" <?= $currentTheme === $key ? 'checked' : '' ?>>
            <span class="theme-dots">
              <i style="background:<?= e($pCol) ?>"></i>
              <i style="background:<?= e($dCol) ?>"></i>
            </span>
            <strong><?= e($th['label']) ?></strong>
          </label>
        <?php endforeach; ?>
      </div>

      <label class="check" style="background:#faf7f8;padding:14px;border-radius:10px;margin-top:6px">
        <input type="checkbox" name="apply_salon" value="1">
        <span>Aplicar esta cor também como identidade principal da vitrine do salão (<strong><?= e($s['name']) ?></strong>) para todos os visitantes</span>
      </label>

      <div style="display:flex;justify-content:flex-end">
        <button type="submit" class="btn btn-primary">Salvar Visual Escolhido</button>
      </div>
    </form>
  </section>

  <!-- Coluna direita: Segurança e Sessão Verificada -->
  <div class="stack">
    <section class="panel">
      <div class="panel-head"><h2>Segurança e senha de acesso</h2></div>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <label>
          <span class="lbl-row">Senha atual* <small class="char-count" data-for="ps-cur">0/<?= LOGIN_PASS_MAX ?></small></span>
          <input type="password" id="ps-cur" name="current_password" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
        </label>
        <label>
          <span class="lbl-row">Nova senha (<?= LOGIN_PASS_MIN ?>–<?= LOGIN_PASS_MAX ?> caract.)* <small class="char-count" data-for="ps-new">0/<?= LOGIN_PASS_MAX ?></small></span>
          <input type="password" id="ps-new" name="new_password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter required>
        </label>
        <button type="submit" class="btn btn-outline btn-block">Alterar Minha Senha</button>
      </form>
    </section>

    <section class="panel">
      <div class="panel-head"><h2>Sessão verificada</h2></div>
      <div style="display:grid;gap:10px;font-size:14px">
        <div style="display:flex;justify-content:space-between;padding-bottom:8px;border-bottom:1px solid var(--line)">
          <span class="muted">Profissional conectado</span>
          <strong><?= e($pro['name']) ?></strong>
        </div>
        <div style="display:flex;justify-content:space-between;padding-bottom:8px;border-bottom:1px solid var(--line)">
          <span class="muted">E-mail autenticado</span>
          <strong><?= e($pro['email']) ?></strong>
        </div>
        <div style="display:flex;justify-content:space-between">
          <span class="muted">Salão vinculado</span>
          <strong><?= e($s['name']) ?></strong>
        </div>
      </div>
    </section>
  </div>
</div>
