<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rapats', function (Blueprint $table) {
            $table->string('kode_rahasia', 64)->nullable()->after('status');
        });

        // Rapat lama ikut mendapat rahasia sendiri.
        DB::table('rapats')->whereNull('kode_rahasia')->orderBy('id')->each(function ($rapat) {
            DB::table('rapats')->where('id', $rapat->id)->update(['kode_rahasia' => Str::random(40)]);
        });
    }

    public function down(): void
    {
        Schema::table('rapats', function (Blueprint $table) {
            $table->dropColumn('kode_rahasia');
        });
    }
};