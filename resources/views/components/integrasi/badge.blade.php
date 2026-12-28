@props([
    'variant' => 'neutral',
    'size' => 'default',
    'icon' => null,
    'dot' => false,
    'title' => null,
])

@php
    // Komponen badge khusus halaman Integrasi Berita (§26.1b). Isinya hanya
    // pembungkus x-ui.badge shared — tidak mengubah komponen shared — dengan
    // nowrap + shrink-0 supaya label tidak melipat/terpotong di tabel sempit,
    // serta title berisi teks penuh bila tetap terpotong.
    $teks = trim(preg_replace('~\s+~u', ' ', strip_tags((string) $slot)));
@endphp

<x-ui.badge
    :variant="$variant"
    :size="$size"
    :icon="$icon"
    :dot="$dot"
    :title="$title !== null && $title !== '' ? $title : ($teks !== '' ? $teks : null)"
    {{ $attributes->merge(['class' => 'whitespace-nowrap shrink-0 max-w-full']) }}
>{{ $slot }}</x-ui.badge>
