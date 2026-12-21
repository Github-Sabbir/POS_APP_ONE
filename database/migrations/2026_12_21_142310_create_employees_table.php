<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            // Employee-এর Login User Account
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            // Employee Information
            $table->string('employee_id')->unique();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('designation')->nullable();

            // Joining Date
            $table->date('joining_date')->nullable();

            // Employee Account Status
            $table->string('status')->default('active');

            $table->timestamps();

            // Recycle Bin support
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
