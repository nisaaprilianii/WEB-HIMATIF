<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kepanitiaans', function (Blueprint $table) {
            $table->text('pelindung')->nullable()->after('judul');
            $table->text('pembina')->nullable()->after('pelindung');
            $table->text('pengawas')->nullable()->after('pembina');
            $table->foreignId('sekretaris_pengurus_id')->nullable()->after('pengawas')->constrained('pengurus')->nullOnDelete();
            $table->string('sekretaris_nama', 100)->nullable()->after('sekretaris_pengurus_id');
            $table->foreignId('bendahara_pengurus_id')->nullable()->after('sekretaris_nama')->constrained('pengurus')->nullOnDelete();
            $table->string('bendahara_nama', 100)->nullable()->after('bendahara_pengurus_id');
        });

        // Peran kini hanya dua pilihan: koordinator | anggota.
        DB::table('kepanitiaan_anggotas')->where('peran', 'like', 'koordinator%')->update(['peran' => 'koordinator']);
        DB::table('kepanitiaan_anggotas')->where('peran', '!=', 'koordinator')->update(['peran' => 'anggota']);

        Schema::table('kepanitiaan_anggotas', function (Blueprint $table) {
            $table->string('peran', 60)->default('anggota')->change();
        });
    }

    public function down(): void
    {
        Schema::table('kepanitiaan_anggotas', function (Blueprint $table) {
            $table->string('peran', 60)->default('Anggota')->change();
        });

        Schema::table('kepanitiaans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sekretaris_pengurus_id');
            $table->dropConstrainedForeignId('bendahara_pengurus_id');
            $table->dropColumn(['pelindung', 'pembina', 'pengawas', 'sekretaris_nama', 'bendahara_nama']);
        });
    }
};