
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {

            $table->id();

            // Parent Category (For Subcategories)
            $table->foreignId('parent_id')
                  ->nullable()
                  ->constrained('categories')
                  ->restrictOnDelete();

            // Category Information
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code', 50)->nullable()->unique();

            // Category Description
            $table->text('description')->nullable();

            // Category Status
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
