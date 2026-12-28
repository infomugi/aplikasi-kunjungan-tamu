@props([
    'title' => null,
    'description' => null,
    'stepBadge' => null,
    'stepIcon' => null,
    'headerAction' => null,
    'footer' => null,
])

<section {{ $attributes->merge(['class' => 'ui-card bg-white rounded-[22px] shadow-card p-6 sm:p-7 border border-gray-100 transition-all']) }}>
    @if($title || $stepBadge || $headerAction || $description)
        <div class="flex items-start justify-between gap-4 mb-6">
            <div class="space-y-1">
                @if($title)
                    <h2 class="text-[18px] sm:text-[19px] font-semibold tracking-tight text-gray-900 flex items-center gap-2">
                        {{ $title }}
                    </h2>
                @endif
                @if($description)
                    <p class="text-[12.5px] text-gray-500 leading-relaxed">{{ $description }}</p>
                @endif
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @if($stepBadge)
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium px-2.5 py-1 rounded-full bg-gray-50 text-gray-600 border border-gray-200/60">
                        @if($stepIcon)
                            <i data-lucide="{{ $stepIcon }}" class="w-3 h-3 text-brand-500"></i>
                        @endif
                        <span>{{ $stepBadge }}</span>
                    </span>
                @endif

                @if($headerAction)
                    {{ $headerAction }}
                @endif
            </div>
        </div>
    @endif

    <!-- Content Slot -->
    <div>
        {{ $slot }}
    </div>

    @if($footer)
        <div class="pt-5 mt-5 border-t border-gray-100 flex items-center justify-between">
            {{ $footer }}
        </div>
    @endif
</section>
