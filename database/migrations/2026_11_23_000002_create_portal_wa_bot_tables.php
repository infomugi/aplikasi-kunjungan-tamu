<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('portal_wa_bot')) {
            Schema::create('portal_wa_bot', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('kunci', 40)->unique();
                $table->string('nama', 100);
                $table->string('tipe', 20)->default('laporan')->index();
                $table->boolean('aktif')->default(true)->index();
                $table->string('kata_pemicu', 100);
                $table->text('sapaan')->nullable();
                $table->longText('system_prompt');
                $table->string('model_chat', 150)->nullable();
                $table->string('model_resume', 150)->nullable();
                $table->unsignedSmallInteger('maks_riwayat')->default(16);
                $table->unsignedSmallInteger('timeout_jam')->default(24);
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (Schema::hasTable('portal_laporan_wa_chat')) {
            if (! Schema::hasColumn('portal_laporan_wa_chat', 'bot_id')) {
                Schema::table('portal_laporan_wa_chat', function (Blueprint $table) {
                    $table->uuid('bot_id')->nullable()->index()->after('nomor_whatsapp');
                });
            }

            if (! Schema::hasColumn('portal_laporan_wa_chat', 'berita_id')) {
                Schema::table('portal_laporan_wa_chat', function (Blueprint $table) {
                    $table->uuid('berita_id')->nullable()->index()->after('laporan_id');
                });
            }
        }

        $pengaturan = collect();

        if (Schema::hasTable('sys_pengaturan_situs')) {
            $pengaturan = DB::table('sys_pengaturan_situs')
                ->whereIn('kunci_pengaturan', [
                    'wa_bot_pemicu',
                    'wa_bot_sapaan',
                    'wa_bot_system_prompt',
                    'wa_bot_maks_riwayat',
                    'wa_bot_timeout_jam',
                ])
                ->pluck('nilai_pengaturan', 'kunci_pengaturan');
        }

        $idLapor = $this->pastikanBot(
            'lapor',
            [
                'nama' => 'Bot Lapor Warga',
                'tipe' => 'laporan',
                'kata_pemicu' => (string) ($pengaturan->get('wa_bot_pemicu') ?: 'lapor'),
                'sapaan' => (string) ($pengaturan->get('wa_bot_sapaan') ?: config('whatsapp_bot.bawaan.laporan.sapaan', '')),
                'system_prompt' => (string) ($pengaturan->get('wa_bot_system_prompt') ?: config('whatsapp_bot.bawaan.laporan.system_prompt', '')),
                'maks_riwayat' => max(4, (int) ($pengaturan->get('wa_bot_maks_riwayat') ?: 16)),
                'timeout_jam' => max(1, (int) ($pengaturan->get('wa_bot_timeout_jam') ?: 24)),
                'urutan' => 0,
            ]
        );

        $this->pastikanBot(
            'berita',
            [
                'nama' => 'Bot Berita Warga',
                'tipe' => 'berita',
                'kata_pemicu' => 'berita',
                'sapaan' => (string) config('whatsapp_bot.bawaan.berita.sapaan', ''),
                'system_prompt' => (string) config('whatsapp_bot.bawaan.berita.system_prompt', ''),
                'maks_riwayat' => 16,
                'timeout_jam' => 24,
                'urutan' => 1,
            ]
        );

        if ($idLapor !== null && Schema::hasTable('portal_laporan_wa_chat')) {
            DB::table('portal_laporan_wa_chat')
                ->whereNull('bot_id')
                ->update(['bot_id' => $idLapor]);
        }
    }

    /**
     * Buat bot bila belum ada; kembalikan ID bot.
     */
    protected function pastikanBot(string $kunci, array $data): ?string
    {
        $ada = DB::table('portal_wa_bot')->where('kunci', $kunci)->first();

        if ($ada !== null) {
            return is_string($ada->id) ? $ada->id : (string) $ada->id;
        }

        $id = (string) Str::uuid();

        DB::table('portal_wa_bot')->insert([
            'id' => $id,
            'kunci' => $kunci,
            'nama' => mb_substr((string) ($data['nama'] ?? $kunci), 0, 100),
            'tipe' => (string) ($data['tipe'] ?? 'laporan'),
            'aktif' => true,
            'kata_pemicu' => mb_substr((string) ($data['kata_pemicu'] ?? $kunci), 0, 100),
            'sapaan' => (string) ($data['sapaan'] ?? ''),
            'system_prompt' => (string) ($data['system_prompt'] ?? ''),
            'model_chat' => null,
            'model_resume' => null,
            'maks_riwayat' => max(4, (int) ($data['maks_riwayat'] ?? 16)),
            'timeout_jam' => max(1, (int) ($data['timeout_jam'] ?? 24)),
            'urutan' => max(0, (int) ($data['urutan'] ?? 0)),
            'dibuat_pada' => now(),
            'diperbarui_pada' => now(),
        ]);

        return $id;
    }

    public function down(): void
    {
        if (Schema::hasTable('portal_laporan_wa_chat')) {
            foreach (['berita_id', 'bot_id'] as $kolom) {
                if (Schema::hasColumn('portal_laporan_wa_chat', $kolom)) {
                    Schema::table('portal_laporan_wa_chat', function (Blueprint $table) use ($kolom) {
                        $table->dropColumn($kolom);
                    });
                }
            }
        }

        Schema::dropIfExists('portal_wa_bot');
    }
};
