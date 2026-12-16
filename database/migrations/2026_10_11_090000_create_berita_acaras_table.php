<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berita_acaras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapat_id')->unique()->constrained()->restrictOnDelete(); // satu rapat satu berita acara
            $table->longText('pembahasan')->nullable();
            $table->text('keputusan')->nullable();
            $table->text('tindak_lanjut')->nullable();
            $table->string('status', 20)->default('draft')->index();     // enum StatusBeritaAcara
            $table->foreignId('ditulis_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('disubmit_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disubmit_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita_acaras');
    }
};