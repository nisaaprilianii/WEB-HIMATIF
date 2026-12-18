<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periodes')->restrictOnDelete();
            $table->foreignId('departemen_id')->nullable()->constrained('departemens')->restrictOnDelete();
            $table->foreignId('ketua_pelaksana_id')->nullable()->constrained('pengurus')->nullOnDelete();
            $table->string('nama');
            $table->string('slug')->unique();
            $table->string('kategori', 50)->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('lokasi')->nullable();
            $table->unsignedInteger('target_peserta')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('dibatalkan')->default(false);
            $table->string('visibilitas', 20)->default('draft')->index(); // draft | internal | terbit
            $table->timestamp('diterbitkan_at')->nullable();
            $table->string('thumbnail')->nullable();                      // disk "public"
            $table->string('tautan_dokumentasi', 500)->nullable();
            $table->string('tautan_pendaftaran', 500)->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['periode_id', 'tanggal_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_kerjas');
    }
};