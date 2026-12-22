<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
$catImages = [
    'Cabelo' => 'https://images.unsplash.com/photo-1562322140-8baeececf3df?w=800&q=80',
    'Unhas' => 'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=800&q=80',
    'Maquiagem' => 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?w=800&q=80',
    'Tratamentos' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=800&q=80',
];
$fallbackImg = 'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=800&q=80';
$hero = img_src($s['hero_image'], 'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=1800&q=80');
?>
<section class="hero" style="background-image:linear-gradient(90deg, rgba(var(--dark-rgb),.9) 0%, rgba(var(--dark-rgb),.68) 58%, rgba(var(--dark-rgb),.28) 100%), url('<?= e($hero) ?>')">
  <div class="container hero-content">
    <span class="eyebrow"><?= e($s['name']) ?></span>
    <h1><?= e($s['slogan'] ?: 'Sua beleza, nosso cuidado.') ?></h1>
    <p><?= e($s['subtitle'] ?: 'Realce sua beleza com profissionais especializados e agendamento online.') ?></p>

    <div class="smart-search smart-search-left" data-smart-search="<?= e(s_url('api/busca')) ?>">
      <div class="ss-box">
        <input type="search" class="ss-input" placeholder="Pesquisar serviço (ex.: corte, escova, coloração, manicure, até 100)…" autocomplete="off">
        <button type="button" class="ss-clear" hidden aria-label="Limpar">×</button>
        <button type="button" class="btn btn-primary btn-sm ss-submit">Buscar</button>
      </div>
      <div class="ss-chips">
        <button type="button" data-q="Corte">Corte</button>
        <button type="button" data-q="Escova">Escova</button>
        <button type="button" data-q="Manicure">Manicure</button>
        <button type="button" data-q="Coloração">Coloração</button>
        <button type="button" data-q="Hidratação">Hidratação</button>
      </div>
      <div class="ss-results" hidden></div>
    </div>

    <div class="hero-actions">
      <a href="<?= s_url('agendar') ?>" class="btn btn-primary btn-lg">Agendar Horário</a>
      <a href="<?= s_url('servicos') ?>" class="btn btn-ghost-light btn-lg">Ver Serviços e Preços</a>
      <?php if (!current_client() && !current_pro()): ?>
        <a href="<?= url('cadastro.php?salao=' . urlencode($s['slug'])) ?>" class="btn btn-ghost-light btn-lg">+ Cadastrar</a>
      <?php endif; ?>
      <a href="<?= url() ?>#saloes" class="btn btn-ghost-light btn-lg">← Escolher Outro Salão</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Especialidades</span>
      <h2>Nossos serviços</h2>
    </div>
    <div class="cat-grid">
      <?php foreach ($categories as $cat => $items): $min = min(array_column($items, 'price')); ?>
        <a class="cat-card" href="<?= s_url('servicos') ?>?categoria=<?= urlencode($cat) ?>">
          <img src="<?= e($catImages[$cat] ?? $fallbackImg) ?>" alt="<?= e($cat) ?>" loading="lazy">
          <div class="cat-card-body">
            <h3><?= e($cat) ?></h3>
            <span class="from">a partir de <strong><?= money($min) ?></strong></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($pros): ?>
<section class="section section-soft" id="equipe">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Equipe</span>
      <h2>Nossos profissionais</h2>
    </div>
    <div class="team-grid">
      <?php foreach ($pros as $p):
        $proLoc = trim(($p['work_location'] ?: $s['address']) . ($p['location_city'] ? ' · ' . $p['location_city'] : ''));
      ?>
        <a class="team-card team-card-link" href="<?= s_url('equipe/' . (int)$p['id']) ?>">
          <div class="avatar-lg">
            <?php if ($p['photo']): ?><img src="<?= e(img_src($p['photo'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
            <?php else: ?><span><?= e(initials($p['name'])) ?></span><?php endif; ?>
          </div>
          <h3><?= e($p['name']) ?></h3>
          <span class="role"><?= e($p['role_title']) ?></span>
          <?php if (!empty($p['specialties'])): ?>
            <p class="team-spec"><?= e($p['specialties']) ?></p>
          <?php endif; ?>
          <?php if ($proLoc): ?>
            <span class="team-loc"><?= e($proLoc) ?></span>
          <?php endif; ?>
          <span class="team-cta">Ver perfil e serviços →</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
