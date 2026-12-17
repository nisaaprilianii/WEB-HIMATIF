<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rapats', function (Blueprint $table) {
            // Kegiatan/proker yang dibahas rapat ini (mis. "IT HOLIC 2026"); dipakai judul & nomor urut berita acara.
            $table->string('nama_kegiatan', 150)->nullable()->after('judul')->index();
        });
    }

    public function down(): void
    {
        Schema::table('rapats', function (Blueprint $table) {
            $table->dropColumn('nama_kegiatan');
        });
    }
};