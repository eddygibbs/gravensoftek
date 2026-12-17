# syntax=docker/dockerfile:1
#
# Gravensoft website + Academy: PHP 8.4 on Apache.
#
#   docker build -t gravensoft .
#
# Runtime settings come from environment variables (see .env.example).
# Persistent data lives in two volumes: assets/uploads (public images)
# and storage/private (learner files and the certificate signing key).

FROM php:8.4-apache-bookworm

RUN set -eux; \
    docker-php-ext-install -j"$(nproc)" pdo_mysql opcache; \
    a2enmod rewrite headers expires remoteip deflate; \
    mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-gravensoft.ini"
# "zz-" so it loads after Debian's security.conf and its settings win.
COPY docker/apache.conf /etc/apache2/conf-available/zz-gravensoft.conf
RUN a2enconf zz-gravensoft

# Code is owned by root and read-only to Apache (www-data). Only the two
# data folders are writable; the entrypoint hands those to www-data.
WORKDIR /var/www/html
COPY . /var/www/html

# Container scripts live outside the web root. The guard files of the two
# data folders are kept aside so the entrypoint can restore them into the
# mounted volumes on every start.
RUN set -eux; \
    mkdir -p /opt/gravensoft/guards/uploads /opt/gravensoft/guards/private; \
    mv /var/www/html/docker/entrypoint.sh /var/www/html/docker/init.php /opt/gravensoft/; \
    rm -rf /var/www/html/docker; \
    cp /var/www/html/assets/uploads/.htaccess /var/www/html/assets/uploads/index.html /opt/gravensoft/guards/uploads/; \
    cp /var/www/html/storage/.htaccess /opt/gravensoft/guards/private/; \
    chown -R root:root /var/www/html; \
    find /var/www/html -type d -exec chmod 0755 {} +; \
    find /var/www/html -type f -exec chmod 0644 {} +; \
    chmod 0755 /opt/gravensoft/entrypoint.sh

ENV APP_ENV=production \
    APP_DEBUG=0 \
    TRUSTED_PROXIES="10.0.0.0/8 172.16.0.0/12 192.168.0.0/16"

HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD curl -fsS -o /dev/null http://127.0.0.1/healthz || exit 1

ENTRYPOINT ["/opt/gravensoft/entrypoint.sh"]
CMD ["apache2-foreground"]
