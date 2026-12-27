
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {

            // Primary ID
            $table->id();

            // Product Information
            $table->string('name');
            $table->string('sku', 100)->unique();
            $table->string('barcode', 100)->nullable()->unique();

            // Product Classification
            $table->foreignId('category_id')
                  ->nullable()
                  ->constrained('categories')
                  ->restrictOnDelete();

            $table->foreignId('brand_id')
                  ->nullable()
                  ->constrained('brands')
                  ->restrictOnDelete();

            // Unit (Piece, KG, Litre etc.)
            $table->foreignId('unit_id')
                  ->nullable()
                  ->constrained('units')
                  ->restrictOnDelete();

            // Product Pricing
            $table->decimal('purchase_price', 12, 2)->default(0);
            $table->decimal('selling_price', 12, 2)->default(0);

            // Product Description
            $table->text('description')->nullable();

            // Product Status
            $table->boolean('is_active')->default(true);

            // Timestamps
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
