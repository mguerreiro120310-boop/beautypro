<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } $super = current_super(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Plataforma Multi-Salão · BeautyPro</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>
<aside class="sidebar">
  <div class="sb-brand">
    <div class="sb-logo">BP</div>
    <div><strong>BeautyPro</strong><span>Super-Admin SaaS</span></div>
  </div>
  <nav>
    <a href="<?= url('plataforma') ?>" class="active">Salões clientes</a>
    <a href="<?= url() ?>" target="_blank">Vitrine pública ↗</a>
  </nav>
  <div class="sb-foot">
    <span><?= e(explode(' ', $super['name'])[0]) ?></span>
    <a href="<?= url('plataforma/sair') ?>">Sair</a>
  </div>
</aside>
<div class="sb-overlay" onclick="document.body.classList.remove('sb-open')"></div>

<div class="main">
  <header class="topbar">
    <button class="sb-toggle" onclick="document.body.classList.toggle('sb-open')" aria-label="Menu">☰</button>
    <h1>Salões cadastrados</h1>
    <button class="btn btn-primary" data-modal="modal-salon">+ Novo salão</button>
  </header>

  <?php if ($f = flashes()): ?>
    <div class="flash-wrap">
      <?php foreach ($f as $m): ?><div class="flash flash-<?= e($m['type']) ?>"><?= e($m['msg']) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="content">
    <div class="stats">
      <div class="stat"><span>Total de salões</span><strong><?= (int)$totals['salons'] ?></strong><small><?= (int)$totals['active'] ?> ativos</small></div>
      <div class="stat"><span>Clientes finais</span><strong><?= (int)$totals['clients'] ?></strong><small>somando todas as unidades</small></div>
      <div class="stat"><span>Volume transacionado</span><strong><?= money($totals['revenue']) ?></strong><small>serviços concluídos</small></div>
      <div class="stat"><span>Modelo multi-tenant</span><strong>Isolado</strong><small>URL e banco por salon_id</small></div>
    </div>

    <section class="panel">
      <div class="panel-head"><h2>Unidades</h2></div>
      <?php if (!$salons): ?><p class="empty">Nenhum salão cadastrado.</p><?php else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Salão</th><th>Endereço (URL)</th><th>Admin</th><th>Equipe / Clientes</th><th>Agend.</th><th>Faturado</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($salons as $s): ?>
          <tr class="<?= $s['active'] ? '' : 'inactive' ?>">
            <td>
              <div class="who">
                <span class="mini-av" style="background:<?= e($s['primary_color']) ?>;color:#fff"><?= e(initials($s['name'])) ?></span>
                <div><strong><?= e($s['name']) ?></strong><br><small class="muted"><?= e($s['phone']) ?></small></div>
              </div>
            </td>
            <td><a href="<?= url($s['slug']) ?>" target="_blank">/<?= e($s['slug']) ?> ↗</a></td>
            <td><small><?= e($s['admin_email'] ?: '—') ?></small></td>
            <td><?= (int)$s['pros_count'] ?> prof. · <?= (int)$s['clients_count'] ?> cli.</td>
            <td><?= (int)$s['appts_count'] ?></td>
            <td><?= money($s['revenue']) ?></td>
            <td>
              <span class="badge <?= $s['active'] ? 'badge-concluido' : 'badge-cancelado' ?>">
                <?= $s['active'] ? 'Ativo' : 'Suspenso' ?>
              </span>
            </td>
            <td class="actions">
              <form method="post" action="<?= url('plataforma/acessar') ?>" class="inline">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                <button class="btn btn-sm btn-outline" title="Entrar no painel deste salão">Painel →</button>
              </form>
              <form method="post" action="<?= url('plataforma/status') ?>" class="inline">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                <button class="btn btn-sm btn-link"><?= $s['active'] ? 'Suspender' : 'Ativar' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
    </section>
  </div>
</div>

<div class="modal" id="modal-salon">
  <div class="modal-box">
    <div class="modal-head"><h2>Cadastrar novo salão</h2><button class="icon-btn" data-close>×</button></div>
    <form method="post" action="<?= url('plataforma/criar') ?>" class="form">
      <?= csrf_field() ?>
      <div class="form-row">
        <label>Nome do salão*<input name="name" required placeholder="Ex.: Studio Aurora" id="s-name"></label>
        <label>Slug da URL*<input name="slug" required placeholder="studio-aurora" id="s-slug"></label>
      </div>
      <label>Slogan<input name="slogan" value="Sua beleza, nosso cuidado."></label>
      <div class="form-row">
        <label>Telefone<input name="phone" data-mask="phone" placeholder="(11) 99999-9999"></label>
        <label>WhatsApp (com DDI)<input name="whatsapp" placeholder="5511999999999"></label>
      </div>
      <label>Endereço<input name="address" placeholder="Rua, número - Bairro, Cidade"></label>
      <div class="form-row">
        <label>Cor principal<span class="color-in"><input type="color" name="primary_color" value="#b76e79"></span></label>
        <label>Cor escura<span class="color-in"><input type="color" name="secondary_color" value="#2b2024"></span></label>
      </div>
      <fieldset>
        <legend>Conta do administrador do salão</legend>
        <label>Nome do responsável<input name="admin_name" placeholder="Ex.: Ana Paula"></label>
        <div class="form-row">
          <label>E-mail de login*<input type="email" name="admin_email" required></label>
          <label>Senha inicial*<input type="text" name="admin_password" minlength="6" value="123456" required></label>
        </div>
      </fieldset>
      <label class="check"><input type="checkbox" name="seed_services" value="1" checked> Já cadastrar catálogo inicial (Corte, Escova, Coloração, Hidratação, Manicure e Maquiagem)</label>
      <button class="btn btn-primary btn-block">Criar salão pronto para uso</button>
    </form>
  </div>
</div>

<script src="<?= asset('js/admin.js') ?>"></script>
<script>
  const n = document.getElementById('s-name'), s = document.getElementById('s-slug');
  if (n && s) n.addEventListener('input', () => {
    if (!s.dataset.touched) s.value = n.value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  });
  if (s) s.addEventListener('input', () => s.dataset.touched = '1');
</script>
</body>
</html>
