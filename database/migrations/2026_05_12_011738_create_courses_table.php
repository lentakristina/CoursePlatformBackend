<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // instructor
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');
            $table->string('thumbnail')->nullable();
            $table->string('color')->default('from-[#4A5759] to-[#2D2E2E]');
            $table->enum('level', ['Pemula', 'Menengah', 'Lanjutan', 'Semua Level'])->default('Pemula');
            $table->string('language')->default('Bahasa Indonesia');
            $table->boolean('is_free')->default(false);
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedBigInteger('original_price')->default(0);
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->json('what_you_learn')->nullable();
            $table->json('requirements')->nullable();
            $table->json('tags')->nullable();
            $table->unsignedInteger('total_students')->default(0);
            $table->decimal('rating', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};