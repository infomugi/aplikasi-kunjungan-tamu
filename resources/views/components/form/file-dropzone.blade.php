@props([
    'name' => 'dropzone',
    'title' => 'Upload Files',
    'maxSize' => 'Max 50 MB',
    'allowedTypes' => 'or click to browse (.zip, .fig, .pdf, .png)',
    'defaultFiles' => [
        ['name' => 'Sections Wireframe Kit', 'ext' => '.zip', 'size' => '9.83 MB'],
    ],
])

<div 
    x-data="{
        files: {{ json_encode($defaultFiles) }},
        isDragging: false,
        addFile(e) {
            const uploaded = e.target.files;
            if (!uploaded || uploaded.length === 0) return;
            for (let i = 0; i < uploaded.length; i++) {
                const f = uploaded[i];
                const sizeMb = (f.size / (1024 * 1024)).toFixed(2) + ' MB';
                const ext = '.' + f.name.split('.').pop();
                this.files.push({ name: f.name, ext: ext, size: sizeMb });
            }
        },
        removeFile(index) {
            this.files.splice(index, 1);
        },
        removeAll() {
            this.files = [];
        }
    }" 
    class="w-full space-y-4"
>
    <div class="flex items-center justify-between">
        @if($title)
            <h3 class="text-[16px] font-semibold text-gray-900 dark:text-white">{{ $title }}</h3>
        @endif
        @if($maxSize)
            <span class="text-[11px] font-medium text-gray-400">{{ $maxSize }}</span>
        @endif
    </div>

    <!-- Drag and Drop Zone -->
    <label 
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="isDragging = false; addFile({ target: { files: $event.dataTransfer.files } })"
        :class="isDragging ? 'border-brand-500 bg-brand-50/20 dark:bg-brand-500/10' : 'border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/30'"
        class="flex flex-col items-center justify-center h-28 px-4 border-2 border-dashed rounded-2xl cursor-pointer hover:bg-brand-50/40 dark:hover:bg-brand-500/5 hover:border-brand-400 transition text-center"
    >
        <i data-lucide="upload-cloud" class="w-6 h-6 text-brand-500 mb-1.5"></i>
        <span class="text-[12.5px] font-medium text-gray-700 dark:text-gray-300">Drag & drop files here</span>
        <span class="text-[11px] text-gray-400 mt-0.5">{{ $allowedTypes }}</span>
        <input type="file" multiple class="hidden" @change="addFile($event)">
    </label>

    <!-- Uploaded File Item List -->
    <div class="space-y-2.5" x-show="files.length > 0">
        <template x-for="(f, index) in files" :key="index">
            <div class="flex items-center justify-between p-3 rounded-xl border border-gray-200 dark:border-gray-700/80 bg-white dark:bg-gray-800/50">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-brand-50 dark:bg-brand-500/15 text-brand-500 flex items-center justify-center shrink-0">
                        <i data-lucide="file-archive" class="w-4 h-4"></i>
                    </div>
                    <div class="truncate">
                        <div class="text-[13px] font-semibold text-gray-800 dark:text-gray-200 truncate" x-text="f.name"></div>
                        <div class="text-[11.5px] text-gray-400" x-text="f.ext + '  |  ' + f.size"></div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" title="Ready"></span>
                    <button type="button" @click="removeFile(index)" class="p-1 text-gray-400 hover:text-rose-500 transition">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>
        </template>

        <!-- Remove All Button -->
        <button 
            type="button" 
            @click="removeAll()"
            class="w-full py-2 px-3 rounded-xl bg-gray-100/80 dark:bg-gray-800 hover:bg-red-50 dark:hover:bg-red-950/30 text-gray-700 dark:text-gray-300 hover:text-red-600 dark:hover:text-red-400 text-[12.5px] font-medium inline-flex items-center justify-center gap-2 transition"
        >
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            <span>Remove All Files</span>
        </button>
    </div>
</div>
