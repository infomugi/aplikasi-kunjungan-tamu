@props([
    'name' => null,
    'enableTime' => true,
    'dateFormat' => 'Y-m-d H:i',
    'altFormat' => 'j F Y, H:i',
    'placeholder' => 'Pilih tanggal & waktu...',
    'minDate' => null,
    'size' => 'default', // 'sm', 'default', 'lg'
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    $sizeClasses = [
        'sm' => 'h-8 text-[12px] rounded-lg !pl-8 !pr-8',
        'default' => 'h-10 text-[13.5px] rounded-xl !pl-9.5 !pr-9',
        'lg' => 'h-12 text-[15px] font-medium rounded-2xl !pl-11 !pr-10',
    ][$size] ?? 'h-10 text-[13.5px] rounded-xl !pl-9.5 !pr-9';

    $fieldClass = $hp
        ? "w-full bg-white hover:border-gray-300 focus:bg-white border border-gray-200/90 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none text-hpanel-text transition-all duration-150 cursor-pointer shadow-[0_1px_2px_rgba(0,0,0,0.03)] {$sizeClasses}"
        : "w-full bg-white hover:border-gray-300 focus:bg-white border border-gray-200 focus:border-brand-500 focus:shadow-focus-coral focus:outline-none text-gray-900 font-medium transition-all duration-150 cursor-pointer shadow-btn-light {$sizeClasses}";
@endphp

<div 
    wire:ignore
    x-data="{
        picker: null,
        value: @entangle($attributes->wire('model')),
        init() {
            const initFlatpickr = () => {
                if (!window.flatpickr) return;
                
                if (this.picker) {
                    try { this.picker.destroy(); } catch (e) {}
                }

                this.picker = window.flatpickr(this.$refs.dateInput, {
                    enableTime: {{ $enableTime ? 'true' : 'false' }},
                    dateFormat: '{{ $enableTime ? 'Y-m-d\\TH:i' : 'Y-m-d' }}',
                    altInput: true,
                    altFormat: '{{ $altFormat }}',
                    altInputClass: '{{ $fieldClass }}',
                    time_24hr: true,
                    defaultDate: this.value || null,
                    @if($minDate) minDate: '{{ $minDate }}', @endif
                    disableMobile: 'true',
                    onChange: (selectedDates, dateStr) => {
                        this.value = dateStr;
                    }
                });
            };

            this.$nextTick(() => {
                initFlatpickr();
            });

            this.$watch('value', (newVal) => {
                if (this.picker && newVal !== this.picker.input.value) {
                    this.picker.setDate(newVal || '', false);
                }
            });
        },
        openPicker() {
            if (this.picker) {
                this.picker.open();
            }
        },
        clearDate() {
            this.value = null;
            if (this.picker) this.picker.clear();
        }
    }" 
    @click="openPicker()"
    class="relative w-full group select-none cursor-pointer"
>
    <!-- Calendar Icon Indicator -->
    <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 {{ $hp ? 'group-hover:text-hpanel-purple' : 'group-hover:text-brand-500' }} pointer-events-none z-10 flex items-center justify-center transition-colors">
        <i data-lucide="calendar" class="w-4 h-4"></i>
    </div>

    <!-- Hidden native flatpickr target -->
    <input 
        x-ref="dateInput"
        type="text"
        @if($name) name="{{ $name }}" id="{{ $name }}" @endif
        placeholder="{{ $placeholder }}"
        class="{{ $fieldClass }}"
    >

    <!-- Clear / Reset Date Button -->
    <div 
        x-show="value" 
        x-transition.opacity 
        class="absolute right-3 top-1/2 -translate-y-1/2 z-10 flex items-center"
    >
        <button 
            type="button" 
            @click.stop="clearDate()"
            class="p-1 rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-50 transition-colors cursor-pointer"
            title="Hapus Tanggal"
        >
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
        </button>
    </div>
</div>
