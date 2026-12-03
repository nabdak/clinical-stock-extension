<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_stocks', function (Blueprint $table) {
            $table->id();

            $table->string('inventory_id', 100);
            $table->string('inventory_item_id', 100);

            $table->decimal('quantity_on_hand', 12, 3)
                ->default(0);

            $table->decimal('quantity_reserved', 12, 3)
                ->default(0);

            $table->timestamps();

            $table->unique(
                ['inventory_id', 'inventory_item_id'],
                'inventory_stocks_inventory_item_unique'
            );

            $table->foreign('inventory_id')
                ->references('inventory_id')
                ->on('inventories')
                ->restrictOnDelete();

            $table->foreign('inventory_item_id')
                ->references('inventory_item_id')
                ->on('inventory_items')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_stocks');
    }
};