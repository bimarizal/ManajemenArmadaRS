<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->foreignId('fuel_type_id')->constrained('fuel_types')->restrictOnDelete();
            $table->foreignId('gas_station_id')->nullable()->constrained('gas_stations')->nullOnDelete();

            $table->date('filled_at')->index();
            $table->decimal('liters', 8, 2);
            $table->unsignedBigInteger('price_per_liter');
            $table->unsignedBigInteger('total_cost');
            $table->unsignedBigInteger('odometer');
            $table->decimal('distance', 8, 2)->nullable();
            $table->decimal('consumption', 8, 2)->nullable();

            // Anomali & verifikasi
            $table->json('anomaly_flags')->nullable();
            $table->string('verification_status', 20)->default('pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();

            // Koreksi oleh Kasubag
            $table->text('correction_reason')->nullable();
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('corrected_at')->nullable();

            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();

            // Penanda lock bulanan
            $table->string('period', 7)->index(); // YYYY-MM

            $table->timestamps();
            $table->softDeletes();

            $table->index(['vehicle_id', 'filled_at']);
            $table->index(['driver_id', 'filled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_logs');
    }
};
