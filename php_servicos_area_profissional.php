<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } ?>
<div class="pro-split">
  <!-- Coluna esquerda: Catálogo ocupando o espaço principal -->
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2 class="pro-sec-title">Serviços disponíveis no salão</h2>
        <p class="pro-sec-sub">Marque abaixo os serviços que você realiza e clique em salvar.</p>
      </div>
      <input type="search" id="pro-svc-search" placeholder="Filtrar serviços…" style="max-width:220px">
    </div>

    <?php if (!$allServices): ?>
      <p class="empty">Nenhum serviço cadastrado ainda. Utilize o painel ao lado para adicionar o primeiro.</p>
    <?php else: ?>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="toggle_bind">
        <div class="svc-cards" id="pro-svc-grid">
          <?php foreach ($allServices as $sv):
            $checked = in_array((int)$sv['id'], $myIds, true);
            $isMine  = (int)($sv['created_by_pro_id'] ?? 0) === (int)$pro['id'];
          ?>
            <div class="svc-card <?= $checked ? 'is-on' : '' ?>" data-search="<?= e(mb_strtolower($sv['name'] . ' ' . $sv['category'])) ?>">
              <div class="svc-card-top">
                <div>
                  <small class="muted"><?= e($sv['category']) ?><?= $isMine ? ' · meu serviço' : '' ?></small>
                  <h3><?= e($sv['name']) ?></h3>
                </div>
                <strong class="svc-price"><?= money($sv['price']) ?></strong>
              </div>
              <?php if ($sv['description']): ?><p class="small muted"><?= e($sv['description']) ?></p><?php endif; ?>
              <div class="svc-card-foot">
                <label class="check" style="font-weight:500">
                  <input type="checkbox" name="services[]" value="<?= (int)$sv['id'] ?>" <?= $checked ? 'checked' : '' ?>
                         onchange="this.closest('.svc-card').classList.toggle('is-on', this.checked)">
                  Ativo na minha agenda (<?= (int)$sv['duration_min'] ?> min)
                </label>
                <?php if ($isMine): ?>
                  <a class="btn btn-sm btn-link" href="?editar=<?= (int)$sv['id'] ?>">Editar</a>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div style="margin-top:20px;display:flex;justify-content:flex-end">
          <button type="submit" class="btn btn-primary">Salvar serviços que eu realizo</button>
        </div>
      </form>
    <?php endif; ?>
  </section>

  <!-- Coluna direita: Assistente em 2 etapas preenchendo o lado direito da tela -->
  <section class="panel sticky" data-wizard>
    <div class="panel-head">
      <div>
        <h2 class="pro-sec-title"><?= $edit ? 'Editar serviço' : 'Adicionar serviços' ?></h2>
        <p class="pro-sec-sub"><?= $edit ? 'Atualize nome, valor ou duração.' : 'Cadastre um novo serviço na sua lista.' ?></p>
      </div>
      <?php if ($edit): ?>
        <a href="<?= s_url('profissional/servicos') ?>" class="btn btn-sm btn-link">Cancelar</a>
      <?php else: ?>
        <span class="tag" data-wlabel>Etapa 1 de 2</span>
      <?php endif; ?>
    </div>

    <ol class="wiz-steps">
      <li class="active" data-wstep="1" data-free="1"><span>1</span>Dados do serviço</li>
      <li data-wstep="2" data-free="1"><span>2</span>Valor e duração</li>
    </ol>

    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_service">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">

      <div class="wiz-pane active" data-wpane="1">
        <label>
          <span class="lbl-row">Nome do serviço* <small class="char-count" data-for="sv-name">0/80</small></span>
          <input id="sv-name" name="name" value="<?= e($edit['name'] ?? '') ?>" maxlength="80" data-counter required placeholder="Ex.: Corte Feminino e Finalização">
        </label>

        <div>
          <span class="small muted" style="display:block;margin-bottom:6px;font-weight:600">Categoria:</span>
          <div class="quick-chips" style="margin-bottom:8px">
            <?php $curCat = $edit['category'] ?? 'Cabelo';
            foreach (array_slice($categories, 0, 5) as $c): ?>
              <button type="button" class="qchip <?= $curCat === $c ? 'active' : '' ?>" data-pick-target="sv-cat" data-pick-val="<?= e($c) ?>"><?= e($c) ?></button>
            <?php endforeach; ?>
          </div>
          <input id="sv-cat" name="category" value="<?= e($curCat) ?>" maxlength="40">
        </div>

        <label>
          <span class="lbl-row">Descrição do serviço <small class="char-count" data-for="sv-desc">0/200</small></span>
          <textarea id="sv-desc" name="description" rows="3" maxlength="200" data-counter placeholder="O que está incluso no atendimento…"><?= e($edit['description'] ?? '') ?></textarea>
        </label>

        <button type="button" class="btn btn-primary btn-block" data-wnext="2">Continuar para valor e duração →</button>
      </div>

      <div class="wiz-pane" data-wpane="2">
        <label>
          Valor cobrado (R$)*
          <input name="price" inputmode="decimal" value="<?= e(isset($edit['price']) ? number_format((float)$edit['price'], 2, ',', '') : '') ?>" required placeholder="110,00">
        </label>

        <div>
          <span class="small muted" style="display:block;margin-bottom:6px;font-weight:600">Duração média (minutos):</span>
          <?php $curDur = (int)($edit['duration_min'] ?? 60); ?>
          <div class="quick-chips" style="margin-bottom:8px">
            <?php foreach ([30 => '30 min', 45 => '45 min', 60 => '60 min', 90 => '90 min', 120 => '120 min'] as $m => $lbl): ?>
              <button type="button" class="qchip <?= $curDur === $m ? 'active' : '' ?>" data-pick-target="sv-dur" data-pick-val="<?= $m ?>"><?= $lbl ?></button>
            <?php endforeach; ?>
          </div>
          <input type="number" id="sv-dur" name="duration_min" min="5" max="480" step="5" value="<?= $curDur ?>" required>
        </div>

        <label class="check">
          <input type="checkbox" name="active" value="1" <?= ($edit['active'] ?? 1) ? 'checked' : '' ?>>
          Disponível para agendamento online
        </label>

        <div class="wiz-nav">
          <button type="button" class="btn btn-outline btn-sm" data-wprev="1">← Voltar</button>
          <button type="submit" class="btn btn-primary"><?= $edit ? 'Salvar Alterações' : 'Cadastrar Serviço' ?></button>
        </div>
      </div>
    </form>

    <?php if ($edit && (int)($edit['created_by_pro_id'] ?? 0) === (int)$pro['id']): ?>
      <form method="post" onsubmit="return confirm('Deseja excluir este serviço?')" class="mt-sm">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete_service"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
        <button type="submit" class="btn btn-link danger btn-sm">Excluir serviço</button>
      </form>
    <?php endif; ?>
  </section>
</div>
<script>
const pSearch = document.getElementById('pro-svc-search');
if (pSearch) pSearch.addEventListener('input', () => {
  const q = pSearch.value.toLowerCase().trim();
  document.querySelectorAll('#pro-svc-grid .svc-card').forEach(c => {
    c.hidden = q && !c.dataset.search.includes(q);
  });
});
</script>
