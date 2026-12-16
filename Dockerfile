FROM php:8.2-apache

# Extensões PHP necessárias para MySQL e manipulação básica
RUN docker-php-ext-install pdo pdo_mysql

# Habilita mod_rewrite para rotas amigáveis (.htaccess)
RUN a2enmod rewrite

# Aponta o DocumentRoot do Apache para /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY . /var/www/html

RUN mkdir -p /var/www/html/public/uploads \
    && chown -R www-data:www-data /var/www/html/public/uploads \
    && chmod +x /var/www/html/docker-entrypoint.sh

EXPOSE 10000
ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]
