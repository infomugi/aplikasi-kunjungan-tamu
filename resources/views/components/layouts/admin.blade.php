@php
    $cmsTemaLayout = \App\Models\Core\PengaturanSitus::temaLayout();
    $cmsTemaLayout = view()->exists('components.layouts.tema.' . $cmsTemaLayout) ? $cmsTemaLayout : 'basic';

    // Laporan berstatus baru = belum dibaca/ditindaklanjuti. Dipakai sebagai
    // penanda pada menu Laporan Warga di sidebar.
    $cmsJumlahLaporanBaru = \App\Models\Content\LaporanWarga::query()->baru()->count();
@endphp

@include('components.layouts.tema.' . $cmsTemaLayout)
