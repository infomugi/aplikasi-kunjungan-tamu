@props([
    'title' => 'Notification Matrix',
    'description' => 'Control where and how you receive alerts.',
    'events' => [
        ['id' => 'billing', 'name' => 'Billing & Invoices', 'desc' => 'Failed payments, receipts', 'push' => true, 'email' => true, 'slack' => false],
        ['id' => 'security', 'name' => 'Security Alerts', 'desc' => 'New logins, 2FA changes', 'push' => true, 'email' => true, 'slack' => true],
        ['id' => 'mentions', 'name' => 'Team Mentions', 'desc' => 'When someone @mentions you', 'push' => false, 'email' => false, 'slack' => true],
    ],
])

<div 
    x-data="{
        paused: false,
        events: {{ json_encode($events) }},
        togglePause() {
            this.paused = !this.paused;
            if (this.paused) {
                this.events.forEach(e => { e.push = false; e.email = false; e.slack = false; });
            }
        }
    }" 
    class="w-full space-y-4"
>
    <div class="flex items-start justify-between">
        <div>
            @if($title)
                <h3 class="text-[17px] font-semibold text-gray-900 dark:text-white">{{ $title }}</h3>
            @endif
            @if($description)
                <p class="text-[12px] text-gray-400 mt-0.5">{{ $description }}</p>
            @endif
        </div>
        <div class="flex items-center gap-2 px-3 py-1.5 rounded-lg border border-red-100 dark:border-red-900/30 bg-red-50/50 dark:bg-red-900/10 transition">
            <span class="text-[12px] font-medium text-red-600 dark:text-red-400">Pause All</span>
            <button 
                type="button" 
                @click="togglePause()" 
                :class="paused ? 'bg-red-500' : 'bg-gray-200 dark:bg-gray-700'"
                class="w-8 h-4 rounded-full p-0.5 flex items-center transition-colors duration-200 focus:outline-none"
            >
                <span 
                    :class="paused ? 'translate-x-4' : 'translate-x-0'"
                    class="toggle-dot w-3 h-3 rounded-full bg-white shadow-sm transform transition-transform"
                ></span>
            </button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="text-[11.5px] font-semibold text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-800">
                    <th class="py-2.5 font-medium w-1/2">Event Type</th>
                    <th class="py-2.5 text-center font-medium"><i data-lucide="smartphone" class="w-4 h-4 mx-auto mb-1"></i> Push</th>
                    <th class="py-2.5 text-center font-medium"><i data-lucide="mail" class="w-4 h-4 mx-auto mb-1"></i> Email</th>
                    <th class="py-2.5 text-center font-medium"><i data-lucide="slack" class="w-4 h-4 mx-auto mb-1"></i> Slack</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800/80 text-[12.5px] text-gray-700 dark:text-gray-300">
                <template x-for="(ev, index) in events" :key="ev.id">
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/40 transition">
                        <td class="py-3.5">
                            <div class="font-medium text-gray-900 dark:text-gray-200" x-text="ev.name"></div>
                            <div class="text-[11px] text-gray-400" x-text="ev.desc"></div>
                        </td>
                        <td class="py-3.5 text-center">
                            <input type="checkbox" x-model="ev.push" class="rounded text-brand-500 accent-[#f2633a] focus:ring-brand-500 w-4 h-4 cursor-pointer">
                        </td>
                        <td class="py-3.5 text-center">
                            <input type="checkbox" x-model="ev.email" class="rounded text-brand-500 accent-[#f2633a] focus:ring-brand-500 w-4 h-4 cursor-pointer">
                        </td>
                        <td class="py-3.5 text-center">
                            <input type="checkbox" x-model="ev.slack" class="rounded text-brand-500 accent-[#f2633a] focus:ring-brand-500 w-4 h-4 cursor-pointer">
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</div>
