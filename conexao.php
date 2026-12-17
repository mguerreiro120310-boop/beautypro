<?php
// BeautyPro - conexao.php (Conexão central com o banco de dados MySQL via PDO)
declare(strict_types=1);

if (!defined('BEAUTYPRO') && PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acesso direto negado.');
}

if (!isset($GLOBALS['config'])) {
    $GLOBALS['config'] = require __DIR__ . '/php_configuracao.php';
}

/**
 * Retorna a instância única (singleton) da conexão PDO com o MySQL.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = $GLOBALS['config']['db'];
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/** Executa query preparada com parâmetros seguros */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** Busca uma única linha do banco (ou null) */
function one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r ?: null;
}

/** Busca todas as linhas resultantes da consulta */
function all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}
