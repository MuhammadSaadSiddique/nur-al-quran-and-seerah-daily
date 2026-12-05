<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fajr_posts', function (Blueprint $table) {
            $table->string('social_platform', 24)->nullable()->after('photo_path');
            $table->string('social_url', 500)->nullable()->after('social_platform');
        });
    }

    public function down(): void
    {
        Schema::table('fajr_posts', function (Blueprint $table) {
            $table->dropColumn(['social_platform', 'social_url']);
        });
    }
};
