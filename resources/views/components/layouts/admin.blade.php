@php
    $cmsTemaLayout = \App\Models\Core\PengaturanSitus::temaLayout();
    $cmsTemaLayout = view()->exists('components.layouts.tema.' . $cmsTemaLayout) ? $cmsTemaLayout : 'basic';
@endphp

@include('components.layouts.tema.' . $cmsTemaLayout)
