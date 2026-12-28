<div class="space-y-8 pb-16">
    <!-- Header Showcase (Pure White Mode) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-[22px] border border-gray-100 shadow-card">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl font-bold tracking-tight text-gray-900">
                    SaaS Form & UI Kit Components
                </h1>
                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-brand-50 text-brand-500 border border-brand-200/60">PRO v2.4</span>
            </div>
            <p class="text-xs text-gray-500 mt-1">
                Koleksi komponen Blade & Livewire reusable berbasis <strong class="text-gray-700">Clean White & Light Mode</strong> yang diimplementasikan persis dari <code class="text-brand-500 font-mono">saas_form_ui_kit_showcase.html</code>.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                Clean White UI Mode Active
            </span>
        </div>
    </div>

    <!-- ROW 1: DATABASE PROVISIONING & SECURITY CARDS -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
        <!-- Database Form -->
        <div class="lg:col-span-7">
            <x-ui.card-pro 
                title="Create a new database" 
                stepBadge="Step 1 of 2" 
                stepIcon="database"
                description="Provision a serverless database cluster with auto-scaling compute."
            >
                <div class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                        <div class="sm:col-span-4">
                            <x-form.select-pro label="Organization" name="dbOrg" wire:model="dbOrg">
                                <option value="pixsellz">pixsellz</option>
                                <option value="kormi-dev">kormi-dev</option>
                                <option value="acme-corp">acme-corp</option>
                            </x-form.select-pro>
                        </div>
                        <div class="sm:col-span-8">
                            <x-form.input-pro 
                                label="Database name" 
                                name="dbName" 
                                wire:model.live.debounce.300ms="dbName"
                                prefix="/" 
                                suffix="terminal"
                                status="success"
                                statusMessage="Available"
                                helper="Lowercase alphanumeric characters, dashes and underscores only"
                            />
                        </div>
                    </div>

                    <x-form.segmented-tabs 
                        label="Database Engine" 
                        badge="Serverless v4.2"
                        wire:model="dbEngine"
                        :options="['pgsql' => 'PostgreSQL 16', 'mysql' => 'MySQL 8.0', 'redis' => 'Redis KV']"
                    />

                    <x-form.select-pro 
                        prefixBadge="Region" 
                        name="region"
                        helper="For best performance, choose a region closest to your application"
                    >
                        <option>ap-southeast-1 Asia Pacific (Singapore)</option>
                        <option>ap-southeast-3 Asia Pacific (Jakarta)</option>
                        <option>us-east-1 US East (N. Virginia)</option>
                        <option>eu-central-1 Europe (Frankfurt)</option>
                    </x-form.select-pro>

                    <x-form.radio-card-group 
                        label="Plan type" 
                        compareUrl="#compare"
                        name="dbPlan"
                        wire:model="dbPlan"
                        :items="[
                            [
                                'id' => 'business',
                                'name' => 'Business',
                                'badge' => 'AWS ap-east-1',
                                'badgeIcon' => 'globe',
                                'description' => 'Choose compute and memory resources for your high-traffic needs',
                                'feature' => '<strong class=\'text-emerald-600 font-semibold\'>Unlimited</strong> row reads and writes',
                                'price' => 'from $48',
                                'period' => '/ month',
                            ],
                            [
                                'id' => 'pro',
                                'name' => 'Pro',
                                'badge' => 'AWS ap-east-1',
                                'badgeIcon' => 'globe',
                                'description' => 'Read/write-based billing for lower traffic applications',
                                'feature' => '<strong class=\'font-semibold text-gray-800\'>100 billion</strong> row reads / mo',
                                'price' => 'from $28',
                                'period' => '/ month',
                            ],
                            [
                                'id' => 'free',
                                'name' => 'Free Starter',
                                'description' => 'Perfect for prototyping and small experiments',
                                'price' => 'Free',
                                'period' => 'Forever',
                            ]
                        ]"
                    />

                    <x-form.slider-range 
                        label="Allocated NVMe Storage" 
                        wire:model.live="dbStorage"
                        min="10" 
                        max="500" 
                        step="10" 
                        unit="GB"
                        :extraCostPerUnit="0.1"
                    >
                        <div class="flex items-center justify-between pt-1 text-[12px] text-gray-600">
                            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" checked class="w-3.5 h-3.5 rounded text-brand-500 accent-[#f2633a]">
                                <span>Point-in-time recovery (PITR)</span>
                            </label>
                            <span class="text-[11.5px] font-semibold text-gray-900">
                                Est: <span class="text-brand-500">$33</span>/mo
                            </span>
                        </div>
                    </x-form.slider-range>
                </div>

                <x-slot:footer>
                    <button type="button" class="px-4 py-2 rounded-xl border border-gray-200 text-[13.5px] font-medium text-gray-700 hover:bg-gray-50 shadow-btn-light transition">
                        Cancel
                    </button>
                    <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-[13.5px] font-medium shadow-btn-coral transition active:scale-[0.99]">
                        <span>Next Step</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </x-slot:footer>
            </x-ui.card-pro>
        </div>

        <!-- Security & Access Cards -->
        <div class="lg:col-span-5 space-y-7">
            <!-- Security & OTP -->
            <x-ui.card-pro 
                title="Security & 2FA Verification" 
                stepIcon="shield-alert"
                description="Configure password policy and multi-factor token."
            >
                <div class="space-y-4">
                    <x-form.password-meter 
                        label="Master Password" 
                        name="master_password" 
                        value="Pixsellz#2026!Studio" 
                    />

                    <x-form.otp-input 
                        label="Authenticator 6-Digit Code" 
                        name="auth_otp" 
                        :digits="6" 
                    />

                    <x-form.input-pro 
                        label="IP Allowlist (CIDR Notation)" 
                        icon="shield" 
                        value="192.168.1.0/24, 10.0.0.1/32" 
                    />

                    <button type="button" class="w-full py-2.5 px-4 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-[13px] font-medium shadow-btn-coral transition">
                        Verify & Update Security
                    </button>
                </div>
            </x-ui.card-pro>

            <!-- API Keys & Webhook -->
            <x-ui.card-pro 
                title="API Keys & Webhooks" 
                stepBadge="Live Env"
                description="Manage secret tokens and real-time event listeners."
            >
                <div class="space-y-4">
                    <x-form.token-display 
                        label="Secret API Key" 
                        value="px_live_98f2a4c71e09b33d510a88e" 
                    />

                    <x-form.input-pro 
                        label="Webhook Endpoint URL" 
                        prefixBadge="https://" 
                        value="api.pixsellz.io/v1/webhooks/stripe" 
                    />

                    <x-form.toggle-switch 
                        label="Auto-rotate secret keys" 
                        description="Automatically invalidate previous token after 90 days."
                        checked="true"
                    />
                </div>
            </x-ui.card-pro>
        </div>
    </div>

    <!-- ROW 2: ADVANCED FORMS (TAGS, REPEATER, PAYMENT & NOTIFICATION MATRIX) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
        <!-- Left: Payment & Dynamic Environment Repeater -->
        <div class="lg:col-span-5 space-y-7">
            <!-- Payment Method -->
            <x-ui.card-pro 
                title="Payment Method" 
                description="Update your billing credit card details."
            >
                <div class="space-y-4">
                    <x-form.credit-card-input namePrefix="billing" />
                    
                    <button type="button" class="w-full py-2.5 rounded-xl bg-gray-900 text-white text-[13px] font-semibold shadow-md hover:bg-gray-800 transition active:scale-[0.99] flex items-center justify-center gap-2">
                        <i data-lucide="lock" class="w-3.5 h-3.5"></i> Securely Save Card
                    </button>
                </div>
            </x-ui.card-pro>

            <!-- Environment Variables Repeater -->
            <x-ui.card-pro 
                title="Environment Variables" 
                description="Manage config variables encrypted at rest."
            >
                <x-form.key-value-repeater 
                    label="Environment Variables" 
                    name="env_vars" 
                />
            </x-ui.card-pro>
        </div>

        <!-- Right: Notification Matrix & Scheduling & Tags -->
        <div class="lg:col-span-7 space-y-7">
            <!-- Notification Matrix -->
            <x-ui.card-pro>
                <x-form.notification-matrix />
            </x-ui.card-pro>

            <!-- Tags, Calendar & NPS in Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-7">
                <x-ui.card-pro title="Schedule Meeting" description="Select consultation date & time slot.">
                    <x-form.booking-calendar />
                </x-ui.card-pro>

                <div class="space-y-7">
                    <x-ui.card-pro title="Task Tags & Chips" description="Interactive label generator.">
                        <x-form.tag-input />
                    </x-ui.card-pro>

                    <x-ui.card-pro title="Customer Feedback" description="NPS and emoji rating.">
                        <x-form.nps-rating />
                    </x-ui.card-pro>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 3: AUTOMATION BUILDER & FILE DROPZONE -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
        <div class="lg:col-span-7">
            <x-ui.card-pro 
                title="Workflow Automation Builder" 
                description="Set up automated actions based on specific trigger conditions."
            >
                <x-form.rule-builder />
            </x-ui.card-pro>
        </div>

        <div class="lg:col-span-5">
            <x-ui.card-pro 
                title="Upload Project Assets" 
                description="Drag & drop asset documents, designs, or zip archives."
            >
                <x-form.file-dropzone />
            </x-ui.card-pro>
        </div>
    </div>

    <!-- ROW 4: TASK EDITOR & PAYMENT REQUEST FORM -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
        <!-- Task Title & Rich Text Editor (7 cols) -->
        <div class="lg:col-span-7">
            <x-ui.card-pro 
                title="Project Task & Notes" 
                stepBadge="Editor"
                description="Compose rich task documentation with markdown & WYSIWYG controls."
            >
                <div class="space-y-4">
                    <x-form.input-pro 
                        label="Task Title" 
                        name="task_title" 
                        value="Redesign SaaS Component Library" 
                        suffix="pin"
                    />

                    <x-form.rich-editor 
                        label="Task Description" 
                        name="task_desc" 
                        value="<p>Review the whole <strong>SaaS UI Kit</strong> components to ensure design parity in clean white mode.</p>"
                    />
                </div>
            </x-ui.card-pro>
        </div>

        <!-- Payment Request with Contact Picker (5 cols) -->
        <div class="lg:col-span-5">
            <x-ui.card-pro 
                title="Payment Request" 
                stepBadge="ACH / Wire"
                description="Create secure payment requests with recipient contact selector."
            >
                <div class="space-y-4">
                    <x-form.contact-picker 
                        label="Send Payment Request to" 
                        name="payment_contact_id" 
                    />

                    <div class="grid grid-cols-2 gap-3">
                        <x-form.input-pro 
                            label="Amount (USD)" 
                            prefix="$" 
                            type="number" 
                            value="1250.00" 
                        />
                        <x-form.input-pro 
                            label="Due Date" 
                            value="Nov 15, 2026" 
                        />
                    </div>

                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200/70 text-emerald-900 text-[12px] font-medium flex items-center gap-2">
                        <i data-lucide="alarm-clock" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                        <span>Secure payment link valid for 30 days</span>
                    </div>

                    <button type="button" class="w-full py-2.5 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-[13px] font-medium shadow-btn-coral transition">
                        Request a Payment
                    </button>
                </div>
            </x-ui.card-pro>
        </div>
    </div>

    <!-- ROW 5: ENTERPRISE DATA TABLE WITH FLOATING BULK BANNER (WHITE THEME) -->
    <div x-data="{ selectedRows: [1, 2] }" class="relative">
        <x-table.pro-table 
            title="Team Members" 
            subtitle="Manage your team members, permissions, and API usage."
            :tabs="['All Members', 'Active', 'Pending', 'Archived']"
            activeTab="All Members"
            searchPlaceholder="Search team members..."
        >
            <x-slot:actions>
                <button type="button" class="h-9 px-3 rounded-xl border border-gray-200 hover:bg-gray-50 text-gray-700 text-[12.5px] font-medium inline-flex items-center gap-2 transition shadow-btn-light">
                    <i data-lucide="list-filter" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Filters</span>
                </button>
                <button type="button" class="h-9 px-3.5 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-[12.5px] font-medium shadow-btn-coral transition inline-flex items-center gap-1.5">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Invite</span>
                </button>
            </x-slot:actions>

            <!-- Table Rows -->
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="text-[11.5px] font-semibold text-gray-400 border-b border-gray-100 bg-gray-50/50">
                        <th class="py-3 px-5 w-10">
                            <input 
                                type="checkbox" 
                                @change="selectedRows = $event.target.checked ? [1,2,3,4] : []"
                                :checked="selectedRows.length === 4"
                                class="rounded text-brand-500 accent-[#f2633a] w-3.5 h-3.5 cursor-pointer"
                            >
                        </th>
                        <th class="py-3 px-3">Name</th>
                        <th class="py-3 px-3">Role</th>
                        <th class="py-3 px-3">Status</th>
                        <th class="py-3 px-3 text-right">Actions / Month</th>
                        <th class="py-3 px-5 text-right">Settings</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-[13px]">
                    @foreach($dummyMembers as $member)
                        <tr class="hover:bg-gray-50/70 transition">
                            <td class="py-3.5 px-5">
                                <input 
                                    type="checkbox" 
                                    :value="{{ $member['id'] }}"
                                    x-model="selectedRows"
                                    class="rounded text-brand-500 accent-[#f2633a] w-3.5 h-3.5 cursor-pointer"
                                >
                            </td>
                            <td class="py-3.5 px-3">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $member['avatar'] }}" alt="{{ $member['name'] }}" class="w-8 h-8 rounded-full object-cover ring-1 ring-gray-200">
                                    <div>
                                        <div class="font-semibold text-gray-900 leading-tight">{{ $member['name'] }}</div>
                                        <div class="text-[11.5px] text-gray-400">{{ $member['email'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="text-[12px] font-medium text-gray-700">{{ $member['role'] }}</span>
                            </td>
                            <td class="py-3.5 px-3">
                                @if($member['status'] === 'Active')
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-600 border border-emerald-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                    </span>
                                @elseif($member['status'] === 'Pending')
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-600 border border-amber-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Pending
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium bg-gray-100 text-gray-600">
                                        Archived
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-right font-medium text-gray-700">
                                {{ $member['actions'] }}
                            </td>
                            <td class="py-3.5 px-5 text-right">
                                <button type="button" class="p-1 rounded-lg text-gray-400 hover:text-gray-600 transition">
                                    <i data-lucide="more-horizontal" class="w-4 h-4"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Bulk Action Floating Banner (Pure White / Crisp Elevation) -->
            <x-slot:bulkActions>
                <div 
                    x-show="selectedRows.length > 0"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-10"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-10"
                    class="fixed bottom-6 left-1/2 transform -translate-x-1/2 z-40 flex items-center gap-4 bg-gray-900 text-white px-5 py-3 rounded-2xl shadow-2xl border border-gray-800 select-none"
                >
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full bg-brand-500 text-white flex items-center justify-center text-[10px] font-bold" x-text="selectedRows.length"></span>
                        <span class="text-[13px] font-medium">users selected</span>
                    </div>

                    <div class="w-px h-4 bg-gray-700"></div>

                    <div class="flex items-center gap-2">
                        <button type="button" class="px-3 py-1.5 rounded-lg text-[12px] font-medium bg-gray-800 hover:bg-gray-700 transition">
                            Export CSV
                        </button>
                        <button type="button" class="px-3 py-1.5 rounded-lg text-[12px] font-medium bg-red-500/20 text-red-300 hover:bg-red-500/30 transition">
                            Delete
                        </button>
                    </div>
                </div>
            </x-slot:bulkActions>
        </x-table.pro-table>
    </div>
</div>
