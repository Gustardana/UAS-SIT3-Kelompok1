#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-10000}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

RAW_BASE_URL="${APP_BASE_URL:-${RENDER_EXTERNAL_URL:-http://localhost:${PORT}}}"
APP_URL="${RAW_BASE_URL%/}/"

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-4000}"
DB_DATABASE="${DB_DATABASE:-db_gudang}"
DB_USERNAME="${DB_USERNAME:-root}"
DB_PASSWORD="${DB_PASSWORD:-}"

if [ -z "${DB_SSL_CA+x}" ]; then
    if [ "${DB_HOST}" != "127.0.0.1" ] && [ "${DB_HOST}" != "localhost" ]; then
        DB_SSL_CA="/etc/ssl/certs/ca-certificates.crt"
    else
        DB_SSL_CA=""
    fi
fi

cat <<EOF > /var/www/html/.env
CI_ENVIRONMENT = ${CI_ENVIRONMENT:-production}

app.baseURL = '${APP_URL}'
app.indexPage = ''
app.appTimezone = 'Asia/Jakarta'
app.forceGlobalSecureRequests = false
app.CSPEnabled = false

database.default.hostname = ${DB_HOST}
database.default.database = ${DB_DATABASE}
database.default.username = ${DB_USERNAME}
database.default.password = '${DB_PASSWORD}'
database.default.DBDriver = MySQLi
database.default.DBPrefix =
database.default.port = ${DB_PORT}
database.default.charset = utf8mb4
database.default.DBCollat = utf8mb4_general_ci
DB_SSL_CA = '${DB_SSL_CA}'

session.cookieName = 'gudang_api_session'
security.cookieName = 'gudang_csrf_cookie'
security.tokenName = 'gudang_csrf_token'

API_TOKEN_TTL_HOURS = ${API_TOKEN_TTL_HOURS:-24}
CORS_ALLOWED_ORIGINS = '${CORS_ALLOWED_ORIGINS:-*}'
TELEGRAM_BOT_TOKEN = '${TELEGRAM_BOT_TOKEN:-}'
TELEGRAM_CHAT_ID = '${TELEGRAM_CHAT_ID:-}'
WEBHOOK_TIMEOUT = ${WEBHOOK_TIMEOUT:-5}
OPENFOODFACTS_BASE_URL = '${OPENFOODFACTS_BASE_URL:-https://world.openfoodfacts.org/api/v2/product}'
OPENFOODFACTS_TIMEOUT = ${OPENFOODFACTS_TIMEOUT:-10}

logger.threshold = 4
EOF

mkdir -p /var/www/html/writable/{cache,debugbar,logs,session,uploads}
chown -R www-data:www-data /var/www/html/writable
chmod -R 775 /var/www/html/writable

if [ -n "${DB_HOST}" ] && [ "${DB_HOST}" != "127.0.0.1" ] && [ "${DB_HOST}" != "localhost" ]; then
    export DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD DB_SSL_CA
    echo "[gudang-api] Memastikan database ${DB_DATABASE} tersedia..."
    php -r '
        $host = getenv("DB_HOST");
        $port = (int) (getenv("DB_PORT") ?: 4000);
        $user = getenv("DB_USERNAME");
        $pass = getenv("DB_PASSWORD");
        $db   = preg_replace("/[^a-zA-Z0-9_]/", "", (string) getenv("DB_DATABASE"));
        $ca   = getenv("DB_SSL_CA");
        $m = mysqli_init();
        $flags = 0;
        if ($ca) {
            $m->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, 1);
            $m->ssl_set(null, null, $ca, null, null);
            $flags = MYSQLI_CLIENT_SSL;
        }
        if (@$m->real_connect($host, $user, $pass, null, $port, null, $flags)) {
            $m->query("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
            $m->close();
        }
    ' || true
    echo "[gudang-api] Menjalankan migrasi dan DemoSeeder..."
    php /var/www/html/spark migrate --all || echo "[gudang-api] PERINGATAN: Migrasi gagal, periksa env DB_*."
    php /var/www/html/spark db:seed DemoSeeder || echo "[gudang-api] PERINGATAN: DemoSeeder gagal."
fi

exec apache2-foreground
