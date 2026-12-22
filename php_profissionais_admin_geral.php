<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>

<?php if ($showForm): ?>
<section class="panel edit-highlight">
  <div class="panel-head">
    <div>
      <h2 style="font-size:17px"><?= $editPro ? 'Editando Profissional: ' . e($editPro['name']) : 'Cadastrar Novo Profissional' ?></h2>
      <p class="small muted">Altere dados, salão vinculado, horários, comissão ou redefina a senha de acesso.</p>
    </div>
    <a class="btn btn-sm btn-outline" href="<?= url('admin/profissionais') ?>">✕ Fechar formulário</a>
  </div>

  <form method="post" action="<?= url('admin/profissionais') ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editPro['id'] ?? 0) ?>">

    <div class="grid-2">
      <label>Salão Vinculado *
        <select name="salon_id" required>
          <?php foreach ($salons as $sl): ?>
            <option value="<?= (int)$sl['id'] ?>" <?= ((int)($editPro['salon_id'] ?? $salonF) === (int)$sl['id']) ? 'selected' : '' ?>>
              <?= e($sl['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Nome Completo *
        <input name="name" required minlength="2" maxlength="80" value="<?= e($editPro['name'] ?? '') ?>" placeholder="Ex.: Camila Andrade">
      </label>
    </div>

    <div class="grid-2">
      <label>Função / Cargo *
        <input name="role_title" required maxlength="80" value="<?= e($editPro['role_title'] ?? '') ?>" placeholder="Ex.: Hair Stylist, Barbeiro, Manicure">
      </label>
      <label>Especialidades
        <input name="specialties" maxlength="180" value="<?= e($editPro['specialties'] ?? '') ?>" placeholder="Ex.: Cortes, colorimetria, esmaltação em gel">
      </label>
    </div>

    <div class="grid-2">
      <label>Local / Sala de Atendimento
        <input name="work_location" maxlength="150" value="<?= e($editPro['work_location'] ?? '') ?>" placeholder="Ex.: Estação 01 / Sala VIP">
      </label>
      <label>Cidade / UF
        <input name="location_city" maxlength="80" value="<?= e($editPro['location_city'] ?? '') ?>" placeholder="Ex.: São Paulo/SP">
      </label>
    </div>

    <div class="grid-2">
      <label>E-mail de Login do Profissional
        <input type="email" name="email" maxlength="60" value="<?= e($editPro['email'] ?? '') ?>" placeholder="profissional@salao.com">
      </label>
      <label><?= $editPro ? 'Redefinir Senha (deixe vazio p/ manter)' : 'Senha de Acesso (mín. 6 caract.)' ?>
        <input type="password" name="password" minlength="6" maxlength="20" placeholder="••••••">
      </label>
    </div>

    <div class="grid-2">
      <div class="grid-2" style="gap:10px">
        <label>Telefone / WhatsApp
          <input name="phone" maxlength="20" data-mask="phone" value="<?= e($editPro['phone'] ?? '') ?>" placeholder="(11) 99999-9999">
        </label>
        <label>Comissão (%)
          <input type="number" name="commission" min="0" max="100" step="1" value="<?= e((string)($editPro['commission'] ?? 50)) ?>">
        </label>
      </div>
      <div class="grid-2" style="gap:10px">
        <label>Entrada
          <input type="time" name="start_time" value="<?= e(substr($editPro['start_time'] ?? '09:00:00', 0, 5)) ?>">
        </label>
        <label>Saída
          <input type="time" name="end_time" value="<?= e(substr($editPro['end_time'] ?? '19:00:00', 0, 5)) ?>">
        </label>
      </div>
    </div>

    <div class="grid-2">
      <label>Status na Agenda
        <select name="active">
          <option value="1" <?= ($editPro['active'] ?? 1) ? 'selected' : '' ?>>Ativo (recebendo agendamentos)</option>
          <option value="0" <?= isset($editPro) && !$editPro['active'] ? 'selected' : '' ?>>Pausado</option>
        </select>
      </label>
      <?php if (!$editPro): ?>
        <label style="display:flex;align-items:center;gap:10px;flex-direction:row;cursor:pointer;padding-top:22px">
          <input type="checkbox" name="link_all_services" value="1" checked style="width:17px;height:17px">
          <span>Vincular automaticamente aos serviços ativos deste salão</span>
        </label>
      <?php endif; ?>
    </div>

    <div class="btn-group-row" style="justify-content:flex-end;margin-top:6px">
      <a class="btn btn-outline" href="<?= url('admin/profissionais') ?>">Cancelar</a>
      <button type="submit" class="btn btn-primary"><?= $editPro ? 'Salvar Alterações' : 'Cadastrar Profissional' ?></button>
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
      <label style="flex:1 1 220px">Buscar Profissional
        <input type="search" name="busca" value="<?= e($search) ?>" placeholder="Nome, e-mail, cargo ou especialidade…">
      </label>
      <button type="submit" class="btn btn-outline">Filtrar</button>
      <?php if ($salonF || $search !== ''): ?><a href="<?= url('admin/profissionais') ?>" class="btn btn-link btn-sm">Limpar</a><?php endif; ?>
    </form>
    <?php if (!$showForm): ?>
      <a class="btn btn-primary" href="<?= url('admin/profissionais?novo=1') ?>">+ Novo Profissional</a>
    <?php endif; ?>
  </div>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2 style="font-size:17px">Equipe de Profissionais (<?= count($pros) ?>)</h2>
      <p class="small muted">Ordenado por clientes atendidos e receita gerada.</p>
    </div>
  </div>

  <?php if (!$pros): ?>
    <p class="empty">Nenhum profissional encontrado.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Profissional</th>
            <th>Salão</th>
            <th>Clientes</th>
            <th>Serviços</th>
            <th>Atendimentos</th>
            <th>Faturado</th>
            <th>Status</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pros as $p): ?>
            <tr class="<?= $p['active'] ? '' : 'inactive' ?>">
              <td>
                <strong><?= e($p['name']) ?></strong>
                <br><small class="muted"><?= e($p['role_title']) ?><?= $p['email'] ? ' · ' . e($p['email']) : '' ?></small>
              </td>
              <td>
                <strong><?= e($p['salon_name']) ?></strong>
                <?php if ($p['work_location']): ?><br><small class="muted"><?= e($p['work_location']) ?></small><?php endif; ?>
              </td>
              <td><strong><?= (int)$p['unique_clients'] ?></strong></td>
              <td><?= (int)$p['services_count'] ?></td>
              <td><?= (int)$p['done_appts'] ?> / <?= (int)$p['total_appts'] ?></td>
              <td><strong><?= money($p['revenue']) ?></strong></td>
              <td>
                <span class="badge <?= $p['active'] ? 'badge-concluido' : 'badge-cancelado' ?>">
                  <?= $p['active'] ? 'Ativo' : 'Pausado' ?>
                </span>
              </td>
              <td>
                <div class="btn-group-row">
                  <a class="btn btn-sm btn-primary" href="<?= url('admin/profissionais?editar=' . (int)$p['id']) ?>">Editar / Senha</a>
                  <a class="btn btn-sm btn-outline" href="<?= url($p['salon_slug'] . '/equipe/' . (int)$p['id']) ?>" target="_blank">Perfil ↗</a>
                  <form method="post" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline"><?= $p['active'] ? 'Pausar' : 'Ativar' ?></button>
                  </form>
                  <form method="post" style="display:inline" onsubmit="return confirm('Excluir permanentemente o perfil de <?= e(addslashes($p['name'])) ?>?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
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
