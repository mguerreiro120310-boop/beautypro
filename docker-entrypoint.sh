#!/bin/bash
set -e

PORT="${PORT:-80}"
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p /var/www/html/uploads
chown -R www-data:www-data /var/www/html/uploads

# Instala o schema + dados demo automaticamente na primeira execução se AUTO_INSTALL_DB=1
if [ "${AUTO_INSTALL_DB:-0}" = "1" ]; then
  php -r '
    define("BEAUTYPRO", true);
    require "/var/www/html/php_funcoes_gerais.php";
    try {
      $exists = db()->query("SHOW TABLES LIKE '\''salons'\''")->fetch();
      if (!$exists) {
        echo "Inicializando banco de dados BeautyPro...\n";
        require "/var/www/html/php_instalador_banco_dados.php";
      }
    } catch (Throwable $e) {
      fwrite(STDERR, "Aviso AUTO_INSTALL_DB: " . $e->getMessage() . "\n");
    }
  '
fi

exec apache2-foreground
