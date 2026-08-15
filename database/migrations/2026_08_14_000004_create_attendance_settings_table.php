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
        Schema::create('attendance_settings', function (Blueprint $table) {
            $table->id();
            $table->string('check_in_start', 5)->default('05:00');
            $table->string('official_check_in_time', 5)->default('07:00');
            $table->string('check_in_end', 5)->default('09:00');
            $table->string('check_out_start', 5)->default('13:00');
            $table->string('check_out_end', 5)->default('18:00');
            $table->unsignedInteger('late_tolerance')->default(15);
            $table->unsignedInteger('cooldown_seconds')->default(30);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_settings');
    }
};
