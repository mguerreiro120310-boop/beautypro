<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>

<?php if ($showForm): ?>
<section class="panel edit-highlight">
  <div class="panel-head">
    <div>
      <h2 style="font-size:17px"><?= $editClient ? 'Editando Cliente: ' . e($editClient['name']) : 'Cadastrar Novo Cliente' ?></h2>
      <p class="small muted">Atualize informações de contato ou defina/redefina uma senha de acesso online (válida em todos os salões).</p>
    </div>
    <a class="btn btn-sm btn-outline" href="<?= url('admin/clientes') ?>">✕ Fechar formulário</a>
  </div>

  <form method="post" action="<?= url('admin/clientes') ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editClient['id'] ?? 0) ?>">

    <div class="grid-2">
      <label>Salão de Origem *
        <select name="salon_id" required>
          <?php foreach ($salons as $sl): ?>
            <option value="<?= (int)$sl['id'] ?>" <?= ((int)($editClient['salon_id'] ?? $salonF) === (int)$sl['id']) ? 'selected' : '' ?>>
              <?= e($sl['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Nome Completo *
        <input name="name" required minlength="2" maxlength="60" value="<?= e($editClient['name'] ?? '') ?>" placeholder="Nome do cliente">
      </label>
    </div>

    <div class="grid-2">
      <label>E-mail de Login
        <input type="email" name="email" maxlength="60" value="<?= e($editClient['email'] ?? '') ?>" placeholder="cliente@email.com">
      </label>
      <label>Telefone / WhatsApp
        <input name="phone" maxlength="15" data-mask="phone" value="<?= e($editClient['phone'] ?? '') ?>" placeholder="(11) 99999-9999">
      </label>
    </div>

    <div class="grid-2">
      <label>Data de Nascimento
        <input type="date" name="birthdate" value="<?= e($editClient['birthdate'] ?? '') ?>">
      </label>
      <label><?= $editClient ? 'Redefinir Senha Online (deixe vazio p/ manter)' : 'Senha Online (opcional, 6 a 20 caract.)' ?>
        <input type="password" name="password" minlength="6" maxlength="20" placeholder="••••••">
      </label>
    </div>

    <label>Observações
      <input name="notes" maxlength="300" value="<?= e($editClient['notes'] ?? '') ?>" placeholder="Preferências, observações de atendimento…">
    </label>

    <div class="btn-group-row" style="justify-content:flex-end;margin-top:6px">
      <a class="btn btn-outline" href="<?= url('admin/clientes') ?>">Cancelar</a>
      <button type="submit" class="btn btn-primary"><?= $editClient ? 'Salvar Cliente' : 'Cadastrar Cliente' ?></button>
    </div>
  </form>
</section>
<?php endif; ?>

<section class="panel">
  <div class="toolbar">
    <form class="filters" method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;flex:1">
      <label>Filtrar por Salão
        <select name="salao">
          <option value="0">Todos os salões</option>
          <?php foreach ($salons as $sl): ?>
            <option value="<?= (int)$sl['id'] ?>" <?= $salonF == $sl['id'] ? 'selected' : '' ?>><?= e($sl['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label style="flex:1 1 220px">Buscar Cliente
        <input type="search" name="busca" value="<?= e($search) ?>" placeholder="Nome, e-mail ou telefone…">
      </label>
      <button type="submit" class="btn btn-outline">Filtrar</button>
      <?php if ($salonF || $search !== ''): ?><a href="<?= url('admin/clientes') ?>" class="btn btn-link btn-sm">Limpar</a><?php endif; ?>
    </form>
    <?php if (!$showForm): ?>
      <a class="btn btn-primary" href="<?= url('admin/clientes?novo=1') ?>">+ Novo Cliente</a>
    <?php endif; ?>
  </div>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2 style="font-size:17px">Base Geral de Clientes (<?= count($clients) ?>)</h2>
      <p class="small muted">Edite dados, redefina senhas, consulte histórico de consumo ou exclua contas.</p>
    </div>
  </div>

  <?php if (!$clients): ?>
    <p class="empty">Nenhum cliente encontrado.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Cliente</th>
            <th>Salão Base</th>
            <th>Contato</th>
            <th>Agendamentos</th>
            <th>Última Visita</th>
            <th>Total Gasto</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($clients as $c): ?>
            <tr>
              <td>
                <strong><?= e($c['name']) ?></strong>
                <?php if ($c['password_hash']): ?>
                  <br><span class="badge badge-confirmado">Conta online ativa</span>
                <?php endif; ?>
              </td>
              <td><?= e($c['salon_name']) ?></td>
              <td><?= e($c['phone'] ?: '—') ?><br><small class="muted"><?= e($c['email'] ?: '') ?></small></td>
              <td><strong><?= (int)$c['total_appts'] ?></strong></td>
              <td><?= $c['last_appt'] ? dt_br($c['last_appt'], 'd/m/Y') : '—' ?></td>
              <td><strong><?= money($c['spent']) ?></strong></td>
              <td>
                <div class="btn-group-row">
                  <a class="btn btn-sm btn-primary" href="<?= url('admin/clientes?editar=' . (int)$c['id']) ?>">Editar / Senha</a>
                  <form method="post" style="display:inline" onsubmit="return confirm('Excluir permanentemente a conta de <?= e(addslashes($c['name'])) ?>?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger-soft">Excluir</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
