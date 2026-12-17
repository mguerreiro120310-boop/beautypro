<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } $selCat = (string)input('categoria', ''); ?>
<section class="page-head">
  <div class="container">
    <span class="eyebrow">Valores e Duração</span>
    <h1>Serviços e preços</h1>

    <div class="catalog-tools">
      <div class="catalog-search">
        <input type="search" id="svc-filter-input" placeholder="Pesquisar serviço, especialidade ou faixa de valor (ex.: até 100)…" autocomplete="off">
      </div>
      <div class="cat-pills" id="svc-cat-pills">
        <button type="button" class="pill <?= $selCat === '' ? 'active' : '' ?>" data-cat="">Todos</button>
        <?php foreach (array_keys($categories) as $cat): ?>
          <button type="button" class="pill <?= $selCat === $cat ? 'active' : '' ?>" data-cat="<?= e($cat) ?>"><?= e($cat) ?></button>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="section section-tight">
  <div class="container narrow" id="svc-catalog">
    <?php if (!$categories): ?><p class="empty">Nenhum serviço cadastrado no momento.</p><?php endif; ?>
    <?php foreach ($categories as $cat => $items): ?>
      <div class="price-block card" data-cat-block="<?= e($cat) ?>" id="<?= e(slugify($cat)) ?>">
        <h2><?= e($cat) ?></h2>
        <?php foreach ($items as $sv): ?>
          <div class="price-row"
               data-svc-item
               data-cat="<?= e($cat) ?>"
               data-price="<?= (float)$sv['price'] ?>"
               data-dur="<?= (int)$sv['duration_min'] ?>"
               data-text="<?= e($sv['name'] . ' ' . $cat . ' ' . $sv['description']) ?>">
            <div class="price-info">
              <h3><?= e($sv['name']) ?></h3>
              <?php if ($sv['description']): ?><p><?= e($sv['description']) ?></p><?php endif; ?>
              <span class="duration">Duração média: <?= (int)$sv['duration_min'] ?> min</span>
            </div>
            <div class="price-val"><?= money($sv['price']) ?></div>
            <a class="btn btn-primary btn-sm" href="<?= s_url('agendar?servico=' . $sv['id']) ?>">Agendar</a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
    <p class="empty" id="svc-no-match" hidden>Nenhum serviço encontrado para essa pesquisa.</p>
  </div>
</section>
