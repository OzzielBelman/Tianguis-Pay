<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cuentas CLABE registradas en Pey (POST /bank-account, GET /bank-account/{id}).
 * Su `pey_id` es el `bankAccountId` que se usa en QR y push.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('pey_id', 32)->nullable()->unique()->comment('ULID de la cuenta en Pey');

            $table->string('alias', 255);
            $table->string('name', 255)->comment('Titular');
            $table->char('clabe', 18);
            $table->string('entity', 10)->comment('BUSINESS | PERSON');
            $table->string('tax_id', 13)->nullable()->comment('RFC');

            $table->string('status', 16)->index()->comment('codiStatus de Pey + estados locales');
            $table->text('codi_error_message')->nullable()->comment('errorMessage cuando codiStatus = ERROR');
            $table->timestamp('pey_created_at')->nullable();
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
        Schema::dropIfExists('bank_accounts');
    }
};
