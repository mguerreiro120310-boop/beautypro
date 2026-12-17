<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<section class="page-head page-head-sm">
  <div class="container narrow">
    <span class="eyebrow" id="step-counter">Etapa 1 de 4</span>
    <h1><?= $reschedule ? 'Remarcar agendamento' : 'Agendar horário' ?></h1>
    <?php if ($reschedule): ?>
      <p>Horário atual: <strong><?= e($reschedule['service_name']) ?></strong> · <?= dt_br($reschedule['start_at'], 'd/m/Y \à\s H:i') ?></p>
    <?php endif; ?>
  </div>
</section>

<section class="section section-tight">
  <div class="container narrow" id="booking"
       data-pre-service="<?= (int)$preService ?>"
       data-pre-pro="<?= (int)($prePro ?? ($reschedule['professional_id'] ?? 0)) ?>"
       data-ignore="<?= (int)($reschedule['id'] ?? 0) ?>">

    <div class="booking-main">
      <ol class="steps">
        <li class="active" data-step="1"><span>1</span><b>Serviço</b></li>
        <li data-step="2"><span>2</span><b>Profissional</b></li>
        <li data-step="3"><span>3</span><b>Data e Hora</b></li>
        <li data-step="4"><span>4</span><b>Confirmar</b></li>
      </ol>

      <div class="bk-crumb" id="bk-crumb" hidden></div>

      <!-- Etapa 1 -->
      <div class="step-panel active" data-panel="1">
        <h2>Escolha o serviço</h2>
        <div class="bk-filter">
          <div class="catalog-search">
            <input type="search" id="bk-search" placeholder="Pesquisar serviço ou categoria…" autocomplete="off">
          </div>
          <div class="cat-pills" id="bk-pills">
            <button type="button" class="pill active" data-cat="">Todos</button>
            <?php foreach (array_keys($categories) as $cat): ?>
              <button type="button" class="pill" data-cat="<?= e($cat) ?>"><?= e($cat) ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <?php foreach ($categories as $cat => $items): ?>
          <div data-bk-group="<?= e($cat) ?>">
            <h3 class="cat-title"><?= e($cat) ?></h3>
            <div class="option-grid">
              <?php foreach ($items as $sv): ?>
                <button type="button" class="option service-opt"
                        data-id="<?= (int)$sv['id'] ?>"
                        data-cat="<?= e($cat) ?>"
                        data-name="<?= e($sv['name']) ?>"
                        data-price="<?= e(money($sv['price'])) ?>"
                        data-raw-price="<?= (float)$sv['price'] ?>"
                        data-duration="<?= (int)$sv['duration_min'] ?>"
                        data-text="<?= e($sv['name'] . ' ' . $cat . ' ' . $sv['description']) ?>">
                  <strong><?= e($sv['name']) ?></strong>
                  <span><?= (int)$sv['duration_min'] ?> min</span>
                  <em><?= money($sv['price']) ?></em>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <p class="empty" id="bk-empty" hidden>Nenhum serviço encontrado para o filtro informado.</p>
      </div>

      <!-- Etapa 2 -->
      <div class="step-panel" data-panel="2">
        <h2>Escolha o profissional</h2>
        <div class="option-grid pro-grid" id="pro-list"></div>
        <div class="step-nav">
          <button type="button" class="btn btn-outline btn-sm" data-go="1">← Voltar aos serviços</button>
        </div>
      </div>

      <!-- Etapa 3 -->
      <div class="step-panel" data-panel="3">
        <h2>Escolha a data e o horário</h2>
        <div class="days-scroll" id="day-list"></div>
        <div id="slot-list" style="margin-top:24px"><p class="muted">Selecione uma data acima.</p></div>
        <div class="step-nav">
          <button type="button" class="btn btn-outline btn-sm" data-go="2">← Trocar profissional</button>
        </div>
      </div>

      <!-- Etapa 4 -->
      <div class="step-panel" data-panel="4">
        <h2>Revise e confirme seu agendamento</h2>
        <div class="confirm-box" id="confirm-box"></div>
        <form method="post" action="<?= s_url('agendar') ?>" id="booking-form">
          <?= csrf_field() ?>
          <input type="hidden" name="service_id" id="f-service">
          <input type="hidden" name="professional_id" id="f-pro">
          <input type="hidden" name="date" id="f-date">
          <input type="hidden" name="time" id="f-time">
          <input type="hidden" name="reschedule_id" value="<?= (int)($reschedule['id'] ?? 0) ?>">
          <?php if (!$client): ?>
            <p class="notice">Na próxima etapa você fará login ou cadastro rápido — seu horário já permanece selecionado.</p>
          <?php endif; ?>
          <div class="step-nav">
            <button type="button" class="btn btn-outline btn-sm" data-go="3">← Trocar horário</button>
            <button type="submit" class="btn btn-primary btn-lg"><?= $reschedule ? 'Confirmar Remarcação' : 'Confirmar Agendamento' ?></button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>
