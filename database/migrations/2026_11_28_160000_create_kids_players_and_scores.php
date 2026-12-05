<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kids_players', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->string('name', 40);
            $table->unsignedTinyInteger('age');
            $table->string('class_name', 24);
            $table->timestamps();
        });

        Schema::create('kids_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kids_player_id')->constrained()->cascadeOnDelete();
            $table->string('game_slug', 40);
            $table->unsignedInteger('time_ms');
            $table->unsignedTinyInteger('stars');
            $table->unsignedSmallInteger('score');
            $table->timestamps();

            $table->unique(['kids_player_id', 'game_slug']);
            $table->index(['game_slug', 'time_ms']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kids_scores');
        Schema::dropIfExists('kids_players');
    }
};
