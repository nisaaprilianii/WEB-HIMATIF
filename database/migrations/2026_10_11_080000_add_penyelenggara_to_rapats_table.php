<?php

use App\Enums\Jabatan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Departemen penyelenggara rapat. null = Sekretaris Umum.
 * Menentukan siapa penulis utama berita acara.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rapats', function (Blueprint $table) {
            $table->foreignId('penyelenggara_id')->nullable()->after('departemen_id')
                ->constrained('departemens')->restrictOnDelete();
        });

        // Rapat Departemen: penyelenggaranya departemen itu sendiri.
        DB::table('rapats')->where('jenis', 'departemen')->update(['penyelenggara_id' => DB::raw('departemen_id')]);

        // Rapat Seluruh BPH lama yang dibuat Sekdep: ambil departemen pembuatnya pada periode rapat itu.
        $sekdep = Jabatan::SekretarisDepartemen->value;

        DB::table('rapats')->where('jenis', 'bph')->whereNotNull('dibuat_oleh')->orderBy('id')
            ->each(function ($rapat) use ($sekdep) {
                $departemenId = DB::table('pengurus')
                    ->join('mahasiswas', 'mahasiswas.id', '=', 'pengurus.mahasiswa_id')
                    ->where('mahasiswas.user_id', $rapat->dibuat_oleh)
                    ->where('pengurus.periode_id', $rapat->periode_id)
                    ->where('pengurus.jabatan', $sekdep)
                    ->value('pengurus.departemen_id');

                if ($departemenId) {
                    DB::table('rapats')->where('id', $rapat->id)->update(['penyelenggara_id' => $departemenId]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('rapats', function (Blueprint $table) {
            $table->dropConstrainedForeignId('penyelenggara_id');
        });
    }
};