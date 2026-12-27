
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {

            // Primary ID
            $table->id();

            // Company Relationship
            $table->foreignId('company_id')
                  ->constrained('companies')
                  ->cascadeOnDelete();

            // Branch Information
            $table->string('name');
            $table->string('code', 30);

            // Contact Information
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();

            // Branch Status
            $table->boolean('is_active')->default(true);

            // Unique Branch Code inside a Company
            $table->unique(['company_id', 'code']);

            // Timestamps
            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
