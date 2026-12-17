<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
$statusOpts = ['agendado', 'confirmado', 'concluido', 'faltou', 'cancelado'];
$locLabel   = trim(($pro['work_location'] ?: $s['address']) . ($pro['location_city'] ? ' · ' . $pro['location_city'] : ''));
?>
<div class="toolbar" style="margin-bottom:-6px">
  <span class="muted small">Resumo das suas atividades em <strong><?= e($s['name']) ?></strong></span>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <button type="button" class="btn btn-sm btn-outline" data-copy-url="<?= e(s_url('equipe/' . (int)$pro['id'])) ?>">Copiar link do meu perfil</button>
    <a class="btn btn-sm btn-outline" href="<?= s_url('equipe/' . (int)$pro['id']) ?>" target="_blank">Ver meu perfil público ↗</a>
  </div>
</div>

<div class="stats">
  <div class="stat">
    <span>Atendimentos hoje</span>
    <strong><?= (int)$stats['today'] ?></strong>
    <small><?= substr($pro['start_time'], 0, 5) ?> às <?= substr($pro['end_time'], 0, 5) ?></small>
  </div>
  <div class="stat">
    <span>Ganhos no mês</span>
    <strong><?= money($stats['month_earn']) ?></strong>
    <small><?= (float)$stats['comm_pct'] ?>% sobre <?= money($stats['month_rev']) ?></small>
  </div>
  <div class="stat">
    <span>Meus serviços ativos</span>
    <strong><?= (int)$stats['services'] ?></strong>
    <a href="<?= s_url('profissional/servicos') ?>">Gerenciar serviços →</a>
  </div>
  <div class="stat">
    <span>Local de atendimento</span>
    <strong style="font-size:17px;line-height:1.3"><?= e($pro['work_location'] ?: ($s['address'] ?: 'Não informado')) ?></strong>
    <a href="<?= s_url('profissional/perfil') ?>">Editar perfil e local →</a>
  </div>
</div>

<div class="grid-2">
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2 class="pro-sec-title">Atendimentos de hoje (<?= count($todayList) ?>)</h2>
        <p class="pro-sec-sub">Confirme ou finalize os serviços realizados hoje.</p>
      </div>
      <a class="btn btn-sm btn-outline" href="<?= s_url('profissional/horarios') ?>">Meus horários</a>
    </div>
    <?php if (!$todayList): ?><p class="empty">Nenhum atendimento agendado para hoje.</p><?php endif; ?>
    <div class="timeline">
      <?php foreach ($todayList as $a): ?>
        <div class="tl-item st-<?= e($a['status']) ?>">
          <div class="tl-time"><?= dt_br($a['start_at'], 'H:i') ?></div>
          <div class="tl-body">
            <strong><?= e($a['client_name']) ?></strong>
            <span><?= e($a['service_name']) ?> · <?= money($a['price']) ?><?= $a['client_phone'] ? ' · ' . e($a['client_phone']) : '' ?></span>
          </div>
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
            <button type="submit" class="btn btn-sm btn-primary">Salvar</button>
          </form>
          <?php if (in_array($a['status'], ['agendado', 'confirmado'], true)): ?>
            <form method="post" class="inline">
              <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
              <input type="hidden" name="status" value="concluido">
              <button type="submit" class="icon-btn ok" title="Concluir atendimento com 1 clique">✓</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head">
      <div>
        <h2 class="pro-sec-title">Próximos agendamentos (<?= count($upcoming) ?>)</h2>
        <p class="pro-sec-sub">Clientes marcados com você nos próximos dias.</p>
      </div>
      <a class="btn btn-sm btn-link" href="<?= s_url('profissional/servicos') ?>">+ Adicionar serviço</a>
    </div>
    <?php if (!$upcoming): ?><p class="empty">Nenhum agendamento futuro registrado.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Data e Hora</th><th>Cliente</th><th>Serviço</th><th>Valor</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($upcoming as $a): ?>
        <tr>
          <td><strong><?= dt_br($a['start_at'], 'd/m') ?></strong> · <?= dt_br($a['start_at'], 'H:i') ?></td>
          <td><?= e($a['client_name']) ?><?php if ($a['client_phone']): ?><br><small class="muted"><?= e($a['client_phone']) ?></small><?php endif; ?></td>
          <td><?= e($a['service_name']) ?></td>
          <td><?= money($a['price']) ?></td>
          <td><span class="badge badge-<?= e($a['status']) ?>"><?= status_label($a['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>
