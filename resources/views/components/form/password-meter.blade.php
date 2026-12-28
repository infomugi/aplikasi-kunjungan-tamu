@props([
    'label' => 'Master Password',
    'name' => 'password',
    'value' => '',
])

<div 
    x-data="{
        pwd: '{{ $value }}',
        show: false,
        score: 0,
        label: 'Weak',
        colorClass: 'bg-rose-500',
        evalStrength(val) {
            let s = 0;
            if (val.length >= 8) s++;
            if (/[A-Z]/.test(val) && /[a-z]/.test(val)) s++;
            if (/[0-9]/.test(val)) s++;
            if (/[^A-Za-z0-9]/.test(val)) s++;
            this.score = s;
            
            if (s <= 1) { this.label = 'Weak'; this.colorClass = 'bg-rose-500 text-rose-500'; }
            else if (s === 2) { this.label = 'Fair'; this.colorClass = 'bg-amber-500 text-amber-500'; }
            else if (s === 3) { this.label = 'Good'; this.colorClass = 'bg-sky-500 text-sky-500'; }
            else { this.label = 'Strong'; this.colorClass = 'bg-emerald-500 text-emerald-500'; }
        },
        init() {
            this.evalStrength(this.pwd);
        }
    }" 
    class="w-full space-y-1.5"
>
    <div class="flex items-center justify-between">
        <label class="text-[12.5px] font-medium text-gray-700 dark:text-gray-300">{{ $label }}</label>
        <span 
            x-text="label" 
            :class="score >= 4 ? 'text-emerald-600 dark:text-emerald-400' : (score >= 3 ? 'text-sky-500' : (score === 2 ? 'text-amber-500' : 'text-rose-500'))"
            class="text-[11px] font-semibold"
        ></span>
    </div>

    <div class="relative">
        <input 
            :type="show ? 'text' : 'password'"
            name="{{ $name }}"
            x-model="pwd"
            @input="evalStrength($event.target.value)"
            {{ $attributes->merge([
                'class' => 'w-full h-10 pl-3.5 pr-10 text-[13px] font-medium text-gray-900 dark:text-white bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:outline-none focus:border-brand-500 focus:shadow-focus-coral transition'
            ]) }}
        >
        <button 
            type="button" 
            @click="show = !show" 
            class="absolute inset-y-0 right-0 px-3 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition"
        >
            <i x-show="!show" data-lucide="eye" class="w-4 h-4"></i>
            <i x-show="show" data-lucide="eye-off" class="w-4 h-4"></i>
        </button>
    </div>

    <!-- 4-Bar Strength Meter -->
    <div class="grid grid-cols-4 gap-1.5 pt-1">
        <div :class="score >= 1 ? (score >= 4 ? 'bg-emerald-500' : (score >= 3 ? 'bg-sky-500' : (score === 2 ? 'bg-amber-500' : 'bg-rose-500'))) : 'bg-gray-200 dark:bg-gray-700'" class="h-1 rounded-full transition-colors duration-200"></div>
        <div :class="score >= 2 ? (score >= 4 ? 'bg-emerald-500' : (score >= 3 ? 'bg-sky-500' : 'bg-amber-500')) : 'bg-gray-200 dark:bg-gray-700'" class="h-1 rounded-full transition-colors duration-200"></div>
        <div :class="score >= 3 ? (score >= 4 ? 'bg-emerald-500' : 'bg-sky-500') : 'bg-gray-200 dark:bg-gray-700'" class="h-1 rounded-full transition-colors duration-200"></div>
        <div :class="score >= 4 ? 'bg-emerald-500' : 'bg-gray-200 dark:bg-gray-700'" class="h-1 rounded-full transition-colors duration-200"></div>
    </div>
</div>
