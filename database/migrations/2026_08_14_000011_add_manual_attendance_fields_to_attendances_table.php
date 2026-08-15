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
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('source', 20)->default('fingerprint')->after('device'); // fingerprint, manual
            $table->text('notes')->nullable()->after('source');
            $table->foreignId('updated_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropForeign(['updated_by']);
            $table->dropColumn(['source', 'notes', 'updated_by']);
        });
    }
};
