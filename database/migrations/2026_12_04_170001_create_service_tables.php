<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengajuan servis/perbaikan (diajukan PJ Garasi, disetujui Kasubag)
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 30)->unique();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('service_type_id')->nullable()->constrained('service_types')->nullOnDelete();
            $table->foreignId('workshop_id')->nullable()->constrained('workshops')->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('title', 150);
            $table->text('description');
            $table->unsignedBigInteger('estimated_cost')->default(0);
            $table->date('requested_date')->index();
            $table->string('priority', 20)->default('normal')->index(); // normal | mendesak

            // Status alur approval
            $table->string('status', 20)->default('diajukan')->index();
            // diajukan | disetujui | ditolak | revisi | selesai | dibatalkan

            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['vehicle_id', 'status']);
        });

        // Riwayat servis aktual (dicatat PJ Garasi setelah servis dilakukan)
        Schema::create('service_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->nullable()->constrained('service_requests')->nullOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('service_type_id')->nullable()->constrained('service_types')->nullOnDelete();
            $table->foreignId('workshop_id')->nullable()->constrained('workshops')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();

            $table->date('service_date')->index();
            $table->unsignedBigInteger('odometer')->nullable();
            $table->text('description');
            $table->unsignedBigInteger('cost')->default(0);
            $table->string('invoice_number', 50)->nullable();
            $table->date('next_service_date')->nullable()->index();
            $table->unsignedBigInteger('next_service_odometer')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['vehicle_id', 'service_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_records');
        Schema::dropIfExists('service_requests');
    }
};
