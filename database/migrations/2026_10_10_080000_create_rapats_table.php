<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rapat internal pengurus. Tidak pernah tampil di halaman publik.
 * Peserta TIDAK disimpan di sini: dihitung dari jenis + departemen/divisi (lihat Rapat::pesertaPengurus()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rapats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained()->restrictOnDelete();
            $table->string('jenis', 20)->index();                 // enum JenisRapat
            $table->foreignId('departemen_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('divisi_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('judul', 150);
            $table->text('deskripsi')->nullable();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('lokasi')->nullable();
            $table->string('tautan_online')->nullable();
            $table->string('status', 20)->default('dijadwalkan')->index(); // enum StatusRapat
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['periode_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapats');
    }
};