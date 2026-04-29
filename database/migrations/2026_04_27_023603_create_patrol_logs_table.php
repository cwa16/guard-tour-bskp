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
        Schema::create('patrol_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('checkpoint_id')->constrained();
            $table->timestamp('scanned_at');
            $table->decimal('scanned_lat', 10, 8);
            $table->decimal('scanned_lng', 11, 8);
            $table->decimal('distance_from_target', 8, 2);
            $table->boolean('is_within_radius');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patrol_logs');
    }
};
