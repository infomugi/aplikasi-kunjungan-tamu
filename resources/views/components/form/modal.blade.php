@props([
    'show' => false,
    'title' => 'Modal Dialog',
    'subtitle' => null,
    'onClose' => 'tutupModal',
    'maxWidth' => 'max-w-[520px]',
])

@if($show)
    <x-ui.dialog :title="$title" :subtitle="$subtitle" :max-width="$maxWidth" :on-close="$onClose">
        {{ $slot }}
    </x-ui.dialog>
@endif
