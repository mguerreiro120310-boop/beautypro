<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<section class="panel">
  <div class="panel-head">
    <div>
      <h2 class="pro-sec-title">Unidades / Salões (<?= count($salons) ?>)</h2>
      <p class="pro-sec-sub">Acesse o painel de qualquer unidade, suspenda ou exclua salões completos.</p>
    </div>
    <a class="btn btn-primary" href="<?= url('plataforma') ?>">+ Criar novo salão</a>
  </div>

  <?php if (!$salons): ?><p class="empty">Nenhum salão cadastrado.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Salão</th><th>URL</th><th>Profis.</th><th>Serviços</th><th>Clientes</th><th>Agend.</th><th>Faturado</th><th>Status</th><th>Controle Total</th></tr></thead>
    <tbody>
    <?php foreach ($salons as $s): ?>
      <tr class="<?= $s['active'] ? '' : 'inactive' ?>">
        <td>
          <div class="who">
            <span class="mini-av" style="background:<?= e($s['primary_color']) ?>;color:#fff"><?= e(initials($s['name'])) ?></span>
            <div><strong><?= e($s['name']) ?></strong><br><small class="muted"><?= e($s['admin_email'] ?: '—') ?></small></div>
          </div>
        </td>
        <td><a href="<?= url($s['slug']) ?>" target="_blank">/<?= e($s['slug']) ?> ↗</a></td>
        <td><?= (int)$s['pros_count'] ?></td>
        <td><?= (int)$s['services_count'] ?></td>
        <td><?= (int)$s['clients_count'] ?></td>
        <td><?= (int)$s['appts_count'] ?></td>
        <td><strong><?= money($s['revenue']) ?></strong></td>
        <td><span class="badge <?= $s['active'] ? 'badge-concluido' : 'badge-cancelado' ?>"><?= $s['active'] ? 'Ativo' : 'Suspenso' ?></span></td>
        <td class="actions">
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="impersonate"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button type="submit" class="btn btn-sm btn-outline">Painel →</button>
          </form>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button type="submit" class="btn btn-sm btn-link"><?= $s['active'] ? 'Suspender' : 'Ativar' ?></button>
          </form>
          <form method="post" class="inline" onsubmit="return confirm('ATENÇÃO: Excluir o salão <?= e(addslashes($s['name'])) ?> apagará TODOS os seus profissionais, clientes, serviços e agendamentos. Continuar?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button type="submit" class="btn btn-sm btn-link danger">Excluir</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
