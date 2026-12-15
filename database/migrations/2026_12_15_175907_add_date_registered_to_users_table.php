<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'date_registered')) {
            Schema::table('users', function (Blueprint $table) {
                // The database fills it in by itself for every new account,
                // so the citizen registration code does not need to change.
                $table->dateTime('date_registered')->useCurrent()->after('account_status');
                $table->index('date_registered', 'idx_users_date_registered');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'date_registered')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('idx_users_date_registered');
                $table->dropColumn('date_registered');
            });
        }
    }
};