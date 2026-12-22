<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>

<?php if ($showForm): ?>
<section class="panel edit-highlight">
  <div class="panel-head">
    <div>
      <h2 style="font-size:17px"><?= $editSalon ? 'Editando Salão: ' . e($editSalon['name']) : 'Cadastrar Novo Salão' ?></h2>
      <p class="small muted">Configure identidade, endereço, horário de funcionamento e o acesso do gestor local.</p>
    </div>
    <a class="btn btn-sm btn-outline" href="<?= url('admin/saloes') ?>">✕ Fechar formulário</a>
  </div>

  <form method="post" action="<?= url('admin/saloes') ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editSalon['id'] ?? 0) ?>">

    <div class="grid-2">
      <label>Nome do Salão *
        <input name="name" required minlength="2" maxlength="100" value="<?= e($editSalon['name'] ?? '') ?>" placeholder="Ex.: Studio Bella">
      </label>
      <label>Endereço na URL (slug)
        <input name="slug" maxlength="60" value="<?= e($editSalon['slug'] ?? '') ?>" placeholder="Gerado automaticamente se deixar em branco">
      </label>
    </div>

    <div class="grid-2">
      <label>Frase / Slogan da Vitrine
        <input name="slogan" maxlength="150" value="<?= e($editSalon['slogan'] ?? 'Sua beleza, nosso cuidado.') ?>">
      </label>
      <label>Endereço Físico Completo
        <input name="address" maxlength="200" value="<?= e($editSalon['address'] ?? '') ?>" placeholder="Rua, número, bairro e cidade">
      </label>
    </div>

    <div class="grid-2">
      <label>Telefone / WhatsApp
        <input name="phone" maxlength="20" data-mask="phone" value="<?= e($editSalon['phone'] ?? '') ?>" placeholder="(11) 99999-9999">
      </label>
      <div class="grid-2" style="gap:10px">
        <label>Abre às
          <input type="time" name="open_time" value="<?= e(substr($editSalon['open_time'] ?? '09:00:00', 0, 5)) ?>">
        </label>
        <label>Fecha às
          <input type="time" name="close_time" value="<?= e(substr($editSalon['close_time'] ?? '19:00:00', 0, 5)) ?>">
        </label>
      </div>
    </div>

    <div class="grid-2">
      <div class="grid-2" style="gap:10px">
        <label>Cor Principal
          <input type="color" name="primary_color" value="<?= e($editSalon['primary_color'] ?? '#b76e79') ?>" style="height:42px;padding:4px">
        </label>
        <label>Cor Escura / Menu
          <input type="color" name="secondary_color" value="<?= e($editSalon['secondary_color'] ?? '#2b2024') ?>" style="height:42px;padding:4px">
        </label>
      </div>
      <label>Status do Salão
        <select name="active">
          <option value="1" <?= ($editSalon['active'] ?? 1) ? 'selected' : '' ?>>Ativo (visível para clientes)</option>
          <option value="0" <?= isset($editSalon) && !$editSalon['active'] ? 'selected' : '' ?>>Pausado / Oculto</option>
        </select>
      </label>
    </div>

    <hr style="border:0;border-top:1px solid var(--line);margin:6px 0">
    <p class="small muted"><strong>Acesso do Gestor Local deste Salão (opcional):</strong> você (Admin Geral) já acessa todos os salões sem precisar dessas credenciais, mas pode definir um login exclusivo para o gerente desta unidade.</p>

    <div class="grid-2">
      <label>Nome do Gestor Local
        <input name="admin_name" maxlength="60" value="<?= e($editSalon['admin_name'] ?? '') ?>" placeholder="Ex.: Marina Gestora">
      </label>
      <div class="grid-2" style="gap:10px">
        <label>E-mail do Gestor Local
          <input type="email" name="admin_email" maxlength="60" value="<?= e($editSalon['admin_email'] ?? '') ?>" placeholder="gestor@salao.com">
        </label>
        <label><?= $editSalon ? 'Nova Senha (deixe vazio p/ manter)' : 'Senha Inicial (mín. 6)' ?>
          <input type="password" name="admin_password" minlength="6" maxlength="20" placeholder="••••••">
        </label>
      </div>
    </div>

    <?php if (!$editSalon): ?>
      <label style="display:flex;align-items:center;gap:10px;flex-direction:row;cursor:pointer">
        <input type="checkbox" name="seed_services" value="1" checked style="width:17px;height:17px">
        <span>Já criar catálogo inicial de serviços padrão neste salão (Corte, Escova, Manicure, Coloração, etc.)</span>
      </label>
    <?php endif; ?>

    <div class="btn-group-row" style="justify-content:flex-end;margin-top:6px">
      <a class="btn btn-outline" href="<?= url('admin/saloes') ?>">Cancelar</a>
      <button type="submit" class="btn btn-primary"><?= $editSalon ? 'Salvar Alterações do Salão' : 'Criar Novo Salão' ?></button>
    </div>
  </form>
</section>
<?php endif; ?>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2 style="font-size:17px">Todos os Salões Cadastrados (<?= count($salons) ?>)</h2>
      <p class="small muted">Entre diretamente no painel de qualquer salão, edite suas configurações, pause ou exclua.</p>
    </div>
    <?php if (!$showForm): ?>
      <a class="btn btn-primary" href="<?= url('admin/saloes?novo=1') ?>">+ Cadastrar Novo Salão</a>
    <?php endif; ?>
  </div>

  <?php if (!$salons): ?>
    <p class="empty">Nenhum salão cadastrado.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Salão</th>
            <th>Equipe & Catálogo</th>
            <th>Clientes & Reservas</th>
            <th>Faturado</th>
            <th>Status</th>
            <th>Ações do Admin Geral</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($salons as $s): ?>
            <tr class="<?= $s['active'] ? '' : 'inactive' ?>">
              <td>
                <div class="who" style="display:flex;align-items:center;gap:10px">
                  <span class="mini-av" style="background:<?= e($s['primary_color']) ?>;color:#fff;width:36px;height:36px;border-radius:10px;display:grid;place-items:center;font-weight:700">
                    <?= e(initials($s['name'])) ?>
                  </span>
                  <div>
                    <strong><?= e($s['name']) ?></strong>
                    <br><small class="muted">/<?= e($s['slug']) ?><?= $s['admin_email'] ? ' · Gestor: ' . e($s['admin_email']) : '' ?></small>
                  </div>
                </div>
              </td>
              <td><strong><?= (int)$s['pros_count'] ?></strong> profis. · <strong><?= (int)$s['services_count'] ?></strong> serviços</td>
              <td><strong><?= (int)$s['clients_count'] ?></strong> clientes · <strong><?= (int)$s['appts_count'] ?></strong> agend.</td>
              <td><strong><?= money($s['revenue']) ?></strong></td>
              <td>
                <span class="badge <?= $s['active'] ? 'badge-concluido' : 'badge-cancelado' ?>">
                  <?= $s['active'] ? 'Ativo' : 'Pausado' ?>
                </span>
              </td>
              <td>
                <div class="btn-group-row">
                  <a class="btn btn-sm btn-primary" href="<?= url($s['slug'] . '/admin') ?>">Painel do Salão →</a>
                  <a class="btn btn-sm btn-outline" href="<?= url('admin/saloes?editar=' . (int)$s['id']) ?>">Editar</a>
                  <a class="btn btn-sm btn-outline" href="<?= url($s['slug']) ?>" target="_blank">Site ↗</a>
                  <form method="post" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline"><?= $s['active'] ? 'Pausar' : 'Ativar' ?></button>
                  </form>
                  <form method="post" style="display:inline" onsubmit="return confirm('ATENÇÃO: Excluir o salão <?= e(addslashes($s['name'])) ?> apagará TODOS os seus profissionais, clientes, serviços e agendamentos. Deseja realmente excluir?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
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
