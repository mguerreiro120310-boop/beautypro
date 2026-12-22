<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>

<!-- 1. Atalhos Rápidos e Intuitivos -->
<section class="adm-quick-grid">
  <a class="adm-quick-btn" href="<?= url('admin/saloes?novo=1') ?>">
    <strong>+ Novo Salão</strong>
    <span>Criar unidade e painel próprio</span>
  </a>
  <a class="adm-quick-btn" href="<?= url('admin/profissionais?novo=1') ?>">
    <strong>+ Novo Profissional</strong>
    <span>Adicionar membro em qualquer salão</span>
  </a>
  <a class="adm-quick-btn" href="<?= url('admin/servicos?novo=1') ?>">
    <strong>+ Novo Serviço</strong>
    <span>Cadastrar serviço, preço e tempo</span>
  </a>
  <a class="adm-quick-btn" href="<?= url('admin/clientes?novo=1') ?>">
    <strong>+ Novo Cliente</strong>
    <span>Criar conta ou acesso de cliente</span>
  </a>
  <a class="adm-quick-btn" href="<?= url('admin/agendamentos?novo=1') ?>">
    <strong>+ Novo Agendamento</strong>
    <span>Marcar horário manualmente</span>
  </a>
</section>

<!-- 2. Indicadores Principais do Site -->
<div class="stats">
  <div class="stat">
    <span>Salões na Plataforma</span>
    <strong><?= $kpi['salons_active'] ?> <small style="font-size:14px;font-weight:400">ativos de <?= $kpi['salons'] ?></small></strong>
    <a href="<?= url('admin/saloes') ?>">Gerenciar salões →</a>
  </div>
  <div class="stat">
    <span>Equipe & Serviços</span>
    <strong><?= $kpi['pros_active'] ?> <small style="font-size:14px;font-weight:400">profis. · <?= $kpi['services'] ?> serv.</small></strong>
    <a href="<?= url('admin/profissionais') ?>">Gerenciar profissionais →</a>
  </div>
  <div class="stat">
    <span>Clientes & Reservas</span>
    <strong><?= $kpi['clients'] ?> <small style="font-size:14px;font-weight:400">clientes · <?= $kpi['appts_total'] ?> agend.</small></strong>
    <a href="<?= url('admin/agendamentos') ?>">Ver agendamentos →</a>
  </div>
  <div class="stat">
    <span>Faturamento Total</span>
    <strong><?= money($kpi['revenue_done']) ?></strong>
    <small>Em aberto/previsto: <?= money($kpi['revenue_future']) ?></small>
  </div>
</div>

<!-- 3. Controle Direto de Todos os Salões -->
<section class="panel">
  <div class="panel-head">
    <div>
      <h2 style="font-size:17px">Controle Direto dos Salões (<?= count($salonsOverview) ?>)</h2>
      <p class="small muted">Entre diretamente no painel completo de qualquer salão (com seu poder de Admin Geral) ou edite seus dados.</p>
    </div>
    <div class="btn-group-row">
      <a class="btn btn-sm btn-primary" href="<?= url('admin/saloes?novo=1') ?>">+ Cadastrar Salão</a>
      <a class="btn btn-sm btn-outline" href="<?= url('admin/saloes') ?>">Ver lista detalhada</a>
    </div>
  </div>

  <?php if (!$salonsOverview): ?>
    <p class="empty">Nenhum salão cadastrado ainda.</p>
  <?php else: ?>
    <div class="adm-salon-grid">
      <?php foreach ($salonsOverview as $s): ?>
        <article class="adm-salon-card">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
            <div style="display:flex;align-items:center;gap:10px;min-width:0">
              <span class="mini-av" style="background:<?= e($s['primary_color']) ?>;color:#fff;width:38px;height:38px;border-radius:10px;display:grid;place-items:center;font-weight:700;flex-shrink:0">
                <?= e(initials($s['name'])) ?>
              </span>
              <div style="min-width:0">
                <strong style="font-size:15.5px;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e($s['name']) ?></strong>
                <small class="muted">/<?= e($s['slug']) ?></small>
              </div>
            </div>
            <span class="badge <?= $s['active'] ? 'badge-concluido' : 'badge-cancelado' ?>">
              <?= $s['active'] ? 'Ativo' : 'Pausado' ?>
            </span>
          </div>

          <div class="adm-salon-metrics">
            <div><b><?= (int)$s['pros_count'] ?></b><small>Profis.</small></div>
            <div><b><?= (int)$s['services_count'] ?></b><small>Serviços</small></div>
            <div><b><?= (int)$s['appts_count'] ?></b><small>Agend.</small></div>
            <div><b><?= money($s['revenue']) ?></b><small>Receita</small></div>
          </div>

          <div class="btn-group-row" style="margin-top:auto">
            <a class="btn btn-sm btn-primary" style="flex:1" href="<?= url($s['slug'] . '/admin') ?>">Entrar no Painel do Salão →</a>
            <a class="btn btn-sm btn-outline" href="<?= url('admin/saloes?editar=' . (int)$s['id']) ?>">Editar</a>
            <a class="btn btn-sm btn-outline" href="<?= url($s['slug']) ?>" target="_blank" title="Abrir página pública">Site ↗</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- 4. Rankings e Últimas Movimentações -->
<div class="grid-2">
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2 style="font-size:16.5px">Desempenho dos Profissionais</h2>
        <p class="small muted">Quem tem mais clientes atendidos, serviços e faturamento.</p>
      </div>
      <a class="btn btn-sm btn-outline" href="<?= url('admin/profissionais') ?>">Gerenciar todos</a>
    </div>
    <?php if (!$topPros): ?>
      <p class="empty">Nenhum profissional cadastrado.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Profissional</th><th>Clientes</th><th>Serv.</th><th>Faturado</th><th>Ação</th></tr></thead>
          <tbody>
            <?php foreach ($topPros as $p): ?>
              <tr>
                <td>
                  <strong><?= e($p['name']) ?></strong>
                  <?php if (!$p['active']): ?><span class="badge badge-cancelado">Pausado</span><?php endif; ?>
                  <br><small class="muted"><?= e($p['salon_name']) ?> · <?= e($p['role_title']) ?></small>
                </td>
                <td><strong><?= (int)$p['unique_clients'] ?></strong></td>
                <td><?= (int)$p['services_count'] ?></td>
                <td><strong><?= money($p['revenue']) ?></strong></td>
                <td><a class="btn btn-sm btn-outline" href="<?= url('admin/profissionais?editar=' . (int)$p['id']) ?>">Editar</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel-head">
      <div>
        <h2 style="font-size:16.5px">Últimos Agendamentos no Site</h2>
        <p class="small muted">Reservas recentes registradas em todos os salões.</p>
      </div>
      <a class="btn btn-sm btn-outline" href="<?= url('admin/agendamentos') ?>">Gerenciar agenda</a>
    </div>
    <?php if (!$recentActivity): ?>
      <p class="empty">Nenhum agendamento registrado.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Data</th><th>Cliente / Serviço</th><th>Salão</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($recentActivity as $a): ?>
              <tr>
                <td><strong><?= dt_br($a['start_at'], 'd/m') ?></strong><br><small class="muted"><?= dt_br($a['start_at'], 'H:i') ?></small></td>
                <td><strong><?= e($a['client_name']) ?></strong><br><small class="muted"><?= e($a['service_name']) ?> · <?= e($a['pro_name']) ?></small></td>
                <td><small><?= e($a['salon_name']) ?></small></td>
                <td><span class="badge badge-<?= e($a['status']) ?>"><?= status_label($a['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
