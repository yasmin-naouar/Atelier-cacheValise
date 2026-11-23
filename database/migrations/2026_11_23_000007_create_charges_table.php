<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('lot_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('category', 20)->index();
            $table->date('charge_date')->index();
            $table->string('label', 200);
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 30)->nullable();
            $table->decimal('unit_price', 15, 3);
            $table->decimal('amount', 15, 3);
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('charge_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charge_id')->constrained()->restrictOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('amount', 15, 3);
            $table->string('method', 20)->index();
            $table->string('reference', 100)->nullable();
            // Given to the form when it is displayed: the same form can only be saved once.
            $table->uuid('idempotency_key')->unique();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charge_payments');
        Schema::dropIfExists('charges');
    }
};
