# SkillSwap - single-container image for Render (Apache + PHP 8.3 + MariaDB).
# MariaDB runs inside the container on 127.0.0.1 and is seeded on first boot.
FROM php:8.3-apache-bookworm

ENV PORT=10000

# PHP extensions + MariaDB server
RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-server mariadb-client libonig-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/* \
    && rm -rf /var/lib/mysql/* /var/log/mysql/*

WORKDIR /var/www/html

COPY . .

COPY docker/zz-skillswap.conf /etc/apache2/conf-enabled/zz-skillswap.conf
COPY docker/entrypoint.sh /usr/local/bin/skillswap-entrypoint

RUN chmod +x /usr/local/bin/skillswap-entrypoint \
    && mkdir -p /var/www/html/storage/uploads/avatars /run/mysqld \
    && chown -R www-data:www-data /var/www/html/storage

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/skillswap-entrypoint"]
CMD ["apache2-foreground"]
