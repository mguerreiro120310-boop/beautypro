<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<div class="grid-side">
  <section class="panel">
    <div class="panel-head"><h2>Serviços cadastrados</h2><span class="muted small"><?= count($services) ?> serviço(s)</span></div>
    <?php if (!$services): ?><p class="empty">Nenhum serviço ainda.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Serviço</th><th>Categoria</th><th>Duração</th><th>Preço</th><th>Profis.</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($services as $sv): ?>
        <tr class="<?= $sv['active'] ? '' : 'inactive' ?>">
          <td><strong><?= e($sv['name']) ?></strong><?php if (!$sv['active']): ?> <small class="tag">inativo</small><?php endif; ?>
            <br><small class="muted"><?= e($sv['description']) ?></small></td>
          <td><?= e($sv['category']) ?></td>
          <td><?= (int)$sv['duration_min'] ?> min</td>
          <td><strong><?= money($sv['price']) ?></strong></td>
          <td><?= (int)$sv['pros'] ?></td>
          <td class="actions"><a class="icon-btn" href="?editar=<?= $sv['id'] ?>" title="Editar">✎</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>

  <section class="panel sticky">
    <div class="panel-head"><h2><?= $edit ? 'Editar serviço' : 'Novo serviço' ?></h2><?php if ($edit): ?><a href="<?= s_url('admin/servicos') ?>" class="btn btn-sm btn-link">Cancelar</a><?php endif; ?></div>
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <label>Nome*<input name="name" value="<?= e($edit['name'] ?? '') ?>" required placeholder="Ex.: Corte feminino"></label>
      <label>Categoria
        <input name="category" list="cats" value="<?= e($edit['category'] ?? 'Cabelo') ?>">
        <datalist id="cats"><?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
      </label>
      <label>Descrição<input name="description" value="<?= e($edit['description'] ?? '') ?>" maxlength="255"></label>
      <div class="form-row">
        <label>Preço (R$)*<input name="price" inputmode="decimal" value="<?= e(isset($edit['price']) ? number_format((float)$edit['price'], 2, ',', '') : '') ?>" required></label>
        <label>Duração (min)*<input type="number" name="duration_min" min="5" step="5" value="<?= (int)($edit['duration_min'] ?? 60) ?>" required></label>
      </div>
      <label class="check"><input type="checkbox" name="active" value="1" <?= ($edit['active'] ?? 1) ? 'checked' : '' ?>> Disponível para agendamento online</label>
      <button class="btn btn-primary btn-block"><?= $edit ? 'Salvar alterações' : 'Cadastrar serviço' ?></button>
    </form>
    <?php if ($edit): ?>
      <form method="post" onsubmit="return confirm('Excluir este serviço?')" class="mt-sm">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
        <button class="btn btn-link danger btn-sm">Excluir serviço</button>
      </form>
    <?php endif; ?>
  </section>
</div>
