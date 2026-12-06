<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('windows', function (Blueprint $table) {
            $table->boolean('enable_enrollment')->nullable();
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->boolean('is_enrollment')->nullable();
            $table->boolean('skipped')->nullable();
            $table->string('student_enrollment_number', 255)->nullable();
            $table->unsignedBigInteger('student_enrollment_id')->nullable();
            $table->unsignedBigInteger('enrollment_transaction_id')->nullable();
            $table->string('enrollment_detail')->nullable();
            $table->dateTime('skipped_at')->nullable();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->index('company_id');
            $table->index('department_id');
            $table->index('queue_session_id');
            $table->index('process_end_at');
            $table->index('process_start_at');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumnIfExists('is_enrollment');
            $table->dropColumnIfExists('skipped');
            $table->dropColumnIfExists('enrollment_transaction_id');
            $table->dropColumnIfExists('student_enrollment_id');
            $table->dropColumnIfExists('student_enrollment_number');
            $table->dropColumnIfExists('enrollment_detail');
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropIndex(['department_id']);
            $table->dropIndex(['queue_session_id']);
            $table->dropIndex(['process_end_at']);
            $table->dropIndex(['process_start_at']);
            $table->dropIndex(['status']);
        });
        Schema::table('windows', function (Blueprint $table) {
            $table->dropColumnIfExists('enable_enrollment');
        });
    }
};
