<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            // Given at validation, so drafts leave no gap in the series.
            $table->string('number', 30)->nullable()->unique();
            $table->foreignId('client_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('sale_date')->index();
            $table->string('status', 20)->index();
            $table->decimal('subtotal', 15, 3)->default(0);
            $table->decimal('discount_total', 15, 3)->default(0);
            $table->decimal('total', 15, 3)->default(0);
            $table->text('notes')->nullable();
            // Copied at validation: the invoice keeps them whatever happens to the client.
            $table->string('client_name', 150)->nullable();
            $table->string('client_phone', 30)->nullable();
            $table->string('client_address')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('sale_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lot_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 15, 3);
            $table->decimal('discount', 15, 3)->default(0);
            $table->decimal('total', 15, 3);
            // Copied at validation.
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description', 200)->nullable();
            $table->decimal('unit_cost', 15, 3)->nullable();
        });

        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('amount', 15, 3);
            $table->string('method', 20)->index();
            $table->string('reference', 100)->nullable();
            $table->uuid('idempotency_key')->unique();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_lines');
        Schema::dropIfExists('sales');
    }
};
