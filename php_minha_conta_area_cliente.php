<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
$tab = in_array($activeTab ?? 'servicos', ['servicos', 'perfil', 'configuracoes'], true) ? $activeTab : 'servicos';
$doneCount = count(array_filter($rows, fn($r) => $r['status'] === 'concluido'));
$totalSpent = array_sum(array_map(fn($r) => $r['status'] === 'concluido' ? (float)$r['price'] : 0, $rows));
?>
<section class="page-head page-head-sm">
  <div class="container account-head">
    <div style="display:flex;align-items:center;gap:16px">
      <div class="avatar" style="width:62px;height:62px;margin:0;border:2px solid var(--primary)">
        <?php if (!empty($client['photo'])): ?><img src="<?= e(img_src($client['photo'])) ?>" alt="">
        <?php else: ?><?= e(initials($client['name'])) ?><?php endif; ?>
      </div>
      <div>
        <span class="eyebrow">Conta Verificada · Cliente</span>
        <h1 style="font-size:clamp(26px,3.5vw,36px)"><?= e($client['name']) ?></h1>
        <p style="margin-top:2px"><?= e($client['email']) ?><?= $client['phone'] ? ' · ' . e($client['phone']) : '' ?></p>
      </div>
    </div>
    <div class="account-actions">
      <a href="<?= url() ?>#saloes" class="btn btn-outline">← Escolher Salão</a>
      <a href="<?= s_url('agendar') ?>" class="btn btn-primary">+ Solicitar Serviço</a>
      <a href="<?= url('logout.php') ?>" class="btn btn-outline">Sair</a>
    </div>
  </div>
</section>

<section class="section section-tight">
  <div class="container" data-tabs>
    <div class="cat-pills" style="justify-content:flex-start;margin-bottom:28px;border-bottom:1px solid var(--line);padding-bottom:16px">
      <button type="button" class="pill <?= $tab === 'servicos' ? 'active' : '' ?>" data-tab-btn="servicos">Serviços Solicitados (<?= count($rows) ?>)</button>
      <button type="button" class="pill <?= $tab === 'perfil' ? 'active' : '' ?>" data-tab-btn="perfil">Meu Perfil</button>
      <button type="button" class="pill <?= $tab === 'configuracoes' ? 'active' : '' ?>" data-tab-btn="configuracoes">Configurações de Visual</button>
    </div>

    <!-- ABA 1: SERVIÇOS SOLICITADOS -->
    <div data-tab-pane="servicos" <?= $tab === 'servicos' ? '' : 'hidden' ?>>
      <?php if (!empty($allSalons) && count($allSalons) > 1): ?>
      <div class="card" style="margin-bottom:22px;padding:18px 22px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;background:var(--soft)">
        <div>
          <strong style="font-size:15px">Sua conta vale em todos os salões</strong>
          <p class="small muted" style="margin:2px 0 0">Alterne livremente entre os salões parceiros sem precisar fazer outro login:</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <?php foreach ($allSalons as $sl): ?>
            <a href="<?= url($sl['slug']) ?>" class="btn btn-sm <?= (int)$sl['id'] === (int)$s['id'] ? 'btn-primary' : 'btn-outline' ?>">
              <?= e($sl['name']) ?><?= (int)$sl['id'] === (int)$s['id'] ? ' (atual)' : ' →' ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="client-stats">
        <div class="card client-stat"><span>Solicitações ativas</span><strong><?= count($upcoming) ?></strong></div>
        <div class="card client-stat"><span>Serviços concluídos</span><strong><?= $doneCount ?></strong></div>
        <div class="card client-stat"><span>Total investido</span><strong><?= money($totalSpent) ?></strong></div>
      </div>

      <h2 class="h-sm" style="margin-top:28px">Próximos serviços agendados</h2>
      <?php if (!$upcoming): ?>
        <div class="empty-card" style="margin-bottom:28px">
          <p>Você não possui serviços agendados para os próximos dias.</p>
          <a href="<?= s_url('agendar') ?>" class="btn btn-primary">Solicitar Novo Serviço</a>
        </div>
      <?php endif; ?>

      <?php foreach ($upcoming as $a):
        $aSlug = $a['salon_slug'] ?? $s['slug'];
        $aSalonName = $a['salon_name'] ?? $s['name'];
        $loc = trim(($a['pro_location'] ?: ($a['salon_address'] ?? $s['address'])) . ($a['pro_city'] ? ' · ' . $a['pro_city'] : ''));
      ?>
        <div class="appt-card">
          <div class="appt-date">
            <strong><?= date('d', strtotime($a['start_at'])) ?></strong>
            <span><?= ['jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'][(int)date('n', strtotime($a['start_at'])) - 1] ?></span>
          </div>
          <div class="appt-info">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
              <h3><?= e($a['service_name']) ?></h3>
              <span class="badge badge-<?= e($a['status']) ?>"><?= status_label($a['status']) ?></span>
              <a href="<?= url($aSlug) ?>" class="badge" style="background:var(--soft);color:var(--primary);text-decoration:none"><?= e($aSalonName) ?></a>
            </div>
            <p><?= weekday_name((int)date('w', strtotime($a['start_at']))) ?>, <?= dt_br($a['start_at'], 'd/m/Y') ?> das <?= dt_br($a['start_at'], 'H:i') ?> às <?= dt_br($a['end_at'], 'H:i') ?> (<?= (int)$a['duration_min'] ?> min)</p>
            <p style="margin-top:2px">Profissional: <a href="<?= url($aSlug . '/equipe/' . (int)$a['professional_id']) ?>"><strong><?= e($a['pro_name']) ?></strong></a><?= $loc ? ' · Local: ' . e($loc) : '' ?></p>
            <strong style="color:var(--dark);font-size:16px"><?= money($a['price']) ?></strong>
          </div>
          <?php if (strtotime($a['start_at']) > time()): ?>
          <div class="appt-actions">
            <a class="btn btn-outline btn-sm" href="<?= url($aSlug . '/agendar?remarcar=' . $a['id']) ?>">Remarcar</a>
            <form method="post" action="<?= s_url('minha-conta/cancelar') ?>" onsubmit="return confirm('Confirmar o cancelamento deste serviço solicitado?')">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
              <button type="submit" class="btn btn-link danger btn-sm">Cancelar solicitação</button>
            </form>
          </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <?php if ($history): ?>
        <h2 class="h-sm" style="margin-top:32px">Histórico de serviços solicitados</h2>
        <div class="history">
          <?php foreach ($history as $a): $aSlug = $a['salon_slug'] ?? $s['slug']; ?>
            <div class="history-row">
              <span><strong><?= dt_br($a['start_at'], 'd/m/Y') ?></strong> · <?= dt_br($a['start_at'], 'H:i') ?></span>
              <span><strong><?= e($a['service_name']) ?></strong> · <?= e($a['pro_name']) ?> · <em><?= e($a['salon_name'] ?? $s['name']) ?></em> (<?= money($a['price']) ?>)</span>
              <span class="badge badge-<?= e($a['status']) ?>"><?= status_label($a['status']) ?></span>
              <a class="btn btn-outline btn-sm" href="<?= url($aSlug . '/agendar?servico=' . $a['service_id']) ?>">Solicitar novamente</a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- ABA 2: MEU PERFIL -->
    <div data-tab-pane="perfil" <?= $tab === 'perfil' ? '' : 'hidden' ?>>
      <div class="account-split">
        <div class="card">
          <h2 class="h-sm">Informações do Perfil</h2>
          <form method="post" action="<?= s_url('minha-conta/perfil') ?>" enctype="multipart/form-data" class="form">
            <?= csrf_field() ?>
            <div style="display:flex;align-items:center;gap:18px">
              <div class="avatar" style="width:76px;height:76px;margin:0" id="cl-photo-prev">
                <?php if (!empty($client['photo'])): ?><img src="<?= e(img_src($client['photo'])) ?>" alt="">
                <?php else: ?><?= e(initials($client['name'])) ?><?php endif; ?>
              </div>
              <label style="flex:1">Foto de perfil (opcional)
                <input type="file" name="photo_file" accept="image/*" data-preview="cl-photo-prev">
              </label>
            </div>

            <div class="form-row">
              <label>
                <span class="lbl-row">Nome completo* <small class="char-count" data-for="ac-name">0/<?= LOGIN_NAME_MAX ?></small></span>
                <input id="ac-name" name="name" value="<?= e($client['name']) ?>" maxlength="<?= LOGIN_NAME_MAX ?>" data-counter required>
              </label>
              <label>
                <span class="lbl-row">E-mail de login* <small class="char-count" data-for="ac-email">0/<?= LOGIN_EMAIL_MAX ?></small></span>
                <input type="email" id="ac-email" name="email" value="<?= e($client['email']) ?>" maxlength="<?= LOGIN_EMAIL_MAX ?>" data-counter required>
              </label>
            </div>

            <div class="form-row">
              <label>
                <span class="lbl-row">Telefone / WhatsApp <small class="char-count" data-for="ac-phone">0/<?= LOGIN_PHONE_MAX ?></small></span>
                <input id="ac-phone" name="phone" value="<?= e($client['phone']) ?>" maxlength="<?= LOGIN_PHONE_MAX ?>" data-mask="phone" data-counter>
              </label>
              <label>Data de nascimento
                <input type="date" name="birthdate" value="<?= e($client['birthdate'] ?? '') ?>">
              </label>
            </div>

            <label>
              <span class="lbl-row">Preferências ou observações para atendimento <small class="char-count" data-for="ac-notes">0/300</small></span>
              <textarea id="ac-notes" name="notes" rows="3" maxlength="300" data-counter placeholder="Ex.: alergia a produtos específicos, preferências de horário ou atendimento…"><?= e($client['notes'] ?? '') ?></textarea>
            </label>

            <hr style="border:0;border-top:1px solid var(--line)">
            <p class="small muted">Preencha abaixo apenas se desejar alterar sua senha de acesso:</p>
            <div class="form-row">
              <label>
                <span class="lbl-row">Senha atual <small class="char-count" data-for="ac-curpw">0/<?= LOGIN_PASS_MAX ?></small></span>
                <input type="password" id="ac-curpw" name="current_password" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter>
              </label>
              <label>
                <span class="lbl-row">Nova senha (<?= LOGIN_PASS_MIN ?>–<?= LOGIN_PASS_MAX ?> caract.) <small class="char-count" data-for="ac-newpw">0/<?= LOGIN_PASS_MAX ?></small></span>
                <input type="password" id="ac-newpw" name="new_password" minlength="<?= LOGIN_PASS_MIN ?>" maxlength="<?= LOGIN_PASS_MAX ?>" data-counter>
              </label>
            </div>

            <button type="submit" class="btn btn-primary">Salvar Informações do Perfil</button>
          </form>
        </div>

        <div class="card">
          <h2 class="h-sm">Resumo da Conta</h2>
          <p class="muted small">Seus dados ficam vinculados com segurança à unidade <strong><?= e($s['name']) ?></strong> para facilitar seus próximos agendamentos.</p>
          <div style="margin-top:18px;display:grid;gap:12px;font-size:14px">
            <div style="display:flex;justify-content:space-between;padding-bottom:10px;border-bottom:1px solid var(--line)">
              <span class="muted">Cliente desde</span>
              <strong><?= dt_br($client['created_at'], 'd/m/Y') ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between;padding-bottom:10px;border-bottom:1px solid var(--line)">
              <span class="muted">Visual escolhido</span>
              <strong><?= e($themes[$currentTheme]['label'] ?? 'Padrão do Salão') ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between">
              <span class="muted">Total de solicitações</span>
              <strong><?= count($rows) ?> serviço(s)</strong>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ABA 3: CONFIGURAÇÕES (VISUAL DO SITE) -->
    <div data-tab-pane="configuracoes" <?= $tab === 'configuracoes' ? '' : 'hidden' ?>>
      <div class="card">
        <h2 class="h-sm">Escolha o visual do site</h2>
        <p class="muted" style="margin-bottom:20px">Selecione a paleta de cores de sua preferência. Ao clicar em uma opção você já vê o resultado na hora.</p>

        <form method="post" action="<?= s_url('minha-conta/tema') ?>">
          <?= csrf_field() ?>
          <div class="theme-grid">
            <?php foreach ($themes as $key => $th):
              $pCol = $th['primary'] ?: $s['primary_color'];
              $dCol = $th['dark']    ?: $s['secondary_color'];
            ?>
              <label class="theme-card <?= $currentTheme === $key ? 'active' : '' ?>"
                     data-theme-preview
                     data-p="<?= e($pCol) ?>" data-prgb="<?= hex_rgb($pCol) ?>"
                     data-d="<?= e($dCol) ?>" data-drgb="<?= hex_rgb($dCol) ?>"
                     data-bg="<?= e($th['bg']) ?>" data-soft="<?= e($th['soft']) ?>" data-line="<?= e($th['line']) ?>">
                <input type="radio" name="theme" value="<?= e($key) ?>" <?= $currentTheme === $key ? 'checked' : '' ?>>
                <span class="theme-dots">
                  <i style="background:<?= e($pCol) ?>"></i>
                  <i style="background:<?= e($dCol) ?>"></i>
                </span>
                <strong><?= e($th['label']) ?></strong>
              </label>
            <?php endforeach; ?>
          </div>

          <div style="margin-top:24px;display:flex;justify-content:flex-end">
            <button type="submit" class="btn btn-primary">Salvar Visual Escolhido</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>
