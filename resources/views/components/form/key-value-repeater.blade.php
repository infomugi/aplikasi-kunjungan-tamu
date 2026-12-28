@props([
    'label' => 'Environment Variables',
    'name' => 'env_vars',
    'initial' => [
        ['key' => 'NEXT_PUBLIC_API_URL', 'value' => 'https://api.pixsellz.io'],
    ],
])

<div 
    x-data="{
        pairs: {{ json_encode($initial) }},
        addPair() {
            this.pairs.push({ key: '', value: '' });
        },
        removePair(index) {
            this.pairs.splice(index, 1);
        }
    }" 
    class="w-full space-y-2.5"
>
    @if($label)
        <div class="flex items-center justify-between">
            <label class="text-[12.5px] font-medium text-gray-700 dark:text-gray-300">{{ $label }}</label>
            <button 
                type="button" 
                @click="addPair()" 
                class="text-[11px] font-semibold text-brand-500 hover:text-brand-600 inline-flex items-center gap-1"
            >
                <i data-lucide="plus" class="w-3 h-3"></i> Add Variable
            </button>
        </div>
    @endif

    <template x-for="(pair, index) in pairs" :key="index">
        <div class="flex items-center gap-2">
            <input 
                type="text" 
                placeholder="KEY" 
                x-model="pair.key"
                class="w-1/2 h-9 px-3 text-[12px] font-mono text-gray-900 dark:text-white placeholder-gray-400 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg focus:outline-none focus:border-brand-500 transition"
            >
            <input 
                type="password" 
                placeholder="VALUE" 
                x-model="pair.value"
                class="w-1/2 h-9 px-3 text-[12px] font-mono text-gray-900 dark:text-white placeholder-gray-400 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg focus:outline-none focus:border-brand-500 transition"
            >
            <button 
                type="button" 
                @click="removePair(index)" 
                class="p-1.5 text-gray-400 hover:text-rose-500 transition shrink-0"
            >
                <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
        </div>
    </template>
</div>
