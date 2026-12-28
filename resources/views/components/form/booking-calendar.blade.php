@props([
    'name' => 'booking',
    'slots' => ['09:00 AM', '10:30 AM', '01:00 PM', '02:30 PM', '04:00 PM'],
    'selectedSlot' => '10:30 AM',
])

<div 
    x-data="{
        selectedDate: 10,
        selectedTime: '{{ $selectedSlot }}'
    }" 
    class="w-full space-y-5"
>
    <!-- Mini Calendar Header & Grid -->
    <div class="p-4 rounded-2xl bg-gray-50/70 dark:bg-gray-800/40 border border-gray-200/70 dark:border-gray-700/60">
        <div class="flex items-center justify-between mb-3">
            <button type="button" class="p-1 text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 transition">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </button>
            <span class="text-[13px] font-semibold text-gray-800 dark:text-gray-200">October 2026</span>
            <button type="button" class="p-1 text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 transition">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </button>
        </div>
        
        <div class="grid grid-cols-7 gap-1 text-center mb-2">
            <span class="text-[10px] font-semibold text-gray-400 uppercase">Su</span>
            <span class="text-[10px] font-semibold text-gray-400 uppercase">Mo</span>
            <span class="text-[10px] font-semibold text-gray-400 uppercase">Tu</span>
            <span class="text-[10px] font-semibold text-gray-400 uppercase">We</span>
            <span class="text-[10px] font-semibold text-gray-400 uppercase">Th</span>
            <span class="text-[10px] font-semibold text-gray-400 uppercase">Fr</span>
            <span class="text-[10px] font-semibold text-gray-400 uppercase">Sa</span>
        </div>
        
        <div class="grid grid-cols-7 gap-1 text-center text-[12px] font-medium">
            <div></div><div></div><div></div><div></div>
            @for($d = 1; $d <= 17; $d++)
                <button 
                    type="button" 
                    @click="selectedDate = {{ $d }}"
                    :class="selectedDate === {{ $d }}
                        ? 'bg-brand-500 text-white font-bold shadow-md' 
                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'"
                    class="h-7 w-7 mx-auto rounded-full flex items-center justify-center transition select-none"
                >
                    {{ $d }}
                </button>
            @endfor
        </div>
    </div>

    <!-- Time Slot Picker -->
    <div>
        <label class="block text-[12.5px] font-medium text-gray-700 dark:text-gray-300 mb-2">Available Time Slots</label>
        <div class="grid grid-cols-3 gap-2">
            @foreach($slots as $s)
                <button 
                    type="button" 
                    @click="selectedTime = '{{ $s }}'"
                    :class="selectedTime === '{{ $s }}'
                        ? 'border-brand-500 bg-brand-50/50 dark:bg-brand-500/10 text-brand-500 font-semibold shadow-sm'
                        : 'border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:border-brand-500 hover:text-brand-500 font-medium'"
                    class="py-2 rounded-lg border text-[12px] transition select-none"
                >
                    {{ $s }}
                </button>
            @endforeach
            <button type="button" disabled class="py-2 rounded-lg border border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-gray-800 text-[12px] font-medium text-gray-400 dark:text-gray-600 line-through cursor-not-allowed">
                05:00 PM
            </button>
        </div>
    </div>

    <input type="hidden" name="{{ $name }}_date" :value="'2026-10-' + (selectedDate < 10 ? '0' + selectedDate : selectedDate)">
    <input type="hidden" name="{{ $name }}_time" :value="selectedTime">
</div>
