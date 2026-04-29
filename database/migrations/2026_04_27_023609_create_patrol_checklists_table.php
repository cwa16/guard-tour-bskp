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
        Schema::create('patrol_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_log_id')->constrained()->onDelete('cascade');
            $table->enum('gate_locked', ['yes', 'no', 'na'])->default('yes');
            $table->enum('lighting_sufficient', ['yes', 'no', 'na'])->default('yes');
            $table->enum('parking_orderly', ['yes', 'no', 'na'])->default('yes');
            $table->enum('cctv_functional', ['yes', 'no', 'na'])->default('yes');
            $table->enum('no_suspicious_activity', ['yes', 'no', 'na'])->default('yes');
            $table->text('others_note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patrol_checklists');
    }
};
