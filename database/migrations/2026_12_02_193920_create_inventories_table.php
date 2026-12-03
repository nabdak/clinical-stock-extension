<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table) {
            $table->string('inventory_id', 100)->primary();

            $table->string('inventory_name', 150);
            $table->string('inventory_type', 50);

            // Supports hierarchical stores if needed.
            $table->string('parent_inventory_id', 100)->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(
                ['inventory_type', 'is_active'],
                'inventories_type_active_index'
            );

            $table->foreign('parent_inventory_id')
                ->references('inventory_id')
                ->on('inventories')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};