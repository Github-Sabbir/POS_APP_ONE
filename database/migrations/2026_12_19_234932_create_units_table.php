
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {

            $table->id();

            // Unit Information
            $table->string('name');
            $table->string('short_name', 20);
            $table->string('code', 30)->unique();

            // Decimal Precision (e.g. KG = 3 decimal places)
            $table->unsignedTinyInteger('precision')->default(2);

            // Unit Description
            $table->text('description')->nullable();

            // Unit Status
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Unique Unit Name
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
