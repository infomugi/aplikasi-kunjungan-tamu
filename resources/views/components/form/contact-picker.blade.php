@props([
    'label' => 'Contact Details',
    'name' => 'contact_id',
    'contacts' => [
        [
            'id' => 1,
            'name' => 'Jenny Wilson',
            'email' => 'jenny@pixsellz.io',
            'avatar' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=80&auto=format&fit=crop&q=80',
        ],
        [
            'id' => 2,
            'name' => 'Robert Fox',
            'email' => 'robert@stripe.com',
            'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=80&auto=format&fit=crop&q=80',
        ],
        [
            'id' => 3,
            'name' => 'Kristin Watson',
            'email' => 'kristin@linear.app',
            'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=80&auto=format&fit=crop&q=80',
        ],
    ],
])

<div 
    x-data="{
        open: false,
        contacts: {{ json_encode($contacts) }},
        selected: {{ json_encode($contacts[0] ?? null) }},
        select(c) {
            this.selected = c;
            this.open = false;
        }
    }" 
    class="w-full space-y-1.5"
>
    @if($label)
        <div class="flex items-center justify-between">
            <label class="text-[12.5px] font-medium text-gray-700 dark:text-gray-300">{{ $label }}</label>
            <span class="text-gray-400 hover:text-gray-600 cursor-pointer" title="Select recipient contact">
                <i data-lucide="info" class="w-3.5 h-3.5"></i>
            </span>
        </div>
    @endif

    <div class="relative">
        <button 
            type="button" 
            @click="open = !open" 
            @click.outside="open = false"
            class="w-full h-10 px-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl flex items-center justify-between focus:outline-none focus:border-brand-500 focus:shadow-focus-coral transition"
        >
            <template x-if="selected">
                <span class="inline-flex items-center gap-2 px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-[12.5px] font-medium text-gray-800 dark:text-gray-200">
                    <img :src="selected.avatar" class="w-4 h-4 rounded-full object-cover" alt="Avatar">
                    <span x-text="selected.name"></span>
                </span>
            </template>
            <template x-if="!selected">
                <span class="text-[13px] text-gray-400">Select contact...</span>
            </template>
            <i data-lucide="chevrons-up-down" class="w-3.5 h-3.5 text-gray-400"></i>
        </button>

        <!-- Dropdown Menu -->
        <div 
            x-show="open" 
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            class="absolute left-0 right-0 mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg py-1 z-30 divide-y divide-gray-100 dark:divide-gray-700/60"
        >
            <template x-for="c in contacts" :key="c.id">
                <button 
                    type="button" 
                    @click="select(c)" 
                    class="w-full px-3 py-2 text-left text-[13px] flex items-center gap-2.5 hover:bg-gray-50 dark:hover:bg-gray-700/60 transition"
                >
                    <img :src="c.avatar" class="w-5 h-5 rounded-full object-cover">
                    <span class="font-medium text-gray-800 dark:text-gray-200" x-text="c.name"></span>
                    <span class="text-xs text-gray-400 ml-auto" x-text="c.email"></span>
                </button>
            </template>
        </div>
    </div>

    @if($name)
        <input type="hidden" name="{{ $name }}" :value="selected ? selected.id : ''">
    @endif
</div>
