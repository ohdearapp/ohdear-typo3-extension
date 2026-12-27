# Starts from the official Joomla image only because it ships PHP 8.3 with every extension TYPO3 needs
# (gd, intl, mysqli, pdo_mysql, zip, opcache) and Apache. Its Joomla entrypoint is replaced below.
FROM joomla:6-php8.3-apache

COPY --from=drupal:11-php8.3-apache /usr/local/bin/composer /usr/local/bin/composer

RUN a2enmod rewrite headers \
    && { echo 'memory_limit=512M'; echo 'max_execution_time=240'; echo 'max_input_vars=1500'; } > /usr/local/etc/php/conf.d/typo3.ini \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n</Directory>\n' > /etc/apache2/conf-enabled/typo3.conf

COPY ./certs/mkcert-rootCA.pem /usr/local/share/ca-certificates/mkcert-rootCA.crt

RUN update-ca-certificates

WORKDIR /var/www/html

ENTRYPOINT ["docker-php-entrypoint"]
CMD ["apache2-foreground"]
