
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_request_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('request_id')
                ->constrained('clinical_requests')
                ->cascadeOnDelete();

            $table->string('inventory_item_id', 100);
            $table->string('item_name', 255);
            $table->string('unit_of_measure', 50)->nullable();
            $table->decimal('requested_quantity', 12, 3);
            $table->text('line_notes')->nullable();

            $table->timestamps();

            $table->index(
                ['request_id', 'inventory_item_id'],
                'clinical_request_items_request_item_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_request_items');
    }
};
