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
    <label style="flex:1 1 240px">Buscar serviço
      <input type="search" name="busca" value="<?= e($search) ?>" placeholder="Nome, categoria, descrição…">
    </label>
    <button type="submit" class="btn btn-outline">Filtrar</button>
    <?php if ($salonF || $search !== ''): ?><a href="<?= url('admin/servicos') ?>" class="btn btn-link btn-sm">Limpar</a><?php endif; ?>
  </form>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2 class="pro-sec-title">Todos os serviços cadastrados (<?= count($services) ?>)</h2>
      <p class="pro-sec-sub">Edite valores/durações, pause ou exclua qualquer serviço do sistema.</p>
    </div>
  </div>

  <?php if (!$services): ?><p class="empty">Nenhum serviço encontrado.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Serviço</th><th>Salão / Origem</th><th>Prof.</th><th>Pedidos</th><th>Receita</th><th>Editar Preço / Duração</th><th>Controle</th></tr></thead>
    <tbody>
    <?php foreach ($services as $sv): ?>
      <tr class="<?= $sv['active'] ? '' : 'inactive' ?>">
        <td>
          <strong><?= e($sv['name']) ?></strong>
          <?php if (!$sv['active']): ?><small class="tag">inativo</small><?php endif; ?>
          <br><small class="muted"><?= e($sv['category']) ?></small>
        </td>
        <td>
          <strong><?= e($sv['salon_name']) ?></strong>
          <br><small class="muted"><?= $sv['creator_name'] ? 'Criado por: ' . e($sv['creator_name']) : 'Catálogo do salão' ?></small>
        </td>
        <td><?= (int)$sv['pros_count'] ?></td>
        <td><strong><?= (int)$sv['total_appts'] ?></strong></td>
        <td><strong><?= money($sv['revenue']) ?></strong></td>
        <td>
          <form method="post" class="status-form">
            <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$sv['id'] ?>">
            <input name="name" value="<?= e($sv['name']) ?>" class="sel-sm" style="width:150px" required>
            <input name="price" value="<?= number_format((float)$sv['price'], 2, ',', '') ?>" class="sel-sm" style="width:76px" required>
            <input type="number" name="duration_min" value="<?= (int)$sv['duration_min'] ?>" min="5" max="480" class="sel-sm" style="width:68px" required>
            <button type="submit" class="btn btn-sm btn-primary">Salvar</button>
          </form>
        </td>
        <td class="actions">
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$sv['id'] ?>">
            <button type="submit" class="btn btn-sm btn-outline"><?= $sv['active'] ? 'Desativar' : 'Ativar' ?></button>
          </form>
          <form method="post" class="inline" onsubmit="return confirm('EXCLUIR PERMANENTEMENTE o serviço <?= e(addslashes($sv['name'])) ?> e seu histórico?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$sv['id'] ?>">
            <button type="submit" class="btn btn-sm btn-link danger">Excluir</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
