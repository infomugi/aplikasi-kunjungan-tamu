#!/usr/bin/env bash
#
# Installer KORMI Starterkit Laravel (Composer + Node + migrasi + seeder + aset).
# Idempoten: aman dijalankan berulang. Tidak menimpa .env yang sudah ada.
#
# Usage: ./install.sh [opsi]
#   --db=sqlite|mysql|pgsql  Paksa driver database (default: ikuti .env, fallback sqlite)
#   --fresh                  Reset seluruh tabel (migrate:fresh) - konfirmasi dulu
#   --no-seed                Lewati seeder
#   --no-composer            Lewati composer install (vendor/ sudah diunggah manual)
#   --no-npm                 Lewati npm ci/install
#   --no-build               Lewati vite build
#   --no-dev                 composer install tanpa require-dev (hemat di hosting)
#   --prod                   Setelan produksi: APP_ENV=production, --no-dev, config/route/view cache
#   --serve                  Jalankan php artisan serve setelah instalasi selesai
#   --port=PORT              Port untuk --serve (default 8000)
#   -y, --yes                Non-interaktif, terima semua default
#   -h, --help               Bantuan
#
# Catatan hosting shared: vendor/, node_modules/, public/build dan .env tidak ikut
# git. Bila composer/npm tidak tersedia di server, build & install vendor lokal lalu
# unggah direktorinya, atau jalankan script ini dengan --no-composer --no-npm.
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT"

DB_DRIVER=""
TARGET="local"
RUN_SEED=1
RUN_BUILD=1
RUN_COMPOSER=1
RUN_NPM=1
FRESH=0
ASSUME_YES=0
START_SERVER=0
PORT=8000
STEP=0
TOTAL=9
NO_DEV=0

for arg in "$@"; do
  case "$arg" in
    --db=*) DB_DRIVER="${arg#*=}" ;;
    --fresh) FRESH=1 ;;
    --no-seed) RUN_SEED=0 ;;
    --no-build) RUN_BUILD=0 ;;
    --no-composer) RUN_COMPOSER=0 ;;
    --no-npm) RUN_NPM=0; RUN_BUILD=0 ;;
    --no-dev) NO_DEV=1 ;;
    --prod) TARGET="production"; NO_DEV=1 ;;
    --serve) START_SERVER=1 ;;
    --port=*) PORT="${arg#*=}" ;;
    -y|--yes) ASSUME_YES=1 ;;
    -h|--help) awk 'NR>1 { if (!/^#/) exit; sub(/^# ?/, ""); print }' "${BASH_SOURCE[0]}"; exit 0 ;;
    *) echo "Opsi tidak dikenal: $arg (pakai --help)"; exit 1 ;;
  esac
done

C_OK=$'\033[32m'; C_WARN=$'\033[33m'; C_ERR=$'\033[31m'; C_DIM=$'\033[2m'; C_END=$'\033[0m'
[ -t 1 ] || { C_OK=""; C_WARN=""; C_ERR=""; C_DIM=""; C_END=""; }

step() { STEP=$((STEP + 1)); printf '\n%s[%d/%d] %s%s\n' "$C_OK" "$STEP" "$TOTAL" "$1" "$C_END"; }
info() { printf '      %s%s%s\n' "$C_DIM" "$1" "$C_END"; }
warn() { printf '      %sew.%s %s\n' "$C_WARN" "$C_END" "$1"; }
die() { printf '\n%s%s%s\n' "$C_ERR" "$1" "$C_END" >&2; exit 1; }
have() { command -v "$1" >/dev/null 2>&1; }

confirm() {
  [ "$ASSUME_YES" = 1 ] && return 0
  [ -t 0 ] || return 0
  read -r -p "      $1 [y/N] " ans
  case "$ans" in [yY]*) return 0 ;; *) return 1 ;; esac
}

# Baca nilai kunci dari file .env, lepas tanda kutip pembungkus.
env_get() {
  [ -f .env ] || return 0
  local raw
  raw="$(awk -F= -v k="$1" 'index($0, k "=") == 1 { sub(/^[^=]*=/, ""); sub(/\r$/, ""); print; exit }' .env)"
  case "$raw" in
    '"'*'"') raw="${raw#\"}"; raw="${raw%\"}" ;;
    "'"*"'") raw="${raw#\'}"; raw="${raw%\'}" ;;
  esac
  printf '%s' "$raw"
}

# Tulis/perbarui kunci di .env tanpa mengubah baris lain. Nilai berspasi, berkuran,
# atau ber-# otomatis dikutip: Dotenv v5 menolaknya apa adanya.
env_set() {
  local k="$1" v="$2" tmp
  case "$v" in
    '"'* | "'"*) : ;;
    *" "* | *"("* | *")"* | *'#'*)
      case "$v" in
        *"'"*) v="\"$v\"" ;;
        *) v="'$v'" ;;
      esac
      ;;
  esac
  tmp="$(mktemp)"
  awk -v k="$k" -v v="$v" '
    !done && index($0, k "=") == 1 { print k "=" v; done = 1; next }
    { print }
    END { if (!done) print k "=" v }
  ' .env > "$tmp"
  mv "$tmp" .env
}

printf '%sKORMI Starterkit - instalasi%s\n%s%s%s\n' "$C_OK" "$C_END" "$C_DIM" "$ROOT" "$C_END"

# ---------------------------------------------------------------- 1. Prasyarat
step "Memeriksa prasyarat"
have php || die "php tidak ditemukan. Pasang PHP >= 8.4 lebih dulu."
PHP_OK="$(php -r 'echo PHP_VERSION_ID >= 80401 ? 1 : 0;')"
[ "$PHP_OK" = 1 ] || die "PHP $(php -r 'echo PHP_VERSION;') terlalu lama, dibutuhkan >= 8.4.1 (Symfony 8)."
info "php $(php -r 'echo PHP_VERSION;')"

if [ "$RUN_COMPOSER" = 1 ]; then
  have composer || die "composer tidak ditemukan. Pasang Composer >= 2.7, atau unggah vendor/
      lalu jalankan ulang dengan --no-composer."
  info "composer $(composer --version 2>/dev/null | awk '{print $3}')"
else
  [ -f vendor/autoload.php ] || die "vendor/autoload.php tidak ada dan composer dilewati (--no-composer)."
  info "composer dilewati, vendor/ sudah ada"
fi

if [ "$RUN_BUILD" = 1 ] || [ "$RUN_NPM" = 1 ]; then
  have npm || die "npm tidak ditemukan. Pasang Node.js >= 20 (bundling aset Vite)."
  NODE_MAJOR="$(node -v | sed 's/^v//' | cut -d. -f1)"
  [ "$NODE_MAJOR" -ge 20 ] || warn "Node.js v$NODE_MAJOR < 20, Vite 6 bisa gagal."
  info "node v$(node -v | sed 's/^v//'), npm $(npm -v)"
fi

REQUIRED_EXT=(pdo mbstring exif gd fileinfo bcmath curl openssl tokenizer dom)
OPTIONAL_EXT=(intl zip opcache)
[ "$TARGET" = "production" ] && OPTIONAL_EXT+=(pcntl)
# Di bawah pipefail, 'php -m | grep -q' selalu gagal karena grep keluar lebih dulu
# (SIGPIPE), jadi daftar modul diambil sekali lalu dicocokkan tanpa pipeline.
EXT_LIST=" $(php -m | tr '[:upper:]' '[:lower:]' | tr '\n' ' ') "
has_ext() { case "$EXT_LIST" in *" $1 "*) return 0 ;; *) return 1 ;; esac; }
MISSING=""
for ext in "${REQUIRED_EXT[@]}"; do
  has_ext "$ext" || MISSING="$MISSING $ext"
done
[ -z "$MISSING" ] || die "Ekstensi PHP belum aktif:$MISSING"
for ext in "${OPTIONAL_EXT[@]}"; do
  has_ext "$ext" || warn "ekstensi '$ext' nonaktif (umum di shared hosting, tidak fatal)"
done
# Driver PDO diverifikasi setelah .env terbaca (lihat langkah 2).
info "ekstensi php OK"

# ------------------------------------------------------------------- 2. .env
step "Menyiapkan .env"
CREATED_ENV=0
if [ ! -f .env ]; then
  [ -f .env.example ] || die ".env.example tidak ditemukan."
  cp .env.example .env
  CREATED_ENV=1
  info ".env dibuat dari .env.example"
else
  info ".env sudah ada, dipertahankan"
fi

if [ -z "$DB_DRIVER" ]; then
  DB_DRIVER="$(env_get DB_CONNECTION)"
  [ -z "$DB_DRIVER" ] && DB_DRIVER="sqlite"
fi
case "$DB_DRIVER" in sqlite|mysql|pgsql|mariadb) ;; *) die "Driver --db tidak dikenal: $DB_DRIVER" ;; esac
[ "$DB_DRIVER" = "mariadb" ] && DB_DRIVER="mysql"
env_set DB_CONNECTION "$DB_DRIVER"
info "driver database: $DB_DRIVER"

if [ "$DB_DRIVER" = "sqlite" ]; then
  SQLITE_PATH="$ROOT/database/database.sqlite"
  mkdir -p "$ROOT/database"
  [ -f "$SQLITE_PATH" ] || touch "$SQLITE_PATH"
  env_set DB_DATABASE "$SQLITE_PATH"
fi

# Ekstensi PDO driver harus ada, bukan hanya pdo.
case "$DB_DRIVER" in
  sqlite) PDO_EXT=pdo_sqlite ;;
  mysql) PDO_EXT=pdo_mysql ;;
  pgsql) PDO_EXT=pdo_pgsql ;;
esac
has_ext "$PDO_EXT" || die "Ekstensi PHP '$PDO_EXT' belum aktif (driver $DB_DRIVER)."
info "ekstensi driver db: $PDO_EXT"

# Validasi dotenv sebelum composer install: post-autoload-dump menjalankan
# `artisan package:discover`, dan Dotenv v5 menolak nilai berspasi/berkurung yang
# tidak diberi tanda kutip ("Failed to parse dotenv file / unexpected whitespace").
ENV_TOOL="${TMPDIR:-/tmp}/kormi-env-tool-$$.php"
trap 'rm -f "$ENV_TOOL"' EXIT
cat > "$ENV_TOOL" <<'PHPEOF'
<?php
// argv[1] = check (cetak kunci berisiko) atau fix (kutip nilainya di tempat).
$mode = $argv[1] ?? 'check';
$lines = file('.env') ?: [];
$bad = [];
foreach ($lines as $i => $line) {
    $nl = substr($line, -1) === "\n" ? "\n" : '';
    $raw = rtrim($line, "\r\n");
    if ($raw === '' || $raw[0] === '#') {
        continue;
    }
    $eq = strpos($raw, '=');
    $key = $eq === false ? '' : substr($raw, 0, $eq);
    $val = $eq === false ? '' : substr($raw, $eq + 1);
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) || $val === '') {
        continue;
    }
    if ($val[0] === '"' || $val[0] === "'" || !preg_match('/[ ()#]/', $val)) {
        continue;
    }
    $bad[] = $key;
    if ($mode === 'fix') {
        // Kutip satu: Dotenv tidak menginterpolasi isinya, nilai $ / backslash utuh.
        $q = strpos($val, "'") === false
            ? "'" . $val . "'"
            : '"' . addcslashes($val, '"$\\') . '"';
        $lines[$i] = $key . '=' . $q . $nl;
    }
}
if ($mode === 'fix') {
    file_put_contents('.env', implode('', $lines));
} else {
    echo implode(' ', $bad);
}
PHPEOF

ENV_BAD="$(php "$ENV_TOOL" check)"
if [ -n "$ENV_BAD" ]; then
  warn "nilai .env perlu tanda kutip: $ENV_BAD"
  if confirm "Kutip nilai-nilai itu di .env (cadangan dibuat)?"; then
    BK=".env.backup"
    [ -e "$BK" ] && BK=".env.backup.$(date +%s)"
    cp .env "$BK"
    php "$ENV_TOOL" fix
    [ -z "$(php "$ENV_TOOL" check)" ] || die "Masih ada nilai .env yang tidak bisa diparsed."
    info "dikutip, cadangan di $BK"
  else
    die "Beri tanda kutip pada: $ENV_BAD"
  fi
fi
rm -f "$ENV_TOOL"

# APP_KEY ditulis manual (base64 32 byte, sama seperti key:generate) supaya tidak
# perlu vendor/ yang belum terpasang pada langkah ini.
if [ -z "$(env_get APP_KEY)" ]; then
  env_set APP_KEY "base64:$(php -r 'echo base64_encode(random_bytes(32));')"
  info "APP_KEY digenerate"
else
  info "APP_KEY sudah ada"
fi

if [ -z "$(env_get CRON_SECRET)" ]; then
  env_set CRON_SECRET "$(php -r 'echo bin2hex(random_bytes(24));')"
  info "CRON_SECRET acak dibuat (dipakai header Authorization untuk /api/cron/*)"
fi

if [ "$TARGET" = "production" ]; then
  env_set APP_ENV production
  env_set APP_DEBUG false
fi

# ------------------------------------------------------- 3. Dependensi backend
step "Menginstall dependensi PHP"
if [ "$RUN_COMPOSER" = 1 ]; then
  export COMPOSER_ALLOW_SUPERUSER=1
  COMPOSER_FLAGS=(--no-interaction --prefer-dist --no-progress)
  if [ "$NO_DEV" = 1 ]; then
    # Composer >= 2.1 tidak lagi mengenal --remove-untracked(-dev-dependencies);
    # --no-dev sudah membuang paket require-dev saat install.
    COMPOSER_FLAGS+=(--no-dev --optimize-autoloader)
    info "mode produksi: paket require-dev dibuang"
  fi
  if [ -f composer.lock ]; then
    composer install "${COMPOSER_FLAGS[@]}" \
      || die "composer install gagal. Bila pesannya 'The environment file is invalid',
      sumbernya .env yang tidak bisa diparsed Dotenv (nilai berspasi wajib diberi kutip).
      Vendor sebagian sudah terpasang - perbaiki .env lalu jalankan ulang ./install.sh"
  else
    composer update "${COMPOSER_FLAGS[@]}"
  fi
  info "vendor/ siap"
else
  info "dilewati (--no-composer)"
fi

# ------------------------------------------- 4. Verifikasi bootstrap aplikasi
step "Memverifikasi bootstrap aplikasi"
[ -f vendor/autoload.php ] || die "vendor/autoload.php belum ada setelah composer install.
      Di shared hosting: jalankan via SSH 'composer install --no-dev --optimize-autoloader',
      atau unggah vendor/ hasil build lokal lalu ulangi dengan --no-composer."
ARTISAN_VER="$(php artisan --version 2>&1)" \
  || die "artisan gagal boot:
$ARTISAN_VER"
info "$ARTISAN_VER"

# ------------------------------------------------------- 5. Dependensi frontend
step "Menginstall dependensi Node"
if [ "$RUN_NPM" = 1 ]; then
  if [ -f package-lock.json ] && [ ! -d node_modules ]; then
    npm ci --no-audit --no-fund || npm install --no-audit --no-fund
  else
    npm install --no-audit --no-fund
  fi
  info "node_modules/ siap"
else
  info "dilewati (--no-npm)"
fi

# ---------------------------------------------------- 6. Database & migrasi
step "Menyiapkan database lalu menjalankan migrasi"
DB_NAME="$(env_get DB_DATABASE)"
DB_HOST="$(env_get DB_HOST)"; [ -z "$DB_HOST" ] && DB_HOST=127.0.0.1
DB_PORT="$(env_get DB_PORT)"
DB_USER="$(env_get DB_USERNAME)"
DB_PASS="$(env_get DB_PASSWORD)"
LOCAL_DB_HOST=0
case "$DB_HOST" in
  ""|127.0.0.1|localhost|::1|local.) LOCAL_DB_HOST=1 ;;
esac

# Tabel dibuat oleh `migrate` di bawah. Yang harus sudah ada hanya databasenya,
# jadi langkah ini cukup memastikan koneksi, dan membuat DB hanya bila host lokal.
probe_db() {
  DB_DRIVER="$1" DB_HOST="$2" DB_PORT="$3" DB_NAME="$4" DB_USER="$5" DB_PASS="$6" php <<'PHPEOF'
<?php
$driver = getenv('DB_DRIVER');
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = (int) getenv('DB_PORT') ?: ($driver === 'pgsql' ? 5432 : 3306);
$db = (string) getenv('DB_NAME');
try {
    $dsn = ($driver === 'pgsql' ? "pgsql:host=$host;port=$port" : "mysql:host=$host;port=$port");
    $pdo = new PDO($dsn, getenv('DB_USER'), getenv('DB_PASS'), [
        PDO::ATTR_TIMEOUT => 6,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    if ($db === '') {
        echo 'KONEKSI';
        exit;
    }
    $sql = $driver === 'pgsql'
        ? 'SELECT 1 FROM pg_database WHERE datname = ?'
        : 'SELECT 1 FROM information_schema.schemata WHERE schema_name = ?';
    $st = $pdo->prepare($sql);
    $st->execute([$db]);
    echo $st->fetchColumn() ? 'ADA' : 'BELUM_ADA';
} catch (Throwable $e) {
    echo 'GAGAL|', $e->getMessage();
}
PHPEOF
}

if [ "$DB_DRIVER" = "sqlite" ]; then
  info "sqlite: $DB_NAME (tabel dibuat migrate di langkah ini)"
else
  PROBE="$(probe_db "$DB_DRIVER" "$DB_HOST" "$DB_PORT" "$DB_NAME" "$DB_USER" "$DB_PASS")"
  case "$PROBE" in
    ADA)
      info "database '$DB_NAME' ada di $DB_HOST - lanjut ke migrasi"
      ;;
    KONEKSI)
      warn "DB_DATABASE kosong: server '$DB_HOST' terjangkau, nama database tidak diisi."
      ;;
    BELUM_ADA)
      CLIENT=mysql
      CREATE_CMD="mysql -h $DB_HOST -P ${DB_PORT:-3306} -u $DB_USER -p -e \"CREATE DATABASE \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\""
      if [ "$DB_DRIVER" = pgsql ]; then
        CLIENT=createdb
        CREATE_CMD="createdb -h $DB_HOST -p ${DB_PORT:-5432} -U $DB_USER $DB_NAME"
      fi
      if [ "$LOCAL_DB_HOST" = 1 ] && have "$CLIENT"; then
        if [ "$DB_DRIVER" = mysql ]; then
          MYSQL_ARGS=(-h "$DB_HOST" -u "$DB_USER")
          [ -n "$DB_PASS" ] && MYSQL_ARGS+=("-p$DB_PASS")
          [ -n "$DB_PORT" ] && MYSQL_ARGS+=(-P "$DB_PORT")
          mysql "${MYSQL_ARGS[@]}" \
            -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" \
            && info "database mysql '$DB_NAME' dibuat" \
            || die "Gagal membuat '$DB_NAME' dengan user '$DB_USER'. Coba manual:
      $CREATE_CMD"
        else
          PGPASSWORD="$DB_PASS" createdb -h "$DB_HOST" -p "${DB_PORT:-5432}" -U "$DB_USER" "$DB_NAME" \
            && info "database postgres '$DB_NAME' dibuat" \
            || die "Gagal membuat '$DB_NAME'. Coba manual:
      $CREATE_CMD"
        fi
      else
        die "Database '$DB_NAME' belum ada di $DB_HOST.
      Shared hosting: buat dari panel (Hostinger cPanel > MySQL Databases), atau:
      $CREATE_CMD
      Lalu ulangi: ./install.sh --db=$DB_DRIVER --no-composer --no-npm --no-build"
      fi
      ;;
    GAGAL*)
      die "Koneksi $DB_DRIVER ke $DB_HOST:${DB_PORT:-3306} gagal: ${PROBE#GAGAL|}
      Periksa DB_HOST/DB_USERNAME/DB_PASSWORD di .env (khusus hosting, host biasanya
      localhost dan database dibuat dari panel), lalu ulangi."
      ;;
    *)
      die "Pemeriksaan database menghasilkan status tak terduga: $PROBE"
      ;;
  esac
fi

if [ "$FRESH" = 1 ]; then
  confirm "migrate:fresh menghapus SEMUA data di '$DB_NAME'. Lanjut?" \
    || die "Dibatalkan. Jalankan ulang tanpa --fresh untuk install inkremental."
  php artisan migrate:fresh --force --ansi
else
  php artisan migrate --force --ansi
fi

if [ "$RUN_SEED" = 1 ]; then
  php artisan db:seed --force --ansi
else
  info "seeder dilewati (--no-seed)"
fi

# -------------------------------------------------- 7. Link & permission
step "Menyiapkan storage dan permission"
if [ ! -e public/storage ]; then
  php artisan storage:link --ansi >/dev/null && info "public/storage ditautkan"
else
  info "public/storage sudah ada"
fi
mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
chmod -R u+rwX,go+rX storage bootstrap/cache 2>/dev/null || true

# -------------------------------------------------------- 8. Build aset
step "Membangun aset frontend"
if [ "$RUN_BUILD" = 1 ]; then
  npm run build
  info "public/build siap"
else
  info "build dilewati -- jalankan 'npm run dev' untuk hot reload"
fi

# ---------------------------------------------------- 9. Cache & cek
step "Membersihkan cache dan memverifikasi"
php artisan optimize:clear --ansi >/dev/null
if [ "$TARGET" = "production" ]; then
  php artisan config:cache --ansi >/dev/null
  php artisan route:cache --ansi >/dev/null
  php artisan view:cache --ansi >/dev/null
  info "cache produksi dibuat"
fi
php artisan about --only=environment >/dev/null
info "aplikasi boot normal"

printf '\n%sInstalasi selesai.%s\n' "$C_OK" "$C_END"
printf '  login admin   : /admin/masuk  (admin@starterkit.test / password)\n'
printf '  env           : %s  (DB: %s%s)\n' ".env  APP_ENV=$(env_get APP_ENV)" "$DB_DRIVER" "${DB_NAME:+ -> $DB_NAME}"
printf '  cron token    : CRON_SECRET di .env\n'
if [ "$TARGET" = "production" ]; then
  printf '  setelah ubah .env: php artisan optimize:clear\n'
else
  printf '  jalan lokal   : php artisan serve  ||  composer dev (serve+queue+log+vite)\n'
fi
printf '  cron/queue    : php artisan schedule:work  +  php artisan queue:work --tries=1\n'

if [ "$START_SERVER" = 1 ]; then
  printf '\n%sMenjalankan server di http://127.0.0.1:%s (Ctrl+C untuk berhenti)%s\n' "$C_DIM" "$PORT" "$C_END"
  exec php artisan serve --host=127.0.0.1 --port="$PORT"
fi
