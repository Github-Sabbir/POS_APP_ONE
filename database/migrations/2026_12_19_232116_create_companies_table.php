
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {

            // Primary ID
            $table->id();

            // Company Information
            $table->string('name');
            $table->string('legal_name')->nullable();

            // Contact Information
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();

            // Company Branding
            $table->string('logo')->nullable();

            // Financial Settings
            $table->string('currency', 3)->default('BDT');

            // Company Status
            $table->boolean('is_active')->default(true);

            // Created At & Updated At
            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
