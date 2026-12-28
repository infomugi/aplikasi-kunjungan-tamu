@php
    $cfg = \App\Support\SeoSitus::analyticsConfig();
@endphp
@if (\App\Support\SeoSitus::analyticsAktif() && ! empty($cfg['id']))
{{-- Fragment gtag GA4 (FR-AN-2 / FR-AN-4). Tidak ada keluaran apa pun ketika nonaktif atau ID kosong. --}}
<script>
    (function () {
        var id = @js($cfg['id']);
        var hormatiDnt = @js($cfg['respect_dnt']);
        var consentMode = @js($cfg['consent_mode']);
        var kirimPageView = @js($cfg['send_page_view']);
        var anonimkan = @js($cfg['anonymize_ip']);

        var dnt = navigator.doNotTrack === '1' || window.doNotTrack === '1' || navigator.msDoNotTrack === '1';
        if (hormatiDnt && dnt) { return; }

        window.dataLayer = window.dataLayer || [];
        function gtag() { window.dataLayer.push(arguments); }
        window.gtag = window.gtag || gtag;

        var terpasang = false;
        function muat() {
            if (terpasang) { return; }
            terpasang = true;
            var skrip = document.createElement('script');
            skrip.async = true;
            skrip.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
            document.head.appendChild(skrip);
            gtag('js', new Date());
            gtag('config', id, {
                send_page_view: kirimPageView,
                anonymize_ip: anonimkan
            });
        }

        if (!consentMode) {
            muat();
            return;
        }

        gtag('consent', 'default', {
            analytics_storage: 'denied',
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
            wait_for_update: 500
        });

        var pilih = null;
        try { pilih = localStorage.getItem('kormi_analytics_konsen'); } catch (e) {}

        function setujui(boleh) {
            gtag('consent', 'update', {
                analytics_storage: boleh ? 'granted' : 'denied',
                ad_storage: boleh ? 'granted' : 'denied'
            });
            if (boleh) { muat(); }
        }

        // Dipanggil pita konsensus (x-analytics.consent) saat pengunjung memilih.
        window.kormiSetujuiAnalitik = setujui;

        if (pilih === 'terima') {
            setujui(true);
        }
    })();
</script>
@endif
