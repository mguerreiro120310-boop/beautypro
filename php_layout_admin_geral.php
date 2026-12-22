<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
$cur = trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(url('admin'))), '/');
$counts = one(
    "SELECT
        (SELECT COUNT(*) FROM salons) AS salons,
        (SELECT COUNT(*) FROM professionals) AS pros,
        (SELECT COUNT(*) FROM services) AS services,
        (SELECT COUNT(*) FROM clients) AS clients,
        (SELECT COUNT(*) FROM appointments) AS appts"
);
$navSalons = all('SELECT id, slug, name, primary_color, active FROM salons ORDER BY id ASC');

$menu = [
    ''              => ['Início (Resumo)',   'Visão geral e atalhos rápidos do sistema',          null,                       '<path d="M3 13h8V3H3zm0 8h8v-6H3zm10 0h8V11h-8zm0-18v6h8V3z"/>'],
    'saloes'        => ['Salões',            'Criar, editar, pausar, excluir ou entrar nos salões', (int)$counts['salons'],   '<path d="M4 6h16v2H4zm2 4h12v10H6z"/>'],
    'profissionais' => ['Profissionais',     'Cadastrar, editar, trocar senha ou excluir perfis',  (int)$counts['pros'],     '<path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-2.7 0-8 1.3-8 4v2h16v-2c0-2.7-5.3-4-8-4z"/>'],
    'servicos'      => ['Serviços e Preços', 'Controlar catálogo, valores e tempos de atendimento',(int)$counts['services'], '<path d="M9.6 6.4a4 4 0 1 0-1.4 1.4L10.6 10l-2.4 2.2a4 4 0 1 0 1.4 1.4L12 11.4l7 7h3v-1L9.6 6.4z"/>'],
    'clientes'      => ['Clientes',          'Gerenciar contas, redefinir senhas e ver histórico', (int)$counts['clients'],  '<path d="M16 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm-8 0a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm0 2c-2.3 0-7 1.2-7 3.5V19h14v-2.5C15 14.2 10.3 13 8 13zm8 0c-.3 0-.6 0-1 .1 1.2.8 2 2 2 3.4V19h6v-2.5c0-2.3-4.7-3.5-7-3.5z"/>'],
    'agendamentos'  => ['Agendamentos',      'Criar reservas, confirmar, concluir ou excluir',     (int)$counts['appts'],    '<path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V9h14z"/>'],
    'conta'         => ['Minha Senha Admin', 'Alterar nome, e-mail ou senha do Admin Geral',       null,                     '<path d="M12 1L3 5v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/>'],
];
$curInfo = $menu[$cur] ?? ['Controle Total', 'Administração geral da plataforma', null, ''];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($curInfo[0]) ?> · Admin Geral · BeautyPro</title>
  <link rel="icon" href="<?= asset('icon.svg') ?>" type="image/svg+xml">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style>
    .sb-count { margin-left: auto; background: rgba(255,255,255,.14); color: #fff; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 999px; }
    .sidebar nav a.active .sb-count { background: rgba(255,255,255,.26); }
    .sb-salons { padding: 12px 14px; border-top: 1px solid rgba(255,255,255,.08); }
    .sb-salons-title { font-size: 10.5px; text-transform: uppercase; letter-spacing: .09em; color: rgba(255,255,255,.5); margin: 0 4px 8px; font-weight: 600; }
    .sb-salon-link { display: flex; align-items: center; gap: 8px; padding: 7px 10px; border-radius: 8px; color: rgba(255,255,255,.78); font-size: 12.5px; transition: .15s; }
    .sb-salon-link:hover { background: rgba(255,255,255,.08); color: #fff; }
    .sb-dot { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; }
    .topbar-head { flex: 1; min-width: 0; }
    .topbar-head h1 { font-size: 22px; line-height: 1.2; }
    .topbar-head p { font-size: 12.5px; color: var(--muted); margin-top: 2px; }

    /* Componentes organizados e intuitivos do Admin Geral */
    .adm-quick-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 12px; }
    .adm-quick-btn { background: #fff; border: 1.5px solid var(--line); border-radius: 13px; padding: 15px 16px; display: flex; flex-direction: column; gap: 4px; transition: all .15s ease; box-shadow: var(--shadow); color: var(--text); }
    .adm-quick-btn:hover { border-color: var(--primary); transform: translateY(-2px); }
    .adm-quick-btn strong { font-size: 14.5px; color: var(--dark); display: flex; align-items: center; gap: 6px; }
    .adm-quick-btn span { font-size: 12px; color: var(--muted); }
    .adm-salon-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(310px, 1fr)); gap: 16px; }
    .adm-salon-card { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 20px; display: flex; flex-direction: column; gap: 14px; box-shadow: var(--shadow); }
    .adm-salon-metrics { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; background: var(--bg); padding: 10px 12px; border-radius: 10px; text-align: center; }
    .adm-salon-metrics b { display: block; font-size: 15px; color: var(--dark); }
    .adm-salon-metrics small { font-size: 11px; color: var(--muted); }
    .btn-group-row { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .btn-danger-soft { background: #fff5f5; border-color: #feb2b2; color: #c53030; }
    .btn-danger-soft:hover { background: #c53030; border-color: #c53030; color: #fff; }
    .btn-ok-soft { background: #f0fff4; border-color: #9ae6b4; color: #276749; }
    .btn-ok-soft:hover { background: #2f855a; border-color: #2f855a; color: #fff; }
    .edit-highlight { border: 2px solid var(--primary); background: #fffdfd; }
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="sb-brand">
    <div class="sb-logo">ADM</div>
    <div>
      <strong>Admin Geral</strong>
      <span>Poder Total no Site</span>
    </div>
  </div>

  <nav>
    <?php foreach ($menu as $k => [$label, $desc, $cnt, $icon]): ?>
      <a href="<?= url($k === '' ? 'admin' : 'admin/' . $k) ?>" class="<?= $cur === $k ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" width="19" height="19" fill="currentColor"><?= $icon ?></svg>
        <span><?= e($label) ?></span>
        <?php if ($cnt !== null): ?><small class="sb-count"><?= $cnt ?></small><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <?php if ($navSalons): ?>
  <div class="sb-salons">
    <div class="sb-salons-title">Entrar direto em um salão</div>
    <?php foreach ($navSalons as $ns): ?>
      <a class="sb-salon-link" href="<?= url($ns['slug'] . '/admin') ?>" title="Abrir painel interno de <?= e($ns['name']) ?>">
        <span class="sb-dot" style="background:<?= e($ns['primary_color']) ?>"></span>
        <span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e($ns['name']) ?></span>
        <span style="opacity:.6">→</span>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="sb-foot">
    <a href="<?= url() ?>" target="_blank">Abrir Site ↗</a>
    <a href="<?= url('logout.php') ?>">Sair</a>
  </div>
</aside>
<div class="sb-overlay" onclick="document.body.classList.remove('sb-open')"></div>

<div class="main">
  <header class="topbar">
    <button type="button" class="sb-toggle" onclick="document.body.classList.toggle('sb-open')" aria-label="Menu">☰</button>
    <div class="topbar-head">
      <h1><?= e($curInfo[0]) ?></h1>
      <p><?= e($curInfo[1]) ?></p>
    </div>
    <div class="topbar-user">
      <?php if ($navSalons): ?>
        <select class="sel-sm" onchange="if(this.value)window.location.href=this.value" aria-label="Entrar no painel de um salão">
          <option value="">Ir para painel do salão…</option>
          <?php foreach ($navSalons as $ns): ?>
            <option value="<?= e(url($ns['slug'] . '/admin')) ?>"><?= e($ns['name']) ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
      <a href="<?= url() ?>" class="btn btn-sm btn-outline">Ver Vitrine</a>
      <div class="user-chip"><span><?= e(initials($super['name'])) ?></span><?= e(explode(' ', $super['name'])[0]) ?></div>
      <a href="<?= url('logout.php') ?>" class="btn btn-sm btn-outline">Sair</a>
    </div>
  </header>

  <?php if ($f = flashes()): ?>
    <div class="flash-wrap">
      <?php foreach ($f as $m):
        $ft = in_array($m['type'], ['ok', 'success'], true) ? 'success' : (in_array($m['type'], ['err', 'error'], true) ? 'error' : 'info');
      ?>
        <div class="flash flash-<?= $ft ?>"><?= e($m['msg']) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="content"><?= $content ?></div>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
