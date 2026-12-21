
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_stocks', function (Blueprint $table) {

            $table->id();

            // Warehouse Relationship
            $table->foreignId('warehouse_id')
                  ->constrained('warehouses')
                  ->restrictOnDelete();

            // Product Relationship
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->restrictOnDelete();

            // Stock Quantity
            $table->decimal('quantity', 15, 3)->default(0);

            // Reserved Stock (For Pending Orders)
            $table->decimal('reserved_quantity', 15, 3)->default(0);

            // Reorder Level (Low Stock Alert)
            $table->decimal('reorder_level', 15, 3)->default(0);

            // Unique Product Per Warehouse
            $table->unique(['warehouse_id', 'product_id']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_stocks');
    }
};
