<?php
// BeautyPro - dashboard.php (Painel central autenticado conectado ao MySQL via conexao.php)
declare(strict_types=1);

defined('BEAUTYPRO') || define('BEAUTYPRO', true);
require_once __DIR__ . '/php_funcoes_gerais.php';

$ident = active_identity();
if (!$ident) {
    flash('info', 'Faça login para acessar o seu Dashboard.');
    redirect(url('login.php'));
}

$role  = $ident['role'];
$uid   = (int)$ident['id'];
$sid   = $ident['salon_id'] ? (int)$ident['salon_id'] : null;
$salon = $sid ? one('SELECT * FROM salons WHERE id=?', [$sid]) : null;
if ($salon) {
    $GLOBALS['salon'] = $salon;
}

$hoje = date('Y-m-d');
$cards = [];
$atalhos = [];
$agendamentos = [];
$tituloTabela = 'Agendamentos recentes';

if ($role === 'super') {
    $totais = one(
        "SELECT
            (SELECT COUNT(*) FROM salons) AS saloes,
            (SELECT COUNT(*) FROM professionals WHERE active=1) AS pros,
            (SELECT COUNT(*) FROM services WHERE active=1) AS servicos,
            (SELECT COUNT(*) FROM clients) AS clientes,
            (SELECT COUNT(*) FROM appointments) AS agendamentos,
            (SELECT COALESCE(SUM(price),0) FROM appointments WHERE status='concluido') AS receita"
    );
    $cards = [
        ['label' => 'Salões cadastrados',     'val' => (int)$totais['saloes'],       'link' => url('admin/saloes'),        'link_txt' => 'gerenciar salões →'],
        ['label' => 'Profissionais ativos',   'val' => (int)$totais['pros'],         'link' => url('admin/profissionais'), 'link_txt' => 'ver ranking e perfis →'],
        ['label' => 'Serviços ativos',        'val' => (int)$totais['servicos'],     'link' => url('admin/servicos'),      'link_txt' => 'gerenciar serviços →'],
        ['label' => 'Clientes na plataforma', 'val' => (int)$totais['clientes'],     'link' => url('admin/clientes'),      'link_txt' => 'gerenciar clientes →'],
        ['label' => 'Total de agendamentos',  'val' => (int)$totais['agendamentos'], 'link' => url('admin/agendamentos'),  'link_txt' => 'ver todos →'],
        ['label' => 'Faturamento concluído',  'val' => money($totais['receita']),    'link' => url('admin'),               'link_txt' => 'abrir /admin completo →'],
    ];
    $atalhos = [
        ['titulo' => 'Controle Total (/admin)', 'desc' => 'Rankings, métricas completas e linha do tempo.', 'url' => url('admin')],
        ['titulo' => 'Profissionais',           'desc' => 'Editar, suspender ou excluir perfis profissionais.', 'url' => url('admin/profissionais')],
        ['titulo' => 'Serviços & Preços',       'desc' => 'Controlar catálogo completo de serviços do site.', 'url' => url('admin/servicos')],
        ['titulo' => 'Clientes',                'desc' => 'Consultar histórico, redefinir senha ou excluir contas.', 'url' => url('admin/clientes')],
        ['titulo' => 'Salões Parceiros',        'desc' => 'Criar, configurar ou remover unidades.', 'url' => url('admin/saloes')],
    ];
    $agendamentos = all(
        "SELECT a.*, s.name AS salon_name, c.name AS client_name, p.name AS pro_name, sv.name AS service_name
         FROM appointments a
         JOIN salons s ON s.id = a.salon_id
         JOIN clients c ON c.id = a.client_id
         JOIN professionals p ON p.id = a.professional_id
         JOIN services sv ON sv.id = a.service_id
         ORDER BY a.start_at DESC LIMIT 10"
    );
    $tituloTabela = 'Últimos agendamentos em toda a plataforma';
} elseif ($role === 'admin' && $salon) {
    $slug = $salon['slug'];
    $totais = one(
        "SELECT
            (SELECT COUNT(*) FROM appointments WHERE salon_id=? AND DATE(start_at)=? AND status NOT IN ('cancelado')) AS hoje,
            (SELECT COUNT(*) FROM appointments WHERE salon_id=? AND start_at>=NOW() AND status IN ('agendado','confirmado')) AS futuros,
            (SELECT COUNT(*) FROM professionals WHERE salon_id=? AND active=1) AS pros,
            (SELECT COALESCE(SUM(price),0) FROM appointments WHERE salon_id=? AND status='concluido') AS receita",
        [$sid, $hoje, $sid, $sid, $sid]
    );
    $cards = [
        ['label' => 'Agendamentos hoje',     'val' => (int)$totais['hoje'],    'link' => url("$slug/admin/agendamentos"),  'link_txt' => 'abrir agenda →'],
        ['label' => 'Próximos horários',     'val' => (int)$totais['futuros'], 'link' => url("$slug/admin/agendamentos"),  'link_txt' => 'gerenciar →'],
        ['label' => 'Profissionais ativos',  'val' => (int)$totais['pros'],    'link' => url("$slug/admin/profissionais"), 'link_txt' => 'gerenciar equipe →'],
        ['label' => 'Faturamento concluído', 'val' => money($totais['receita']), 'link' => url("$slug/admin/faturamento"), 'link_txt' => 'ver financeiro →'],
    ];
    $atalhos = [
        ['titulo' => 'Painel do Salão',       'desc' => 'Resumo completo da operação diária.', 'url' => url("$slug/admin")],
        ['titulo' => 'Agenda & Horários',     'desc' => 'Confirmar, concluir ou reagendar atendimentos.', 'url' => url("$slug/admin/agendamentos")],
        ['titulo' => 'Serviços e Preços',     'desc' => 'Cadastrar e atualizar valores do salão.', 'url' => url("$slug/admin/servicos")],
        ['titulo' => 'Clientes',              'desc' => 'Base de clientes e histórico de visitas.', 'url' => url("$slug/admin/clientes")],
        ['titulo' => 'Identidade do Salão',   'desc' => 'Cores, fotos, endereço e funcionamento.', 'url' => url("$slug/admin/configuracoes")],
    ];
    $agendamentos = all(
        "SELECT a.*, c.name AS client_name, p.name AS pro_name, sv.name AS service_name
         FROM appointments a
         JOIN clients c ON c.id = a.client_id
         JOIN professionals p ON p.id = a.professional_id
         JOIN services sv ON sv.id = a.service_id
         WHERE a.salon_id=?
         ORDER BY a.start_at DESC LIMIT 10",
        [$sid]
    );
    $tituloTabela = 'Agendamentos recentes do salão';
} elseif ($role === 'pro' && $salon) {
    $slug = $salon['slug'];
    $totais = one(
        "SELECT
            (SELECT COUNT(*) FROM appointments WHERE professional_id=? AND DATE(start_at)=? AND status NOT IN ('cancelado')) AS hoje,
            (SELECT COUNT(*) FROM appointments WHERE professional_id=? AND start_at>=NOW() AND status IN ('agendado','confirmado')) AS futuros,
            (SELECT COUNT(*) FROM professional_services WHERE professional_id=?) AS servicos,
            (SELECT COUNT(DISTINCT client_id) FROM appointments WHERE professional_id=? AND status NOT IN ('cancelado')) AS clientes",
        [$uid, $hoje, $uid, $uid, $uid]
    );
    $cards = [
        ['label' => 'Atendimentos hoje',    'val' => (int)$totais['hoje'],     'link' => url("$slug/profissional"),          'link_txt' => 'ver minha agenda →'],
        ['label' => 'Próximos horários',    'val' => (int)$totais['futuros'],  'link' => url("$slug/profissional"),          'link_txt' => 'acompanhar →'],
        ['label' => 'Serviços vinculados',  'val' => (int)$totais['servicos'], 'link' => url("$slug/profissional/servicos"), 'link_txt' => 'adicionar / editar →'],
        ['label' => 'Clientes atendidos',   'val' => (int)$totais['clientes'], 'link' => url("$slug/equipe/$uid"),           'link_txt' => 'ver perfil público →'],
    ];
    $atalhos = [
        ['titulo' => 'Minha Agenda',           'desc' => 'Confirmar e concluir seus atendimentos.', 'url' => url("$slug/profissional")],
        ['titulo' => 'Meus Serviços',          'desc' => 'Adicionar serviços e gerenciar valores.', 'url' => url("$slug/profissional/servicos")],
        ['titulo' => 'Horários Disponíveis',   'desc' => 'Configurar dias, expediente e intervalo.', 'url' => url("$slug/profissional/horarios")],
        ['titulo' => 'Perfil & Localização',   'desc' => 'Foto, especialidades, bio e local de atendimento.', 'url' => url("$slug/profissional/perfil")],
        ['titulo' => 'Tema Visual & Conta',    'desc' => 'Personalizar cores do painel (azul, verde, rosa…).', 'url' => url("$slug/profissional/configuracoes")],
    ];
    $agendamentos = all(
        "SELECT a.*, c.name AS client_name, p.name AS pro_name, sv.name AS service_name
         FROM appointments a
         JOIN clients c ON c.id = a.client_id
         JOIN professionals p ON p.id = a.professional_id
         JOIN services sv ON sv.id = a.service_id
         WHERE a.professional_id=?
         ORDER BY a.start_at DESC LIMIT 10",
        [$uid]
    );
    $tituloTabela = 'Meus atendimentos recentes e futuros';
} else {
    // Cliente (acesso unificado a todos os salões)
    $slug = $salon['slug'] ?? 'beautypro-studio';
    $baseCl = authenticated_client_base();
    $clIds  = $baseCl ? client_account_ids($baseCl) : [$uid];
    $inPh   = implode(',', array_fill(0, count($clIds), '?'));
    $totais = one(
        "SELECT
            (SELECT COUNT(*) FROM appointments WHERE client_id IN ($inPh) AND start_at>=NOW() AND status IN ('agendado','confirmado')) AS ativos,
            (SELECT COUNT(*) FROM appointments WHERE client_id IN ($inPh) AND status='concluido') AS concluidos,
            (SELECT COUNT(*) FROM appointments WHERE client_id IN ($inPh)) AS total",
        array_merge($clIds, $clIds, $clIds)
    );
    $cards = [
        ['label' => 'Próximos agendamentos', 'val' => (int)$totais['ativos'],     'link' => url("$slug/minha-conta"), 'link_txt' => 'remarcar ou cancelar →'],
        ['label' => 'Serviços realizados',   'val' => (int)$totais['concluidos'], 'link' => url("$slug/minha-conta"), 'link_txt' => 'ver histórico →'],
        ['label' => 'Total de solicitações', 'val' => (int)$totais['total'],      'link' => url() . '#saloes',        'link_txt' => 'escolher salão e agendar →'],
    ];
    $atalhos = [
        ['titulo' => 'Escolher Salão',         'desc' => 'Sua conta funciona em todos os salões parceiros.', 'url' => url() . '#saloes'],
        ['titulo' => 'Agendar Novo Horário',   'desc' => 'Escolher serviço, profissional, data e horário.', 'url' => url("$slug/agendar")],
        ['titulo' => 'Serviços Solicitados',   'desc' => 'Consultar, remarcar ou cancelar agendamentos.', 'url' => url("$slug/minha-conta")],
        ['titulo' => 'Editar Meu Perfil',      'desc' => 'Atualizar dados pessoais, foto e senha.', 'url' => url("$slug/minha-conta?aba=perfil")],
        ['titulo' => 'Aparência do Site',      'desc' => 'Escolher o tema visual (azul, verde, rosa…).', 'url' => url("$slug/minha-conta?aba=configuracoes")],
    ];
    $agendamentos = all(
        "SELECT a.*, s.name AS salon_name, c.name AS client_name, p.name AS pro_name, sv.name AS service_name
         FROM appointments a
         JOIN salons s ON s.id = a.salon_id
         JOIN clients c ON c.id = a.client_id
         JOIN professionals p ON p.id = a.professional_id
         JOIN services sv ON sv.id = a.service_id
         WHERE a.client_id IN ($inPh)
         ORDER BY a.start_at DESC LIMIT 10",
        $clIds
    );
    $tituloTabela = 'Meus serviços solicitados em todos os salões';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard · <?= e($ident['name']) ?> · BeautyPro</title>
  <link rel="icon" href="<?= asset('icon.svg') ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <style id="bp-theme-vars"><?= theme_style_vars($salon) ?></style>
  <style>
    .dash-shell { max-width: 1240px; margin: 0 auto; padding: 28px 22px 60px; }
    .dash-top { background: #fff; border: 1px solid var(--line); border-radius: var(--radius); padding: 22px 26px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; box-shadow: var(--shadow); margin-bottom: 24px; }
    .dash-user h1 { font-size: 24px; margin: 4px 0; }
    .dash-role { display: inline-block; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .08em; color: var(--primary); background: var(--soft); padding: 4px 10px; border-radius: 999px; }
    .dash-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    .quick-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 26px; }
    .quick-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius); padding: 18px 20px; text-decoration: none; color: inherit; transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease; display: flex; flex-direction: column; gap: 6px; }
    .quick-card:hover { transform: translateY(-2px); border-color: var(--primary); box-shadow: var(--shadow); }
    .quick-card strong { font-size: 16px; color: var(--dark); }
    .quick-card span { font-size: 13.5px; color: var(--muted); line-height: 1.45; }
  </style>
</head>
<body>
<div class="dash-shell">
  <header class="dash-top">
    <div class="dash-user">
      <span class="dash-role"><?= e($ident['role_label']) ?> · <?= e($ident['salon_name']) ?></span>
      <h1>Olá, <?= e($ident['name']) ?></h1>
      <p class="muted small"><?= e($ident['email']) ?></p>
    </div>
    <div class="dash-actions">
      <a class="btn btn-primary" href="<?= e($ident['panel_url']) ?>">Abrir Painel Completo</a>
      <a class="btn btn-outline" href="<?= url('index.php') ?>">Ir ao Site</a>
      <a class="btn btn-outline" href="<?= url('logout.php') ?>">Sair</a>
    </div>
  </header>

  <?php if ($f = flashes()): foreach ($f as $m): ?>
    <div class="alert alert-<?= e($m['type'] === 'ok' ? 'ok' : ($m['type'] === 'err' ? 'err' : 'info')) ?>" style="margin-bottom:18px"><?= e($m['msg']) ?></div>
  <?php endforeach; endif; ?>

  <section class="stats" style="margin-bottom:26px">
    <?php foreach ($cards as $c): ?>
      <div class="stat">
        <span><?= e($c['label']) ?></span>
        <strong><?= e((string)$c['val']) ?></strong>
        <a href="<?= e($c['link']) ?>"><?= e($c['link_txt']) ?></a>
      </div>
    <?php endforeach; ?>
  </section>

  <h2 style="font-size:19px;margin:0 0 12px">Acesso rápido às suas ferramentas</h2>
  <section class="quick-grid">
    <?php foreach ($atalhos as $a): ?>
      <a class="quick-card" href="<?= e($a['url']) ?>">
        <strong><?= e($a['titulo']) ?> →</strong>
        <span><?= e($a['desc']) ?></span>
      </a>
    <?php endforeach; ?>
  </section>

  <section class="panel">
    <div class="panel-head">
      <h2><?= e($tituloTabela) ?></h2>
      <a class="btn btn-sm btn-outline" href="<?= e($ident['panel_url']) ?>">Gerenciar tudo</a>
    </div>
    <?php if (!$agendamentos): ?>
      <p class="empty">Nenhum agendamento registrado até o momento.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Data e Horário</th>
              <?php if ($role === 'super' || $role === 'client'): ?><th>Salão</th><?php endif; ?>
              <?php if ($role !== 'client'): ?><th>Cliente</th><?php endif; ?>
              <th>Serviço</th>
              <?php if ($role !== 'pro'): ?><th>Profissional</th><?php endif; ?>
              <th>Valor</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($agendamentos as $ag): ?>
              <tr>
                <td><strong><?= dt_br($ag['start_at']) ?></strong></td>
                <?php if ($role === 'super' || $role === 'client'): ?><td><?= e($ag['salon_name'] ?? '') ?></td><?php endif; ?>
                <?php if ($role !== 'client'): ?><td><?= e($ag['client_name']) ?></td><?php endif; ?>
                <td><?= e($ag['service_name']) ?></td>
                <?php if ($role !== 'pro'): ?><td><?= e($ag['pro_name']) ?></td><?php endif; ?>
                <td><?= money($ag['price']) ?></td>
                <td><span class="badge badge-<?= e($ag['status']) ?>"><?= e(status_label($ag['status'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
