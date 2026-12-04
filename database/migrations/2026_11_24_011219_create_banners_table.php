<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();

            // Name/title aliases
            $table->string('nama')->nullable();
            $table->string('judul')->nullable();
            $table->string('title')->nullable();
            $table->string('name')->nullable();

            // Image aliases
            $table->string('gambar_url')->nullable();
            $table->string('image_url')->nullable();
            $table->string('image')->nullable();
            $table->string('gambar')->nullable();

            // Description aliases
            $table->text('deskripsi')->nullable();
            $table->text('description')->nullable();
            $table->string('subtitle')->nullable();
            $table->string('subjudul')->nullable();

            // Link aliases
            $table->string('tautan')->nullable();
            $table->string('link')->nullable();
            $table->string('link_url')->nullable();
            $table->string('url')->nullable();

            // Order aliases
            $table->integer('urutan')->default(0);
            $table->integer('order')->default(0);
            $table->integer('position')->default(0);

            // Active aliases
            $table->boolean('is_active')->default(true);
            $table->boolean('active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
