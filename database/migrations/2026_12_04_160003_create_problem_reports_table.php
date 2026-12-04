<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('problem_category_id')->nullable()->constrained('problem_categories')->nullOnDelete();

            $table->string('severity', 20)->index(); // ringan | berat
            $table->string('title', 150);
            $table->text('description');

            $table->string('status', 20)->default('baru')->index();
            $table->boolean('vehicle_grounded')->default(false)->index();

            // Verifikasi oleh PJ Garasi
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();

            // Tindak lanjut
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();

            $table->string('photo_path')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['vehicle_id', 'status']);
            $table->index(['severity', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_reports');
    }
};
