<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
$sx = $GLOBALS['salon'];
$openMin = (int)substr($sx['open_time'], 0, 2) * 60 + (int)substr($sx['open_time'], 3, 2);
$closeMin = (int)substr($sx['close_time'], 0, 2) * 60 + (int)substr($sx['close_time'], 3, 2);
$ppm = 1.6; // pixels por minuto
$statusOpts = ['agendado', 'confirmado', 'concluido', 'faltou', 'cancelado'];
?>
<div class="toolbar">
  <div class="tabs">
    <a href="?view=lista" class="<?= $view !== 'agenda' ? 'active' : '' ?>">Lista</a>
    <a href="?view=agenda" class="<?= $view === 'agenda' ? 'active' : '' ?>">Agenda do dia</a>
  </div>
  <button class="btn btn-primary" data-modal="modal-new">+ Novo agendamento</button>
</div>

<?php if ($view === 'agenda'): ?>
  <section class="panel">
    <form class="panel-head day-nav" method="get">
      <input type="hidden" name="view" value="agenda">
      <a class="btn btn-sm btn-outline" href="?view=agenda&dia=<?= date('Y-m-d', strtotime("$day -1 day")) ?>">←</a>
      <input type="date" name="dia" value="<?= e($day) ?>" onchange="this.form.submit()">
      <a class="btn btn-sm btn-outline" href="?view=agenda&dia=<?= date('Y-m-d', strtotime("$day +1 day")) ?>">→</a>
      <a class="btn btn-sm btn-link" href="?view=agenda">Hoje</a>
      <strong class="day-title"><?= weekday_name((int)date('w', strtotime($day))) ?>, <?= dt_br($day, 'd/m/Y') ?></strong>
    </form>
    <?php if (!$pros): ?><p class="empty">Cadastre profissionais para usar a agenda.</p><?php else: ?>
    <div class="agenda" style="--cols: <?= count($pros) ?>">
      <div class="ag-head">
        <div></div>
        <?php foreach ($pros as $p): ?><div class="ag-pro"><span class="mini-av"><?= e(initials($p['name'])) ?></span><?= e($p['name']) ?></div><?php endforeach; ?>
      </div>
      <div class="ag-body" style="height: <?= ($closeMin - $openMin) * $ppm ?>px">
        <div class="ag-times">
          <?php for ($m = $openMin; $m < $closeMin; $m += 60): ?>
            <span style="top: <?= ($m - $openMin) * $ppm ?>px"><?= sprintf('%02d:00', intdiv($m, 60)) ?></span>
          <?php endfor; ?>
        </div>
        <?php foreach ($pros as $p): ?>
          <div class="ag-col">
            <?php for ($m = $openMin; $m < $closeMin; $m += 60): ?><i class="ag-line" style="top: <?= ($m - $openMin) * $ppm ?>px"></i><?php endfor; ?>
            <?php foreach ($dayRows as $a): if ((int)$a['professional_id'] !== (int)$p['id']) continue;
              $st = (int)date('G', strtotime($a['start_at'])) * 60 + (int)date('i', strtotime($a['start_at']));
              $len = (strtotime($a['end_at']) - strtotime($a['start_at'])) / 60; ?>
              <div class="ag-event st-<?= e($a['status']) ?>" style="top: <?= max(0, $st - $openMin) * $ppm ?>px; height: <?= max(24, $len * $ppm - 3) ?>px"
                   title="<?= e($a['client_name'] . ' · ' . $a['service_name']) ?>">
                <b><?= dt_br($a['start_at'], 'H:i') ?> <?= e($a['client_name']) ?></b>
                <span><?= e($a['service_name']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </section>
<?php else: ?>
  <section class="panel">
    <form class="filters" method="get">
      <label>De<input type="date" name="de" value="<?= e($from) ?>"></label>
      <label>Até<input type="date" name="ate" value="<?= e($to) ?>"></label>
      <label>Profissional
        <select name="profissional"><option value="0">Todos</option>
          <?php foreach ($pros as $p): ?><option value="<?= $p['id'] ?>" <?= $proF == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Status
        <select name="status"><option value="">Todos</option>
          <?php foreach ($statusOpts as $o): ?><option value="<?= $o ?>" <?= $statusF === $o ? 'selected' : '' ?>><?= status_label($o) ?></option><?php endforeach; ?>
        </select>
      </label>
      <button class="btn btn-outline">Filtrar</button>
    </form>

    <?php if (!$rows): ?><p class="empty">Nenhum agendamento no período.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Data/Hora</th><th>Cliente</th><th>Serviço</th><th>Profissional</th><th>Valor</th><th>Status</th><th>Ações</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $a): ?>
        <tr>
          <td><strong><?= dt_br($a['start_at'], 'd/m') ?></strong> <?= dt_br($a['start_at'], 'H:i') ?>–<?= dt_br($a['end_at'], 'H:i') ?></td>
          <td><?= e($a['client_name']) ?><br><small class="muted"><?= e($a['client_phone']) ?></small></td>
          <td><?= e($a['service_name']) ?></td>
          <td><?= e($a['pro_name']) ?></td>
          <td><?= money($a['price']) ?></td>
          <td><span class="badge badge-<?= e($a['status']) ?>"><?= status_label($a['status']) ?></span>
            <?php if ($a['payment_method']): ?><br><small class="muted"><?= e($a['payment_method']) ?></small><?php endif; ?></td>
          <td>
            <form method="post" class="status-form">
              <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
              <select name="status" class="sel-sm">
                <?php foreach ($statusOpts as $o): ?><option value="<?= $o ?>" <?= $a['status'] === $o ? 'selected' : '' ?>><?= status_label($o) ?></option><?php endforeach; ?>
              </select>
              <select name="payment_method" class="sel-sm pay" <?= $a['status'] === 'concluido' ? '' : 'hidden' ?>>
                <option value="">Pagamento…</option>
                <?php foreach (['Pix', 'Dinheiro', 'Cartão de crédito', 'Cartão de débito'] as $pm): ?>
                  <option <?= $a['payment_method'] === $pm ? 'selected' : '' ?>><?= $pm ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-sm btn-primary">Salvar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="muted small mt-sm"><?= count($rows) ?> agendamento(s) · Total: <?= money(array_sum(array_column(array_filter($rows, fn($r) => $r['status'] !== 'cancelado'), 'price'))) ?></p>
    <?php endif; ?>
  </section>
<?php endif; ?>

<div class="modal" id="modal-new">
  <div class="modal-box">
    <div class="modal-head"><h2>Novo agendamento</h2><button class="icon-btn" data-close>×</button></div>
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="action" value="create">
      <label>Cliente
        <select name="client_id" required><option value="">Selecione…</option>
          <?php foreach ($clients as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?><?= $c['phone'] ? ' · ' . e($c['phone']) : '' ?></option><?php endforeach; ?>
        </select>
        <small><a href="<?= s_url('admin/clientes') ?>">+ cadastrar novo cliente</a></small>
      </label>
      <div class="form-row">
        <label>Serviço
          <select name="service_id" required id="new-service"><option value="">Selecione…</option>
            <?php foreach ($services as $sv): ?><option value="<?= $sv['id'] ?>" data-price="<?= e($sv['price']) ?>"><?= e($sv['name']) ?> (<?= (int)$sv['duration_min'] ?>min)</option><?php endforeach; ?>
          </select>
        </label>
        <label>Profissional
          <select name="professional_id" required><option value="">Selecione…</option>
            <?php foreach ($pros as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="form-row">
        <label>Data<input type="date" name="date" value="<?= e($view === 'agenda' ? $day : date('Y-m-d')) ?>" required></label>
        <label>Horário<input type="time" name="time" step="300" required></label>
      </div>
      <div class="form-row">
        <label>Valor (R$)<input name="price" id="new-price" inputmode="decimal" placeholder="Preço do serviço"></label>
        <label>Observação<input name="notes" maxlength="255"></label>
      </div>
      <button class="btn btn-primary btn-block">Salvar agendamento</button>
    </form>
  </div>
</div>
