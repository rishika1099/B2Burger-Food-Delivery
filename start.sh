#!/bin/bash
# Runs MariaDB and Apache in one container for the hosted demo.
set -euo pipefail

install -d -o mysql -g mysql /run/mysqld
mariadbd --user=mysql --bind-address=127.0.0.1 --innodb-buffer-pool-size=32M \
    --performance-schema=OFF --max-connections=30 &

for _ in $(seq 60); do
    mariadb-admin ping --silent 2>/dev/null && break
    sleep 1
done

mariadb < /srv/schema.sql

# The site gets its own database user with a new random password on every start.
DB_PASS=$(head -c 24 /dev/urandom | base64 | tr -d '/+=')
mariadb <<SQL
CREATE OR REPLACE USER 'b2burger'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
CREATE OR REPLACE USER 'b2burger'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT SELECT, INSERT, UPDATE ON b2burger.* TO 'b2burger'@'127.0.0.1', 'b2burger'@'localhost';
SQL

export DB_HOST=127.0.0.1 DB_PORT=3306 DB_NAME=b2burger DB_USER=b2burger DB_PASS
exec apache2-foreground
