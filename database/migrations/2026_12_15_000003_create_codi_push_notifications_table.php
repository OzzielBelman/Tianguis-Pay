<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Solicitudes de cobro CoDi por notificación push (POST /codi/pn).
 * El estatus se consulta con GET /transaction/{transactionId}.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('codi_push_notifications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('transaction_id', 32)->nullable()->unique()->comment('ULID de la transacción en Pey');
            $table->string('codi_id', 32)->nullable()->index()->comment('Folio CoDi de Banxico (20 dígitos)');

            // Request
            $table->decimal('amount', 12, 2);
            $table->char('phone_number', 10);
            $table->string('concept', 255)->nullable();
            $table->unsignedInteger('expiration')->default(360)->comment('>= 360 segundos');
            $table->string('num_ref', 7)->default('0');
            $table->string('bank_account_id', 32)->nullable()->index();
            $table->json('metadata')->nullable();

            // Estado local y trazabilidad
            $table->string('status', 16)->default('SENDING')->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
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
        Schema::dropIfExists('codi_push_notifications');
    }
};
