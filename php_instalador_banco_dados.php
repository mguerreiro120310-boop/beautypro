<?php
// BeautyPro - Instalador e carga inicial (demo multi-salão)
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Acesso negado.'); } defined('BEAUTYPRO') || define('BEAUTYPRO', true);

$root = __DIR__;
$cfg  = require $root . '/php_configuracao.php';
date_default_timezone_set($cfg['timezone']);
$db = $cfg['db'];

echo "Conectando ao MySQL em {$db['host']}:{$db['port']}...\n";
$opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
$dbName = preg_replace('/[^a-zA-Z0-9_-]/', '', $db['name']);

try {
    $pdo = new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$dbName};charset=utf8mb4", $db['user'], $db['pass'], $opts);
} catch (PDOException $e) {
    $pdo = new PDO("mysql:host={$db['host']};port={$db['port']};charset=utf8mb4", $db['user'], $db['pass'], $opts);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbName`");
}

echo "Aplicando banco_dados_estrutura.sql...\n";
$sql = file_get_contents($root . '/banco_dados_estrutura.sql');
$pdo->exec($sql);

$hash = password_hash('123456', PASSWORD_DEFAULT);

// 1) Super-Admin da plataforma
$pdo->prepare("INSERT INTO users (salon_id, name, email, password_hash, role) VALUES (NULL, ?, ?, ?, 'superadmin')")
    ->execute(['Proprietário BeautyPro', 'super@beautypro.com', $hash]);

// 2) Salão 1: BeautyPro Studio (identidade principal do projeto)
$pdo->prepare(
    "INSERT INTO salons (slug, name, slogan, subtitle, about, phone, whatsapp, email, address, instagram,
     primary_color, secondary_color, hero_image, open_time, close_time, open_days, slot_interval)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
)->execute([
    'beautypro-studio',
    'BEAUTYPRO',
    'Sua beleza, nosso cuidado.',
    'Realce sua beleza com profissionais especializados.',
    "Um espaço acolhedor e sofisticado criado para valorizar a sua beleza natural. Trabalhamos com linhas profissionais de alta performance, biossegurança rigorosa e atendimento personalizado em cabelo, unhas e maquiagem.",
    '(11) 99450-1234',
    '5511994501234',
    'contato@beautypro.com',
    'Av. Paulista, 1450 - Jardins, São Paulo/SP',
    '@beautypro.studio',
    '#b76e79',
    '#2b2024',
    'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=1800&q=80',
    '09:00:00',
    '19:00:00',
    '1,2,3,4,5,6',
    30,
]);
$s1 = (int)$pdo->lastInsertId();

$pdo->prepare("INSERT INTO users (salon_id, name, email, password_hash, role) VALUES (?,?,?,?, 'admin')")
    ->execute([$s1, 'Marina Ferreira', 'admin@beautypro.com', $hash]);

$photos1 = [
    ['https://images.unsplash.com/photo-1521590832167-7bcbfaa6381f?w=900&q=80', 'Salão principal'],
    ['https://images.unsplash.com/photo-1633681926022-84c23e8cb2d6?w=900&q=80', 'Estações de atendimento'],
    ['https://images.unsplash.com/photo-1522337660859-02fbefca4702?w=900&q=80', 'Espaço Nail Bar'],
    ['https://images.unsplash.com/photo-1516975080664-ed2fc6a32937?w=900&q=80', 'Camarim de maquiagem'],
];
foreach ($photos1 as $i => [$url, $cap]) {
    $pdo->prepare('INSERT INTO salon_photos (salon_id, path, caption, sort_order) VALUES (?,?,?,?)')
        ->execute([$s1, $url, $cap, $i]);
}

// Serviços solicitados no escopo
$services1 = [
    ['Cabelo',      'Corte feminino',      'Visagismo, lavagem relaxante, corte e finalização.', 110.00, 60],
    ['Cabelo',      'Escova',              'Lavagem nutritiva e escova modeladora duradoura.',    70.00, 45],
    ['Cabelo',      'Coloração',           'Coloração global ou cobertura de brancos com brilho.', 210.00, 120],
    ['Tratamentos', 'Hidratação',          'Cronograma de hidratação profunda e reposição hídrica.', 95.00, 50],
    ['Unhas',       'Manicure e pedicure', 'Cutilagem delicada e esmaltação completa mãos e pés.', 80.00, 60],
    ['Maquiagem',   'Maquiagem',           'Maquiagem social, madrinhas e eventos com pele blindada.', 180.00, 60],
];
$svcIds1 = [];
foreach ($services1 as [$cat, $name, $desc, $price, $dur]) {
    $pdo->prepare('INSERT INTO services (salon_id, category, name, description, price, duration_min, active) VALUES (?,?,?,?,?,?,1)')
        ->execute([$s1, $cat, $name, $desc, $price, $dur]);
    $svcIds1[$name] = (int)$pdo->lastInsertId();
}

// Profissionais do Salão 1
$pros1 = [
    ['Camila Andrade', 'camila@beautypro.com',  'Hair Stylist & Visagista', 'Cortes femininos, escova modelada e visagismo', 'Especialista em cortes femininos modernos e escovas modeladas há 9 anos.', 'https://images.unsplash.com/photo-1580618672591-eb180b1a973f?w=500&q=80', '@camila.hairpro', 'Av. Paulista, 1450 - Estação 01', 'Jardins · São Paulo/SP', 'Próximo ao Metrô Trianon-Masp · Estacionamento no local', 45, ['Corte feminino', 'Escova', 'Hidratação']],
    ['Beatriz Moura',  'beatriz@beautypro.com', 'Colorista & Terapeuta Capilar', 'Colorimetria, mechas saudáveis e cronograma capilar', 'Referência em colorimetria, mechas saudáveis e tratamentos reconstrutores.', 'https://images.unsplash.com/photo-1594744803329-e58b31de8bf5?w=500&q=80', '@bia.colorista', 'Av. Paulista, 1450 - Espaço Color', 'Jardins · São Paulo/SP', 'Atendimento com avaliação capilar inclusa', 45, ['Coloração', 'Hidratação', 'Escova']],
    ['Juliana Costa',  'juliana@beautypro.com', 'Nail Designer', 'Manicure, pedicure, blindagem e esmaltação em gel', 'Acabamento impecável em manicure e pedicure tradicional e esmaltação em gel.', 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=500&q=80', '@ju.nailspro', 'Av. Paulista, 1450 - Nail Bar', 'Jardins · São Paulo/SP', 'Materiais 100% esterilizados em autoclave', 50, ['Manicure e pedicure']],
    ['Larissa Alves',  'larissa@beautypro.com', 'Makeup Artist', 'Maquiagem social, noivas, madrinhas e pele blindada', 'Maquiadora profissional especializada em noivas, formandas e pele iluminada.', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=500&q=80', '@lari.makeup', 'Av. Paulista, 1450 - Camarim VIP', 'Jardins · São Paulo/SP', 'Atende no salão e a domicílio para noivas', 50, ['Maquiagem']],
];
$proIds1 = [];
foreach ($pros1 as [$name, $email, $role, $spec, $bio, $photo, $insta, $loc, $city, $locNotes, $comm, $svNames]) {
    $pdo->prepare('INSERT INTO professionals (salon_id, name, email, password_hash, role_title, specialties, bio, photo, phone, instagram, work_location, location_city, location_notes, commission, break_start, break_end) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$s1, $name, $email, $hash, $role, $spec, $bio, $photo, '(11) 98888-0000', $insta, $loc, $city, $locNotes, $comm, '12:00:00', '13:00:00']);
    $pid = (int)$pdo->lastInsertId();
    $proIds1[] = $pid;
    foreach ($svNames as $sn) {
        $pdo->prepare('INSERT INTO professional_services (professional_id, service_id) VALUES (?,?)')
            ->execute([$pid, $svcIds1[$sn]]);
    }
}

// Clientes do Salão 1
$clients1 = [
    ['Fernanda Lima',    'cliente@beautypro.com', '(11) 99111-2233', $hash],
    ['Carolina Ribeiro', 'carol@email.com',       '(11) 99222-3344', $hash],
    ['Patrícia Gomes',   'patricia@email.com',    '(11) 99333-4455', null],
    ['Amanda Martins',   'amanda@email.com',      '(11) 99444-5566', null],
];
$cliIds1 = [];
foreach ($clients1 as [$n, $em, $ph, $pw]) {
    $pdo->prepare('INSERT INTO clients (salon_id, name, email, phone, password_hash) VALUES (?,?,?,?,?)')
        ->execute([$s1, $n, $em, $ph, $pw]);
    $cliIds1[] = (int)$pdo->lastInsertId();
}

// Agendamentos (histórico concluído nos últimos dias + hoje + próximos dias)
$appts = [
    [-5, '10:00', 0, 0, 'Corte feminino',      'concluido',  'Pix'],
    [-4, '14:00', 1, 1, 'Coloração',           'concluido',  'Cartão de crédito'],
    [-3, '11:00', 2, 2, 'Manicure e pedicure', 'concluido',  'Pix'],
    [-2, '16:00', 3, 3, 'Maquiagem',           'concluido',  'Cartão de crédito'],
    [-1, '09:30', 0, 0, 'Escova',              'concluido',  'Dinheiro'],
    [-1, '15:00', 1, 1, 'Hidratação',          'concluido',  'Cartão de débito'],
    [ 0, '10:00', 2, 2, 'Manicure e pedicure', 'concluido',  'Pix'],
    [ 0, '14:30', 0, 0, 'Corte feminino',      'confirmado', null],
    [ 0, '16:30', 1, 3, 'Maquiagem',           'agendado',   null],
    [ 1, '11:00', 0, 1, 'Hidratação',          'confirmado', null],
    [ 2, '15:00', 1, 2, 'Manicure e pedicure', 'agendado',   null],
];
$svcPrice = array_column($services1, 3, 1);
$svcDur   = array_column($services1, 4, 1);
foreach ($appts as [$offset, $hour, $cIdx, $pIdx, $svName, $st, $pay]) {
    $day   = date('Y-m-d', strtotime("$offset day"));
    $start = "$day $hour:00";
    $end   = date('Y-m-d H:i:s', strtotime($start) + $svcDur[$svName] * 60);
    $pdo->prepare(
        'INSERT INTO appointments (salon_id, client_id, professional_id, service_id, start_at, end_at, price, status, payment_method)
         VALUES (?,?,?,?,?,?,?,?,?)'
    )->execute([$s1, $cliIds1[$cIdx], $proIds1[$pIdx], $svcIds1[$svName], $start, $end, $svcPrice[$svName], $st, $pay]);
}

// 3) Salão 2: Maison Lumière (demonstra personalização e isolamento multi-tenant)
$pdo->prepare(
    "INSERT INTO salons (slug, name, slogan, subtitle, about, phone, whatsapp, email, address, instagram,
     primary_color, secondary_color, hero_image, open_time, close_time, open_days, slot_interval)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
)->execute([
    'maison-lumiere',
    'Maison Lumière',
    'Alta beleza e bem-estar.',
    'Experiência boutique em cabelos, unhas e produção para eventos.',
    'Localizado em Pinheiros, o Maison Lumière une técnicas internacionais e atendimento exclusivo com hora marcada.',
    '(11) 97777-8899',
    '5511977778899',
    'contato@lumiere.com',
    'Rua dos Pinheiros, 820 - Pinheiros, São Paulo/SP',
    '@maisonlumiere',
    '#c9a227',
    '#1f1a14',
    'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=1800&q=80',
    '09:00:00',
    '20:00:00',
    '2,3,4,5,6',
    30,
]);
$s2 = (int)$pdo->lastInsertId();

$pdo->prepare("INSERT INTO users (salon_id, name, email, password_hash, role) VALUES (?,?,?,?, 'admin')")
    ->execute([$s2, 'Helena Prado', 'admin@lumiere.com', $hash]);

$services2 = [
    ['Cabelo',    'Corte & Styling',     'Corte autoral com lavagem spa e finalização.', 150.00, 60],
    ['Cabelo',    'Mechas Iluminadas',   'Técnica personalizada com proteção de fios.',  390.00, 180],
    ['Unhas',     'Spa das Mãos e Pés',  'Esfoliação, hidratação térmica e esmaltação.', 110.00, 60],
    ['Maquiagem', 'Produção Festa Glow', 'Maquiagem HD + preparação de pele luminosa.',  220.00, 60],
];
$svcIds2 = [];
foreach ($services2 as [$cat, $name, $desc, $price, $dur]) {
    $pdo->prepare('INSERT INTO services (salon_id, category, name, description, price, duration_min, active) VALUES (?,?,?,?,?,?,1)')
        ->execute([$s2, $cat, $name, $desc, $price, $dur]);
    $svcIds2[] = (int)$pdo->lastInsertId();
}
$pdo->prepare('INSERT INTO professionals (salon_id, name, email, password_hash, role_title, specialties, bio, photo, instagram, work_location, location_city, commission, work_days) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
    ->execute([$s2, 'Helena Prado', 'helena@lumiere.com', $hash, 'Creative Director', 'Loiros iluminados, cortes de precisão e styling', 'Especialista em loiros iluminados e cortes de precisão.', 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=500&q=80', '@helena.lumiere', 'Rua dos Pinheiros, 820 - Studio Principal', 'Pinheiros · São Paulo/SP', 50, '2,3,4,5,6']);
$p2 = (int)$pdo->lastInsertId();
foreach ($svcIds2 as $sid2) {
    $pdo->prepare('INSERT INTO professional_services (professional_id, service_id) VALUES (?,?)')->execute([$p2, $sid2]);
}
$pdo->prepare('INSERT INTO clients (salon_id, name, email, phone, password_hash) VALUES (?,?,?,?,?)')
    ->execute([$s2, 'Isabela Torres', 'isabela@email.com', '(11) 99666-7788', $hash]);
$c2 = (int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO appointments (salon_id, client_id, professional_id, service_id, start_at, end_at, price, status, payment_method)
               VALUES (?,?,?,?,?,?,?, 'concluido', 'Cartão de crédito')")
    ->execute([$s2, $c2, $p2, $svcIds2[1], date('Y-m-d 11:00:00', strtotime('-2 day')), date('Y-m-d 14:00:00', strtotime('-2 day')), 390.00]);

echo "Instalação concluída com sucesso! Banco '$dbName' pronto.\n";
