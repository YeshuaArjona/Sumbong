<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AssignmentController already filters on responders.is_active, so that column is the online/offline flag.
 * This only creates it if your database doesn't have it yet; otherwise it does nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('responders', 'is_active')) {
            Schema::table('responders', function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }
    }

    public function down(): void
    {
        // Intentionally empty: the column may have existed before this migration.
    }
};
