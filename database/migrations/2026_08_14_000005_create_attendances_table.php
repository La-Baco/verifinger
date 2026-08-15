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
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->string('attendable_type');
            $table->unsignedBigInteger('attendable_id');
            $table->date('attendance_date');
            $table->string('check_in', 8)->nullable();
            $table->string('check_out', 8)->nullable();
            $table->string('status', 20)->default('present'); // present, late
            $table->string('check_in_status', 20)->nullable(); // early, on_time, late
            $table->string('device', 50)->default('ZK4500 USB');
            $table->timestamps();

            $table->unique(['attendable_type', 'attendable_id', 'attendance_date'], 'unique_daily_attendance');
            $table->index(['attendance_date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
