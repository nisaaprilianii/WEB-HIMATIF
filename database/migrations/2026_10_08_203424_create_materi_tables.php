<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mata_kuliahs', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->unsignedTinyInteger('semester');        // 1–8; semester materi ikut dari sini
            $table->timestamps();
        });

        Schema::create('materis', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: mata kuliah yang masih punya materi tidak bisa dihapus.
            $table->foreignId('mata_kuliah_id')->constrained()->restrictOnDelete();
            $table->string('judul', 150);
            $table->string('deskripsi', 500);
            $table->string('tahun_ajaran', 9)->index();     // "2025/2026"
            $table->string('dosen', 100)->nullable();
            $table->string('file_path');                    // disk PRIVATE (storage/app/private/materi)
            $table->string('file_nama');                    // nama asli, dipakai saat diunduh
            $table->string('file_tipe', 5);                 // pdf | ppt | pptx
            $table->unsignedInteger('file_ukuran');         // byte
            $table->string('status', 10)->default('draft');
            $table->timestamp('diterbitkan_at')->nullable(); // diisi saat pertama kali Published
            $table->unsignedInteger('jumlah_unduh')->default(0);
            $table->foreignId('penulis_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'diterbitkan_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materis');
        Schema::dropIfExists('mata_kuliahs');
    }
};
