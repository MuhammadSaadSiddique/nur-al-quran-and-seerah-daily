<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('circle_limits', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('max_owned')->default(5);
            $table->unsignedSmallInteger('friends_cap')->default(20);
            $table->unsignedSmallInteger('class_cap')->default(40);
            $table->unsignedSmallInteger('family_child_cap')->default(8);
            $table->unsignedSmallInteger('family_guardian_cap')->default(4);
            $table->timestamps();
        });

        DB::table('circle_limits')->insert([
            'max_owned' => 5,
            'friends_cap' => 20,
            'class_cap' => 40,
            'family_child_cap' => 8,
            'family_guardian_cap' => 4,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('circle_limits');
    }
};
