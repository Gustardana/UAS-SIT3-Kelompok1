#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-10000}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

RAW_BASE_URL="${APP_BASE_URL:-${RENDER_EXTERNAL_URL:-http://localhost:${PORT}}}"
APP_URL="${RAW_BASE_URL%/}/"
API_BASE_URL="${API_BASE_URL:-http://localhost:8080/api/v1}"

cat <<EOF > /var/www/html/.env
CI_ENVIRONMENT = ${CI_ENVIRONMENT:-production}

app.baseURL = '${APP_URL}'
app.indexPage = ''
app.appTimezone = 'Asia/Jakarta'
app.forceGlobalSecureRequests = false
app.CSPEnabled = false

session.cookieName = 'kasir_web_session'
security.cookieName = 'kasir_csrf_cookie'
security.tokenName = 'kasir_csrf_token'

API_BASE_URL = '${API_BASE_URL}'
API_TIMEOUT = ${API_TIMEOUT:-25}
API_CONNECT_TIMEOUT = ${API_CONNECT_TIMEOUT:-10}
API_HEALTH_TIMEOUT = ${API_HEALTH_TIMEOUT:-15}
API_MAX_RETRIES = ${API_MAX_RETRIES:-2}

UI_USE_LOCAL_ASSETS = ${UI_USE_LOCAL_ASSETS:-true}

logger.threshold = 4
EOF

mkdir -p /var/www/html/writable/{cache,debugbar,logs,session,uploads}
chown -R www-data:www-data /var/www/html/writable
chmod -R 775 /var/www/html/writable

exec apache2-foreground
