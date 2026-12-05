<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('account_kind', 20)->default('standard')->after('email');
            $table->foreignId('managed_by_user_id')->nullable()->after('account_kind')->constrained('users')->cascadeOnDelete();
            $table->index('account_kind');
        });

        Schema::create('circles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('kind', 20);
            $table->string('invite_code', 16)->unique();
            $table->timestamps();

            $table->index(['owner_user_id', 'kind']);
        });

        Schema::create('circle_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('circle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->timestamps();

            $table->unique(['circle_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('circle_members');
        Schema::dropIfExists('circles');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('managed_by_user_id');
            $table->dropIndex(['account_kind']);
            $table->dropColumn('account_kind');
        });
    }
};
