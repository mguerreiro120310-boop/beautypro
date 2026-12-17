<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } $dayMax = max(1, ...array_map('floatval', array_column($byDay ?: [['total' => 1]], 'total'))); ?>
<section class="panel">
  <form class="filters" method="get">
    <label>De<input type="date" name="de" value="<?= e($from) ?>"></label>
    <label>Até<input type="date" name="ate" value="<?= e($to) ?>"></label>
    <button class="btn btn-outline">Aplicar</button>
    <div class="quick">
      <a href="?de=<?= date('Y-m-d') ?>&ate=<?= date('Y-m-d') ?>">Hoje</a>
      <a href="?de=<?= date('Y-m-d', strtotime('monday this week')) ?>&ate=<?= date('Y-m-d', strtotime('sunday this week')) ?>">Semana</a>
      <a href="?de=<?= date('Y-m-01') ?>&ate=<?= date('Y-m-t') ?>">Mês</a>
      <a href="?de=<?= date('Y-m-01', strtotime('first day of last month')) ?>&ate=<?= date('Y-m-t', strtotime('last day of last month')) ?>">Mês passado</a>
      <a href="?de=<?= date('Y-01-01') ?>&ate=<?= date('Y-12-31') ?>">Ano</a>
    </div>
    <a class="btn btn-sm btn-link" href="?de=<?= e($from) ?>&ate=<?= e($to) ?>&export=csv">⬇ Exportar CSV</a>
  </form>
</section>

<div class="stats">
  <div class="stat"><span>Faturamento</span><strong><?= money($totals['revenue']) ?></strong><small><?= (int)$totals['done'] ?> atendimentos concluídos</small></div>
  <div class="stat"><span>Ticket médio</span><strong><?= money($totals['ticket']) ?></strong><small>por atendimento</small></div>
  <div class="stat"><span>A receber (agendados)</span><strong><?= money($totals['forecast']) ?></strong><small>no período</small></div>
  <div class="stat"><span>Cancelados / faltas</span><strong><?= (int)$totals['cancelled'] ?> / <?= (int)$totals['noshow'] ?></strong><small>de <?= (int)$totals['total'] ?> agendamentos</small></div>
</div>

<section class="panel">
  <div class="panel-head"><h2>Faturamento por dia</h2></div>
  <?php if (!$byDay): ?><p class="empty">Sem faturamento no período.</p><?php else: ?>
  <div class="bars bars-wide">
    <?php foreach ($byDay as $d): ?>
      <div class="bar" title="<?= dt_br($d['d'], 'd/m') ?>: <?= e(money($d['total'])) ?>">
        <div class="bar-fill" style="height:<?= round($d['total'] / $dayMax * 100) ?>%"></div>
        <span><?= dt_br($d['d'], 'd/m') ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<div class="grid-2">
  <section class="panel">
    <div class="panel-head"><h2>Por profissional</h2></div>
    <?php if (!$byPro): ?><p class="empty">Sem dados.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Profissional</th><th>Atend.</th><th>Faturado</th><th>Comissão</th></tr></thead>
      <tbody><?php foreach ($byPro as $r): ?>
        <tr><td><?= e($r['name']) ?></td><td><?= (int)$r['qty'] ?></td><td><?= money($r['total']) ?></td>
          <td><?= money($r['total'] * $r['commission'] / 100) ?> <small class="muted">(<?= (float)$r['commission'] ?>%)</small></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
  </section>
  <section class="panel">
    <div class="panel-head"><h2>Por serviço</h2></div>
    <?php if (!$byService): ?><p class="empty">Sem dados.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Serviço</th><th>Qtd.</th><th>Total</th><th>%</th></tr></thead>
      <tbody><?php foreach ($byService as $r): ?>
        <tr><td><?= e($r['name']) ?> <small class="muted"><?= e($r['category']) ?></small></td><td><?= (int)$r['qty'] ?></td>
          <td><?= money($r['total']) ?></td><td><?= $totals['revenue'] > 0 ? round($r['total'] / $totals['revenue'] * 100) : 0 ?>%</td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>

<section class="panel">
  <div class="panel-head"><h2>Formas de pagamento</h2></div>
  <?php if (!$byPayment): ?><p class="empty">Sem dados.</p><?php endif; ?>
  <div class="pay-grid">
    <?php foreach ($byPayment as $r): ?>
      <div class="pay-item"><span><?= e($r['method']) ?></span><strong><?= money($r['total']) ?></strong><small><?= (int)$r['qty'] ?> atendimento(s)</small></div>
    <?php endforeach; ?>
  </div>
</section>
