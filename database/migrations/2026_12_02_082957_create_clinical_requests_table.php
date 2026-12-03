<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_requests', function (Blueprint $table) {
            $table->id();

            // Unique business reference
            $table->string('request_number', 50)->unique();

            // Requesting department or clinical unit
            $table->string('department_name', 150);
            $table->string('department_reference', 100)->nullable();

            // Arab Care warehouse reference
            $table->string('warehouse_id', 100);

            // Clinical context
            $table->string('request_type', 50);
            $table->string('clinical_reference', 150)->nullable();
            $table->text('clinical_notes')->nullable();

            // Workflow status
            $table->string('status', 30)->default('draft')->index();

            // Users
            $table->foreignId('requested_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('submitted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Workflow timestamps
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('required_at')->nullable();

            $table->timestamps();

            // Useful filtering indexes
            $table->index(['warehouse_id', 'status']);
            $table->index(['department_name', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_requests');
    }
};