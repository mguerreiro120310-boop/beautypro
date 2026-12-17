<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
$proLoc = trim(($pro['work_location'] ?: $s['address']) . ($pro['location_city'] ? ' · ' . $pro['location_city'] : ''));
$firstName = explode(' ', $pro['name'])[0];
$phoneDigits = preg_replace('/\D/', '', (string)$pro['phone']);
?>
<section class="page-head page-head-sm">
  <div class="container">
    <a href="<?= s_url() ?>#equipe" class="btn btn-link btn-sm" style="margin-bottom:10px">← Voltar para Profissionais</a>

    <div class="pro-hero-card">
      <div class="avatar-lg pro-hero-av">
        <?php if ($pro['photo']): ?>
          <img src="<?= e(img_src($pro['photo'])) ?>" alt="<?= e($pro['name']) ?>">
        <?php else: ?>
          <span><?= e(initials($pro['name'])) ?></span>
        <?php endif; ?>
      </div>

      <div class="pro-hero-info">
        <span class="eyebrow"><?= e($pro['role_title'] ?: 'Profissional') ?></span>
        <h1><?= e($pro['name']) ?></h1>
        <?php if (!empty($pro['specialties'])): ?>
          <p class="pro-hero-spec"><?= e($pro['specialties']) ?></p>
        <?php endif; ?>
        <?php if ($proLoc): ?>
          <p class="pro-hero-meta">📍 <?= e($proLoc) ?></p>
        <?php endif; ?>
      </div>

      <div class="pro-hero-actions">
        <?php if ($services): ?>
          <a href="#servicos-profissional" class="btn btn-primary">Ver Serviços e Agendar</a>
        <?php endif; ?>
        <?php if ($phoneDigits): ?>
          <a href="https://wa.me/<?= strlen($phoneDigits) <= 11 ? '55' . e($phoneDigits) : e($phoneDigits) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">WhatsApp</a>
        <?php endif; ?>
        <?php if (!empty($pro['instagram'])): ?>
          <a href="https://instagram.com/<?= e(ltrim($pro['instagram'], '@')) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">@<?= e(ltrim($pro['instagram'], '@')) ?></a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="section section-tight">
  <div class="container pro-public-grid">
    <!-- Coluna esquerda: Informações Pessoais e Profissionais -->
    <aside class="pro-info-col">
      <div class="card">
        <h2 class="h-sm">Sobre <?= e($firstName) ?></h2>
        <?php if (!empty($pro['bio'])): ?>
          <p style="margin-bottom:14px"><?= nl2br(e($pro['bio'])) ?></p>
        <?php else: ?>
          <p class="muted" style="margin-bottom:14px">Profissional especializado(a) com atendimento personalizado em <?= e($s['name']) ?>.</p>
        <?php endif; ?>

        <?php if (!empty($pro['specialties'])): ?>
          <div class="pro-detail-item">
            <span>O que realiza</span>
            <strong><?= e($pro['specialties']) ?></strong>
          </div>
        <?php endif; ?>

        <div class="pro-detail-item">
          <span>Horário de atendimento</span>
          <strong><?= e(days_label($pro['work_days']) ?: 'Consulte disponibilidade') ?></strong>
          <small class="muted"><?= substr($pro['start_time'], 0, 5) ?> às <?= substr($pro['end_time'], 0, 5) ?>
            <?php if (!empty($pro['break_start']) && !empty($pro['break_end'])): ?>
              (intervalo <?= substr($pro['break_start'], 0, 5) ?>–<?= substr($pro['break_end'], 0, 5) ?>)
            <?php endif; ?>
          </small>
        </div>

        <?php if ($proLoc): ?>
          <div class="pro-detail-item">
            <span>Local de atendimento</span>
            <strong><?= e($proLoc) ?></strong>
            <?php if (!empty($pro['location_notes'])): ?>
              <small class="muted"><?= e($pro['location_notes']) ?></small>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if ($pro['phone'] || $pro['email'] || $pro['instagram']): ?>
          <div class="pro-detail-item">
            <span>Contato</span>
            <?php if ($pro['phone']): ?><strong><?= e($pro['phone']) ?></strong><?php endif; ?>
            <?php if ($pro['email']): ?><small class="muted"><?= e($pro['email']) ?></small><?php endif; ?>
            <?php if ($pro['instagram']): ?><small class="muted">Instagram: @<?= e(ltrim($pro['instagram'], '@')) ?></small><?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </aside>

    <!-- Coluna direita: Serviços realizados pelo profissional -->
    <div id="servicos-profissional">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid var(--line)">
          <div>
            <h2 class="h-sm" style="margin-bottom:2px">Serviços realizados por <?= e($firstName) ?></h2>
            <p class="muted small"><?= count($services) ?> serviço(s) disponível(is) para agendamento</p>
          </div>
        </div>

        <?php if (!$categories): ?>
          <div class="empty-card">
            <p>Este profissional ainda não vinculou serviços ao seu perfil.</p>
            <a href="<?= s_url('servicos') ?>" class="btn btn-outline btn-sm">Ver catálogo completo do salão</a>
          </div>
        <?php else: ?>
          <?php foreach ($categories as $cat => $items): ?>
            <div class="pro-svc-group">
              <h3 class="cat-title" style="margin-top:16px"><?= e($cat) ?></h3>
              <?php foreach ($items as $sv): ?>
                <div class="price-row">
                  <div class="price-info">
                    <h3><?= e($sv['name']) ?></h3>
                    <?php if ($sv['description']): ?><p><?= e($sv['description']) ?></p><?php endif; ?>
                    <span class="duration">Duração média: <?= (int)$sv['duration_min'] ?> min</span>
                  </div>
                  <div class="price-val"><?= money($sv['price']) ?></div>
                  <a class="btn btn-primary btn-sm" href="<?= s_url('agendar?servico=' . (int)$sv['id'] . '&profissional=' . (int)$pro['id']) ?>">Agendar</a>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
