<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<div class="stats">
  <div class="stat">
    <span>Faturamento Concluído</span>
    <strong><?= money($kpi['revenue_done']) ?></strong>
    <small>Previsto (agendados): <?= money($kpi['revenue_future']) ?></small>
  </div>
  <div class="stat">
    <span>Profissionais / Serviços</span>
    <strong><?= $kpi['pros_active'] ?> / <?= $kpi['services'] ?></strong>
    <a href="<?= url('admin/profissionais') ?>">gerenciar perfis →</a>
  </div>
  <div class="stat">
    <span>Clientes Cadastrados</span>
    <strong><?= $kpi['clients'] ?></strong>
    <a href="<?= url('admin/clientes') ?>">ver clientes →</a>
  </div>
  <div class="stat">
    <span>Agendamentos Totais</span>
    <strong><?= $kpi['appts_total'] ?></strong>
    <small><?= $kpi['appts_done'] ?> concluídos · <?= $kpi['appts_cancel'] ?> cancel./faltas</small>
  </div>
</div>

<div class="grid-2">
  <!-- Ranking minucioso de profissionais -->
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2 class="pro-sec-title">Profissionais com mais clientes e receita</h2>
        <p class="pro-sec-sub">Ordenado por clientes únicos atendidos e faturamento concluído.</p>
      </div>
      <a class="btn btn-sm btn-outline" href="<?= url('admin/profissionais') ?>">Gerenciar todos</a>
    </div>
    <?php if (!$topPros): ?><p class="empty">Nenhum profissional cadastrado.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Profissional</th><th>Clientes</th><th>Serviços</th><th>Atend.</th><th>Faturado</th></tr></thead>
      <tbody>
      <?php foreach ($topPros as $p): ?>
        <tr>
          <td>
            <strong><?= e($p['name']) ?></strong>
            <?php if (!$p['active']): ?><small class="tag">inativo</small><?php endif; ?>
            <br><small class="muted"><?= e($p['salon_name']) ?> · <?= e($p['role_title']) ?></small>
          </td>
          <td><strong><?= (int)$p['unique_clients'] ?></strong></td>
          <td><?= (int)$p['services_count'] ?></td>
          <td><?= (int)$p['done_appts'] ?>/<?= (int)$p['total_appts'] ?></td>
          <td><strong><?= money($p['revenue']) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>

  <!-- Ranking de serviços mais procurados -->
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2 class="pro-sec-title">Serviços mais solicitados</h2>
        <p class="pro-sec-sub">Demanda, clientes únicos e receita por serviço.</p>
      </div>
      <a class="btn btn-sm btn-outline" href="<?= url('admin/servicos') ?>">Gerenciar serviços</a>
    </div>
    <?php if (!$topServices): ?><p class="empty">Nenhum serviço cadastrado.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Serviço</th><th>Salão</th><th>Pedidos</th><th>Clientes</th><th>Receita</th></tr></thead>
      <tbody>
      <?php foreach ($topServices as $sv): ?>
        <tr>
          <td><strong><?= e($sv['name']) ?></strong><br><small class="muted"><?= e($sv['category']) ?> · <?= money($sv['price']) ?></small></td>
          <td><small><?= e($sv['salon_name']) ?></small></td>
          <td><strong><?= (int)$sv['total_appts'] ?></strong></td>
          <td><?= (int)$sv['unique_clients'] ?></td>
          <td><strong><?= money($sv['revenue']) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>

<div class="grid-2">
  <!-- Clientes mais ativos -->
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2 class="pro-sec-title">Clientes mais ativos</h2>
        <p class="pro-sec-sub">Ranking por quantidade de agendamentos e valor gasto.</p>
      </div>
      <a class="btn btn-sm btn-outline" href="<?= url('admin/clientes') ?>">Ver todos</a>
    </div>
    <?php if (!$topClients): ?><p class="empty">Nenhum cliente cadastrado.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Cliente</th><th>Salão</th><th>Pedidos</th><th>Total gasto</th></tr></thead>
      <tbody>
      <?php foreach ($topClients as $c): ?>
        <tr>
          <td><strong><?= e($c['name']) ?></strong><br><small class="muted"><?= e($c['email'] ?: $c['phone']) ?></small></td>
          <td><small><?= e($c['salon_name']) ?></small></td>
          <td><strong><?= (int)$c['total_appts'] ?></strong></td>
          <td><strong><?= money($c['spent']) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>

  <!-- Auditoria / Atividade recente -->
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2 class="pro-sec-title">Últimas movimentações no site</h2>
        <p class="pro-sec-sub">Agendamentos e alterações recentes em todas as unidades.</p>
      </div>
      <a class="btn btn-sm btn-outline" href="<?= url('admin/agendamentos') ?>">Ver tudo</a>
    </div>
    <?php if (!$recentActivity): ?><p class="empty">Sem movimentações registradas.</p><?php else: ?>
    <div class="timeline">
      <?php foreach ($recentActivity as $a): ?>
        <div class="tl-item st-<?= e($a['status']) ?>">
          <div class="tl-time"><?= dt_br($a['start_at'], 'd/m') ?></div>
          <div class="tl-body">
            <strong><?= e($a['client_name']) ?> → <?= e($a['service_name']) ?></strong>
            <span>com <?= e($a['pro_name']) ?> (<?= e($a['salon_name']) ?>) · <?= dt_br($a['start_at'], 'H:i') ?> · <?= money($a['price']) ?></span>
          </div>
          <span class="badge badge-<?= e($a['status']) ?>"><?= status_label($a['status']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>
</div>
