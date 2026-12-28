#!/bin/sh
# Health check container. Dipakai dua jalur:
#   - HEALTHCHECK di Dockerfile (Docker menandai container healthy/unhealthy)
#   - field "Command" pada Healthcheck CMD di dashboard Coolify. UI Coolify
#     menolak operator shell (;, |, &, $(), >, <), jadi logikanya hidup di berkas
#     ini dan perintahnya cukup satu kata: /usr/local/bin/healthcheck.sh
#
# Exit 0 = nginx + PHP-FPM menjawab. Tidak menyentuh database: kalau DB sempat
# jatuh, Traefik tidak boleh melepas container dan membalas "No available server"
# di tempat halaman error Laravel.
set -u

port="${PORT:-80}"
case "$port" in
    '' | *[!0-9]*) port=80 ;;
esac

for path in /up /; do
    if curl --fail --silent --show-error --max-time 3 "http://127.0.0.1:${port}${path}" >/dev/null 2>&1; then
        exit 0
    fi
done

echo "healthcheck gagal pada http://127.0.0.1:${port}/up"
exit 1
