<?php

use App\Services\CircleSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new CircleSchema)->repair();
    }

    public function down(): void
    {
        // Repair only. The original migrations own dropping these tables.
    }
};
