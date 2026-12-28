@php
    $cfg = \App\Support\SeoSitus::analyticsConfig();
    $warna = \App\Support\SeoSitus::themeColor();
@endphp
@if ($cfg['consent_mode'] && \App\Support\SeoSitus::analyticsAktif())
{{-- Pita konsensus analitik (FR-AN-4). Dipasang di body: markup konsensus tidak valid di <head>.
     Pilihan pengunjung disimpan di localStorage supaya tidak ada churn sesi/database. --}}
<div id="kormi-konsensus" class="fixed inset-x-0 z-50 hidden p-3 sm:p-4" role="region"
     aria-label="Konsensus analitik">
    {{-- Posisi ditulis sebagai CSS inline, bukan kelas `bottom-[70px]`: komponen ini kini
         dipakai 4 layout dengan bundel CSS berbeda, dan kelas arbitrer itu bisa belum
         ter-compile pada bundel selain portal (B4). --}}
    <style>#kormi-konsensus { bottom: 70px; } @media (min-width: 768px) { #kormi-konsensus { bottom: 16px; } }</style>
    <div class="mx-auto max-w-3xl border border-zinc-200 dark:border-forest-border bg-white dark:bg-forest-card p-4 shadow-sm sm:shadow">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
            <p class="text-[13px] leading-5 text-zinc-600 dark:text-slate-300">
                Portal ini memakai Google Analytics untuk mengukur halaman yang dibaca dan memperbaiki isi berita.
                Data hanya dikirim bila Anda menyetujui. Pilihan dapat diubah kapan saja.
            </p>
            <div class="flex shrink-0 items-center gap-2">
                <button type="button" id="kormi-konsensus-tolak"
                        class="h-9 border border-zinc-200 px-3 text-[13px] font-medium text-zinc-600 hover:bg-zinc-50">
                    Tolak
                </button>
                <button type="button" id="kormi-konsensus-terima"
                        class="h-9 px-3 text-[13px] font-medium text-white" style="background-color: {{ $warna }}">
                    Terima
                </button>
            </div>
        </div>
    </div>
</div>
<script>
    (function () {
        var kunci = 'kormi_analytics_konsen';
        var kotak = document.getElementById('kormi-konsensus');
        if (!kotak) { return; }

        var pilih = null;
        try { pilih = localStorage.getItem(kunci); } catch (e) {}

        function kabarkan(nilai) {
            if (typeof window.kormiSetujuiAnalitik === 'function') {
                window.kormiSetujuiAnalitik(nilai === 'terima');
            }
        }

        if (pilih === 'terima' || pilih === 'tolak') {
            kabarkan(pilih);
            return;
        }

        // Muncul setelah pembaca sempat melihat isi halaman.
        window.setTimeout(function () { kotak.classList.remove('hidden'); }, 1200);

        document.getElementById('kormi-konsensus-terima').addEventListener('click', function () {
            try { localStorage.setItem(kunci, 'terima'); } catch (e) {}
            kabarkan('terima');
            kotak.classList.add('hidden');
        });

        document.getElementById('kormi-konsensus-tolak').addEventListener('click', function () {
            try { localStorage.setItem(kunci, 'tolak'); } catch (e) {}
            kabarkan('tolak');
            kotak.classList.add('hidden');
        });
    })();
</script>
@endif
