<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('berita_acaras', function (Blueprint $table) {
            $table->longText('hasil_kegiatan')->nullable()->after('rapat_id'); // HTML dari editor Trix
            $table->json('peserta')->nullable()->after('hasil_kegiatan');      // daftar nama, dibekukan saat dikirim
        });

        // Lebur isi lama (pembahasan/keputusan/tindak lanjut) menjadi satu "hasil kegiatan".
        DB::table('berita_acaras')->orderBy('id')->each(function ($ba) {
            $bagian = [];

            if (filled($ba->pembahasan)) {
                $bagian[] = '<div>' . nl2br(e($ba->pembahasan)) . '</div>';
            }
            if (filled($ba->keputusan)) {
                $bagian[] = '<h1>Keputusan</h1><div>' . nl2br(e($ba->keputusan)) . '</div>';
            }
            if (filled($ba->tindak_lanjut)) {
                $bagian[] = '<h1>Tindak Lanjut</h1><div>' . nl2br(e($ba->tindak_lanjut)) . '</div>';
            }

            DB::table('berita_acaras')->where('id', $ba->id)->update([
                'hasil_kegiatan' => $bagian === [] ? null : implode('', $bagian),
            ]);
        });

        Schema::table('berita_acaras', function (Blueprint $table) {
            $table->dropColumn(['pembahasan', 'keputusan', 'tindak_lanjut']);
        });

        Schema::create('berita_acara_dokumentasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('berita_acara_id')->constrained()->cascadeOnDelete();
            $table->string('path');                      // disk "local" (privat)
            $table->string('keterangan', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita_acara_dokumentasis');

        Schema::table('berita_acaras', function (Blueprint $table) {
            $table->longText('pembahasan')->nullable();
            $table->text('keputusan')->nullable();
            $table->text('tindak_lanjut')->nullable();
        });

        DB::table('berita_acaras')->update(['pembahasan' => DB::raw('hasil_kegiatan')]);

        Schema::table('berita_acaras', function (Blueprint $table) {
            $table->dropColumn(['hasil_kegiatan', 'peserta']);
        });
    }
};