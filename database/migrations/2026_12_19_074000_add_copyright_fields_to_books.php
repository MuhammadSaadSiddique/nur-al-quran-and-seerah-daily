<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->unsignedSmallInteger('published_year')->nullable()->after('total_pages');
            $table->string('rights_basis', 30)->nullable()->after('published_year');
            $table->string('rights_note', 240)->nullable()->after('rights_basis');
        });

        DB::table('books')->where('title', 'The Meaning of the Glorious Quran')->update([
            'published_year' => 1930,
            'rights_basis' => 'public_domain',
        ]);
        DB::table('books')->whereIn('title', ['Forty Hadith', 'Riyad as-Salihin'])->update([
            'published_year' => 1200,
            'rights_basis' => 'public_domain',
        ]);
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['published_year', 'rights_basis', 'rights_note']);
        });
    }
};
