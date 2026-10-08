<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodes', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 20)->unique();
            $table->string('judul', 150)->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_aktif')->default(false)->index();
            $table->text('sejarah')->nullable();
            $table->text('visi')->nullable();
            $table->json('misi')->nullable();
            $table->string('banner')->nullable();
            $table->timestamps();
        });

        Schema::create('departemens', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();           // POSDM, KOMINFO, ...
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->string('logo')->nullable();             // path di disk public
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('divisis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('departemen_id')->constrained()->cascadeOnDelete();
            $table->string('nama');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->unique(['departemen_id', 'nama']);
        });

        Schema::create('arsip_pengurus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained()->cascadeOnDelete();
            $table->string('jabatan', 30);                   // nilai enum Jabatan
            $table->foreignId('departemen_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('divisi_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('nama');
            $table->string('foto')->nullable();              // disk public
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arsip_pengurus');
        Schema::dropIfExists('divisis');
        Schema::dropIfExists('departemens');
        Schema::dropIfExists('periodes');
    }
};
