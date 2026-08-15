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
        // Drop legacy Phase 18 tables if they exist
        Schema::dropIfExists('duty_schedules');
        Schema::dropIfExists('teaching_schedules');
        Schema::dropIfExists('subjects');

        // Create unified Teacher Schedules table
        Schema::create('teacher_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1=Senin .. 7=Minggu
            $table->string('type', 20); // teaching, duty
            $table->string('status', 20)->default('active'); // active, inactive
            $table->timestamps();

            $table->unique(['teacher_id', 'day_of_week'], 'unique_teacher_daily_task');
            $table->index(['day_of_week', 'type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teacher_schedules');
    }
};
