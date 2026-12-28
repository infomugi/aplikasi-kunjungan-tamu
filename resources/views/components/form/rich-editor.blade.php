@props([
    'label' => 'Description',
    'name' => 'description',
    'placeholder' => 'Your description...',
    'value' => '',
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div 
    x-data="{
        content: '{{ addslashes($value) }}',
        format(cmd, val = null) {
            document.execCommand(cmd, false, val);
            this.content = this.$refs.editor.innerHTML;
        },
        updateContent() {
            this.content = this.$refs.editor.innerHTML;
        }
    }" 
    class="w-full space-y-1.5"
>
    @if($label)
        <div class="flex items-center justify-between">
            <label class="text-[12.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-gray-800 dark:text-gray-200' }}">{{ $label }}</label>
            <i data-lucide="info" class="w-3.5 h-3.5 text-gray-400 cursor-pointer" title="Supports Rich Text formatting"></i>
        </div>
    @endif

    <div class="border rounded-2xl overflow-hidden bg-white transition {{ $hp ? 'border-gray-200/90 focus-within:border-hpanel-purple focus-within:ring-2 focus-within:ring-hpanel-purple/10' : 'border-gray-200 dark:border-gray-700 dark:bg-gray-800/60 focus-within:border-brand-500 focus-within:shadow-focus-coral' }}">
        <!-- Editor Toolbar -->
        <div class="flex items-center justify-between px-3 py-2 border-b border-gray-100 dark:border-gray-700/70 text-gray-500 dark:text-gray-400 select-none">
            <div class="flex items-center gap-1 sm:gap-1.5 flex-wrap">
                <button type="button" @click="format('bold')" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white transition" title="Bold">
                    <i data-lucide="bold" class="w-3.5 h-3.5"></i>
                </button>
                <button type="button" @click="format('italic')" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white transition" title="Italic">
                    <i data-lucide="italic" class="w-3.5 h-3.5"></i>
                </button>
                <button type="button" @click="format('strikeThrough')" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white transition" title="Strikethrough">
                    <i data-lucide="strikethrough" class="w-3.5 h-3.5"></i>
                </button>
                <button type="button" @click="let url = prompt('Enter link URL:'); if(url) format('createLink', url)" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white transition" title="Insert Link">
                    <i data-lucide="link" class="w-3.5 h-3.5"></i>
                </button>
                <button type="button" @click="format('insertUnorderedList')" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white transition" title="Bullet List">
                    <i data-lucide="list" class="w-3.5 h-3.5"></i>
                </button>
                <button type="button" @click="format('insertOrderedList')" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white transition" title="Numbered List">
                    <i data-lucide="list-ordered" class="w-3.5 h-3.5"></i>
                </button>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" @click="format('undo')" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 transition" title="Undo">
                    <i data-lucide="undo-2" class="w-3.5 h-3.5"></i>
                </button>
                <button type="button" @click="format('redo')" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 transition" title="Redo">
                    <i data-lucide="redo-2" class="w-3.5 h-3.5"></i>
                </button>
            </div>
        </div>

        <!-- Editable Content Area -->
        <div 
            x-ref="editor"
            contenteditable="true" 
            @input="updateContent()"
            class="w-full min-h-[110px] p-3.5 text-[13px] {{ $hp ? 'text-hpanel-text' : 'text-gray-800 dark:text-gray-200' }} focus:outline-none empty:before:content-[attr(data-placeholder)] empty:before:text-gray-400"
            data-placeholder="{{ $placeholder }}"
        >{!! $value !!}</div>
    </div>

    @if($name)
        <input type="hidden" name="{{ $name }}" :value="content">
    @endif
</div>
