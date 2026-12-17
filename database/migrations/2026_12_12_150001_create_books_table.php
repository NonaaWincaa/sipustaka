<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('books')) {
            Schema::create('books', function (Blueprint $table) {
                $table->id();
                $table->string('judul', 200);
                $table->string('penulis', 150);
                $table->string('penerbit', 150);
                $table->integer('tahun_terbit');
                $table->string('isbn', 30)->nullable();
                $table->integer('stok')->default(0);
                $table->text('deskripsi')->nullable();
                $table->string('cover')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};

