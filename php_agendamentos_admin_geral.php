<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
$statusOpts = ['agendado', 'confirmado', 'concluido', 'faltou', 'cancelado'];
?>

<?php if ($showForm): ?>
<section class="panel edit-highlight">
  <div class="panel-head">
    <div>
      <h2 style="font-size:17px">Registrar Novo Agendamento</h2>
      <p class="small muted">Escolha o salão para filtrar automaticamente seus serviços e profissionais.</p>
    </div>
    <a class="btn btn-sm btn-outline" href="<?= url('admin/agendamentos') ?>">✕ Fechar formulário</a>
  </div>

  <form method="post" action="<?= url('admin/agendamentos') ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">

    <div class="grid-2">
      <label>Salão *
        <select name="salon_id" id="adm-ap-salon" required>
          <?php foreach ($salons as $sl): ?>
            <option value="<?= (int)$sl['id'] ?>"><?= e($sl['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Cliente *
        <select name="client_id" required>
          <?php foreach ($allCls as $cl): ?>
            <option value="<?= (int)$cl['id'] ?>"><?= e($cl['name']) ?><?= $cl['email'] ? ' (' . e($cl['email']) . ')' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>

    <div class="grid-2">
      <label>Serviço *
        <select name="service_id" id="adm-ap-service" required>
          <?php foreach ($allServs as $sv): ?>
            <option value="<?= (int)$sv['id'] ?>" data-salon="<?= (int)$sv['salon_id'] ?>">
              <?= e($sv['name']) ?> — <?= money($sv['price']) ?> (<?= (int)$sv['duration_min'] ?> min)
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Profissional *
        <select name="professional_id" id="adm-ap-pro" required>
          <?php foreach ($allPros as $pr): ?>
            <option value="<?= (int)$pr['id'] ?>" data-salon="<?= (int)$pr['salon_id'] ?>">
              <?= e($pr['name']) ?><?= $pr['role_title'] ? ' — ' . e($pr['role_title']) : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>

    <div class="grid-2">
      <div class="grid-2" style="gap:10px">
        <label>Data *
          <input type="date" name="date" required value="<?= date('Y-m-d') ?>">
        </label>
        <label>Horário *
          <input type="time" name="time" required value="10:00">
        </label>
      </div>
      <div class="grid-2" style="gap:10px">
        <label>Status Inicial
          <select name="status">
            <?php foreach ($statusOpts as $o): ?>
              <option value="<?= $o ?>" <?= $o === 'confirmado' ? 'selected' : '' ?>><?= status_label($o) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Observações
          <input name="notes" maxlength="200" placeholder="Opcional">
        </label>
      </div>
    </div>

    <div class="btn-group-row" style="justify-content:flex-end;margin-top:6px">
      <a class="btn btn-outline" href="<?= url('admin/agendamentos') ?>">Cancelar</a>
      <button type="submit" class="btn btn-primary">Salvar Agendamento</button>
    </div>
  </form>

  <script>
    (function () {
      const sSel = document.getElementById('adm-ap-salon');
      const svSel = document.getElementById('adm-ap-service');
      const prSel = document.getElementById('adm-ap-pro');
      if (!sSel || !svSel || !prSel) return;
      function syncBySalon() {
        const sid = sSel.value;
        [svSel, prSel].forEach(sel => {
          let firstVisible = null;
          Array.from(sel.options).forEach(opt => {
            const match = opt.dataset.salon === sid;
            opt.hidden = !match;
            opt.disabled = !match;
            if (match && !firstVisible) firstVisible = opt;
          });
          if (sel.selectedOptions[0]?.disabled && firstVisible) sel.value = firstVisible.value;
        });
      }
      sSel.addEventListener('change', syncBySalon);
      syncBySalon();
    })();
  </script>
</section>
<?php endif; ?>

<section class="panel">
  <div class="toolbar">
    <form class="filters" method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;flex:1">
      <label>Salão
        <select name="salao">
          <option value="0">Todos os salões</option>
          <?php foreach ($salons as $sl): ?>
            <option value="<?= (int)$sl['id'] ?>" <?= $salonF == $sl['id'] ? 'selected' : '' ?>><?= e($sl['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Status
        <select name="status">
          <option value="">Todos os status</option>
          <?php foreach ($statusOpts as $o): ?>
            <option value="<?= $o ?>" <?= $statusF === $o ? 'selected' : '' ?>><?= status_label($o) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label style="flex:1 1 200px">Buscar
        <input type="search" name="busca" value="<?= e($search) ?>" placeholder="Cliente, profissional ou serviço…">
      </label>
      <button type="submit" class="btn btn-outline">Filtrar</button>
      <?php if ($salonF || $statusF !== '' || $search !== ''): ?><a href="<?= url('admin/agendamentos') ?>" class="btn btn-link btn-sm">Limpar</a><?php endif; ?>
    </form>
    <?php if (!$showForm): ?>
      <a class="btn btn-primary" href="<?= url('admin/agendamentos?novo=1') ?>">+ Novo Agendamento</a>
    <?php endif; ?>
  </div>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2 style="font-size:17px">Todos os Agendamentos (<?= count($rows) ?>)</h2>
      <p class="small muted">Confirme, conclua, cancele em 1 clique ou exclua registros.</p>
    </div>
  </div>

  <?php if (!$rows): ?>
    <p class="empty">Nenhum agendamento encontrado.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Data / Horário</th>
            <th>Salão</th>
            <th>Cliente</th>
            <th>Serviço & Profissional</th>
            <th>Valor</th>
            <th>Status Atual</th>
            <th>Ações Rápidas</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $a): ?>
            <tr>
              <td><strong><?= dt_br($a['start_at'], 'd/m/Y') ?></strong><br><small class="muted"><?= dt_br($a['start_at'], 'H:i') ?> às <?= dt_br($a['end_at'], 'H:i') ?></small></td>
              <td><strong><?= e($a['salon_name']) ?></strong></td>
              <td><?= e($a['client_name']) ?></td>
              <td><strong><?= e($a['service_name']) ?></strong><br><small class="muted">com <?= e($a['pro_name']) ?></small></td>
              <td><strong><?= money($a['price']) ?></strong></td>
              <td><span class="badge badge-<?= e($a['status']) ?>"><?= status_label($a['status']) ?></span></td>
              <td>
                <div class="btn-group-row">
                  <?php if ($a['status'] !== 'concluido'): ?>
                    <form method="post" style="display:inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="status">
                      <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                      <input type="hidden" name="status" value="concluido">
                      <button type="submit" class="btn btn-sm btn-ok-soft" title="Marcar como Concluído">✓ Concluir</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" style="display:inline-flex;gap:4px;align-items:center">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="status">
                    <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                    <select name="status" class="sel-sm" onchange="this.form.submit()" aria-label="Mudar status">
                      <?php foreach ($statusOpts as $o): ?>
                        <option value="<?= $o ?>" <?= $a['status'] === $o ? 'selected' : '' ?>><?= status_label($o) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </form>
                  <form method="post" style="display:inline" onsubmit="return confirm('Excluir este agendamento permanentemente?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger-soft">Excluir</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
