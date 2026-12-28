@props([
    'label' => 'Secret API Key',
    'value' => 'px_live_98f2a4c71e09b33d510a88e',
    'name' => 'api_key',
])

<div 
    x-data="{
        key: '{{ $value }}',
        copied: false,
        copy() {
            navigator.clipboard.writeText(this.key);
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        },
        roll() {
            const chars = '0123456789abcdef';
            let res = 'px_live_';
            for (let i = 0; i < 24; i++) res += chars[Math.floor(Math.random() * chars.length)];
            this.key = res;
        }
    }" 
    class="w-full space-y-1.5"
>
    <div class="flex items-center justify-between">
        <label class="text-[12.5px] font-medium text-gray-700 dark:text-gray-300">{{ $label }}</label>
        <button 
            type="button" 
            @click="roll()" 
            class="inline-flex items-center gap-1 text-[11px] font-medium text-brand-500 hover:text-brand-600 transition"
        >
            <i data-lucide="refresh-cw" class="w-3 h-3"></i> Roll Key
        </button>
    </div>

    <div class="flex items-center gap-2">
        <div class="relative flex-1">
            <input 
                type="text" 
                name="{{ $name }}"
                :value="key" 
                readonly 
                class="w-full h-10 pl-3.5 pr-9 text-[12.5px] font-mono text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:outline-none select-all"
            >
        </div>
        <button 
            type="button" 
            @click="copy()" 
            class="h-10 px-3.5 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 text-gray-700 dark:text-gray-200 text-[12.5px] font-medium inline-flex items-center gap-1.5 shadow-btn-light transition shrink-0"
        >
            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
            <span x-text="copied ? 'Copied!' : 'Copy'"></span>
        </button>
    </div>
</div>
