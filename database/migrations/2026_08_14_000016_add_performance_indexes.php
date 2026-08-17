<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for performance indexes (Phase 27).
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->index(['status', 'class_id'], 'idx_students_status_class');
            $table->index('name', 'idx_students_name');
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->index('status', 'idx_teachers_status');
            $table->index('name', 'idx_teachers_name');
        });

        Schema::table('teacher_schedules', function (Blueprint $table) {
            $table->index(['day_of_week', 'status'], 'idx_teacher_schedules_day_status');
            $table->index(['teacher_id', 'day_of_week', 'status'], 'idx_teacher_schedules_full');
        });

        Schema::table('holidays', function (Blueprint $table) {
            $table->index(['is_active', 'date'], 'idx_holidays_active_date');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['action', 'created_at'], 'idx_audit_logs_action_date');
            $table->index(['user_id', 'created_at'], 'idx_audit_logs_user_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('idx_students_status_class');
            $table->dropIndex('idx_students_name');
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropIndex('idx_teachers_status');
            $table->dropIndex('idx_teachers_name');
        });

        Schema::table('teacher_schedules', function (Blueprint $table) {
            $table->dropIndex('idx_teacher_schedules_day_status');
            $table->dropIndex('idx_teacher_schedules_full');
        });

        Schema::table('holidays', function (Blueprint $table) {
            $table->dropIndex('idx_holidays_active_date');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('idx_audit_logs_action_date');
            $table->dropIndex('idx_audit_logs_user_date');
        });
    }
};
