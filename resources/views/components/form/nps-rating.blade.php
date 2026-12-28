@props([
    'name' => 'feedback',
    'score' => 8,
    'emoji' => 4,
])

<div 
    x-data="{
        score: {{ $score }},
        emoji: {{ $emoji }},
        emojis: [
            { id: 1, char: '🤬', title: 'Terrible' },
            { id: 2, char: '😟', title: 'Bad' },
            { id: 3, char: '😐', title: 'Okay' },
            { id: 4, char: '😊', title: 'Good' },
            { id: 5, char: '🤩', title: 'Excellent' }
        ]
    }" 
    class="w-full space-y-6"
>
    <!-- NPS Score 0-10 -->
    <div>
        <label class="block text-[13px] font-semibold text-gray-800 dark:text-gray-200 mb-3">How likely are you to recommend us to a colleague?</label>
        
        <div class="flex items-center justify-between gap-1 w-full">
            @for($i = 0; $i <= 10; $i++)
                <button 
                    type="button" 
                    @click="score = {{ $i }}"
                    :class="score === {{ $i }} 
                        ? 'bg-brand-500 text-white font-bold shadow-md scale-105' 
                        : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 font-medium'"
                    class="w-8 h-8 rounded-lg text-[12px] flex items-center justify-center transition select-none"
                >
                    {{ $i }}
                </button>
            @endfor
        </div>
        <div class="flex justify-between items-center mt-2 px-1 text-[11px] font-medium text-gray-400">
            <span>Not likely</span>
            <span>Extremely likely</span>
        </div>
        <input type="hidden" name="{{ $name }}_nps" :value="score">
    </div>

    <!-- Emoji Satisfaction -->
    <div>
        <label class="block text-[13px] font-semibold text-gray-800 dark:text-gray-200 mb-3 text-center">How was your overall experience?</label>
        <div class="flex items-center gap-4 justify-center">
            <template x-for="item in emojis" :key="item.id">
                <button 
                    type="button" 
                    @click="emoji = item.id"
                    :title="item.title"
                    :class="emoji === item.id 
                        ? 'grayscale-0 opacity-100 drop-shadow-md scale-125' 
                        : 'grayscale hover:grayscale-0 opacity-40 hover:opacity-100 hover:scale-110'"
                    class="text-3xl transition-transform duration-200 select-none focus:outline-none"
                    x-text="item.char"
                ></button>
            </template>
        </div>
        <input type="hidden" name="{{ $name }}_emoji" :value="emoji">
    </div>

    <!-- Additional Comments -->
    <div>
        <label class="block text-[12.5px] font-medium text-gray-700 dark:text-gray-300 mb-1.5">Any additional comments?</label>
        <textarea 
            rows="3"
            name="{{ $name }}_comments"
            placeholder="What did you love? What could be improved?"
            class="w-full p-3 text-[13px] text-gray-900 dark:text-white bg-gray-50/80 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700 rounded-xl focus:bg-white dark:focus:bg-gray-800 focus:outline-none focus:border-brand-500 focus:shadow-focus-coral transition resize-none"
        ></textarea>
    </div>
</div>
