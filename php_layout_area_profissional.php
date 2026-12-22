<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
$s   = $GLOBALS['salon'];
$pro = one('SELECT * FROM professionals WHERE id=? AND salon_id=?', [current_pro()['id'], $s['id']]);
$cur = trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(s_url('profissional'))), '/');
$menu = [
    ''              => ['Minha Agenda', '<path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V9h14z"/>'],
    'servicos'      => ['Meus Serviços', '<path d="M9.6 6.4a4 4 0 1 0-1.4 1.4L10.6 10l-2.4 2.2a4 4 0 1 0 1.4 1.4L12 11.4l7 7h3v-1L9.6 6.4zM6 8a2 2 0 1 1 0-4 2 2 0 0 1 0 4zm0 12a2 2 0 1 1 0-4 2 2 0 0 1 0 4zm16-15h-3l-5 5 1.5 1.5z"/>'],
    'horarios'      => ['Meus Horários', '<path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm1 11h-5V7h2v4h3z"/>'],
    'perfil'        => ['Meu Perfil e Local', '<path d="M12 2C8.1 2 5 5.1 5 9c0 5.2 7 13 7 13s7-7.8 7-13c0-3.9-3.1-7-7-7zm0 9.5A2.5 2.5 0 1 1 14.5 9 2.5 2.5 0 0 1 12 11.5z"/>'],
    'configuracoes' => ['Visual e Senha', '<path d="M19.4 13a7.5 7.5 0 0 0 0-2l2.1-1.6-2-3.5-2.5 1a7 7 0 0 0-1.7-1L15 3h-4l-.4 2.9a7 7 0 0 0-1.7 1l-2.5-1-2 3.5L6.6 11a7.5 7.5 0 0 0 0 2l-2.1 1.6 2 3.5 2.5-1c.5.4 1.1.7 1.7 1L11 21h4l.4-2.9c.6-.3 1.2-.6 1.7-1l2.5 1 2-3.5zM13 15.5a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7z"/>'],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($menu[$cur][0] ?? 'Área do Profissional') ?> · <?= e($pro['name']) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style id="bp-theme-vars"><?= theme_style_vars($s) ?></style>
</head>
<body>
<aside class="sidebar">
  <div class="sb-brand">
    <div class="sb-logo">
      <?php if ($pro['photo']): ?><img src="<?= e(img_src($pro['photo'])) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:12px">
      <?php else: ?><?= e(initials($pro['name'])) ?><?php endif; ?>
    </div>
    <div>
      <strong><?= e(explode(' ', $pro['name'])[0]) ?></strong>
      <span>Profissional Verificado · <?= e($s['name']) ?></span>
    </div>
  </div>
  <nav>
    <?php foreach ($menu as $k => [$label, $icon]): ?>
      <a href="<?= s_url('profissional/' . $k) ?>" class="<?= $cur === $k ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><?= $icon ?></svg><?= e($label) ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sb-foot">
    <a href="<?= s_url() ?>" target="_blank">Ver site do salão ↗</a>
    <a href="<?= s_url('profissional/sair') ?>">Sair</a>
  </div>
</aside>
<div class="sb-overlay" onclick="document.body.classList.remove('sb-open')"></div>

<div class="main">
  <header class="topbar">
    <button type="button" class="sb-toggle" onclick="document.body.classList.toggle('sb-open')" aria-label="Menu">☰</button>
    <h1><?= e($menu[$cur][0] ?? 'Área do Profissional') ?></h1>
    <div class="topbar-user">
      <a href="<?= url() ?>#saloes" class="btn btn-sm btn-outline">← Escolher Salão</a>
      <a href="<?= s_url() ?>" class="btn btn-sm btn-outline">Retornar ao salão</a>
      <span class="badge <?= $pro['active'] ? 'badge-concluido' : 'badge-cancelado' ?>">
        <?= $pro['active'] ? 'Agenda aberta' : 'Agenda pausada' ?>
      </span>
      <div class="user-chip"><span><?= e(initials($pro['name'])) ?></span><?= e($pro['name']) ?></div>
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
