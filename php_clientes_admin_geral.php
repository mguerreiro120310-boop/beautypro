<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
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
    <label style="flex:1 1 240px">Buscar cliente
      <input type="search" name="busca" value="<?= e($search) ?>" placeholder="Nome, e-mail ou telefone…">
    </label>
    <button type="submit" class="btn btn-outline">Filtrar</button>
    <?php if ($salonF || $search !== ''): ?><a href="<?= url('admin/clientes') ?>" class="btn btn-link btn-sm">Limpar</a><?php endif; ?>
  </form>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2 class="pro-sec-title">Clientes cadastrados (<?= count($clients) ?>)</h2>
      <p class="pro-sec-sub">Histórico de atendimentos, valores gastos e exclusão de contas.</p>
    </div>
  </div>

  <?php if (!$clients): ?><p class="empty">Nenhum cliente encontrado.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Cliente</th><th>Salão</th><th>Contato</th><th>Agendamentos</th><th>Última visita</th><th>Total gasto</th><th>Controle</th></tr></thead>
    <tbody>
    <?php foreach ($clients as $c): ?>
      <tr>
        <td>
          <div class="who">
            <span class="mini-av"><?= e(initials($c['name'])) ?></span>
            <div>
              <strong><?= e($c['name']) ?></strong>
              <?php if ($c['password_hash']): ?><small class="tag">conta online</small><?php endif; ?>
            </div>
          </div>
        </td>
        <td><small><?= e($c['salon_name']) ?></small></td>
        <td><?= e($c['phone']) ?><br><small class="muted"><?= e($c['email']) ?></small></td>
        <td><strong><?= (int)$c['total_appts'] ?></strong></td>
        <td><?= $c['last_appt'] ? dt_br($c['last_appt'], 'd/m/Y') : '—' ?></td>
        <td><strong><?= money($c['spent']) ?></strong></td>
        <td class="actions">
          <form method="post" class="inline" onsubmit="return confirm('EXCLUIR PERMANENTEMENTE o cliente <?= e(addslashes($c['name'])) ?>?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <button type="submit" class="btn btn-sm btn-link danger">Excluir perfil</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
