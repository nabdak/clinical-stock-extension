<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->string('inventory_item_id', 100)->primary();

            $table->string('item_name', 255);
            $table->string('unit_of_measure', 50)->nullable();

            $table->text('description')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(
                ['item_name', 'is_active'],
                'inventory_items_name_active_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};