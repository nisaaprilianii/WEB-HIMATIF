<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F4: Data BPH. Satu baris = satu mahasiswa menjabat di satu periode.
 * Hak masuk dashboard pengurus DITURUNKAN dari tabel ini (bukan dari users.role).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengurus')) {
            Schema::create('pengurus', function (Blueprint $table) {
                $table->id();
                // restrictOnDelete: periode/mahasiswa/departemen/divisi yang masih punya pengurus tidak bisa dihapus.
                $table->foreignId('periode_id')->constrained()->restrictOnDelete();
                $table->foreignId('mahasiswa_id')->constrained()->restrictOnDelete();
                $table->string('jabatan', 30)->index();
                $table->foreignId('departemen_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('divisi_id')->nullable()->constrained()->restrictOnDelete();
                $table->string('foto')->nullable();             // path di disk public
                $table->boolean('is_aktif')->default(true);     // "Tidak Aktif" = mundur/diganti di tengah periode
                $table->timestamps();

                $table->unique(['periode_id', 'mahasiswa_id']); // satu orang satu jabatan per periode
            });
        }

        // Role "pengurus" dihapus dari aplikasi (lihat UserRole). Akun lama dikembalikan ke mahasiswa.
        if (Schema::hasColumn('users', 'role')) {
            DB::table('users')->where('role', 'pengurus')->update(['role' => 'mahasiswa']);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengurus');
    }
};
