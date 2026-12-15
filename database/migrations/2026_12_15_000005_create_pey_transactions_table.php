<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Copia local de las transacciones de Pey (GET /transaction/{id}, /transaction/api-key,
 * /transaction/bank-account/{id}, /transaction/codi/qr/{id} y las de cada liga de pago).
 * Se hace upsert por `pey_id`; `transactionable` apunta al QR, push o liga local que la originó.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pey_transactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('pey_id', 32)->unique()->comment('ULID de la transacción en Pey');

            $table->string('status', 16)->index()->comment('PENDING | PAID');
            $table->decimal('amount', 12, 2);
            $table->decimal('amount_base', 12, 2)->nullable();
            $table->decimal('amount_tip', 12, 2)->nullable();
            $table->decimal('amount_fee', 12, 2)->nullable();
            $table->decimal('application_fee', 12, 2)->nullable();
            $table->char('currency', 3)->default('MXN');
            $table->string('payment_method', 16)->nullable()->comment('CARD | CODI');
            $table->string('payable_type', 32)->nullable()->comment('PAYMENT_LINK | API_CODI_QR | API_CODI_PN');
            $table->string('payable_id', 64)->nullable();
            $table->string('description')->nullable();
            $table->json('metadata')->nullable();
            $table->string('bank_account_id', 32)->nullable()->index()->comment('Cuenta por la que se sincronizó, si aplica');

            $table->nullableUlidMorphs('transactionable');

            $table->timestamp('date_created')->nullable();
            $table->timestamp('date_paid')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['payable_type', 'payable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pey_transactions');
    }
};
