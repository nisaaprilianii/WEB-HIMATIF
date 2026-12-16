<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapat_id')->constrained()->restrictOnDelete();
            $table->foreignId('pengurus_id')->constrained('pengurus')->restrictOnDelete(); // riwayat absensi menahan penghapusan pengurus
            $table->string('status', 20);                     // enum StatusKehadiran
            $table->timestamp('waktu_absen')->nullable();
            $table->string('metode', 10)->default('qr');      // qr | manual | sistem
            $table->string('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['rapat_id', 'pengurus_id']);      // satu pengurus satu catatan per rapat
            $table->index('pengurus_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensis');
    }
};