@props([
    'label' => 'Authenticator 6-Digit Code',
    'name' => 'otp',
    'digits' => 6,
])

<div 
    x-data="{
        length: {{ $digits }},
        values: Array({{ $digits }}).fill(''),
        handleInput(e, index) {
            const input = e.target;
            const val = input.value;
            this.values[index] = val.slice(-1);
            input.value = this.values[index];
            
            if (val && index < this.length - 1) {
                const next = input.nextElementSibling;
                if (next) next.focus();
            }
        },
        handleKeydown(e, index) {
            if (e.key === 'Backspace' && !e.target.value && index > 0) {
                const prev = e.target.previousElementSibling;
                if (prev) {
                    prev.focus();
                    this.values[index - 1] = '';
                    prev.value = '';
                }
            }
        },
        pasteCode(e) {
            e.preventDefault();
            navigator.clipboard.readText().then(text => {
                const digits = text.replace(/\D/g, '').slice(0, this.length).split('');
                digits.forEach((d, i) => {
                    this.values[i] = d;
                    const el = this.$refs['box' + i];
                    if (el) el.value = d;
                });
                const last = this.$refs['box' + (digits.length - 1)];
                if (last) last.focus();
            });
        },
        get finalOtp() {
            return this.values.join('');
        }
    }" 
    class="w-full space-y-1.5"
>
    <div class="flex items-center justify-between">
        <label class="text-[12.5px] font-medium text-gray-700 dark:text-gray-300">{{ $label }}</label>
        <button type="button" @click="pasteCode($event)" class="text-[11px] font-medium text-brand-500 hover:underline">
            Paste code
        </button>
    </div>

    <div class="grid grid-cols-6 gap-2">
        @for($i = 0; $i < $digits; $i++)
            <input 
                type="text" 
                maxlength="1" 
                inputmode="numeric"
                x-ref="box{{ $i }}"
                @input="handleInput($event, {{ $i }})"
                @keydown="handleKeydown($event, {{ $i }})"
                placeholder="•"
                class="otp-box w-full h-10 text-center text-[14px] font-semibold text-gray-900 dark:text-white bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:outline-none focus:border-brand-500 focus:shadow-focus-coral transition"
            >
        @endfor
    </div>

    <input type="hidden" name="{{ $name }}" :value="finalOtp">
</div>
