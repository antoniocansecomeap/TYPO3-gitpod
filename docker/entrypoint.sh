#!/usr/bin/env bash
#
# Container entrypoint for the TYPO3 web service.
# - installs Composer dependencies when missing (bind-mount dev workflow)
# - ensures the TYPO3 folder structure exists
# - drops a FIRST_INSTALL marker so the install wizard runs on a fresh DB
# - hands over to Apache (or whatever CMD was passed)

set -euo pipefail

APP_DIR="/var/www/html"
cd "$APP_DIR"

# Allow overriding the Apache run user/group (mirrors the compose example).
: "${APACHE_RUN_USER:=www-data}"
: "${APACHE_RUN_GROUP:=www-data}"
export APACHE_RUN_USER APACHE_RUN_GROUP

# 1. Install dependencies if the vendor dir was mounted empty.
if [ ! -f "vendor/autoload.php" ]; then
    echo "[entrypoint] vendor/ missing - running composer install..."
    composer install --no-interaction --no-progress --prefer-dist
fi

TYPO3_BIN="vendor/bin/typo3"

# 2. Make sure the standard TYPO3 directories exist.
if [ -x "$TYPO3_BIN" ]; then
    php "$TYPO3_BIN" install:fixfolderstructure || true
fi

# 3. Trigger the install wizard on a brand-new instance.
if [ ! -f "config/system/settings.php" ] && [ ! -f "public/typo3conf/LocalConfiguration.php" ]; then
    echo "[entrypoint] No settings.php found - creating public/FIRST_INSTALL."
    touch public/FIRST_INSTALL
fi

# 4. Permissions so the web server can write caches/uploads and read published assets.
chown -R "${APACHE_RUN_USER}:${APACHE_RUN_GROUP}" var public/fileadmin public/typo3temp public/_assets 2>/dev/null || true

echo "[entrypoint] Starting: $*"
exec "$@"
