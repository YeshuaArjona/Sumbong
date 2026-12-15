<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Roles and account status for users. Existing users become active residents.
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['resident', 'admin'])->default('resident')->after('address');
            });
        }

        if (! Schema::hasColumn('users', 'account_status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('account_status', ['Active', 'Suspended'])->default('Active')->after('role');
            });
        }

        // 2. Responders can be deactivated instead of deleted.
        if (! Schema::hasColumn('responders', 'is_active')) {
            Schema::table('responders', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('contactNo');
            });
        }

        // 3. Assignment history: one row for every assign / reassign / cancel.
        if (! Schema::hasTable('assignment_history')) {
            Schema::create('assignment_history', function (Blueprint $table) {
                // Match your existing tables so the foreign keys are compatible.
                $table->charset('utf8mb4');
                $table->collation('utf8mb4_0900_ai_ci');

                $table->id();
                $table->string('complaintID', 7);
                $table->char('responderID', 4);
                $table->char('previous_responderID', 4)->nullable(); // set on reassignment
                $table->string('assigned_by', 7);                    // the admin's userID
                $table->enum('action', ['Assigned', 'Reassigned', 'Cancelled']);
                $table->string('reason', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index('complaintID');
                $table->index('responderID');

                $table->foreign('complaintID')->references('complaintID')->on('complaint')
                    ->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreign('responderID')->references('responderID')->on('responders')
                    ->cascadeOnUpdate()->restrictOnDelete();
                $table->foreign('previous_responderID')->references('responderID')->on('responders')
                    ->cascadeOnUpdate()->restrictOnDelete();
                $table->foreign('assigned_by')->references('userID')->on('users')
                    ->cascadeOnUpdate()->restrictOnDelete();
            });
        }

        // 4. Activity log for important admin actions.
        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->charset('utf8mb4');
                $table->collation('utf8mb4_0900_ai_ci');

                $table->id();
                $table->string('user_id', 7)->nullable();   // who did it
                $table->string('action', 50);               // e.g. complaint.assigned
                $table->string('subject_type', 30)->nullable(); // e.g. complaint, user, responder
                $table->string('subject_id', 20)->nullable();   // e.g. CMP0011
                $table->string('description', 255);
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index('action');
                $table->index('created_at');
                $table->index(['subject_type', 'subject_id']);

                $table->foreign('user_id')->references('userID')->on('users')
                    ->cascadeOnUpdate()->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Only undoes what THIS migration added. Your original data is never touched.
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('assignment_history');

        if (Schema::hasColumn('responders', 'is_active')) {
            Schema::table('responders', fn (Blueprint $table) => $table->dropColumn('is_active'));
        }

        if (Schema::hasColumn('users', 'account_status')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('account_status'));
        }

        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
        }
    }
};