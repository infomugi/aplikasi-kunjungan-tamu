@props([
    'title' => 'Team Members',
    'subtitle' => 'Manage your team members, permissions, and API usage.',
    'tabs' => ['All Members', 'Active', 'Pending', 'Archived'],
    'activeTab' => 'All Members',
    'searchPlaceholder' => 'Search users...',
    'actions' => null,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div class="{{ $hp ? 'bg-white rounded-2xl border border-gray-200/90 shadow-[0_1px_3px_rgba(0,0,0,0.02)]' : 'ui-card bg-white rounded-[22px] shadow-card border border-gray-100' }} overflow-hidden relative">
    
    <!-- Table Header & Toolbars -->
    <div class="pt-5 px-5 flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div>
                <h2 class="{{ $hp ? 'text-[15px] font-semibold text-hpanel-text' : 'text-[17px] font-semibold text-gray-900' }}">{{ $title }}</h2>
                @if($subtitle)
                    <p class="{{ $hp ? 'text-[12px] text-hpanel-muted mt-0.5 font-normal' : 'text-[12px] text-gray-500 mt-0.5' }}">{{ $subtitle }}</p>
                @endif
            </div>
            
            <div class="flex items-center gap-3">
                <!-- Search Bar -->
                <div class="relative flex items-center">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-gray-400 absolute left-3"></i>
                    <input 
                        type="text" 
                        placeholder="{{ $searchPlaceholder }}" 
                        {{ $attributes->wire('model') }}
                        class="w-full sm:w-56 h-9 pl-8 pr-3 text-[12.5px] border rounded-xl text-gray-800 placeholder-gray-400 focus:outline-none transition {{ $hp ? 'bg-white border-gray-200/90 text-hpanel-text focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'bg-gray-50/80 border-gray-200/80 focus:border-brand-500 focus:bg-white' }}"
                    >
                </div>

                @if($actions)
                    {{ $actions }}
                @endif
            </div>
        </div>

        <!-- View Tabs -->
        @if(!empty($tabs))
            <div class="{{ $hp ? 'border-gray-100 text-[12.5px] text-hpanel-muted' : 'border-gray-100 text-[13px] text-gray-500' }} flex items-center gap-6 border-b font-medium overflow-x-auto">
                @foreach($tabs as $tab)
                    @php
                        $isActive = $activeTab === $tab;
                        $tabClass = $hp
                            ? ($isActive ? 'border-hpanel-purple text-hpanel-purple font-semibold' : 'border-transparent hover:text-hpanel-text')
                            : ($isActive ? 'border-brand-500 text-brand-500 font-semibold' : 'border-transparent hover:text-gray-900');
                    @endphp
                    <button 
                        type="button" 
                        class="pb-3 border-b-2 transition whitespace-nowrap {{ $tabClass }} relative top-[1px]"
                    >
                        {{ $tab }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Table Body Slot -->
    <div class="overflow-x-auto">
        {{ $slot }}
    </div>

    <!-- Floating Bulk Banner Slot -->
    {{ $bulkActions ?? '' }}
</div>
