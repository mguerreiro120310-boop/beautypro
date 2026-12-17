<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); } $od = days_list($s['open_days']); ?>
<form method="post" enctype="multipart/form-data" class="settings">
  <?= csrf_field() ?><input type="hidden" name="action" value="identity">
  <section class="panel">
    <div class="panel-head"><h2>Identidade visual</h2><a class="btn btn-sm btn-link" href="<?= s_url() ?>" target="_blank">Pré-visualizar site ↗</a></div>
    <div class="form form-cols">
      <div class="form">
        <label>Nome do salão<input name="name" value="<?= e($s['name']) ?>" required></label>
        <label>Slogan (título principal)<input name="slogan" value="<?= e($s['slogan']) ?>" placeholder="Sua beleza, nosso cuidado."></label>
        <label>Subtítulo<input name="subtitle" value="<?= e($s['subtitle']) ?>" placeholder="Realce sua beleza com profissionais especializados."></label>
        <label>Sobre o salão<textarea name="about" rows="5"><?= e($s['about']) ?></textarea></label>
      </div>
      <div class="form">
        <div class="form-row">
          <label>Cor principal<span class="color-in"><input type="color" name="primary_color" value="<?= e($s['primary_color']) ?>" data-var="--primary"><code><?= e($s['primary_color']) ?></code></span></label>
          <label>Cor escura<span class="color-in"><input type="color" name="secondary_color" value="<?= e($s['secondary_color']) ?>" data-var="--dark"><code><?= e($s['secondary_color']) ?></code></span></label>
        </div>
        <div class="palette">
          <?php foreach ([['#b76e79', '#2b2024'], ['#c9a227', '#1f1a14'], ['#d4869c', '#3b1f2b'], ['#8e6c88', '#231b2b'], ['#5f8d7e', '#1d2b27'], ['#e07a5f', '#2d1e1a']] as [$a, $b]): ?>
            <button type="button" class="swatch" data-p="<?= $a ?>" data-d="<?= $b ?>" style="background:linear-gradient(135deg, <?= $a ?> 50%, <?= $b ?> 50%)" title="Aplicar paleta"></button>
          <?php endforeach; ?>
        </div>
        <label>Logo (upload)<input type="file" name="logo_file" accept="image/*"></label>
        <label>ou URL do logo<input name="logo" value="<?= e($s['logo']) ?>" placeholder="Opcional"></label>
        <label>Imagem de capa (upload)<input type="file" name="hero_file" accept="image/*"></label>
        <label>ou URL da capa<input name="hero_image" value="<?= e($s['hero_image']) ?>"></label>
      </div>
    </div>
  </section>

  <div class="grid-2">
    <section class="panel">
      <div class="panel-head"><h2>Contato</h2></div>
      <div class="form">
        <div class="form-row">
          <label>Telefone<input name="phone" value="<?= e($s['phone']) ?>"></label>
          <label>WhatsApp<input name="whatsapp" value="<?= e($s['whatsapp']) ?>" placeholder="5511999999999"></label>
        </div>
        <div class="form-row">
          <label>E-mail<input type="email" name="email" value="<?= e($s['email']) ?>"></label>
          <label>Instagram<input name="instagram" value="<?= e($s['instagram']) ?>" placeholder="@seusalao"></label>
        </div>
        <label>Endereço<input name="address" value="<?= e($s['address']) ?>"></label>
      </div>
    </section>
    <section class="panel">
      <div class="panel-head"><h2>Funcionamento e agenda</h2></div>
      <div class="form">
        <div class="form-row">
          <label>Abre às<input type="time" name="open_time" value="<?= substr($s['open_time'], 0, 5) ?>"></label>
          <label>Fecha às<input type="time" name="close_time" value="<?= substr($s['close_time'], 0, 5) ?>"></label>
        </div>
        <div class="days-pick">
          <?php for ($d = 0; $d <= 6; $d++): ?>
            <label><input type="checkbox" name="open_days[]" value="<?= $d ?>" <?= in_array($d, $od, true) ? 'checked' : '' ?>><span><?= weekday_name($d, true) ?></span></label>
          <?php endfor; ?>
        </div>
        <label>Intervalo entre horários na agenda online
          <select name="slot_interval">
            <?php foreach ([15, 20, 30, 45, 60] as $i): ?><option value="<?= $i ?>" <?= (int)$s['slot_interval'] === $i ? 'selected' : '' ?>><?= $i ?> minutos</option><?php endforeach; ?>
          </select>
        </label>
        <p class="small muted">Link de agendamento: <a href="<?= s_url('agendar') ?>" target="_blank"><?= e((isset($_SERVER['HTTP_HOST']) ? '//' . $_SERVER['HTTP_HOST'] : '') . s_url('agendar')) ?></a></p>
      </div>
    </section>
  </div>
  <div class="save-bar"><button class="btn btn-primary">Salvar configurações</button></div>
</form>

<section class="panel">
  <div class="panel-head"><h2>Fotos do estabelecimento</h2><span class="muted small">As 4 primeiras aparecem na página inicial</span></div>
  <div class="photo-grid">
    <?php foreach ($photos as $ph): ?>
      <figure>
        <img src="<?= e(img_src($ph['path'])) ?>" alt="">
        <figcaption><?= e($ph['caption']) ?></figcaption>
        <form method="post" onsubmit="return confirm('Remover foto?')">
          <?= csrf_field() ?><input type="hidden" name="action" value="photo_delete"><input type="hidden" name="id" value="<?= (int)$ph['id'] ?>">
          <button class="icon-btn danger" title="Remover">×</button>
        </form>
      </figure>
    <?php endforeach; ?>
  </div>
  <form method="post" enctype="multipart/form-data" class="filters mt-sm">
    <?= csrf_field() ?><input type="hidden" name="action" value="photo_add">
    <label>Arquivo<input type="file" name="photo_file" accept="image/*"></label>
    <label>ou URL<input name="photo_url" placeholder="https://…"></label>
    <label>Legenda<input name="caption" maxlength="120"></label>
    <button class="btn btn-outline">Adicionar foto</button>
  </form>
</section>

<section class="panel">
  <div class="panel-head"><h2>Alterar minha senha</h2></div>
  <form method="post" class="filters">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <label>Senha atual<input type="password" name="current" required></label>
    <label>Nova senha<input type="password" name="new" minlength="6" required></label>
    <button class="btn btn-outline">Alterar senha</button>
  </form>
</section>
