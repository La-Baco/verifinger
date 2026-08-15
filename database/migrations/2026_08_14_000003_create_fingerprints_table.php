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
        Schema::create('fingerprints', function (Blueprint $table) {
            $table->id();
            $table->string('person_type');
            $table->unsignedBigInteger('person_id');
            $table->string('finger_name', 50);
            $table->unsignedTinyInteger('finger_index')->default(0);
            $table->longText('template');
            $table->timestamps();

            $table->index(['person_type', 'person_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fingerprints');
    }
};
