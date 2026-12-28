@props([
    'name' => 'rules',
])

<div 
    x-data="{
        conditions: [
            { field: 'Payment Amount', operator: 'is greater than', value: '1000' },
            { field: 'Customer Plan', operator: 'equals', value: 'Enterprise' }
        ],
        conjunction: 'AND',
        addCondition() {
            this.conditions.push({ field: 'Payment Amount', operator: 'is greater than', value: '500' });
        },
        removeCondition(index) {
            this.conditions.splice(index, 1);
        }
    }" 
    class="w-full space-y-5"
>
    <!-- Trigger Section -->
    <div class="p-4 rounded-2xl bg-gray-50/70 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800">
        <label class="flex items-center gap-2 text-[12px] font-bold text-gray-800 dark:text-gray-200 mb-2 uppercase tracking-wide">
            <i data-lucide="zap" class="w-3.5 h-3.5 text-brand-500"></i> Trigger
        </label>
        <div class="relative">
            <select class="custom-select w-full h-10 pl-3.5 pr-8 text-[13px] font-medium text-gray-900 dark:text-white bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:outline-none focus:border-brand-500 focus:shadow-focus-coral transition cursor-pointer">
                <option>When a user account is created</option>
                <option selected>When a payment succeeds</option>
                <option>When a subscription is canceled</option>
            </select>
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-gray-400">
                <i data-lucide="chevron-down" class="w-4 h-4"></i>
            </div>
        </div>
    </div>

    <!-- Conditions Section (IF) -->
    <div class="p-4 rounded-2xl bg-blue-50/30 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-800/30 relative">
        <div class="flex items-center justify-between mb-3">
            <label class="flex items-center gap-2 text-[12px] font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wide">
                <i data-lucide="git-branch" class="w-3.5 h-3.5 text-blue-500"></i> Condition (If)
            </label>
            <!-- And/Or segmented control -->
            <div class="flex bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-0.5 select-none">
                <button 
                    type="button" 
                    @click="conjunction = 'AND'" 
                    :class="conjunction === 'AND' ? 'bg-blue-50 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400' : 'text-gray-500'" 
                    class="px-2.5 py-1 text-[10.5px] font-bold rounded-md transition"
                >AND</button>
                <button 
                    type="button" 
                    @click="conjunction = 'OR'" 
                    :class="conjunction === 'OR' ? 'bg-blue-50 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400' : 'text-gray-500'" 
                    class="px-2.5 py-1 text-[10.5px] font-bold rounded-md transition"
                >OR</button>
            </div>
        </div>
        
        <!-- Dynamic Rules Container -->
        <div class="space-y-2.5">
            <template x-for="(cond, index) in conditions" :key="index">
                <div class="flex flex-col sm:flex-row items-center gap-2">
                    <select x-model="cond.field" class="custom-select w-full sm:w-1/3 h-9 pl-3 pr-6 text-[12px] font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg focus:outline-none focus:border-brand-500 transition cursor-pointer">
                        <option>Payment Amount</option>
                        <option>Customer Plan</option>
                        <option>Billing Country</option>
                    </select>
                    <select x-model="cond.operator" class="custom-select w-full sm:w-1/3 h-9 pl-3 pr-6 text-[12px] font-medium text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg focus:outline-none focus:border-brand-500 transition cursor-pointer">
                        <option>is greater than</option>
                        <option>is less than</option>
                        <option>equals</option>
                    </select>
                    <div class="relative w-full sm:w-1/3 flex items-center">
                        <input type="text" x-model="cond.value" class="w-full h-9 pl-3 pr-8 text-[12px] font-medium text-gray-900 dark:text-white bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg focus:outline-none focus:border-brand-500 transition">
                        <button type="button" @click="removeCondition(index)" class="absolute right-1.5 p-1 text-gray-400 hover:text-red-500 transition">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <button 
            type="button" 
            @click="addCondition()" 
            class="mt-3 text-[11.5px] font-semibold text-blue-600 dark:text-blue-400 hover:text-blue-700 inline-flex items-center gap-1 bg-white dark:bg-gray-800 px-3 py-1.5 rounded-lg border border-blue-100 dark:border-blue-800/50 shadow-sm transition"
        >
            <i data-lucide="plus" class="w-3.5 h-3.5"></i> Add condition
        </button>
    </div>

    <!-- Action Section (THEN) -->
    <div class="p-4 rounded-2xl bg-emerald-50/30 dark:bg-emerald-900/10 border border-emerald-100 dark:border-emerald-800/30 relative">
        <label class="flex items-center gap-2 text-[12px] font-bold text-gray-800 dark:text-gray-200 mb-2 uppercase tracking-wide">
            <i data-lucide="play-circle" class="w-3.5 h-3.5 text-emerald-500"></i> Action (Then)
        </label>
        
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative w-full sm:w-1/2">
                <select class="custom-select w-full h-10 pl-3.5 pr-8 text-[13px] font-medium text-gray-900 dark:text-white bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:outline-none focus:border-brand-500 transition cursor-pointer">
                    <option>Send Slack Message</option>
                    <option>Add Tag to Customer</option>
                    <option>Trigger Webhook</option>
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-gray-400">
                    <i data-lucide="chevron-down" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="w-full sm:w-1/2">
                <input type="text" placeholder="e.g. #sales-alerts" value="#high-value-deals" class="w-full h-10 px-3.5 text-[13px] font-medium text-gray-900 dark:text-white bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:outline-none focus:border-brand-500 transition">
            </div>
        </div>
    </div>
</div>
