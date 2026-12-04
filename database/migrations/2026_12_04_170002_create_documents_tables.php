<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dokumen kendaraan: STNK, Pajak, KIR, Asuransi, dsb.
        Schema::create('vehicle_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();

            $table->string('document_type', 30)->index(); // stnk | pajak | kir | asuransi | lainnya
            $table->string('document_number', 80)->nullable();
            $table->string('issuer')->nullable();

            $table->date('issued_date')->nullable();
            $table->date('expired_date')->index();
            $table->unsignedBigInteger('cost')->nullable();

            $table->string('file_path')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['vehicle_id', 'document_type']);
            $table->index(['expired_date', 'is_active']);
        });

        // Catatan pengingat yang sudah dikirim — mencegah duplikat.
        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->string('remindable_type');
            $table->unsignedBigInteger('remindable_id');
            $table->string('channel', 20)->default('database'); // database | mail | whatsapp
            $table->string('reminder_key', 60); // mis. doc:5,service:14
            $table->date('reminder_date');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['remindable_type', 'remindable_id']);
            $table->unique(
                ['remindable_type', 'remindable_id', 'reminder_key', 'channel', 'reminder_date', 'user_id'],
                'reminder_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_logs');
        Schema::dropIfExists('vehicle_documents');
    }
};
