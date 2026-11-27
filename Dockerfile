FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libonig-dev \
    && docker-php-ext-install pdo_pgsql mbstring \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

ENV PORT=10000
WORKDIR /var/www/html
COPY . /var/www/html

RUN printf '%s\n' \
    '<VirtualHost *:80>' \
    '    DocumentRoot /var/www/html/public' \
    '    <Directory /var/www/html/public>' \
    '        AllowOverride All' \
    '        Require all granted' \
    '    </Directory>' \
    '    ErrorLog ${APACHE_LOG_DIR}/error.log' \
    '    CustomLog ${APACHE_LOG_DIR}/access.log combined' \
    '</VirtualHost>' > /etc/apache2/sites-available/000-default.conf \
    && mkdir -p storage/logs storage/cache storage/sessions storage/private/akses-listing \
    && chown -R www-data:www-data storage public/uploads \
    && chmod -R u+rwX,g+rwX storage public/uploads

COPY docker-entrypoint.sh /usr/local/bin/uncal-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/uncal-entrypoint && chmod +x /usr/local/bin/uncal-entrypoint

EXPOSE 10000
ENTRYPOINT ["/usr/local/bin/uncal-entrypoint"]
