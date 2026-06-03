<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('section_title')->nullable();
            $table->unsignedInteger('section_order')->default(1);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('video_url')->nullable();
            $table->unsignedInteger('duration')->default(0); // menit
            $table->unsignedInteger('order')->default(1);
            $table->boolean('is_free_preview')->default(false);
            $table->json('attachments')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};