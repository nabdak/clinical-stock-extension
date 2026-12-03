<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinical_requests', function (Blueprint $table) {
            $table->timestamp('reserved_at')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
        });

        Schema::table('clinical_request_items', function (Blueprint $table) {
            $table->decimal('reserved_quantity', 12, 3)->default(0);
            $table->decimal('fulfilled_quantity', 12, 3)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('clinical_request_items', function (Blueprint $table) {
            $table->dropColumn([
                'reserved_quantity',
                'fulfilled_quantity',
            ]);
        });

        Schema::table('clinical_requests', function (Blueprint $table) {
            $table->dropColumn([
                'reserved_at',
                'fulfilled_at',
            ]);
        });
    }
};
