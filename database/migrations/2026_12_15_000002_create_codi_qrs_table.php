<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * QR CoDi (POST /codi/qr). Se inserta en PENDING antes de llamar a Pey
 * para que quede rastro aunque la llamada falle o haga timeout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('codi_qrs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('codi_qr_id', 64)->nullable()->unique()->comment('IDC asignado por Banxico');

            // Request
            $table->decimal('amount', 12, 2)->comment('0 = el pagador captura el monto');
            $table->string('concept', 40)->nullable();
            $table->unsignedInteger('expiration')->default(0)->comment('0 o >= 360 segundos');
            $table->string('num_ref', 7)->default('0');
            $table->string('bank_account_id', 32)->nullable()->index()->comment('ULID de Pey (bank_accounts.pey_id)');
            $table->boolean('generate_image')->default(false);
            $table->json('metadata')->nullable();

            // Response
            $table->text('qr_string')->nullable();
            $table->longText('qr_image')->nullable()->comment('PNG base64');

            // Estado local y trazabilidad
            $table->string('status', 16)->default('PENDING')->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable()->comment('Primer pago detectado');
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
        Schema::dropIfExists('codi_qrs');
    }
};
