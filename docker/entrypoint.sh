#!/usr/bin/env bash
# Starts MariaDB inside the container, bootstraps the database, then runs Apache
# on Render's assigned $PORT.
set -Eeuo pipefail

log() { echo "[skillswap] $*"; }

export PORT="${PORT:-10000}"
if ! [[ "$PORT" =~ ^[0-9]+$ ]]; then PORT=10000; fi

export DB_HOST="${DB_HOST:-127.0.0.1}"
export DB_PORT="${DB_PORT:-3306}"
export DB_NAME="${DB_NAME:-skillswap}"
export DB_USER="${DB_USER:-skillswap}"
export DB_PASS="${DB_PASS:-skillswap}"
export MYSQL_SOCKET="${MYSQL_SOCKET:-/run/mysqld/mysqld.sock}"

# Apache listens on the port Render routes to the container.
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf

# Runtime directories (the data dir is ephemeral on Render's free plan; it is
# initialised below on every fresh boot).
mkdir -p /run/mysqld /var/lib/mysql /var/log/mysql /var/www/html/storage/uploads/avatars
chown -R mysql:mysql /run/mysqld /var/lib/mysql /var/log/mysql
chown -R www-data:www-data /var/www/html/storage

if [ ! -d /var/lib/mysql/mysql ]; then
    log "Initializing MariaDB data directory"
    mariadb-install-db --user=mysql --datadir=/var/lib/mysql \
        --auth-root-authentication-method=socket --skip-test-db >/dev/null
fi

log "Starting MariaDB on 127.0.0.1:${DB_PORT}"
mariadbd --user=mysql \
    --datadir=/var/lib/mysql \
    --socket="${MYSQL_SOCKET}" \
    --pid-file=/run/mysqld/mysqld.pid \
    --bind-address=127.0.0.1 \
    --port="${DB_PORT}" \
    --skip-name-resolve \
    --performance-schema=OFF \
    --innodb-buffer-pool-size=64M \
    --max-connections=30 \
    >>/var/log/mysql/error.log 2>&1 &
MYSQL_PID=$!

ready=0
for _ in $(seq 1 60); do
    if ! kill -0 "$MYSQL_PID" 2>/dev/null; then
        log "MariaDB exited during startup"
        tail -n 50 /var/log/mysql/error.log || true
        exit 1
    fi
    if mariadb-admin --socket="${MYSQL_SOCKET}" -u root ping >/dev/null 2>&1; then
        ready=1
        break
    fi
    sleep 1
done
if [ "$ready" != "1" ]; then
    log "MariaDB did not become ready in time"
    tail -n 50 /var/log/mysql/error.log || true
    exit 1
fi
log "MariaDB is ready"

# Create database/user and load schema + demo data on first boot.
php /var/www/html/docker/init-db.php

stop_mariadb() {
    if kill -0 "$MYSQL_PID" 2>/dev/null; then
        log "Stopping MariaDB"
        mariadb-admin --socket="${MYSQL_SOCKET}" -u root shutdown >/dev/null 2>&1 \
            || kill "$MYSQL_PID" 2>/dev/null || true
        wait "$MYSQL_PID" 2>/dev/null || true
    fi
}

APACHE_PID=""
on_term() {
    log "Shutdown signal received"
    if [ -n "$APACHE_PID" ] && kill -0 "$APACHE_PID" 2>/dev/null; then
        kill -TERM "$APACHE_PID" 2>/dev/null || true
        wait "$APACHE_PID" 2>/dev/null || true
    fi
    stop_mariadb
    exit 0
}
trap on_term TERM INT

log "Starting Apache on port ${PORT}"
apache2-foreground &
APACHE_PID=$!
wait "$APACHE_PID"
