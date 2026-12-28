@props([
    'namePrefix' => 'card',
])

<div 
    x-data="{
        number: '',
        name: '',
        expiry: '',
        cvc: '',
        brand: '',
        formatCardNumber(e) {
            let v = e.target.value.replace(/\D/g, '').slice(0, 16);
            if (v.startsWith('4')) this.brand = 'VISA';
            else if (v.startsWith('5')) this.brand = 'MC';
            else if (v.startsWith('3')) this.brand = 'AMEX';
            else this.brand = '';
            
            let parts = [];
            for (let i = 0; i < v.length; i += 4) {
                parts.push(v.substring(i, i + 4));
            }
            this.number = parts.join(' ');
        },
        formatExpiry(e) {
            let v = e.target.value.replace(/\D/g, '').slice(0, 4);
            if (v.length >= 2) {
                this.expiry = v.substring(0, 2) + '/' + v.substring(2);
            } else {
                this.expiry = v;
            }
        }
    }" 
    class="space-y-4"
>
    <!-- Cardholder Name -->
    <div>
        <label class="block text-[12.5px] font-medium text-gray-700 dark:text-gray-300 mb-1.5">Name on Card</label>
        <input 
            type="text" 
            name="{{ $namePrefix }}_name" 
            x-model="name"
            placeholder="John Brown" 
            class="w-full h-10 px-3.5 text-[13px] font-medium text-gray-900 dark:text-white bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:outline-none focus:border-brand-500 focus:shadow-focus-coral transition"
        >
    </div>

    <!-- Card Number with Auto-formatting -->
    <div>
        <label class="block text-[12.5px] font-medium text-gray-700 dark:text-gray-300 mb-1.5">Card Number</label>
        <div class="relative">
            <i data-lucide="credit-card" class="w-4 h-4 text-gray-400 absolute left-3.5 top-3"></i>
            <input 
                type="text" 
                name="{{ $namePrefix }}_number" 
                :value="number"
                @input="formatCardNumber($event)"
                placeholder="0000 0000 0000 0000" 
                maxlength="19" 
                class="w-full h-10 pl-10 pr-12 text-[13px] font-mono text-gray-900 dark:text-white bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:outline-none focus:border-brand-500 focus:shadow-focus-coral transition"
            >
            <span x-text="brand" class="absolute right-3.5 top-3 text-[11px] font-bold text-brand-500"></span>
        </div>
    </div>

    <!-- Expiry and CVC -->
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-[12.5px] font-medium text-gray-700 dark:text-gray-300 mb-1.5">Expiry Date</label>
            <input 
                type="text" 
                name="{{ $namePrefix }}_expiry" 
                :value="expiry"
                @input="formatExpiry($event)"
                placeholder="MM/YY" 
                maxlength="5" 
                class="w-full h-10 px-3.5 text-[13px] font-mono text-gray-900 dark:text-white bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:outline-none focus:border-brand-500 focus:shadow-focus-coral transition text-center"
            >
        </div>
        <div>
            <label class="block text-[12.5px] font-medium text-gray-700 dark:text-gray-300 mb-1.5">CVC / CVV</label>
            <div class="relative">
                <input 
                    type="password" 
                    name="{{ $namePrefix }}_cvc" 
                    x-model="cvc"
                    placeholder="•••" 
                    maxlength="4" 
                    class="w-full h-10 px-3.5 text-[13px] font-mono text-gray-900 dark:text-white bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:outline-none focus:border-brand-500 focus:shadow-focus-coral transition text-center tracking-widest"
                >
                <i data-lucide="help-circle" class="w-3.5 h-3.5 text-gray-400 absolute right-3 top-3.5 cursor-pointer" title="3 digits on back of card"></i>
            </div>
        </div>
    </div>
</div>
