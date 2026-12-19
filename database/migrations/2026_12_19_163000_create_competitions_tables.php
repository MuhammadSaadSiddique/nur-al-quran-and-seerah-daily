<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('title', 160);
            $table->string('season', 40);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_active')->default(true);
            $table->string('reward_title', 160)->nullable();
            $table->string('reward_url', 500)->nullable();
            $table->string('reward_promo_code', 80)->nullable();
            $table->unsignedInteger('unlock_points')->default(250);
            $table->unsignedSmallInteger('unlock_streak_days')->default(7);
            $table->timestamps();
        });

        Schema::create('competition_point_awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained('competitions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('action', 40);
            $table->unsignedSmallInteger('points');
            $table->string('source', 191);
            $table->timestamps();

            $table->unique(['competition_id', 'source']);
            $table->index(['competition_id', 'user_id']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('competition_unlocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained('competitions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('unlocked_at');
            $table->timestamps();

            $table->unique(['competition_id', 'user_id']);
        });

        $now = now();
        DB::table('competitions')->insert([
            [
                'slug' => 'new-year-2027',
                'title' => 'New Year 2027 Competition',
                'season' => 'new_year',
                'starts_at' => '2026-12-20 00:00:00',
                'ends_at' => '2027-01-15 23:59:59',
                'is_active' => true,
                'reward_title' => 'New Year planner',
                'reward_url' => null,
                'reward_promo_code' => null,
                'unlock_points' => 250,
                'unlock_streak_days' => 7,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'ramadan-1448',
                'title' => 'Ramadan 1448 Competition',
                'season' => 'ramadan',
                'starts_at' => '2027-02-08 00:00:00',
                'ends_at' => '2027-03-09 23:59:59',
                'is_active' => true,
                'reward_title' => 'Ramadan planner',
                'reward_url' => null,
                'reward_promo_code' => null,
                'unlock_points' => 250,
                'unlock_streak_days' => 7,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_unlocks');
        Schema::dropIfExists('competition_point_awards');
        Schema::dropIfExists('competitions');
    }
};
