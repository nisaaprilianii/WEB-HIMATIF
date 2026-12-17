<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->string('izin_status', 20)->nullable()->after('keterangan')->index(); // menunggu | disetujui | ditolak
            $table->string('bukti')->nullable()->after('izin_status');                   // disk "local" (privat)
            $table->timestamp('diajukan_at')->nullable()->after('bukti');
            $table->foreignId('diverifikasi_oleh')->nullable()->after('diajukan_at')->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable()->after('diverifikasi_oleh');
            $table->string('catatan_verifikasi')->nullable()->after('diverifikasi_at');
        });
    }

    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropIndex(['izin_status']);
            $table->dropConstrainedForeignId('diverifikasi_oleh');
            $table->dropColumn(['izin_status', 'bukti', 'diajukan_at', 'diverifikasi_at', 'catatan_verifikasi']);
        });
    }
};