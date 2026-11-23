<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A single row: locking it makes cash operations run one after the other.
        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->decimal('balance', 15, 3)->default(0);
        });
        DB::table('cash_registers')->insert(['id' => 1, 'balance' => 0]);

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->date('movement_date')->index();
            $table->string('type', 30)->index();
            $table->string('direction', 3);
            $table->decimal('amount', 15, 3);
            $table->string('label', 200);
            $table->nullableMorphs('source');
            $table->foreignId('reversal_of_id')->nullable()->unique()->constrained('cash_movements')->restrictOnDelete();
            // One movement per operation, whatever happens.
            $table->string('dedupe_key', 100)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cash_registers');
    }
};
