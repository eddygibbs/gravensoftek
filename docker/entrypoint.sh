#!/bin/sh
# Prepare the data folders and the database, then hand over to Apache.
set -eu

APP=/var/www/html
UPLOADS="$APP/assets/uploads"
PRIVATE="$APP/storage/private"

mkdir -p "$UPLOADS" "$PRIVATE"

# Volumes start empty or keep old copies: always restore the deny rules
# that stop uploaded files from ever being executed or served directly.
cp /opt/gravensoft/guards/uploads/.htaccess /opt/gravensoft/guards/uploads/index.html "$UPLOADS/"
cp /opt/gravensoft/guards/private/.htaccess "$PRIVATE/"

# Apache runs as www-data and must be able to write both folders.
find "$UPLOADS" "$PRIVATE" ! -user www-data -exec chown www-data:www-data {} +

if [ "${SKIP_INIT:-0}" != "1" ]; then
    php /opt/gravensoft/init.php
fi

exec "$@"
