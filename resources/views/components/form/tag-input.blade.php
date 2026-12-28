@props([
    'label' => 'Tags / Labels',
    'placeholder' => '+ Add label (Enter)',
    'name' => 'tags',
    'initialTags' => ['UI Design', 'Design System'],
])

<div 
    x-data="{
        tags: {{ json_encode($initialTags) }},
        inputVal: '',
        addTag() {
            const val = this.inputVal.trim();
            if (val && !this.tags.includes(val)) {
                this.tags.push(val);
                this.inputVal = '';
            }
        },
        removeTag(index) {
            this.tags.splice(index, 1);
        }
    }" 
    class="w-full space-y-1.5"
>
    @if($label)
        <label class="block text-[12.5px] font-medium text-gray-700 dark:text-gray-300">{{ $label }}</label>
    @endif

    <div class="flex flex-wrap items-center gap-1.5 p-1.5 rounded-xl bg-gray-50/80 dark:bg-gray-800/50 border border-gray-200/80 dark:border-gray-700/70 focus-within:border-brand-500 focus-within:shadow-focus-coral transition">
        <template x-for="(tag, index) in tags" :key="index">
            <span class="tag-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11.5px] font-medium bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-gray-700 shadow-sm select-none">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-500"></span>
                <span x-text="tag"></span>
                <button type="button" @click="removeTag(index)" class="text-gray-400 hover:text-rose-500 ml-0.5 font-bold transition">×</button>
            </span>
        </template>

        <input 
            type="text" 
            x-model="inputVal"
            @keydown.enter.prevent="addTag()"
            @keydown.comma.prevent="addTag()"
            @keydown.backspace="if(!inputVal && tags.length > 0) removeTag(tags.length - 1)"
            placeholder="{{ $placeholder }}" 
            class="flex-1 min-w-[120px] text-[12.5px] bg-transparent px-2 py-0.5 text-gray-800 dark:text-gray-200 placeholder-gray-400 focus:outline-none"
        >
    </div>

    @if($name)
        <template x-for="tag in tags">
            <input type="hidden" name="{{ $name }}[]" :value="tag">
        </template>
    @endif
</div>
