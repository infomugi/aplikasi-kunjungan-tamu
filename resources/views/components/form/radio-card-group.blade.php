@props([
    'label' => 'Plan type',
    'compareUrl' => null,
    'name' => 'plan',
    'items' => [],
    'selected' => null,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div 
    x-data="{ 
        selected: @entangle($attributes->wire('model')).live ? @entangle($attributes->wire('model')) : '{{ $selected ?? ($items[0]['id'] ?? '') }}' 
    }" 
    class="w-full pt-1 space-y-3"
>
    @if($label || $compareUrl)
        <div class="flex items-center justify-between mb-1">
            <label class="block text-[13.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-gray-800 dark:text-gray-200' }}">{{ $label }}</label>
            @if($compareUrl)
                <a href="{{ $compareUrl }}" class="text-[11.5px] {{ $hp ? 'text-hpanel-purple' : 'text-brand-500' }} font-medium hover:underline">Compare plans</a>
            @endif
        </div>
    @endif

    <div class="space-y-3">
        @foreach($items as $item)
            @php
                $itemId = $item['id'] ?? $item['value'];
            @endphp
            <div 
                @click="selected = '{{ $itemId }}'"
                :class="selected === '{{ $itemId }}'
                    ? '{{ $hp ? 'border-hpanel-purple shadow-[0_0_0_3px_rgba(103,61,230,0.10)] bg-white' : 'border-brand-500 shadow-focus-coral bg-white dark:bg-gray-800/90' }}'
                    : '{{ $hp ? 'border-gray-200/90 bg-white hover:border-gray-300' : 'border-gray-200 dark:border-gray-700/80 bg-white dark:bg-gray-800/40 hover:border-gray-300 dark:hover:border-gray-600' }}'"
                class="plan-card cursor-pointer rounded-2xl p-4 border transition select-none"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div 
                            :class="selected === '{{ $itemId }}' ? '{{ $hp ? 'border-hpanel-purple bg-hpanel-purple' : 'border-brand-500 bg-brand-500' }}' : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800'"
                            class="radio-indicator mt-0.5 w-[18px] h-[18px] rounded-full border flex items-center justify-center transition-colors shrink-0"
                        >
                            <div 
                                :class="selected === '{{ $itemId }}' ? 'opacity-100' : 'opacity-0'"
                                class="radio-dot w-2 h-2 rounded-full bg-white transition-opacity"
                            ></div>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[14px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-gray-900 dark:text-white' }}">{{ $item['name'] }}</span>
                                @if(!empty($item['badge']))
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
                                        @if(!empty($item['badgeIcon']))
                                            <i data-lucide="{{ $item['badgeIcon'] }}" class="w-3 h-3 text-gray-500 dark:text-gray-400"></i>
                                        @endif
                                        <span>{{ $item['badge'] }}</span>
                                    </span>
                                @endif
                            </div>

                            @if(!empty($item['description']))
                                <p class="text-[12.5px] {{ $hp ? 'text-hpanel-muted' : 'text-gray-600 dark:text-gray-400' }} mt-1">
                                    {{ $item['description'] }}
                                </p>
                            @endif

                            @if(!empty($item['feature']))
                                <div class="flex items-center gap-1.5 text-[12px] text-gray-500 dark:text-gray-400 mt-2.5">
                                    {!! $item['feature'] !!}
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="text-right shrink-0">
                        <div class="text-[13px] font-semibold {{ $item['price'] === 'Free' ? ($hp ? 'text-hpanel-text' : 'text-gray-900 dark:text-white') : ($hp ? 'text-hpanel-purple' : 'text-brand-500') }}">
                            {{ $item['price'] }}
                        </div>
                        @if(!empty($item['period']))
                            <div class="text-[11px] text-gray-400">{{ $item['period'] }}</div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if($name)
        <input type="hidden" name="{{ $name }}" :value="selected">
    @endif
</div>
