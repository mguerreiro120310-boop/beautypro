<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
/** @var array $s */
$s = $GLOBALS['salon'];
$client  = current_client();
$proUser = current_pro();
$current = trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(s_url())), '/');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? $s['name']) ?> · <?= e($s['slogan'] ?: 'Salão de Beleza') ?></title>
  <meta name="description" content="<?= e($s['subtitle']) ?>">
  <meta name="theme-color" content="<?= e($s['primary_color']) ?>">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <link rel="manifest" href="<?= url('manifest.webmanifest') ?>">
  <link rel="icon" href="<?= asset('icon.svg') ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/site.css') ?>">
  <style id="bp-theme-vars"><?= theme_style_vars($s) ?></style>
</head>
<body>
<header class="nav" id="nav">
  <div class="container nav-inner">
    <div style="display:flex;align-items:center;gap:12px">
      <a href="<?= url() ?>#saloes" class="btn btn-outline btn-sm" title="Voltar para a página de escolha do salão">← Escolher Salão</a>
      <a href="<?= s_url() ?>" class="brand">
        <?php if ($s['logo']): ?><img src="<?= e(img_src($s['logo'])) ?>" alt="<?= e($s['name']) ?>"><?php endif; ?>
        <span><?= e($s['name']) ?></span>
      </a>
    </div>
    <button type="button" class="nav-toggle" aria-label="Menu"><span></span><span></span><span></span></button>
    <nav class="nav-links">
      <a href="<?= s_url() ?>" class="<?= $current === '' ? 'active' : '' ?>">Início</a>
      <a href="<?= s_url('servicos') ?>" class="<?= $current === 'servicos' ? 'active' : '' ?>">Serviços</a>
      <a href="<?= s_url() ?>#equipe">Profissionais</a>
      <?php if ($client): ?>
        <a href="<?= s_url('minha-conta') ?>" class="<?= str_starts_with($current, 'minha-conta') ? 'active' : '' ?>">Minha Conta (<?= e(explode(' ', $client['name'])[0]) ?>)</a>
      <?php elseif ($proUser): ?>
        <a href="<?= s_url('profissional') ?>" class="<?= str_starts_with($current, 'profissional') ? 'active' : '' ?>">Painel (<?= e(explode(' ', $proUser['name'])[0]) ?>)</a>
      <?php else: ?>
        <a href="<?= s_url('entrar') ?>" class="<?= $current === 'entrar' ? 'active' : '' ?>">Entrar</a>
        <a href="<?= url('cadastro.php?salao=' . urlencode($s['slug'])) ?>" class="btn btn-outline btn-sm">+ Cadastrar</a>
      <?php endif; ?>
      <a href="<?= s_url('agendar') ?>" class="btn btn-primary btn-sm">Agendar Horário</a>
    </nav>
  </div>
</header>

<?php if ($f = flashes()): ?>
<div class="toasts">
  <?php foreach ($f as $m): ?><div class="toast toast-<?= e($m['type']) ?>"><?= e($m['msg']) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<main><?= $content ?></main>

<footer class="footer" id="contato">
  <div class="container footer-grid">
    <div>
      <div class="brand brand-light"><span><?= e($s['name']) ?></span></div>
      <p class="muted-light"><?= e($s['slogan']) ?></p>
    </div>
    <div>
      <h4>Endereço e Contato</h4>
      <?php if ($s['address']): ?><p><?= e($s['address']) ?></p><?php endif; ?>
      <?php if ($s['phone']): ?><p><?= e($s['phone']) ?></p><?php endif; ?>
    </div>
    <div>
      <h4>Horário de Funcionamento</h4>
      <p><?= e(days_label($s['open_days'])) ?> · <?= substr($s['open_time'], 0, 5) ?> às <?= substr($s['close_time'], 0, 5) ?></p>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> <?= e($s['name']) ?> · <a href="<?= url() ?>">Ver outros salões</a></span>
    <span>
      <a href="<?= s_url('entrar') ?>">Área do Cliente</a> ·
      <a href="<?= s_url('profissional') ?>">Área do Profissional</a> ·
      <a href="<?= s_url('admin') ?>">Painel do Salão</a>
    </span>
  </div>
</footer>

<?php if ($s['whatsapp']): ?>
<a class="whats" href="https://wa.me/<?= e(preg_replace('/\D/', '', $s['whatsapp'])) ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
  <svg viewBox="0 0 24 24" width="26" height="26" fill="#fff"><path d="M17.5 14.4c-.3-.1-1.7-.8-2-.9-.3-.1-.5-.1-.7.1-.2.3-.8.9-.9 1.1-.2.2-.3.2-.6.1-.3-.1-1.2-.5-2.4-1.5-.9-.8-1.5-1.8-1.6-2.1-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.7-.7 2-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.3zM12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2z"/></svg>
</a>
<?php endif; ?>

<script>window.BP = {base: <?= json_encode(s_url()) ?>, csrf: <?= json_encode(csrf_token()) ?>};</script>
<script src="<?= asset('js/site.js') ?>"></script>

<!-- Barra inferior fixa para navegação mobile -->
<nav class="mobile-tabbar" aria-label="Navegação mobile">
  <a href="<?= url() ?>#saloes">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M4 6h16v2H4zm2 4h12v10H6z"/></svg>
    <span>Salões</span>
  </a>
  <a href="<?= s_url() ?>" class="<?= $current === '' ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
    <span>Início</span>
  </a>
  <a href="<?= s_url('agendar') ?>" class="tab-cta <?= $current === 'agendar' ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V9h14z"/></svg>
    <span>Agendar</span>
  </a>
  <?php if ($client): ?>
    <a href="<?= s_url('minha-conta') ?>" class="<?= str_starts_with($current, 'minha-conta') ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-2.7 0-8 1.3-8 4v2h16v-2c0-2.7-5.3-4-8-4z"/></svg>
      <span>Conta</span>
    </a>
  <?php elseif (!$proUser): ?>
    <a href="<?= url('cadastro.php?salao=' . urlencode($s['slug'])) ?>">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M15 12c2.2 0 4-1.8 4-4s-1.8-4-4-4-4 1.8-4 4 1.8 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.7 0-8 1.3-8 4v2h16v-2c0-2.7-5.3-4-8-4z"/></svg>
      <span>Cadastrar</span>
    </a>
  <?php else: ?>
    <a href="<?= s_url('servicos') ?>" class="<?= $current === 'servicos' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M9.6 6.4a4 4 0 1 0-1.4 1.4L10.6 10l-2.4 2.2a4 4 0 1 0 1.4 1.4L12 11.4l7 7h3v-1L9.6 6.4z"/></svg>
      <span>Serviços</span>
    </a>
  <?php endif; ?>
  <a href="<?= $proUser ? s_url('profissional') : s_url('entrar') ?>" class="<?= str_starts_with($current, 'profissional') || $current === 'entrar' ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-2.7 0-8 1.3-8 4v2h16v-2c0-2.7-5.3-4-8-4z"/></svg>
    <span><?= $proUser ? 'Painel' : 'Entrar' ?></span>
  </a>
</nav>
</body>
</html>
