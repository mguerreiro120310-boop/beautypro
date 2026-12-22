<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
$s = $GLOBALS['salon'];
$admin = current_admin();
$isSuperHere = !empty($admin['is_super_override']);
$allSalonsNav = $isSuperHere ? all('SELECT id, slug, name FROM salons ORDER BY name') : [];
$cur = trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(s_url('admin'))), '/');
$menu = [
    '' => ['Dashboard', '<path d="M3 13h8V3H3zm0 8h8v-6H3zm10 0h8V11h-8zm0-18v6h8V3z"/>'],
    'agendamentos' => ['Agendamentos', '<path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V9h14z"/>'],
    'clientes' => ['Clientes', '<path d="M16 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm-8 0a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm0 2c-2.3 0-7 1.2-7 3.5V19h14v-2.5C15 14.2 10.3 13 8 13zm8 0c-.3 0-.6 0-1 .1 1.2.8 2 2 2 3.4V19h6v-2.5c0-2.3-4.7-3.5-7-3.5z"/>'],
    'servicos' => ['Serviços e preços', '<path d="M9.6 6.4a4 4 0 1 0-1.4 1.4L10.6 10l-2.4 2.2a4 4 0 1 0 1.4 1.4L12 11.4l7 7h3v-1L9.6 6.4zM6 8a2 2 0 1 1 0-4 2 2 0 0 1 0 4zm0 12a2 2 0 1 1 0-4 2 2 0 0 1 0 4zm16-15h-3l-5 5 1.5 1.5z"/>'],
    'profissionais' => ['Profissionais', '<path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-2.7 0-8 1.3-8 4v2h16v-2c0-2.7-5.3-4-8-4z"/>'],
    'faturamento' => ['Faturamento', '<path d="M5 9.2h3V19H5zM10.6 5h2.8v14h-2.8zm5.6 8H19v6h-2.8z"/>'],
    'configuracoes' => ['Configurações', '<path d="M19.4 13a7.5 7.5 0 0 0 0-2l2.1-1.6-2-3.5-2.5 1a7 7 0 0 0-1.7-1L15 3h-4l-.4 2.9a7 7 0 0 0-1.7 1l-2.5-1-2 3.5L6.6 11a7.5 7.5 0 0 0 0 2l-2.1 1.6 2 3.5 2.5-1c.5.4 1.1.7 1.7 1L11 21h4l.4-2.9c.6-.3 1.2-.6 1.7-1l2.5 1 2-3.5zM13 15.5a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7z"/>'],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($menu[$cur][0] ?? 'Painel') ?> · <?= e($s['name']) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style>:root{--primary:<?= e($s['primary_color']) ?>;--primary-rgb:<?= hex_rgb($s['primary_color']) ?>;--dark:<?= e($s['secondary_color']) ?>;--dark-rgb:<?= hex_rgb($s['secondary_color']) ?>}</style>
</head>
<body>
<aside class="sidebar">
  <div class="sb-brand">
    <div class="sb-logo"><?= e(initials($s['name'])) ?></div>
    <div><strong><?= e($s['name']) ?></strong><span>Painel do salão</span></div>
  </div>
  <nav>
    <?php foreach ($menu as $k => [$label, $icon]): ?>
      <a href="<?= s_url('admin/' . $k) ?>" class="<?= $cur === $k ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><?= $icon ?></svg><?= e($label) ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sb-foot">
    <?php if ($isSuperHere): ?>
      <a href="<?= url('admin') ?>" style="color:#ffd1dc;font-weight:600">← Admin Geral</a>
    <?php endif; ?>
    <a href="<?= s_url() ?>" target="_blank">Ver site ↗</a>
    <a href="<?= url('logout.php') ?>">Sair</a>
  </div>
</aside>
<div class="sb-overlay" onclick="document.body.classList.remove('sb-open')"></div>

<div class="main">
  <header class="topbar">
    <button class="sb-toggle" onclick="document.body.classList.toggle('sb-open')" aria-label="Menu">☰</button>
    <h1><?= e($menu[$cur][0] ?? 'Painel') ?></h1>
    <div class="topbar-user">
      <?php if ($isSuperHere): ?>
        <a href="<?= url('admin') ?>" class="btn btn-sm btn-primary">← Voltar ao Admin Geral</a>
        <?php if (count($allSalonsNav) > 1): ?>
          <select class="sel-sm" onchange="if(this.value)window.location.href=this.value" aria-label="Alternar salão">
            <?php foreach ($allSalonsNav as $asn): ?>
              <option value="<?= e(url($asn['slug'] . '/admin')) ?>" <?= (int)$asn['id'] === (int)$s['id'] ? 'selected' : '' ?>>
                Salão: <?= e($asn['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
      <?php endif; ?>
      <span class="date"><?= weekday_name((int)date('w')) ?>, <?= date('d/m/Y') ?></span>
      <div class="user-chip"><span><?= e(initials($admin['name'])) ?></span><?= e(explode(' ', $admin['name'])[0]) ?></div>
    </div>
  </header>

  <?php if ($f = flashes()): ?>
    <div class="flash-wrap">
      <?php foreach ($f as $m): ?><div class="flash flash-<?= e($m['type']) ?>"><?= e($m['msg']) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="content"><?= $content ?></div>
</div>
<script>window.BP = {base: <?= json_encode(s_url()) ?>};</script>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
