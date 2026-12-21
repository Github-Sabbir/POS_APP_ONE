
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {

            $table->id();

            // Brand Information
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code', 50)->nullable()->unique();

            // Brand Details
            $table->text('description')->nullable();
            $table->string('logo')->nullable();

            // Brand Status
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
