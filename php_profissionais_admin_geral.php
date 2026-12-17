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
    <label style="flex:1 1 240px">Buscar profissional
      <input type="search" name="busca" value="<?= e($search) ?>" placeholder="Nome, e-mail, especialidade…">
    </label>
    <button type="submit" class="btn btn-outline">Filtrar</button>
    <?php if ($salonF || $search !== ''): ?><a href="<?= url('admin/profissionais') ?>" class="btn btn-link btn-sm">Limpar</a><?php endif; ?>
  </form>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2 class="pro-sec-title">Todos os profissionais (<?= count($pros) ?>)</h2>
      <p class="pro-sec-sub">Acompanhe clientes únicos, serviços vinculados, faturamento e gerencie ou exclua perfis.</p>
    </div>
  </div>

  <?php if (!$pros): ?><p class="empty">Nenhum profissional encontrado.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Profissional</th><th>Salão / Local</th><th>Clientes</th><th>Serviços</th><th>Atend.</th><th>Faturado</th><th>Status</th><th>Controle Total</th></tr></thead>
    <tbody>
    <?php foreach ($pros as $p): ?>
      <tr class="<?= $p['active'] ? '' : 'inactive' ?>">
        <td>
          <div class="who">
            <span class="mini-av"><?= e(initials($p['name'])) ?></span>
            <div>
              <strong><?= e($p['name']) ?></strong>
              <br><small class="muted"><?= e($p['role_title']) ?><?= $p['email'] ? ' · ' . e($p['email']) : '' ?></small>
            </div>
          </div>
        </td>
        <td>
          <strong><?= e($p['salon_name']) ?></strong>
          <?php if ($p['work_location']): ?><br><small class="muted"><?= e($p['work_location']) ?></small><?php endif; ?>
        </td>
        <td><strong><?= (int)$p['unique_clients'] ?></strong></td>
        <td><?= (int)$p['services_count'] ?></td>
        <td><?= (int)$p['done_appts'] ?>/<?= (int)$p['total_appts'] ?></td>
        <td><strong><?= money($p['revenue']) ?></strong></td>
        <td>
          <span class="badge <?= $p['active'] ? 'badge-concluido' : 'badge-cancelado' ?>">
            <?= $p['active'] ? 'Ativo' : 'Pausado' ?>
          </span>
        </td>
        <td class="actions">
          <a class="btn btn-sm btn-link" href="<?= url($p['salon_slug'] . '/equipe/' . (int)$p['id']) ?>" target="_blank">Perfil ↗</a>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button type="submit" class="btn btn-sm btn-outline"><?= $p['active'] ? 'Pausar' : 'Ativar' ?></button>
          </form>
          <form method="post" class="inline" onsubmit="return confirm('EXCLUIR PERMANENTEMENTE o perfil de <?= e(addslashes($p['name'])) ?> e seus agendamentos?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button type="submit" class="btn btn-sm btn-link danger">Excluir</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
