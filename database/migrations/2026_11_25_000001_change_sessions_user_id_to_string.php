<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aplikasi memakai primary key UUID untuk tabel sys_pengguna (guard auth),
 * sedangkan tabel sessions bawaan Laravel memakai user_id bigint. Di MySQL
 * nilai UUID terkoersi diam-diam menjadi 0, tetapi PostgreSQL menolak dengan
 * SQLSTATE 22P02 sehingga login gagal 500.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE sessions ALTER COLUMN user_id TYPE varchar(255) USING user_id::varchar');

            return;
        }

        Schema::table('sessions', function (Blueprint $table) {
            $table->string('user_id', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE sessions ALTER COLUMN user_id TYPE bigint USING NULL::bigint');

            return;
        }

        Schema::table('sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
    }
};
