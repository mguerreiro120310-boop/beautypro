<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } $max = max(1, max(array_column($chart, 'value'))); ?>
<div class="stats">
  <div class="stat"><span>Agendamentos hoje</span><strong><?= $stats['today'] ?></strong><a href="<?= s_url('admin/agendamentos?view=agenda') ?>">ver agenda →</a></div>
  <div class="stat"><span>Faturamento do mês</span><strong><?= money($stats['month_revenue']) ?></strong><small>serviços concluídos</small></div>
  <div class="stat"><span>Previsão (agendados)</span><strong><?= money($stats['forecast']) ?></strong><small>próximos atendimentos</small></div>
  <div class="stat"><span>Clientes</span><strong><?= $stats['clients'] ?></strong><small>+<?= $stats['new_clients'] ?> este mês</small></div>
</div>

<div class="grid-2">
  <section class="panel">
    <div class="panel-head"><h2>Agenda de hoje</h2><a class="btn btn-sm btn-outline" href="<?= s_url('admin/agendamentos?view=agenda') ?>">Abrir agenda</a></div>
    <?php if (!$todayList): ?><p class="empty">Nenhum atendimento hoje.</p><?php endif; ?>
    <div class="timeline">
      <?php foreach ($todayList as $a): ?>
        <div class="tl-item st-<?= e($a['status']) ?>">
          <div class="tl-time"><?= dt_br($a['start_at'], 'H:i') ?></div>
          <div class="tl-body">
            <strong><?= e($a['client_name']) ?></strong>
            <span><?= e($a['service_name']) ?> · <?= e($a['pro_name']) ?></span>
          </div>
          <span class="badge badge-<?= e($a['status']) ?>"><?= status_label($a['status']) ?></span>
          <?php if (in_array($a['status'], ['agendado', 'confirmado'], true)): ?>
            <form method="post" action="<?= s_url('admin/agendamentos') ?>" class="inline">
              <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
              <input type="hidden" name="status" value="concluido">
              <button class="icon-btn ok" title="Marcar como concluído">✓</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="stack">
    <section class="panel">
      <div class="panel-head"><h2>Faturamento · 7 dias</h2></div>
      <div class="bars">
        <?php foreach ($chart as $d => $c): ?>
          <div class="bar" title="<?= e(money($c['value'])) ?>">
            <div class="bar-fill" style="height:<?= round($c['value'] / $max * 100) ?>%"><em><?= $c['value'] ? 'R$' . number_format($c['value'], 0, ',', '.') : '' ?></em></div>
            <span><?= e($c['label']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <section class="panel">
      <div class="panel-head"><h2>Mais procurados no mês</h2></div>
      <?php if (!$topServices): ?><p class="empty">Sem dados ainda.</p><?php endif; ?>
      <?php $topMax = max(1, ...array_column($topServices ?: [['qty' => 1]], 'qty')); ?>
      <?php foreach ($topServices as $t): ?>
        <div class="hbar"><span><?= e($t['name']) ?></span><div><i style="width:<?= round($t['qty'] / $topMax * 100) ?>%"></i></div><b><?= (int)$t['qty'] ?></b></div>
      <?php endforeach; ?>
    </section>
  </div>
</div>

<section class="panel">
  <div class="panel-head"><h2>Próximos dias</h2><a class="btn btn-sm btn-outline" href="<?= s_url('admin/agendamentos') ?>">Ver todos</a></div>
  <?php if (!$upcoming): ?><p class="empty">Nenhum agendamento futuro.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Data</th><th>Cliente</th><th>Serviço</th><th>Profissional</th><th>Valor</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($upcoming as $a): ?>
      <tr>
        <td><?= dt_br($a['start_at'], 'd/m H:i') ?></td><td><?= e($a['client_name']) ?></td><td><?= e($a['service_name']) ?></td>
        <td><?= e($a['pro_name']) ?></td><td><?= money($a['price']) ?></td>
        <td><span class="badge badge-<?= e($a['status']) ?>"><?= status_label($a['status']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
