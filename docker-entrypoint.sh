#!/bin/bash
set -e

PORT="${PORT:-80}"
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p /var/www/html/uploads
chown -R www-data:www-data /var/www/html/uploads

# Instala ou atualiza o schema automaticamente se AUTO_INSTALL_DB=1
if [ "${AUTO_INSTALL_DB:-0}" = "1" ]; then
  php -r '
    define("BEAUTYPRO", true);
    require "/var/www/html/php_funcoes_gerais.php";
    try {
      $exists = db()->query("SHOW TABLES LIKE '\''salons'\''")->fetch();
      if (!$exists) {
        echo "Inicializando banco de dados BeautyPro...\n";
        require "/var/www/html/php_instalador_banco_dados.php";
      } else {
        $checks = [
          ["professionals", "theme_preference", "ALTER TABLE professionals ADD COLUMN theme_preference VARCHAR(30) DEFAULT NULL AFTER work_days"],
          ["clients", "theme_preference", "ALTER TABLE clients ADD COLUMN theme_preference VARCHAR(30) DEFAULT NULL AFTER photo"],
          ["services", "created_by_pro_id", "ALTER TABLE services ADD COLUMN created_by_pro_id INT UNSIGNED DEFAULT NULL AFTER salon_id"],
        ];
        foreach ($checks as [$tbl, $col, $ddl]) {
          $has = one("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?", [$tbl, $col]);
          if ((int)($has["c"] ?? 0) === 0) {
            db()->exec($ddl);
            echo "Coluna adicionada: {$tbl}.{$col}\n";
          }
        }
      }
    } catch (Throwable $e) {
      fwrite(STDERR, "Aviso AUTO_INSTALL_DB: " . $e->getMessage() . "\n");
    }
  '
fi

exec apache2-foreground
