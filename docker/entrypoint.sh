#!/bin/sh
set -eu

# Garantir diretórios graváveis e .htaccess de proteção mesmo com volumes montados vazios no Easypanel
mkdir -p \
    /var/www/html/logs \
    /var/www/html/uploads/avatars \
    /var/www/html/storage/cache \
    /var/www/html/storage/private_uploads \
    /var/www/html/storage/backups \
    /var/www/html/storage/temp

if [ ! -f /var/www/html/uploads/.htaccess ] && [ -f /usr/local/share/evokb/uploads.htaccess ]; then
    cp /usr/local/share/evokb/uploads.htaccess /var/www/html/uploads/.htaccess
fi

if [ ! -f /var/www/html/storage/.htaccess ] && [ -f /usr/local/share/evokb/storage.htaccess ]; then
    cp /usr/local/share/evokb/storage.htaccess /var/www/html/storage/.htaccess
fi

chown -R www-data:www-data /var/www/html/logs /var/www/html/uploads /var/www/html/storage

# Bootstrap automático:
# - Se o banco já tem usuários: recria install.lock automaticamente (bloqueia /install/ após redeploy)
# - Se o banco está vazio e ADMIN_EMAIL/ADMIN_PASS estão definidos: instala schema + migrations + admin automaticamente
# - Se o banco está vazio sem ADMIN_*: libera o assistente web em /install/ no primeiro acesso
php /var/www/html/scripts/auto_install.php

# Garantir permissão de escrita caso o assistente web /install/ precise gravar install.lock
if [ -f /var/www/html/install.lock ]; then
    chown www-data:www-data /var/www/html/install.lock
fi

# Opcional: executar migrations pendentes automaticamente no boot (AUTO_MIGRATE=true)
if [ "${AUTO_MIGRATE:-false}" = "true" ] && [ -f /var/www/html/install.lock ]; then
    echo "[entrypoint] Executando php scripts/migrate.php..."
    php /var/www/html/scripts/migrate.php
fi

exec "$@"
