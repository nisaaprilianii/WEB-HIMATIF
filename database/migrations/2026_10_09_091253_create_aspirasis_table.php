<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aspirasis', function (Blueprint $table) {
            $table->id();
            // Akun pengirim. Akun dihapus → aspirasi tetap ada (identitas di bawah adalah salinan).
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nama');
            $table->string('nim', 50);
            $table->string('kelas', 100)->nullable();
            $table->string('jenis', 50)->index();              // key dari config('himatif.jenis_aspirasi')
            $table->string('judul');
            $table->text('isi');
            $table->string('status', 10)->default('baru')->index();
            // Disposisi ke departemen (opsional). Departemen dihapus → disposisi kosong.
            $table->foreignId('departemen_id')->nullable()->constrained('departemens')->nullOnDelete();
            $table->text('tanggapan')->nullable();             // terlihat oleh pengirim di Profil Saya
            $table->foreignId('ditanggapi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditanggapi_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aspirasis');
    }
};
