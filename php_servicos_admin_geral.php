<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>

<?php if ($showForm): ?>
<section class="panel edit-highlight">
  <div class="panel-head">
    <div>
      <h2 style="font-size:17px"><?= $editService ? 'Editando Serviço: ' . e($editService['name']) : 'Cadastrar Novo Serviço' ?></h2>
      <p class="small muted">Defina salão, categoria, valor, tempo de atendimento e vínculo com a equipe.</p>
    </div>
    <a class="btn btn-sm btn-outline" href="<?= url('admin/servicos') ?>">✕ Fechar formulário</a>
  </div>

  <form method="post" action="<?= url('admin/servicos') ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editService['id'] ?? 0) ?>">

    <div class="grid-2">
      <label>Salão *
        <select name="salon_id" required>
          <?php foreach ($salons as $sl): ?>
            <option value="<?= (int)$sl['id'] ?>" <?= ((int)($editService['salon_id'] ?? $salonF) === (int)$sl['id']) ? 'selected' : '' ?>>
              <?= e($sl['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Categoria *
        <input name="category" required maxlength="60" list="cat-list" value="<?= e($editService['category'] ?? 'Cabelo') ?>" placeholder="Ex.: Cabelo, Unhas, Maquiagem, Barbearia">
        <datalist id="cat-list">
          <option value="Cabelo"><option value="Unhas"><option value="Maquiagem"><option value="Tratamentos"><option value="Barbearia"><option value="Estética">
        </datalist>
      </label>
    </div>

    <div class="grid-2">
      <label>Nome do Serviço *
        <input name="name" required maxlength="120" value="<?= e($editService['name'] ?? '') ?>" placeholder="Ex.: Corte Feminino + Escova">
      </label>
      <div class="grid-2" style="gap:10px">
        <label>Preço (R$) *
          <input name="price" required value="<?= isset($editService) ? number_format((float)$editService['price'], 2, ',', '') : '80,00' ?>">
        </label>
        <label>Duração (minutos) *
          <input type="number" name="duration_min" required min="5" max="480" step="5" value="<?= (int)($editService['duration_min'] ?? 60) ?>">
        </label>
      </div>
    </div>

    <label>Descrição curta (exibida para os clientes)
      <input name="description" maxlength="240" value="<?= e($editService['description'] ?? '') ?>" placeholder="Explique brevemente o que está incluso neste serviço">
    </label>

    <div class="grid-2">
      <label>Disponibilidade
        <select name="active">
          <option value="1" <?= ($editService['active'] ?? 1) ? 'selected' : '' ?>>Ativo no catálogo</option>
          <option value="0" <?= isset($editService) && !$editService['active'] ? 'selected' : '' ?>>Inativo / Oculto</option>
        </select>
      </label>
      <label style="display:flex;align-items:center;gap:10px;flex-direction:row;cursor:pointer;padding-top:22px">
        <input type="checkbox" name="link_all_pros" value="1" <?= $editService ? '' : 'checked' ?> style="width:17px;height:17px">
        <span>Vincular este serviço a todos os profissionais deste salão</span>
      </label>
    </div>

    <div class="btn-group-row" style="justify-content:flex-end;margin-top:6px">
      <a class="btn btn-outline" href="<?= url('admin/servicos') ?>">Cancelar</a>
      <button type="submit" class="btn btn-primary"><?= $editService ? 'Salvar Serviço' : 'Cadastrar Serviço' ?></button>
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
      <label style="flex:1 1 220px">Buscar Serviço
        <input type="search" name="busca" value="<?= e($search) ?>" placeholder="Nome, categoria ou descrição…">
      </label>
      <button type="submit" class="btn btn-outline">Filtrar</button>
      <?php if ($salonF || $search !== ''): ?><a href="<?= url('admin/servicos') ?>" class="btn btn-link btn-sm">Limpar</a><?php endif; ?>
    </form>
    <?php if (!$showForm): ?>
      <a class="btn btn-primary" href="<?= url('admin/servicos?novo=1') ?>">+ Novo Serviço</a>
    <?php endif; ?>
  </div>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2 style="font-size:17px">Catálogo Geral de Serviços (<?= count($services) ?>)</h2>
      <p class="small muted">Todos os serviços de todas as unidades com preços, tempo de execução e demanda.</p>
    </div>
  </div>

  <?php if (!$services): ?>
    <p class="empty">Nenhum serviço encontrado.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Serviço</th>
            <th>Salão</th>
            <th>Preço & Duração</th>
            <th>Profissionais</th>
            <th>Pedidos / Receita</th>
            <th>Status</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($services as $sv): ?>
            <tr class="<?= $sv['active'] ? '' : 'inactive' ?>">
              <td>
                <strong><?= e($sv['name']) ?></strong>
                <br><small class="muted"><?= e($sv['category']) ?><?= $sv['creator_name'] ? ' · Criado por ' . e($sv['creator_name']) : '' ?></small>
              </td>
              <td><strong><?= e($sv['salon_name']) ?></strong></td>
              <td><strong><?= money($sv['price']) ?></strong><br><small class="muted"><?= (int)$sv['duration_min'] ?> min</small></td>
              <td><?= (int)$sv['pros_count'] ?> profis.</td>
              <td><strong><?= (int)$sv['total_appts'] ?></strong> pedidos<br><small class="muted"><?= money($sv['revenue']) ?></small></td>
              <td>
                <span class="badge <?= $sv['active'] ? 'badge-concluido' : 'badge-cancelado' ?>">
                  <?= $sv['active'] ? 'Ativo' : 'Inativo' ?>
                </span>
              </td>
              <td>
                <div class="btn-group-row">
                  <a class="btn btn-sm btn-primary" href="<?= url('admin/servicos?editar=' . (int)$sv['id']) ?>">Editar</a>
                  <form method="post" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int)$sv['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline"><?= $sv['active'] ? 'Pausar' : 'Ativar' ?></button>
                  </form>
                  <form method="post" style="display:inline" onsubmit="return confirm('Excluir permanentemente o serviço <?= e(addslashes($sv['name'])) ?>?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$sv['id'] ?>">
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
