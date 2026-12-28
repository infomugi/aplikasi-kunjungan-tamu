<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('portal_laporan_wa_chat')) {
            Schema::create('portal_laporan_wa_chat', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('nomor_whatsapp', 30)->index();
                $table->string('nama_kontak', 100)->nullable();
                $table->string('push_name', 100)->nullable();
                $table->string('status', 20)->default('aktif');
                $table->boolean('bot_aktif')->default(true);
                $table->uuid('laporan_id')->nullable()->index();
                $table->text('resume')->nullable();
                $table->json('data_terkumpul')->nullable();
                $table->timestamp('terakhir_pesan_pada')->nullable();
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('portal_laporan_wa_pesan')) {
            Schema::create('portal_laporan_wa_pesan', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('chat_id')->index();
                $table->string('arah', 10);
                $table->string('tipe', 30)->default('teks');
                $table->longText('isi')->nullable();
                $table->json('payload')->nullable();
                $table->string('wa_message_id', 120)->nullable()->unique();
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (Schema::hasTable('portal_laporan_warga')) {
            if (! Schema::hasColumn('portal_laporan_warga', 'sumber')) {
                Schema::table('portal_laporan_warga', function (Blueprint $table) {
                    $table->string('sumber', 20)->default('form')->index()->after('status');
                });
            }

            if (! Schema::hasColumn('portal_laporan_warga', 'wa_chat_id')) {
                Schema::table('portal_laporan_warga', function (Blueprint $table) {
                    $table->uuid('wa_chat_id')->nullable()->index()->after('sumber');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('portal_laporan_warga')) {
            foreach (['wa_chat_id', 'sumber'] as $kolom) {
                if (Schema::hasColumn('portal_laporan_warga', $kolom)) {
                    Schema::table('portal_laporan_warga', function (Blueprint $table) use ($kolom) {
                        $table->dropColumn($kolom);
                    });
                }
            }
        }

        Schema::dropIfExists('portal_laporan_wa_pesan');
        Schema::dropIfExists('portal_laporan_wa_chat');
    }
};
