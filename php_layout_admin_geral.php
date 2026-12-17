<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
$cur = trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(url('admin'))), '/');
$menu = [
    ''              => ['Visão Geral', '<path d="M3 13h8V3H3zm0 8h8v-6H3zm10 0h8V11h-8zm0-18v6h8V3z"/>'],
    'profissionais' => ['Profissionais', '<path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-2.7 0-8 1.3-8 4v2h16v-2c0-2.7-5.3-4-8-4z"/>'],
    'servicos'      => ['Serviços', '<path d="M9.6 6.4a4 4 0 1 0-1.4 1.4L10.6 10l-2.4 2.2a4 4 0 1 0 1.4 1.4L12 11.4l7 7h3v-1L9.6 6.4z"/>'],
    'clientes'      => ['Clientes', '<path d="M16 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm-8 0a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm0 2c-2.3 0-7 1.2-7 3.5V19h14v-2.5C15 14.2 10.3 13 8 13zm8 0c-.3 0-.6 0-1 .1 1.2.8 2 2 2 3.4V19h6v-2.5c0-2.3-4.7-3.5-7-3.5z"/>'],
    'agendamentos'  => ['Agendamentos', '<path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V9h14z"/>'],
    'saloes'        => ['Salões / Unidades', '<path d="M4 6h16v2H4zm2 4h12v10H6z"/>'],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($menu[$cur][0] ?? 'Controle Geral') ?> · BeautyPro Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>
<aside class="sidebar">
  <div class="sb-brand">
    <div class="sb-logo">ADM</div>
    <div>
      <strong>BeautyPro</strong>
      <span>Controle Total</span>
    </div>
  </div>
  <nav>
    <?php foreach ($menu as $k => [$label, $icon]): ?>
      <a href="<?= url('admin/' . $k) ?>" class="<?= $cur === $k ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><?= $icon ?></svg><?= e($label) ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sb-foot">
    <a href="<?= url() ?>" target="_blank">Vitrine ↗</a>
    <a href="<?= url('admin/sair') ?>">Sair</a>
  </div>
</aside>
<div class="sb-overlay" onclick="document.body.classList.remove('sb-open')"></div>

<div class="main">
  <header class="topbar">
    <button type="button" class="sb-toggle" onclick="document.body.classList.toggle('sb-open')" aria-label="Menu">☰</button>
    <h1><?= e($menu[$cur][0] ?? 'Controle Total') ?></h1>
    <div class="topbar-user">
      <a href="<?= url() ?>" class="btn btn-sm btn-outline">← Retornar ao site</a>
      <div class="user-chip"><span><?= e(initials($super['name'])) ?></span><?= e($super['name']) ?></div>
    </div>
  </header>

  <?php if ($f = flashes()): ?>
    <div class="flash-wrap">
      <?php foreach ($f as $m): ?><div class="flash flash-<?= e($m['type']) ?>"><?= e($m['msg']) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="content"><?= $content ?></div>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
