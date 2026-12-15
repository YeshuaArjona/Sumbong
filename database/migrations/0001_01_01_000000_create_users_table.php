<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The real SUMBONG users table. Skipped if it already exists.
        if (! Schema::hasTable('users')) {
            DB::unprepared(<<<'SQL'
                CREATE TABLE `users` (
                  `userID` varchar(7) NOT NULL,
                  `name` varchar(64) NOT NULL,
                  `birthdate` date NOT NULL,
                  `email` varchar(64) NOT NULL,
                  `password` varchar(255) NOT NULL,
                  `contactNo` varchar(13) NOT NULL,
                  `address` varchar(128) NOT NULL,
                  PRIMARY KEY (`userID`),
                  UNIQUE KEY `uq_user_email` (`email`),
                  CONSTRAINT `chk_email` CHECK ((`email` like '%_@_%._%')),
                  CONSTRAINT `chk_userid` CHECK ((`userID` like 'USR%'))
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        // user_id is a string because SUMBONG user IDs look like USR0001.
        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->string('user_id', 7)->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        // Deliberately does NOT drop `users`: rolling back must never delete real resident accounts.
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
    }
};