<?php

namespace Tests\Feature\Marketing;

use App\Livewire\Backend\Marketing\MarketingKontak;
use App\Livewire\Backend\Marketing\MarketingPanel;
use App\Models\Marketing\Kontak;
use App\Services\Marketing\MarketingState;
use Illuminate\Support\Facades\DB;
use Livewire;

/**
 * Keputusan D2: modul marketing harus jalan di MySQL lokal DAN di Postgres/Neon
 * produksi. Dua lapis pemeriksaan:
 *
 *  1. Lapis statis — tidak boleh ada konstruk SQL khusus MySQL di seluruh kode
 *     marketing (komentar/docblock diabaikan, jadi komentar yang menyebut
 *     `payload->x` tidak dianggap pelanggaran).
 *  2. Lapis perilaku — query yang sama benar-benar dieksekusi pada driver uji
 *     (SQLite) dan menghasilkan angka yang tepat, termasuk filter JSON,
 *     agregasi `selectRaw`, dan increment berkondisi untuk klaim atomik.
 */
class PortabilitasSqlTest extends MarketingTestCase
{
    /** Berkas yang termasuk lingkup marketing. */
    private function sumber(string $pola = '*.php'): array
    {
        $set = [
            'app/Livewire/Backend/Marketing/'.$pola,
            'app/Services/Marketing/'.$pola,
            'app/Services/WhatsappMarketing*'.$pola,
            'app/Models/Marketing/'.$pola,
            'app/Support/Marketing*'.$pola,
            'app/Jobs/*Marketing*'.$pola,
            'app/Jobs/ProsesWebhookWhatsappJob.'.$pola,
            'app/Console/Commands/Marketing*'.$pola,
            'app/Http/Controllers/Backend/MarketingDownloadController.'.$pola,
            'resources/views/livewire/backend/marketing/'.$pola,
        ];

        return collect($set)->flatMap(fn ($g) => glob(base_path($g)) ?: [])->values()->all();
    }

    /** Isi file tanpa komentar: token T_COMMENT/T_DOC_COMMENT dibuang. */
    private function kode(string $file): string
    {
        if (! str_ends_with($file, '.php')) {
            return (string) file_get_contents($file);
        }

        $hasil = '';
        foreach (token_get_all((string) file_get_contents($file)) as $token) {
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $hasil .= is_array($token) ? $token[1] : $token;
        }

        return $hasil;
    }

    /** Fragmen SQL mentah yang benar-benar dipakai (argumen fungsi raw). */
    private function fragmenRaw(array $files): array
    {
        $temuan = [];
        foreach ($files as $file) {
            if (! str_ends_with($file, '.php')) {
                continue;
            }
            preg_match_all(
                "/(?:selectRaw|whereRaw|orderByRaw|havingRaw|DB::raw|DB::statement)\s*\(\s*(('|\")[^'\"]*\\2)/i",
                $this->kode($file),
                $cocok,
                PREG_SET_ORDER
            );
            foreach ($cocok as $c) {
                $temuan[basename($file).'|'.$c[1]] = trim($c[1], "'\"");
            }
        }

        return $temuan;
    }

    public function test_lingkup_pemindaian_pengalaman_bukan_kosong(): void
    {
        $files = $this->sumber();
        // Tanpa asersi ini, satu path yang salah membuat seluruh scan "lulus"
        // tanpa memeriksa apa pun.
        $this->assertGreaterThanOrEqual(30, count($files), 'Daftar berkas marketing terlalu kecil: pemindaian tidak membuktikan apa-apa.');
        $this->assertNotEmpty($this->fragmenRaw($files), 'Ekstraksi SQL mentah harus menemukan pemanggilan selectRaw/DB::raw yang ada.');
    }

    public function test_tidak_ada_konstruk_sql_khusus_mysql(): void
    {
        $pola = [
            'JSON_EXTRACT' => '/\bJSON_EXTRACT\s*\(/i',
            'operator ->>' => '/->>/',
            'path JSON di string' => "/['\"][a-z_]+->>?[a-z_*]/i",
            'IFNULL' => '/\bIFNULL\s*\(/i',
            'GROUP_CONCAT' => '/\bGROUP_CONCAT\s*\(/i',
            'DATE_FORMAT' => '/\bDATE_FORMAT\s*\(/i',
            'STR_TO_DATE' => '/\bSTR_TO_DATE\s*\(/i',
            'UNIX_TIMESTAMP' => '/\bUNIX_TIMESTAMP\s*\(/i',
            'ON DUPLICATE KEY' => '/\bON\s+DUPLICATE\s+KEY\b/i',
            'CAST AS JSON' => '/\bAS\s+JSON\b/i',
            'LIMIT a,b' => '/\bLIMIT\s+\d+\s*,\s*\d+/i',
            'identifier backtick' => '/`[a-z_]+`/i',
            'INTERVAL literal' => "/\bINTERVAL\s+\d+\s+(DAY|HOUR|MINUTE|SECOND)\b/i",
        ];

        foreach ($this->sumber() as $file) {
            $kode = $this->kode($file);
            foreach ($pola as $nama => $re) {
                $this->assertDoesNotMatchRegularExpression(
                    $re,
                    $kode,
                    'Konstruk khusus MySQL ('.$nama.') ditemukan di '.str_replace(base_path().'/', '', $file).' — melanggar keputusan D2.'
                );
            }
        }
    }

    public function test_setiap_sql_mentah_termasuk_himpunan_portabel(): void
    {
        $set = '/^(?:[a-z_]+,\s*)*count\(\*\)\s+as\s+[a-z_]+$|^[a-z_.]+\s*\+\s*1$/i';
        foreach ($this->fragmenRaw($this->sumber()) as $dimana => $sql) {
            $this->assertMatchesRegularExpression($set, $sql, 'SQL mentah di luar himpunan portabel: '.$dimana);
        }
    }

    public function test_skema_migration_hanya_memakai_schema_builder(): void
    {
        foreach (glob(base_path('database/migrations/*marketing*.php')) ?: [] as $file) {
            $kode = $this->kode($file);
            foreach (['/->after\s*\(/', '/ENGINE\s*=/i', '/\benum\s*\(/i', '/\btinyint\b/i', '/DB::(statement|unprepared)\s*\(/i', '/\bFULLTEXT\b/i'] as $re) {
                $this->assertDoesNotMatchRegularExpression($re, $kode, 'DDL khusus MySQL di '.basename($file).' (D2).');
            }
        }
    }

    public function test_filter_tag_json_terpakai_benar_di_driver_uji(): void
    {
        $ini = $this->kontak(['tag' => ['humas', 'pendidikan'], 'wilayah' => 'Kabupaten A']);
        $lain = $this->kontak(['tag' => ['kesehatan'], 'wilayah' => 'Kabupaten B']);

        $this->assertSame([$ini->id], Kontak::whereJsonContains('tag', 'humas')->pluck('id')->all(),
            'whereJsonContains harus berisi tepat satu baris di driver '.DB::getDriverName().'.');
        $this->assertSame([], Kontak::whereJsonContains('tag', 'tidak-ada')->pluck('id')->all(),
            'Tag yang tidak dipakai tidak boleh ikut terambil.');

        // Jalur UI: filter komponen memakai query builder yang sama.
        $q = Livewire::actingAs($this->editor())->test(MarketingKontak::class)->set('tag', 'kesehatan')->instance()->query();
        $this->assertSame([$lain->id], $q->pluck('id')->all(), 'Filter tag pada tabel kontak harus memakai jalur portabel yang sama.');
    }

    public function test_agregasi_dan_heartbeat_terbaca_di_driver_uji(): void
    {
        $this->siapkan();
        // Ringkasan memanggil selectRaw('status, count(*) as jumlah') + groupBy
        // pada tiga tabel, plus MarketingState::umur() (diff timestamp).
        Livewire::actingAs($this->editor())->test(MarketingPanel::class)->assertOk()->assertSee('Ringkasan');

        MarketingState::tulis(MarketingState::DENYUT_PEKERJA);
        // `umur()` memakai ceil(), jadi tulisan baru selalu 0–1 detik.
        $this->assertLessThanOrEqual(1, MarketingState::umur(MarketingState::DENYUT_PEKERJA),
            'Umur heartbeat dihitung dari kolom waktu driver ('.DB::getDriverName().').');
        $this->assertTrue(MarketingState::pekerjaHidup());

        // Selisih dibaca dari kolom waktu DB (keputusan D4), bukan dari cache.
        $this->travel(120)->seconds();
        $this->assertGreaterThanOrEqual(119, MarketingState::umur(MarketingState::DENYUT_PEKERJA), 'Denyut basi harus terbaca menua.');
        $this->assertFalse(MarketingState::pekerjaHidup(), 'Denyut basi berarti pekerja mati sehingga fallback inline aktif.');
        $this->travelBack();
    }

    public function test_increment_berkondisi_untuk_klaim_atomik_berjalan(): void
    {
        $this->assertNull(MarketingState::baca('tidak-ada'), 'Status belum pernah ditulis harus null.');

        $this->assertTrue(MarketingState::klaimKuota(3), 'Klaim kuota (increment berkondisi) harus sukses di driver '.DB::getDriverName().'.');
        $this->assertSame(1, MarketingState::kuota(3)['pakai'], 'Kolom `pakai` harus benar-benar naik lewat DB::raw, bukan lewat PHP.');
        $this->assertSame(2, MarketingState::kuota(3)['sisa']);

        MarketingState::klaimKuota(3);
        MarketingState::klaimKuota(3);
        $this->assertFalse(MarketingState::klaimKuota(3), 'Slot keempat melewati batas dan tidak boleh terklaim.');

        // klaimJarak: baris belum pernah terkirim => slot diperoleh (null).
        $this->assertNull(MarketingState::klaimJarak(600), 'Klaim jarak pertama harus memperoleh slot.');
        $this->assertSame(600, MarketingState::klaimJarak(600), 'Kirim kedua dalam interval yang sama harus menunggu penuh.');
    }
}
