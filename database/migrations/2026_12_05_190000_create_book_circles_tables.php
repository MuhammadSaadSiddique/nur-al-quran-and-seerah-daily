<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('author')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('total_pages');
            $table->text('source_url');
            $table->string('source_kind', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });

        Schema::create('book_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('pages_per_day')->nullable();
            $table->unsignedInteger('current_page')->default(0);
            $table->unsignedInteger('furthest_page')->default(0);
            $table->string('status', 20);
            $table->string('completion_source', 20);
            $table->timestamp('last_read_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['book_id', 'user_id']);
            $table->index(['book_id', 'status']);
        });

        Schema::create('book_reading_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_membership_id')->constrained()->cascadeOnDelete();
            $table->date('read_on');
            $table->unsignedInteger('pages_advanced')->default(0);
            $table->unsignedSmallInteger('pages_goal')->default(0);
            $table->timestamps();

            $table->unique(['book_membership_id', 'read_on']);
        });

        Schema::create('book_bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_membership_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('page');
            $table->string('label')->nullable();
            $table->timestamps();

            $table->index(['book_membership_id', 'page']);
        });

        Schema::create('book_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('page');
            $table->string('word', 80)->nullable();
            $table->text('body');
            $table->string('visibility', 20);
            $table->string('kind', 20);
            $table->foreignId('parent_id')->nullable()->constrained('book_notes')->cascadeOnDelete();
            $table->timestamp('reported_at')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();

            $table->index(['book_id', 'page']);
        });

        Schema::create('book_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body');
            $table->timestamps();

            $table->unique(['book_id', 'user_id']);
        });

        Schema::create('book_url_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('suggested_url')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->index(['book_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_url_reports');
        Schema::dropIfExists('book_reviews');
        Schema::dropIfExists('book_notes');
        Schema::dropIfExists('book_bookmarks');
        Schema::dropIfExists('book_reading_days');
        Schema::dropIfExists('book_memberships');
        Schema::dropIfExists('books');
    }
};
