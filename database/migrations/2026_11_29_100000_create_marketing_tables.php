<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function timestamps(Blueprint $table): void
    {
        $table->timestamp('dibuat_pada')->nullable();
        $table->timestamp('diperbarui_pada')->nullable();
    }

    public function up(): void
    {
        Schema::create('portal_marketing_kontak', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('nama', 150); $t->string('jabatan', 150); $t->string('instansi', 200);
            $t->string('nomor_whatsapp', 30)->unique(); $t->string('sapaan', 20)->nullable();
            $t->string('wilayah', 150)->nullable()->index(); $t->json('tag')->nullable();
            $t->string('sumber', 200); $t->text('catatan')->nullable();
            $t->string('status', 25)->default('aktif')->index();
            $t->string('kelayakan', 25)->default('belum_ditinjau')->index();
            $t->text('alasan_penghentian')->nullable(); $t->timestamp('dihentikan_pada')->nullable();
            $t->timestamp('terakhir_penawaran_pada')->nullable();
            $t->uuid('penerima_aktif_id')->nullable()->index();
            $this->timestamps($t);
        });
        Schema::create('portal_marketing_paket', function (Blueprint $t) {
            $t->uuid('id')->primary(); $t->string('nama', 150); $t->string('jenis', 15);
            $t->unsignedBigInteger('harga')->default(0); $t->text('deskripsi'); $t->text('manfaat');
            $t->text('persyaratan'); $t->text('ketentuan'); $t->string('estimasi', 200);
            $t->json('contoh_berita')->nullable(); $t->string('status', 15)->default('aktif')->index();
            $this->timestamps($t);
        });
        Schema::create('portal_marketing_kampanye', function (Blueprint $t) {
            $t->uuid('id')->primary(); $t->string('nama', 150); $t->text('tujuan');
            $t->foreignUuid('paket_id')->index()->constrained('portal_marketing_paket')->restrictOnDelete();
            $t->json('snapshot')->nullable(); $t->json('templates'); $t->json('kontak_ids');
            $t->timestamp('jadwal')->nullable(); $t->string('status', 20)->default('draft')->index();
            $t->foreignUuid('dibuat_oleh')->nullable()->index()->constrained('sys_pengguna')->nullOnDelete();
            $t->foreignUuid('diaktifkan_oleh')->nullable()->index()->constrained('sys_pengguna')->nullOnDelete();
            $t->timestamp('diaktifkan_pada')->nullable(); $this->timestamps($t);
        });
        Schema::create('portal_marketing_penerima', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('kampanye_id')->index()->constrained('portal_marketing_kampanye')->restrictOnDelete();
            $t->foreignUuid('kontak_id')->index()->constrained('portal_marketing_kontak')->restrictOnDelete();
            $t->json('identitas'); $t->string('tahap', 30)->default('baru');
            $t->string('status', 20)->default('aktif')->index();
            $t->foreignUuid('chat_id')->nullable()->unique()->constrained('portal_laporan_wa_chat')->restrictOnDelete();
            $t->foreignUuid('berita_id')->nullable()->index()->constrained('media_berita')->restrictOnDelete();
            $t->json('kesepakatan')->nullable(); $t->timestamp('tertarik_pada')->nullable();
            $t->timestamp('balasan_pertama_pada')->nullable(); $t->timestamp('konteks_sampai')->nullable();
            $t->boolean('perlu_admin')->default(false)->index(); $t->text('alasan_admin')->nullable();
            $t->unsignedInteger('versi_konteks')->default(1);
            $t->boolean('ai_aktif')->default(true); $t->boolean('followup_aktif')->default(true);
            $this->timestamps($t);
            $t->unique(['kampanye_id', 'kontak_id'], 'marketing_penerima_unik');
            $t->index(['kampanye_id', 'tahap']); $t->index(['kontak_id', 'dibuat_pada']);
        });
        Schema::table('portal_marketing_kontak', function (Blueprint $t) {
            $t->foreign('penerima_aktif_id')->references('id')->on('portal_marketing_penerima')->nullOnDelete();
        });
        Schema::create('portal_marketing_pengiriman', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('penerima_id')->index()->constrained('portal_marketing_penerima')->restrictOnDelete();
            $t->string('jenis', 25); $t->longText('isi'); $t->string('idempotency_key', 180)->unique();
            $t->string('status', 25)->default('menunggu'); $t->timestamp('dijadwalkan_pada');
            $t->timestamp('lease_sampai')->nullable(); $t->timestamp('diantrekan_pada')->nullable();
            $t->unsignedInteger('versi_konteks')->nullable(); $t->unsignedSmallInteger('percobaan')->default(0);
            $t->string('instance', 150)->nullable(); $t->string('provider_message_id', 120)->nullable()->index();
            $t->string('kesalahan', 250)->nullable(); $t->timestamp('accepted_at')->nullable();
            $t->timestamp('delivered_at')->nullable(); $t->timestamp('read_at')->nullable();
            $this->timestamps($t); $t->index(['status', 'dijadwalkan_pada']);
        });
        Schema::create('portal_wa_webhook_inbox', function (Blueprint $t) {
            $t->uuid('id')->primary(); $t->string('instance', 150); $t->string('event', 80);
            $t->string('dedup_key', 64); $t->json('payload')->nullable();
            $t->string('status', 20)->default('menunggu'); $t->unsignedSmallInteger('percobaan')->default(0);
            $t->timestamp('lease_sampai')->nullable(); $t->timestamp('diproses_pada')->nullable();
            $t->string('kesalahan', 250)->nullable(); $this->timestamps($t);
            $t->unique(['instance', 'dedup_key'], 'wa_inbox_dedup'); $t->index(['status', 'dibuat_pada']);
        });
        Schema::create('portal_marketing_aktivitas', function (Blueprint $t) {
            $t->uuid('id')->primary(); $t->string('jenis', 60);
            foreach (['kontak', 'kampanye', 'penerima'] as $relasi) {
                $t->foreignUuid($relasi.'_id')->nullable()->index()->constrained('portal_marketing_'.$relasi)->restrictOnDelete();
            }
            $t->foreignUuid('pelaku_id')->nullable()->index()->constrained('sys_pengguna')->nullOnDelete();
            $t->json('data')->nullable();
            $this->timestamps($t); $t->index('dibuat_pada');
        });

        // Kolom nyata pengganti jalur JSON `payload->...` (D2): wajib karena SQLite,
        // MySQL dan Postgres/Neon punya sintaks JSON path yang berbeda.
        Schema::table('portal_laporan_wa_pesan', function (Blueprint $t) {
            $t->uuid('marketing_pengiriman_id')->nullable()->index();
            $t->string('ai_status', 15)->nullable()->index();
        });

        // D4: kuota harian, jarak kirim, dan batas AI per kontak disimpan di DB agar
        // tahan flush cache. Klaim lewat increment berkondisi (atomik lintas worker).
        Schema::create('portal_marketing_kuota', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->date('hari');
            $t->string('kunci', 80)->default('');
            $t->unsignedInteger('pakai')->default(0);
            $t->timestamp('terkirim_pada')->nullable();
            $this->timestamps($t);
            $t->unique(['hari', 'kunci'], 'marketing_kuota_hari_kunci');
        });

        // D1 + §4: heartbeat pekerja/scheduler dan status gateway tahan-restart.
        Schema::create('portal_marketing_status', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('kunci', 80)->unique();
            $t->json('nilai')->nullable();
            $this->timestamps($t); $t->index('diperbarui_pada');
        });
    }

    public function down(): void
    {
        Schema::table('portal_laporan_wa_pesan', fn (Blueprint $t) => $t->dropColumn(['marketing_pengiriman_id', 'ai_status']));
        Schema::table('portal_marketing_kontak', fn (Blueprint $t) => $t->dropForeign(['penerima_aktif_id']));
        foreach (['status', 'kuota', 'aktivitas', 'pengiriman'] as $name) Schema::dropIfExists('portal_marketing_'.$name);
        Schema::dropIfExists('portal_wa_webhook_inbox');
        foreach (['penerima', 'kampanye', 'paket', 'kontak'] as $name) Schema::dropIfExists('portal_marketing_'.$name);
    }
};
