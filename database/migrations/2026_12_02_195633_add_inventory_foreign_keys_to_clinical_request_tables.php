<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinical_requests', function (Blueprint $table) {
            $table->foreign(
                'warehouse_id',
                'clinical_requests_warehouse_id_foreign'
            )
                ->references('inventory_id')
                ->on('inventories')
                ->restrictOnDelete();
        });

        Schema::table('clinical_request_items', function (Blueprint $table) {
            $table->foreign(
                'inventory_item_id',
                'clinical_request_items_inventory_item_id_foreign'
            )
                ->references('inventory_item_id')
                ->on('inventory_items')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('clinical_request_items', function (Blueprint $table) {
            $table->dropForeign(
                'clinical_request_items_inventory_item_id_foreign'
            );
        });

        Schema::table('clinical_requests', function (Blueprint $table) {
            $table->dropForeign(
                'clinical_requests_warehouse_id_foreign'
            );
        });
    }
};