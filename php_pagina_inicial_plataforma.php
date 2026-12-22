<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } $ident = active_identity(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#b76e79">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <link rel="manifest" href="<?= url('manifest.webmanifest') ?>">
  <link rel="icon" href="<?= asset('icon.svg') ?>" type="image/svg+xml">
  <title>BeautyPro · Agendamento Online para Salões de Beleza</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/site.css') ?>">
  <style id="bp-theme-vars"><?= theme_style_vars() ?></style>
  <style>
    .plat-hero { background: linear-gradient(135deg, var(--dark) 0%, rgba(var(--dark-rgb),.88) 58%, var(--primary) 100%); color: #fff; padding: 80px 0 84px; text-align: center; }
    .plat-hero h1 { color: #fff; font-size: clamp(34px, 4.8vw, 52px); max-width: 720px; margin: 12px auto 14px; }
    .plat-hero > .container > p { max-width: 560px; margin: 0 auto 30px; font-size: 16.5px; opacity: .9; font-weight: 300; }
    .salon-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 28px; }
    .salon-card { background: #fff; border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); display: flex; flex-direction: column; border: 1px solid var(--line); }
    .salon-cover { height: 190px; background-size: cover; background-position: center; display: block; }
    .salon-body { padding: 26px; flex: 1; display: flex; flex-direction: column; gap: 10px; }
    .salon-body h3 { font-size: 24px; }
    .salon-meta { font-size: 14px; color: var(--muted); }
    .salon-actions { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: auto; padding-top: 16px; border-top: 1px solid var(--line); flex-wrap: wrap; }
  </style>
</head>
<body>
<header class="nav scrolled">
  <div class="container nav-inner">
    <a href="<?= url() ?>" class="brand"><span>BEAUTYPRO</span></a>
    <button type="button" class="nav-toggle" aria-label="Menu"><span></span><span></span><span></span></button>
    <nav class="nav-links">
      <a href="#saloes">Salões</a>
      <a href="<?= url('cliente') ?>"><?= ($ident && $ident['role'] === 'client') ? 'Minha Conta (' . e(explode(' ', $ident['name'])[0]) . ')' : 'Área do Cliente' ?></a>
      <a href="<?= url('profissional') ?>"><?= ($ident && $ident['role'] === 'pro') ? 'Meu Painel (' . e(explode(' ', $ident['name'])[0]) . ')' : 'Área do Profissional' ?></a>
      <?php if ($ident): ?>
        <a href="<?= url('dashboard.php') ?>" class="btn btn-primary btn-sm">Dashboard</a>
        <a href="<?= url('logout.php') ?>" class="btn btn-outline btn-sm">Sair</a>
      <?php else: ?>
        <a href="<?= url('cadastro.php') ?>" class="btn btn-primary btn-sm">+ Cadastrar</a>
        <a href="<?= url('login.php') ?>" class="btn btn-outline btn-sm">Entrar</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<?php if ($f = flashes()): ?>
<div class="toasts">
  <?php foreach ($f as $m): ?><div class="toast toast-<?= e($m['type']) ?>"><?= e($m['msg']) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<section class="plat-hero">
  <div class="container">
    <span class="eyebrow" style="color:rgba(255,255,255,.85)">Agendamento Online</span>
    <h1>Encontre serviços e profissionais de beleza</h1>
    <p>Pesquise por serviço, especialidade ou faixa de valor e agende seu horário online.</p>

    <div class="smart-search" data-smart-search="<?= e(url('api-busca')) ?>" data-show-salon="1">
      <div class="ss-box">
        <input type="search" class="ss-input" placeholder="Pesquisar serviço ou especialidade (ex.: corte, coloração, manicure, até 100)…" autocomplete="off">
        <button type="button" class="ss-clear" hidden aria-label="Limpar">×</button>
        <button type="button" class="btn btn-primary btn-sm ss-submit">Buscar</button>
      </div>
      <div class="ss-chips">
        <button type="button" data-q="Corte">Corte</button>
        <button type="button" data-q="Escova">Escova</button>
        <button type="button" data-q="Manicure">Manicure e Pedicure</button>
        <button type="button" data-q="Coloração">Coloração</button>
        <button type="button" data-q="Maquiagem">Maquiagem</button>
      </div>
      <div class="ss-results" hidden></div>
    </div>

    <?php if (!$ident): ?>
    <div style="margin-top:26px;display:flex;align-items:center;justify-content:center;gap:10px;flex-wrap:wrap">
      <span style="font-size:14px;opacity:.92">Novo por aqui? Cadastre-se agora:</span>
      <a href="<?= url('cadastro.php?tipo=cliente') ?>" class="btn btn-primary btn-sm">+ Cadastrar Cliente</a>
      <a href="<?= url('cadastro.php?tipo=profissional') ?>" class="btn btn-ghost-light btn-sm">+ Cadastrar Profissional</a>
      <a href="<?= url('cadastro.php?tipo=salao') ?>" class="btn btn-ghost-light btn-sm">+ Cadastrar Salão</a>
    </div>
    <?php else: ?>
    <div style="margin-top:22px;display:flex;align-items:center;justify-content:center;gap:10px;flex-wrap:wrap">
      <span style="font-size:14px;opacity:.95">Conectado(a) como <strong><?= e($ident['name']) ?></strong> (<?= e($ident['role_label']) ?>) — escolha qualquer salão abaixo:</span>
    </div>
    <?php endif; ?>
  </div>
</section>

<section class="section" id="saloes">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Salões Parceiros</span>
      <h2>Escolha um salão</h2>
    </div>
    <?php if (!$salons): ?>
      <p class="empty">Nenhum salão ativo cadastrado. <a href="<?= url('profissional#novo') ?>">Cadastrar novo salão</a>.</p>
    <?php else: ?>
    <div class="salon-grid">
      <?php foreach ($salons as $s):
        $hero = img_src($s['hero_image'], 'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=900&q=80'); ?>
        <article class="salon-card">
          <a href="<?= url($s['slug']) ?>" class="salon-cover" style="background-image:linear-gradient(180deg,transparent,rgba(0,0,0,.45)),url('<?= e($hero) ?>')"></a>
          <div class="salon-body">
            <h3><?= e($s['name']) ?></h3>
            <?php if ($s['address']): ?><p class="salon-meta"><?= e($s['address']) ?></p><?php endif; ?>
            <p class="salon-meta"><?= (int)$s['services_count'] ?> serviços · <?= (int)$s['pros_count'] ?> profissionais</p>
            <div class="salon-actions">
              <a class="btn btn-primary btn-sm" style="background:<?= e($s['primary_color']) ?>" href="<?= url($s['slug']) ?>">Escolher este salão</a>
              <div style="display:flex;gap:10px;align-items:center">
                <?php if ($ident && $ident['role'] === 'client'): ?>
                  <a class="small" style="color:<?= e($s['primary_color']) ?>;font-weight:600" href="<?= url($s['slug'] . '/agendar') ?>">Agendar já</a>
                  <span class="muted">·</span>
                  <a class="small muted" href="<?= url($s['slug'] . '/minha-conta') ?>">Minha Conta</a>
                <?php else: ?>
                  <a class="small" style="color:<?= e($s['primary_color']) ?>;font-weight:600" href="<?= url('cadastro.php?tipo=cliente&salao=' . urlencode($s['slug'])) ?>">Cadastrar</a>
                  <span class="muted">·</span>
                  <a class="small muted" href="<?= url($s['slug'] . '/entrar') ?>">Entrar</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<footer class="footer">
  <div class="container footer-bottom" style="border-top:0">
    <span>© <?= date('Y') ?> BeautyPro · Sistema para Salões de Beleza</span>
    <span><a href="<?= url('cliente') ?>">Área do Cliente</a> · <a href="<?= url('profissional') ?>">Área do Profissional</a> · <a href="<?= url('admin') ?>">Admin Geral (/admin)</a></span>
  </div>
</footer>
<script src="<?= asset('js/site.js') ?>"></script>

<nav class="mobile-tabbar" style="grid-template-columns:repeat(4,1fr)" aria-label="Navegação mobile">
  <a href="<?= url() ?>" class="active">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
    <span>Início</span>
  </a>
  <a href="#saloes">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M4 6h16v2H4zm2 4h12v10H6z"/></svg>
    <span>Salões</span>
  </a>
  <?php if ($ident): ?>
    <a href="<?= e($ident['panel_url']) ?>">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-2.7 0-8 1.3-8 4v2h16v-2c0-2.7-5.3-4-8-4z"/></svg>
      <span>Conta</span>
    </a>
    <a href="<?= url('dashboard.php') ?>">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
      <span>Painel</span>
    </a>
  <?php else: ?>
    <a href="<?= url('cadastro.php') ?>" class="tab-cta">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M15 12c2.2 0 4-1.8 4-4s-1.8-4-4-4-4 1.8-4 4 1.8 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.7 0-8 1.3-8 4v2h16v-2c0-2.7-5.3-4-8-4z"/></svg>
      <span>Cadastrar</span>
    </a>
    <a href="<?= url('login.php') ?>">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-2.7 0-8 1.3-8 4v2h16v-2c0-2.7-5.3-4-8-4z"/></svg>
      <span>Entrar</span>
    </a>
  <?php endif; ?>
</nav>
</body>
</html>
