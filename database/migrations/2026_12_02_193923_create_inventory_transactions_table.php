<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();

            $table->string('transaction_number', 100)->unique();

            $table->string('transaction_type', 50);

            $table->string('inventory_item_id', 100);

            // Source store: used for issues and transfers.
            $table->string('from_inventory_id', 100)->nullable();

            // Destination store: used for receipts and transfers.
            $table->string('to_inventory_id', 100)->nullable();

            $table->decimal('quantity', 12, 3);

            $table->string('reference_type', 100)->nullable();
            $table->string('reference_id', 100)->nullable();

            $table->foreignId('performed_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->timestamp('occurred_at');

            $table->timestamps();

            $table->index(
                ['inventory_item_id', 'occurred_at'],
                'inventory_transactions_item_date_index'
            );

            $table->index(
                ['from_inventory_id', 'occurred_at'],
                'inventory_transactions_source_date_index'
            );

            $table->index(
                ['to_inventory_id', 'occurred_at'],
                'inventory_transactions_destination_date_index'
            );

            $table->foreign('inventory_item_id')
                ->references('inventory_item_id')
                ->on('inventory_items')
                ->restrictOnDelete();

            $table->foreign('from_inventory_id')
                ->references('inventory_id')
                ->on('inventories')
                ->restrictOnDelete();

            $table->foreign('to_inventory_id')
                ->references('inventory_id')
                ->on('inventories')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_transactions');
    }
};