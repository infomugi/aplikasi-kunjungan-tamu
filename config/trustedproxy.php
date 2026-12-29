<?php

/*
 * Proxy yang boleh menentukan IP pengunjung lewat X-Forwarded-For.
 * Bawaan: hanya jaringan privat (Traefik/Coolify/Docker). Isi TRUSTED_PROXIES
 * dengan IP/CIDR dipisah koma bila proxy berada di alamat publik. Nilai "*"
 * membuat IP pengunjung dapat dipalsukan, jadi hindari di server.
 */
return [
    'proxies' => env('TRUSTED_PROXIES', 'private_ranges'),
];
