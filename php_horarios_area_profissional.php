<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
$wd = days_list($pro['work_days']);
$hasBreak = !empty($pro['break_start']) && !empty($pro['break_end']);
?>
<div class="pro-split">
  <!-- Coluna esquerda: Configuração em 2 etapas -->
  <section class="panel" data-wizard>
    <div class="panel-head">
      <div>
        <h2 class="pro-sec-title">Configurar meus horários</h2>
        <p class="pro-sec-sub">Defina seus dias de trabalho, horário de entrada, saída e pausa.</p>
      </div>
      <span class="tag" data-wlabel>Etapa 1 de 2</span>
    </div>

    <ol class="wiz-steps">
      <li class="active" data-wstep="1" data-free="1"><span>1</span>Dias de atendimento</li>
      <li data-wstep="2" data-free="1"><span>2</span>Horário e intervalo</li>
    </ol>

    <form method="post" class="form">
      <?= csrf_field() ?>

      <div class="wiz-pane active" data-wpane="1">
        <p class="muted small">Selecione os dias da semana em que sua agenda ficará aberta.</p>
        <div class="quick-chips">
          <button type="button" class="qchip" data-day-preset="1,2,3,4,5">Segunda a Sexta</button>
          <button type="button" class="qchip" data-day-preset="2,3,4,5,6">Terça a Sábado</button>
          <button type="button" class="qchip" data-day-preset="1,2,3,4,5,6">Segunda a Sábado</button>
        </div>
        <div class="days-pick">
          <?php for ($d = 0; $d <= 6; $d++): ?>
            <label>
              <input type="checkbox" name="work_days[]" value="<?= $d ?>" <?= in_array($d, $wd, true) ? 'checked' : '' ?>>
              <span><?= weekday_name($d, true) ?></span>
            </label>
          <?php endfor; ?>
        </div>
        <div class="wiz-nav">
          <button type="submit" class="btn btn-outline btn-sm">Salvar dias</button>
          <button type="button" class="btn btn-primary" data-wnext="2">Continuar: Horários →</button>
        </div>
      </div>

      <div class="wiz-pane" data-wpane="2">
        <div class="form-row">
          <label>Início do expediente<input type="time" name="start_time" value="<?= e(substr($pro['start_time'], 0, 5)) ?>" required></label>
          <label>Fim do expediente<input type="time" name="end_time" value="<?= e(substr($pro['end_time'], 0, 5)) ?>" required></label>
        </div>

        <label class="check">
          <input type="checkbox" id="has-break" <?= $hasBreak ? 'checked' : '' ?>
                 onchange="document.getElementById('break-box').hidden=!this.checked; if(!this.checked){document.getElementById('bs').value='';document.getElementById('be').value='';}">
          Definir intervalo de almoço / pausa
        </label>
        <div class="form-row" id="break-box" <?= $hasBreak ? '' : 'hidden' ?>>
          <label>Início da pausa<input type="time" id="bs" name="break_start" value="<?= e($pro['break_start'] ? substr($pro['break_start'], 0, 5) : '') ?>"></label>
          <label>Fim da pausa<input type="time" id="be" name="break_end" value="<?= e($pro['break_end'] ? substr($pro['break_end'], 0, 5) : '') ?>"></label>
        </div>

        <label class="check" style="background:#faf7f8;padding:12px;border-radius:10px">
          <input type="checkbox" name="active" value="1" <?= $pro['active'] ? 'checked' : '' ?>>
          <strong>Agenda aberta para agendamentos online</strong>
        </label>

        <div class="wiz-nav">
          <button type="button" class="btn btn-outline" data-wprev="1">← Voltar</button>
          <button type="submit" class="btn btn-primary">Salvar Horários</button>
        </div>
      </div>
    </form>
  </section>

  <!-- Coluna direita: Prévia visual dos próximos 7 dias preenchendo a tela -->
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2 class="pro-sec-title">Horários livres nos próximos 7 dias</h2>
        <p class="pro-sec-sub">Prévia automática de como sua agenda aparece para os clientes.</p>
      </div>
    </div>
    <div class="stack" style="gap:10px">
      <?php foreach ($preview as $day): ?>
        <div style="border:1px solid var(--line);border-radius:10px;padding:12px 14px">
          <div style="display:flex;justify-content:space-between;margin-bottom:6px">
            <strong><?= e($day['label']) ?></strong>
            <span class="small muted"><?= $day['slots'] ? count($day['slots']) . ' horários livres' : 'Fechado' ?></span>
          </div>
          <?php if ($day['slots']): ?>
            <div style="display:flex;flex-wrap:wrap;gap:6px">
              <?php foreach ($day['slots'] as $sl): ?><span class="badge badge-confirmado"><?= e($sl) ?></span><?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</div>
