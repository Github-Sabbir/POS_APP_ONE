
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {

            // Primary ID
            $table->id();

            // Branch Relationship
            $table->foreignId('branch_id')
                  ->constrained('branches')
                  ->restrictOnDelete();

            // Warehouse Information
            $table->string('name');
            $table->string('code', 30);

            // Warehouse Type
            $table->string('type', 30)->default('general');

            // Warehouse Address
            $table->text('address')->nullable();

            // Warehouse Status
            $table->boolean('is_active')->default(true);

            // Unique Code within a Branch
            $table->unique(['branch_id', 'code']);

            // Timestamps
            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouses');
    }
};
