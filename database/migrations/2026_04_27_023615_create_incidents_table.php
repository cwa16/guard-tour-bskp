<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            // Relasi ke log patroli (One-to-One)
            $table->foreignId('patrol_log_id')->constrained()->onDelete('cascade');

            // Detail masalah
            $table->text('description');
            $table->string('photo_path')->nullable(); // Lokasi file foto bukti di storage

            // Status penanganan
            $table->enum('priority', ['low', 'medium', 'high'])->default('low');
            $table->enum('status', ['open', 'in_progress', 'resolved'])->default('open');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
