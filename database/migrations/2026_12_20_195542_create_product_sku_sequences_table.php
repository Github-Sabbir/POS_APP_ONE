<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the product SKU sequence table.
     */
    public function up(): void
    {
        Schema::create('product_sku_sequences', function (Blueprint $table) {

            // Primary ID
            $table->id();

            // Sequence name (Global Product SKU)
            $table->string('sequence_name')->unique();

            // Last generated SKU number
            $table->unsignedBigInteger('last_number')->default(0);

            // Timestamps
            $table->timestamps();
        });
    }

    /**
     * Remove the product SKU sequence table.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_sku_sequences');
    }
};
