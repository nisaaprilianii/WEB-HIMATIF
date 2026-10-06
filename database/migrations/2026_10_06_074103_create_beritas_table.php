<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beritas', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('slug')->unique();               // URL publik: /berita/{slug}
            $table->string('kategori', 30)->index();        // dari config('himatif.kategori_berita')
            $table->string('thumbnail');                    // path di disk public
            $table->string('ringkasan', 200);
            $table->longText('konten');                     // HTML dari editor, SUDAH dibersihkan
            $table->string('status', 10)->default('draft');
            $table->dateTime('diterbitkan_at');             // "Tanggal Publish"; masa depan = terjadwal
            $table->foreignId('penulis_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'diterbitkan_at']);    // query halaman publik
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beritas');
    }
};
