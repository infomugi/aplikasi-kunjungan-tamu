#!/bin/sh
set -e

# Pastikan folder penyimpanan tersedia
mkdir -p /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/bootstrap/cache

# ------------------------------------------------------------ port internal (Coolify)
# Coolify menyuntik PORT = nilai "Ports Exposes" pertama (hanya bila PORT belum
# ada) dan proxy-nya menghubungi container pada port itu. Nginx dirender dari
# template supaya port tidak hardcoded; image sudah membake hasil render 80, jadi
# kegagalan menulis di sini (mis. container non-root) tidak mematikan container.
APP_PORT="${PORT:-80}"
case "$APP_PORT" in
    '' | *[!0-9]*) APP_PORT=80 ;;
esac
export PORT="$APP_PORT"

NGINX_TEMPLATE="/etc/nginx/http.d/default.conf.template"
NGINX_CONF="/etc/nginx/http.d/default.conf"
if [ -f "$NGINX_TEMPLATE" ] && ! grep -q "listen ${APP_PORT};" "$NGINX_CONF" 2>/dev/null; then
    if sed "s/__KORMI_PORT__/${APP_PORT}/g" "$NGINX_TEMPLATE" > "$NGINX_CONF" 2>/dev/null; then
        echo "Nginx listen pada 0.0.0.0:${APP_PORT}"
    else
        echo "Gagal merender $NGINX_CONF (container berjalan non-root?), memakai konfigurasi bawaan image."
    fi
fi

# ------------------------------------------------------------- konfigurasi db
# Env container adalah sumber config sebenarnya; nilai di bawah dibaca dari env
# lalu .env yang terbawa. Export wajib terjadi sebelum config:cache karena config
# yang di-cache membekukan nilai env saat build.
APP_ROOT="/var/www/html"
CONTAINER_SQLITE="$APP_ROOT/database/database.sqlite"

env_val() {
    _key="$1"
    _default="$2"
    _val="$(printenv "$_key" || true)"
    if [ -z "$_val" ] && [ -f "$APP_ROOT/.env" ]; then
        _val="$(grep -m1 "^[[:space:]]*${_key}=" "$APP_ROOT/.env" | cut -d= -f2- | tr -d '\r' \
            | sed -e 's/^[[:space:]]*//' -e 's/[[:space:]]*$//' -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'$/\1/")"
    fi
    [ -n "$_val" ] && printf '%s' "$_val" || printf '%s' "$_default"
}

# Bawaan container = MySQL (service bawaan Coolify / docker-compose.bundled.yml).
# Berkas .env tidak ikut ke image, jadi satu-satunya cara memakai SQLite adalah
# menyetel DB_CONNECTION=sqlite secara eksplisit di environment deployment.
if [ -z "$(env_val DB_CONNECTION '')" ]; then
    echo "DB_CONNECTION tidak diset - image memakai mysql. Isi DB_HOST/DB_DATABASE/DB_USERNAME/DB_PASSWORD di environment deployment."
fi
DB_CONN="$(env_val DB_CONNECTION mysql)"
export DB_CONNECTION="$DB_CONN"

# Blok sqlite hanya untuk deployment yang memang memakainya: database/*.sqlite
# di-gitignore dan dikecualikan .dockerignore, jadi image tidak punya file
# database-nya dan setiap query (situs, queue, cache) fatal bila tidak dibuat.
if [ "$DB_CONN" = "sqlite" ]; then
    SQLITE_PATH="$(env_val DB_DATABASE '')"
    case "$SQLITE_PATH" in
        # Kosong atau relatif: pakai path default config Laravel.
        /*) ;;
        *) SQLITE_PATH="$CONTAINER_SQLITE" ;;
    esac
    SQLITE_DIR="$(dirname "$SQLITE_PATH")"
    if [ ! -d "$SQLITE_DIR" ]; then
        case "$SQLITE_PATH" in
            # Path di dalam document root (mis. volume di storage/) dibuat saja.
            "$APP_ROOT"/*) mkdir -p "$SQLITE_DIR" ;;
            # Di luar itu: hampir pasti path host dari .env yang dibawa ke
            # container, jadi kembalikan ke default alih-alih membuat sarang baru.
            *) echo "DB_DATABASE '$SQLITE_PATH' tidak ada di container, memakai $CONTAINER_SQLITE"
               SQLITE_PATH="$CONTAINER_SQLITE"
               SQLITE_DIR="$(dirname "$SQLITE_PATH")" ;;
        esac
    fi
    mkdir -p "$SQLITE_DIR"
    # sqlite membuat rollback journal di direktori yang sama, jadi www-data harus
    # boleh menulis file sekaligus foldernya. chown gagal bila container dijalankan
    # sebagai user lain (field "User" Coolify) — bukan kondisi fatal.
    [ -e "$SQLITE_PATH" ] || { touch "$SQLITE_PATH"; SQLITE_FRESH=1; }
    chown www-data:www-data "$SQLITE_DIR" "$SQLITE_PATH" 2>/dev/null \
        || echo "chown sqlite dilewati (bukan root): $SQLITE_PATH"
    chmod 775 "$SQLITE_DIR" 2>/dev/null || true
    chmod 664 "$SQLITE_PATH" 2>/dev/null || true
    export DB_DATABASE="$SQLITE_PATH"
    echo "Database sqlite: $SQLITE_PATH"
fi

# ------------------------------------------------------- readiness MySQL/pgsql
# depends_on + healthcheck hanya menuntun docker compose; Coolify dan `docker run`
# tidak menjamin server DB sudah menerima koneksi saat artisan pertama bertanya.
if [ "$DB_CONN" != "sqlite" ]; then
    KORMI_DB_DRIVER="$DB_CONN"
    KORMI_DB_HOST="$(env_val DB_HOST 127.0.0.1)"
    if [ "$DB_CONN" = "pgsql" ]; then
        KORMI_DB_PORT="$(env_val DB_PORT 5432)"
    else
        KORMI_DB_PORT="$(env_val DB_PORT 3306)"
    fi
    export KORMI_DB_DRIVER KORMI_DB_HOST KORMI_DB_PORT
    # config/database.php membaca env('DB_URL'), jadi koneksi bisa datang dari
    # satu variabel itu; host/port/user/password-nya ikut dipakai untuk probe.
    export KORMI_DB_URL="$(env_val DB_URL '')"
    DB_PROBE='
$d = getenv("KORMI_DB_DRIVER");
if ($u = getenv("KORMI_DB_URL")) {
    $p = parse_url($u);
    $scheme = $p["scheme"] ?? "";
    if ($scheme === "pgsql" || $scheme === "postgres") { $d = "pgsql"; }
    $h = $p["host"] ?? "127.0.0.1";
    $port = $p["port"] ?? ($d === "pgsql" ? 5432 : 3306);
    $user = isset($p["user"]) ? urldecode($p["user"]) : getenv("DB_USERNAME");
    $pass = isset($p["pass"]) ? urldecode($p["pass"]) : getenv("DB_PASSWORD");
} else {
    $h = getenv("KORMI_DB_HOST");
    $port = getenv("KORMI_DB_PORT");
    $user = getenv("DB_USERNAME");
    $pass = getenv("DB_PASSWORD");
}
$dsn = $d === "pgsql" ? "pgsql:host=$h;port=$port" : "mysql:host=$h;port=$port";
new PDO($dsn, $user, $pass, [
    PDO::ATTR_TIMEOUT => 3,
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);'
    tries=1
    if [ -n "$KORMI_DB_URL" ]; then
        DB_TARGET="$(php -r '$p = parse_url(getenv("KORMI_DB_URL")); echo ($p["host"] ?? "?").":".($p["port"] ?? "3306");')"
    else
        DB_TARGET="$KORMI_DB_HOST:$KORMI_DB_PORT"
    fi
    until php -r "$DB_PROBE" >/dev/null 2>&1; do
        if [ "$tries" -ge 30 ]; then
            break
        fi
        echo "Menunggu database $DB_TARGET ($tries/30)..."
        tries=$((tries + 1))
        sleep 2
    done
    if [ "$tries" -ge 30 ]; then
        echo "Database $DB_TARGET tidak terjangkau:"
        # Baris pertama saja: stack trace PDO mencantumkan DSN dan nama pengguna.
        php -r "$DB_PROBE" 2>&1 | sed -n '1p'
    else
        echo "Database $DB_TARGET siap."
    fi
fi

# Generate key jika APP_KEY belum diisi di environment
if [ -z "$APP_KEY" ]; then
    # Bukan `artisan key:generate`: perintah itu membaca lalu menulis berkas .env
    # (KeyGenerateCommand::writeNewEnvironmentFileWith), dan .env dikecualikan
    # .dockerignore — gagal, dan aplikasi membalas 500
    # "No application encryption key has been specified."
    echo "APP_KEY kosong, dibangkitkan untuk runtime container ini..."
    APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    export APP_KEY
    echo "Isi APP_KEY di environment deployment: nilai ini berganti tiap container dibuat ulang, jadi sesi dan data terenkripsi ikut hangus."
fi

# --------------------------------------------- APP_URL (fallback domain Coolify)
# Image tidak membawa .env, jadi APP_URL cuma bisa datang dari environment
# deployment. Kalau kunci ini dibiarkan kosong, config/app.php jatuh ke
# "http://localhost" dan asset()/route()/sitemap menghasilkan URL yang tidak
# bisa dimuat browser di belakang Traefik. Coolify sudah menyuntik domain
# aplikasinya (COOLIFY_URL / COOLIFY_FQDN), jadi nilai itu dipakai sebagai
# fallback. Export wajib terjadi sebelum config:cache.
APP_URL_EFFECTIVE="$(env_val APP_URL '')"
if [ -z "$APP_URL_EFFECTIVE" ]; then
    # Beberapa domain dipisah spasi/koma: ambil yang pertama.
    COOLIFY_BASE="$(printf '%s' "${COOLIFY_URL:-${COOLIFY_FQDN:-}}" | tr ' ,' '\n' | sed '/^$/d' | head -n 1)"
    case "$COOLIFY_BASE" in
        '' | http://* | https://*) ;;
        # COOLIFY_FQDN lama ada yang tanpa skema; Traefik Coolify melayani HTTPS.
        *) COOLIFY_BASE="https://${COOLIFY_BASE}" ;;
    esac
    APP_URL_EFFECTIVE="${COOLIFY_BASE%/}"
    if [ -n "$APP_URL_EFFECTIVE" ]; then
        echo "APP_URL kosong, diambil dari domain Coolify: $APP_URL_EFFECTIVE"
    fi
fi
if [ -n "$APP_URL_EFFECTIVE" ]; then
    export APP_URL="$APP_URL_EFFECTIVE"
    case "$APP_URL" in
        *://localhost* | *://127.0.0.1*)
            echo "Peringatan: APP_URL masih $APP_URL — aset/route akan menunjuk ke dalam container. Isi domain publiknya di Variables." ;;
    esac
fi

# Tanpa kunci ini pengajuan dan pelacakan tamu gagal di luar local/testing.
if [ -z "$(env_val KUNJUNGAN_HASH_KEY '')" ] && [ "$(env_val APP_ENV production)" != "local" ]; then
    echo "PERINGATAN: KUNJUNGAN_HASH_KEY belum diisi - formulir kunjungan akan gagal. Buat dengan: openssl rand -hex 32"
fi

# Run storage link if not already linked
php artisan storage:link || true

# Cache configuration, routes, and views if in production & database/env ready
# Default "production" mengikuti config/app.php:29, bukan dibiarkan kosong: tanpa
# ini optimasi dilewati padahal aplikasi sudah berjalan sebagai production.
APP_ENV_EFFECTIVE="$(env_val APP_ENV production)"
export APP_ENV="$APP_ENV_EFFECTIVE"
if [ "$APP_ENV_EFFECTIVE" = "production" ] || [ "$APP_ENV_EFFECTIVE" = "staging" ]; then
    echo "Running $APP_ENV_EFFECTIVE optimization..."
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

# Auto run migration if enabled in environment (optional)
# File sqlite yang baru dibuat selalu dimigrasi: tanpa tabel cache/jobs, worker
# supervisord crash-loop begitu container naik.
if [ "$RUN_MIGRATIONS" = "true" ] || [ "${SQLITE_FRESH:-0}" = "1" ]; then
    echo "Running database migrations..."
    php artisan migrate --force || true
fi

# Isi awal deployment baru: peran, unit kerja, menu, dan akun admin dari ADMIN_EMAIL +
# ADMIN_PASSWORD. Dijalankan sebelum data dummy supaya akun admin bersandi "password"
# tidak ikut dibuat. Seeder melewati database yang sudah punya pengguna.
if [ -n "${ADMIN_PASSWORD:-}" ]; then
    echo "Menyiapkan isi awal dan akun admin..."
    php artisan db:seed --force --class='Database\Seeders\AwalDeploySeeder' \
        || echo "Isi awal gagal - periksa ADMIN_EMAIL dan ADMIN_PASSWORD (minimal 12 karakter), lalu deploy ulang."
fi

# Data dummy saat container naik (flag sama polosannya dengan RUN_MIGRATIONS).
# DummyDeploySeeder punya penjaga "database sudah berisi", jadi RUN_SEEDERS=true
# aman dibiarkan menyala: container yang dibangun ulang tidak menimpa ulang kata
# sandi admin atau identitas situs. Berkas sqlite yang baru dibuat selalu disusul
# seed: tanpa itu situs kosong dan akun admin tidak ada, padahal migrasinya jalan.
# env_val dipakai supaya nilai dari deployment Variables maupun .env terbaca, dan
# SEED_DUMMY_PAKSA di-export karena PHP hanya melihat environment proses.
# Class memakai single quote agar backslash namespace tidak diubah shell.
SEED_DUMMY_PAKSA="$(env_val SEED_DUMMY_PAKSA '')"
export SEED_DUMMY_PAKSA
if [ "$(env_val RUN_SEEDERS '')" = "true" ] || [ "${SQLITE_FRESH:-0}" = "1" ]; then
    echo "Mengisi data dummy (db:seed)..."
    php artisan db:seed --force --class='Database\Seeders\DummyDeploySeeder' \
        || echo "db:seed gagal atau dilewati - situs tetap naik, isi ulang manual dengan perintah yang sama."
fi

# Set proper storage permissions. chown gagal bila container tidak berjalan sebagai
# root (mis. field "User" di Coolify diisi www-data); itu bukan kondisi fatal,
# pemilik folder sudah dibenahi saat build.
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null \
    || echo "chown storage dilewati (bukan root)"
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true

# Nilai default untuk program supervisor (scheduler & queue worker).
# Harus selalu terisi karena supervisord menolak %(ENV_...)s yang undefined.
: "${SCHEDULER_ENABLED:=true}"
: "${QUEUE_WORKER_ENABLED:=true}"
: "${QUEUE_WORKERS:=1}"

# Driver sync menjalankan job inline di request HTTP; daemon worker hanya
# membuang proses (dan crash-loop) bila tidak ada antrean yang bisa dibaca.
if [ "${QUEUE_CONNECTION:-database}" = "sync" ]; then
    QUEUE_WORKER_ENABLED=false
fi

# Tiga worker modul CMS (marketing dan bot WhatsApp) tidak dipakai alur kunjungan. Matikan
# dengan CMS_WORKERS_ENABLED=false di server bermemori kecil (mis. 512 MB di Panel PSE).
: "${CMS_WORKERS_ENABLED:=$QUEUE_WORKER_ENABLED}"
[ "$QUEUE_WORKER_ENABLED" = "false" ] && CMS_WORKERS_ENABLED=false

export SCHEDULER_ENABLED QUEUE_WORKER_ENABLED QUEUE_WORKERS CMS_WORKERS_ENABLED
echo "Scheduler: $SCHEDULER_ENABLED | Queue worker: $QUEUE_WORKER_ENABLED (procs: $QUEUE_WORKERS)"

# Execute supervisor to manage Nginx & PHP-FPM
exec "$@"
