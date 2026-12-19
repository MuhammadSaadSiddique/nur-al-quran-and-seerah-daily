<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lecture_speakers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('bio')->nullable();
            $table->string('language', 8)->default('en');
            $table->string('role', 24)->default('scholar');
            $table->string('official_channel_url', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('lectures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lecture_speaker_id')->constrained('lecture_speakers')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('topic', 24);
            $table->string('language', 8);
            $table->string('youtube_url', 500);
            $table->string('youtube_id', 20);
            $table->string('channel_name')->nullable();
            $table->unsignedTinyInteger('surah_number')->nullable();
            $table->string('status', 16)->default('published');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['status', 'sort_order']);
            $table->index(['topic', 'language']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lectures');
        Schema::dropIfExists('lecture_speakers');
    }
};
