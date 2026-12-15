<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ligas de pago (POST /payment-link/create, /payment-link/update, GET /payment-link/{id}).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_links', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('pey_id', 32)->nullable()->unique()->comment('ULID de la liga en Pey');
            $table->text('url')->nullable()->comment('URL donde paga el cliente');

            // Request
            $table->decimal('amount', 12, 2);
            $table->text('success_url');
            $table->text('back_url');
            $table->boolean('has_tip')->default(false);
            $table->string('client_reference_id', 255)->nullable()->index();
            $table->json('metadata')->nullable();
            $table->boolean('is_multiple_payments')->default(false);

            // Datos de GET /payment-link/{id}
            $table->decimal('remaining_amount', 12, 2)->nullable();
            $table->unsignedInteger('transaction_count')->default(0);
            $table->json('payment_methods')->nullable();
            $table->timestamp('pey_created_at')->nullable();

            // Estado local y trazabilidad
            $table->string('status', 16)->default('CREATING')->index();
            $table->timestamp('synced_at')->nullable();
            $table->unsignedSmallInteger('last_http_status')->nullable();
            $table->string('last_error_type', 40)->nullable();
            $table->string('last_error_message')->nullable();
            $table->string('last_request_id', 100)->nullable();

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_links');
    }
};
