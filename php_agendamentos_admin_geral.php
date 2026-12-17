<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } $statusOpts = ['agendado', 'confirmado', 'concluido', 'faltou', 'cancelado']; ?>
<section class="panel">
  <form class="filters" method="get">
    <label>Salão
      <select name="salao">
        <option value="0">Todos os salões</option>
        <?php foreach ($salons as $sl): ?>
          <option value="<?= $sl['id'] ?>" <?= $salonF == $sl['id'] ? 'selected' : '' ?>><?= e($sl['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Status
      <select name="status">
        <option value="">Todos</option>
        <?php foreach ($statusOpts as $o): ?>
          <option value="<?= $o ?>" <?= $statusF === $o ? 'selected' : '' ?>><?= status_label($o) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button type="submit" class="btn btn-outline">Filtrar</button>
  </form>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2 class="pro-sec-title">Todos os agendamentos (<?= count($rows) ?>)</h2>
      <p class="pro-sec-sub">Controle completo de reservas, alteração de status e exclusão.</p>
    </div>
  </div>

  <?php if (!$rows): ?><p class="empty">Nenhum agendamento encontrado.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Data / Hora</th><th>Salão</th><th>Cliente</th><th>Serviço</th><th>Profissional</th><th>Valor</th><th>Status</th><th>Controle</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $a): ?>
      <tr>
        <td><strong><?= dt_br($a['start_at'], 'd/m/Y') ?></strong><br><small><?= dt_br($a['start_at'], 'H:i') ?>–<?= dt_br($a['end_at'], 'H:i') ?></small></td>
        <td><small><?= e($a['salon_name']) ?></small></td>
        <td><?= e($a['client_name']) ?></td>
        <td><?= e($a['service_name']) ?></td>
        <td><?= e($a['pro_name']) ?></td>
        <td><strong><?= money($a['price']) ?></strong></td>
        <td><span class="badge badge-<?= e($a['status']) ?>"><?= status_label($a['status']) ?></span></td>
        <td class="actions">
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <select name="status" class="sel-sm">
              <?php foreach ($statusOpts as $o): ?><option value="<?= $o ?>" <?= $a['status'] === $o ? 'selected' : '' ?>><?= status_label($o) ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-primary">OK</button>
          </form>
          <form method="post" class="inline" onsubmit="return confirm('Excluir este agendamento permanentemente?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <button type="submit" class="btn btn-sm btn-link danger">Excluir</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
