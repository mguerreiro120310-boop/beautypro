<?php if (!defined('BEAUTYPRO') && PHP_SAPI !== 'cli') { http_response_code(403); exit('Acesso negado.'); }
// Configurações do BeautyPro.
// Em produção (Render/Docker), lê automaticamente as variáveis de ambiente.
// Localmente (XAMPP), usa os valores padrão abaixo.
$dbUrl = getenv('MYSQL_URL') ?: getenv('DATABASE_URL') ?: '';
$parsed = $dbUrl ? parse_url($dbUrl) : [];

return [
    'app_name' => 'BeautyPro',
    'timezone' => getenv('APP_TIMEZONE') ?: 'America/Sao_Paulo',
    'db' => [
        'host' => getenv('DB_HOST') ?: ($parsed['host'] ?? '127.0.0.1'),
        'port' => (int)(getenv('DB_PORT') ?: ($parsed['port'] ?? 3308)),
        'name' => getenv('DB_NAME') ?: (isset($parsed['path']) ? ltrim($parsed['path'], '/') : 'beautypro'),
        'user' => getenv('DB_USER') ?: ($parsed['user'] ?? 'root'),
        'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($parsed['pass'] ?? ''),
    ],
    // Tamanho máximo de upload de imagens (bytes)
    'upload_max' => 4 * 1024 * 1024,
];
