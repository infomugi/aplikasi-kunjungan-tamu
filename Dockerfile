# ==============================================================================
# Multi-stage Dockerfile untuk Laravel 13 + Livewire 4 + Vite (produksi)
# Dioptimalkan untuk Coolify (build pack "Dockerfile") & Docker standalone/compose.
#
# Kontrak Coolify yang dipenuhi image ini (docs: applications/builds/dockerfile,
# applications/configuration/health-checks):
#   1. Proses listen pada 0.0.0.0 (bukan 127.0.0.1) supaya Traefik proxy Coolify
#      bisa menghubungi container, di port = nilai "Ports Exposes" pertama.
#   2. EXPOSE pertama = 80 → dipakai Coolify sebagai nilai awal "Ports Exposes".
#      ENV PORT sengaja TIDAK diset di image: Coolify mengisi PORT dari Ports
#      Exposes hanya bila PORT belum ada. docker/entrypoint.sh yang merender
#      nginx dari ${PORT:-80}, jadi mengubah port cukup dari UI.
#   3. curl ada di stage final: dibutuhkan Dockerfile HEALTHCHECK maupun health
#      check HTTP yang dikonfigurasi dari dashboard Coolify.
#   4. Tidak ada .env di image (lihat .dockerignore): semua konfigurasi masuk
#      lewat Variables Coolify, dibaca docker/entrypoint.sh sebelum config:cache.
#
# Build args (Coolify: Advanced > Build > Build arguments = "Managed manually in
# Dockerfile"):
#   KORMI_PHP_IMAGE=php:8.4-fpm-alpine  (floor 8.4.1, lihat guard stage 3)
#   KORMI_NODE_IMAGE=node:22-alpine     (Node 20 EOL sejak 2026-04)
#   KORMI_COMPOSER_IMAGE=composer:2
#   INSTALL_REDIS=false                 (hanya dipakai RUN, deklarasinya in-stage)
#
# DUA JEBAKAN YANG MENAHAN ARG BASE IMAGE DI SINI:
#   1. ARG yang ditulis setelah sebuah FROM menjadi milik stage itu, BUKAN global,
#      sehingga tidak terlihat oleh FROM berikutnya. BuildKit menggantinya dengan
#      string kosong dan build mati dengan "failed to parse stage name". Satu-satunya
#      tempat sah untuk ARG yang dipakai di baris FROM adalah di atas FROM pertama.
#   2. Nama PHP_VERSION / NODE_VERSION sudah dipakai Coolify sebagai magic variable
#      (dikirim sebagai build arg, bisa bernilai kosong untuk aplikasi non-PHP), jadi
#      prefiks KORMI_ dipakai agar tidak bisa ditimpa nilai kosong dari UI.
# ==============================================================================

# --- build args global: WAJIB di atas FROM pertama ----------------------------
ARG KORMI_PHP_IMAGE=php:8.4-fpm-alpine
ARG KORMI_NODE_IMAGE=node:22-alpine
ARG KORMI_COMPOSER_IMAGE=composer:2

# ------------------------------------------------------------------------------
# Stage 1: Build frontend assets (Node.js + Vite)
# ------------------------------------------------------------------------------
FROM ${KORMI_NODE_IMAGE} AS frontend-builder
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

# Source penuh dibutuhkan Vite untuk scanning Tailwind (tailwind.config.js + blade)
COPY . .
RUN npm run build

# ------------------------------------------------------------------------------
# Stage 2: Install dependency PHP (Composer)
# ------------------------------------------------------------------------------
FROM ${KORMI_COMPOSER_IMAGE} AS composer-builder
WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1

COPY composer.json composer.lock ./
# --ignore-platform-reqs: image composer memakai PHP yang bisa di bawah floor
# proyek ini, jadi platform check-nya dilewati. Guard PHP di stage final tetap
# memastikan runtime-nya benar-benar >= 8.4.1.
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts \
    --ignore-platform-reqs

# ------------------------------------------------------------------------------
# Stage 3: Runtime (PHP-FPM + Nginx + Supervisor dalam satu container)
# ------------------------------------------------------------------------------
FROM ${KORMI_PHP_IMAGE}

# Set working directory
WORKDIR /var/www/html

# Symfony 8 (terkunci di composer.lock) memakai property hooks PHP 8.4. Di bawah
# 8.4.1 vendor-nya gagal diparse ("unexpected token \"{\"" saat runtime). Guard ini
# juga menangkap KORMI_PHP_IMAGE yang diganti ke versi terlalu lama.
RUN php -r 'if (PHP_VERSION_ID < 80401) { fwrite(STDERR, sprintf("PHP %s terlalu lama, dibutuhkan >= 8.4.1.\n", PHP_VERSION)); exit(1); }'

# Install system dependencies & libraries
# nginx/supervisor/curl dipakai runtime container + health check Coolify;
# bash dipakai supervisord/scripts bawaan image.
RUN apk add --no-cache \
    nginx \
    supervisor \
    curl \
    bash \
    tzdata \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libwebp-dev \
    libzip-dev \
    zip \
    unzip \
    icu-dev \
    oniguruma-dev \
    libxml2-dev \
    postgresql-dev

# Configure and install PHP extensions
# pdo_mysql = driver bawaan container (service MySQL Coolify / docker-compose),
# pdo_pgsql untuk service PostgreSQL/Supabase (DB_CONNECTION=pgsql), pdo_sqlite
# tetap ada karena sudah built-in di base image untuk deployment yang mengisinya
# secara eksplisit.
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        pdo_pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache

# Driver dan ekstensi yang dipakai deployment diverifikasi di sini, bukan saat
# runtime: kegagalan harus membatalkan build, bukan membuat container 500 setelah
# deploy. mysql adalah default container, pdo_pgsql untuk service PostgreSQL,
# pdo_sqlite dipakai deployment yang menyetel DB_CONNECTION=sqlite.
# NAMA YANG DIPERIKSA = nama registrasi PHP, bukan nama paket/flag install. OPcache
# adalah Zend extension, jadi ia terdaftar sebagai "Zend OPcache": guard yang menulis
# "opcache" selalu gagal (extension_loaded("opcache") === false) walaupun opcache.so
# sudah dipasang langkah sebelumnya. Cek nama memakai `php -m`.
RUN php -r '$c = ["pdo_sqlite", "pdo_mysql", "pdo_pgsql", "mbstring", "exif", "pcntl", "bcmath", "gd", "zip", "intl", "Zend OPcache"]; foreach ($c as $e) { if (!extension_loaded($e)) { fwrite(STDERR, "Ekstensi PHP $e tidak ada di image ini.\n"); exit(1); } } echo "Ekstensi PHP siap: ", implode(" ", $c), "\n";'

# Opsional: ekstensi redis untuk SESSION_DRIVER/CACHE_STORE/QUEUE_CONNECTION=redis
# (service Redis bawaan Coolify). Nonaktif secara default supaya build standar tidak
# bertambah lama. Image php:*-fpm-alpine membawa `pecl` (dibangun --with-pear) tetapi
# toolchain compile-nya sudah dihapus di akhir build base image, jadi $PHPIZE_DEPS
# dipasang sebentar lalu dibuang lagi. Aktifkan lewat build arg INSTALL_REDIS=true.
ARG INSTALL_REDIS=false
RUN if [ "$INSTALL_REDIS" = "true" ]; then \
        apk add --no-cache --virtual .redis-build-deps $PHPIZE_DEPS \
        && pecl install redis \
        && docker-php-ext-enable redis \
        && apk del .redis-build-deps; \
    else \
        echo "redis dilewati (INSTALL_REDIS!=true)"; \
    fi

# OPcache for production performance
RUN { \
        echo 'opcache.memory_consumption=128'; \
        echo 'opcache.interned_strings_buffer=8'; \
        echo 'opcache.max_accelerated_files=10000'; \
        echo 'opcache.revalidate_freq=2'; \
        echo 'opcache.fast_shutdown=1'; \
        echo 'opcache.enable=1'; \
        echo 'opcache.enable_cli=1'; \
    } > /usr/local/etc/php/conf.d/opcache-recommended.ini

# PHP upload limits & memory. upload_max_filesize harus >= client_max_body_size
# di docker/nginx.conf supaya upload media tidak dipotong PHP lebih dulu.
# date.timezone sengaja tidak diset: config/app.php:81 memilikinya lewat
# APP_TIMEZONE, nilai php.ini hanya akan membekukan zona waktu saat build.
RUN { \
        echo 'upload_max_filesize = 100M'; \
        echo 'post_max_size = 100M'; \
        echo 'memory_limit = 256M'; \
        echo 'max_execution_time = 300'; \
    } > /usr/local/etc/php/conf.d/custom.ini

# Copy application source code
COPY . /var/www/html

# Vendor & hasil build Vite diambil dari stage builder (di-override, bukan dilapis)
COPY --from=composer-builder /app/vendor /var/www/html/vendor
COPY --from=frontend-builder /app/public/build /var/www/html/public/build

# Manifest service provider dibuat saat build: `composer install --no-scripts`
# melewatkan post-autoload-dump, tanpa ini setiap request discover provider.
# Kegagalannya cuma memperlambat boot, jadi tidak boleh membatalkan build.
RUN php artisan package:discover --ansi || echo "package:discover dilewati"

# Nginx, Supervisor, entrypoint, health check
# nginx dirender dari template: placeholder __KORMI_PORT__ diganti nilai PORT
# (inject Coolify) atau 80. Versi hasil render 80 ikut dibake supaya container
# yang berjalan non-root (field "User" Coolify) tetap punya konfigurasi valid.
COPY docker/nginx.conf /etc/nginx/http.d/default.conf.template
RUN sed 's/__KORMI_PORT__/80/g' /etc/nginx/http.d/default.conf.template > /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
COPY docker/healthcheck.sh /usr/local/bin/healthcheck.sh
RUN chmod +x /usr/local/bin/entrypoint.sh /usr/local/bin/healthcheck.sh

# Direktori runtime dibuat eksplisit di image: sebagian isinya dikecualikan
# .dockerignore, dan Coolify menyalin ownership folder image ini ke volume
# pertamanya (Persistent Storage untuk storage/ & bootstrap/cache).
# ash/BusyBox tidak mendukung brace expansion, jadi jalurnya ditulis penuh.
RUN mkdir -p \
        /var/www/html/storage/framework/cache/data \
        /var/www/html/storage/framework/sessions \
        /var/www/html/storage/framework/views \
        /var/www/html/storage/framework/testing/disks \
        /var/www/html/storage/app/public \
        /var/www/html/storage/app/private \
        /var/www/html/storage/logs \
        /var/www/html/bootstrap/cache \
        /var/log/supervisor \
        /var/run/nginx \
        /run/nginx \
        /var/lib/nginx/tmp \
        /var/log/nginx \
    && chown -R www-data:www-data \
        /var/www/html/storage \
        /var/www/html/bootstrap/cache \
        /var/lib/nginx \
        /var/log/nginx \
        /run/nginx \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Konfigurasi nginx diuji di sini, bukan saat container pertama naik: paket nginx
# Alpine memuat /etc/nginx/http.d/*.conf dari blok http dan menulis log ke
# /var/log/nginx, jadi template yang rusak (placeholder __KORMI_PORT__ belum
# terganti, include tidak ditemukan, direktif tidak valid di konteksnya) akan
# membuat nginx mati dan supervisord crash-loop setelah deploy.
RUN nginx -t

# Coolify memakai EXPOSE pertama sebagai nilai awal "Ports Exposes" (80).
EXPOSE 80

# start-period harus lebih panjang daripada boot entrypoint (probe DB maks.
# ±60 dtk + migrate + config/route/view cache). Di bawah Coolify, container yang
# sehat terlambat ditandai tidak sehat membuat Traefik melepasnya (404 / "No
# available server") dan deployment dianggap gagal.
HEALTHCHECK --interval=30s --timeout=5s --start-period=180s --retries=3 \
    CMD ["/usr/local/bin/healthcheck.sh"]

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
