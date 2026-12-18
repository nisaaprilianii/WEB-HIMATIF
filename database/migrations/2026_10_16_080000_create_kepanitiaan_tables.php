<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kepanitiaans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_kerja_id')->unique()->constrained('program_kerjas')->cascadeOnDelete();
            $table->string('judul');
            $table->string('status', 20)->default('draft'); // draft | dibagikan
            $table->timestamp('dibagikan_at')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('kepanitiaan_divisis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kepanitiaan_id')->constrained('kepanitiaans')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->text('jobdesk')->nullable();
            $table->timestamps();
        });

        Schema::create('kepanitiaan_anggotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kepanitiaan_divisi_id')->constrained('kepanitiaan_divisis')->cascadeOnDelete();
            $table->foreignId('pengurus_id')->nullable()->constrained('pengurus')->nullOnDelete(); // null = diketik manual
            $table->string('nama', 100);
            $table->string('peran', 60)->default('Anggota');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kepanitiaan_anggotas');
        Schema::dropIfExists('kepanitiaan_divisis');
        Schema::dropIfExists('kepanitiaans');
    }
};