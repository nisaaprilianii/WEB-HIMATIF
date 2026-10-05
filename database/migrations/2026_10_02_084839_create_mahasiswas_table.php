<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel mahasiswa.
 *
 * Keterangan mahasiswa tidak diisi manual, tetapi DITURUNKAN dari sertifikat PEKMAT:
 *   sertifikat disetujui admin → "Anggota Aktif", selain itu → "Mahasiswa TIF".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswas', function (Blueprint $table) {
            $table->id();
            $table->string('nim', 20)->unique();
            $table->string('nama');
            $table->unsignedSmallInteger('angkatan')->index();
            $table->string('kelas', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('whatsapp', 20)->nullable();

            // Sertifikat PEKMAT beserta status verifikasinya.
            $table->string('sertifikat_pekmat')->nullable();
            $table->string('sertifikat_status', 20)->nullable()->index();
            $table->string('sertifikat_catatan')->nullable();
            $table->foreignId('sertifikat_diverifikasi_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('sertifikat_diverifikasi_at')->nullable();

            // Terisi saat pendaftaran akun disetujui. Satu mahasiswa = maksimal satu akun.
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswas');
    }
};
