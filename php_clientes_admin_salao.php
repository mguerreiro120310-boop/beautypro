<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<div class="grid-side">
  <section class="panel">
    <form class="panel-head" method="get">
      <input type="search" name="busca" value="<?= e($search) ?>" placeholder="Buscar por nome, e-mail ou telefone…" class="search">
      <button class="btn btn-outline btn-sm">Buscar</button>
    </form>
    <?php if (!$clients): ?><p class="empty">Nenhum cliente encontrado.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Cliente</th><th>Contato</th><th>Atend.</th><th>Último</th><th>Total gasto</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($clients as $c): ?>
        <tr>
          <td><div class="who"><span class="mini-av"><?= e(initials($c['name'])) ?></span><div><strong><?= e($c['name']) ?></strong>
            <?php if ($c['password_hash']): ?><small class="tag">conta online</small><?php endif; ?></div></div></td>
          <td><?= e($c['phone']) ?><br><small class="muted"><?= e($c['email']) ?></small></td>
          <td><?= (int)$c['visits'] ?></td>
          <td><?= $c['last_visit'] ? dt_br($c['last_visit'], 'd/m/Y') : '—' ?></td>
          <td><?= money($c['spent']) ?></td>
          <td class="actions">
            <?php if ($c['phone']): ?><a class="icon-btn" title="WhatsApp" target="_blank" href="https://wa.me/55<?= e(preg_replace('/\D/', '', $c['phone'])) ?>">✆</a><?php endif; ?>
            <a class="icon-btn" title="Editar" href="?editar=<?= $c['id'] ?>">✎</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>

  <section class="panel sticky">
    <div class="panel-head"><h2><?= $edit ? 'Editar cliente' : 'Novo cliente' ?></h2><?php if ($edit): ?><a href="<?= s_url('admin/clientes') ?>" class="btn btn-sm btn-link">Cancelar</a><?php endif; ?></div>
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <label>Nome*<input name="name" value="<?= e($edit['name'] ?? '') ?>" required></label>
      <label>Telefone / WhatsApp<input name="phone" value="<?= e($edit['phone'] ?? '') ?>" data-mask="phone"></label>
      <label>E-mail<input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>"></label>
      <label>Data de nascimento<input type="date" name="birthdate" value="<?= e($edit['birthdate'] ?? '') ?>"></label>
      <label>Observações<textarea name="notes" rows="3" placeholder="Alergias, preferências…"><?= e($edit['notes'] ?? '') ?></textarea></label>
      <button class="btn btn-primary btn-block"><?= $edit ? 'Salvar alterações' : 'Cadastrar cliente' ?></button>
    </form>
    <?php if ($edit): ?>
      <form method="post" onsubmit="return confirm('Excluir cliente e todo o histórico de agendamentos?')" class="mt-sm">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
        <button class="btn btn-link danger btn-sm">Excluir cliente</button>
      </form>
    <?php endif; ?>
  </section>
</div>
