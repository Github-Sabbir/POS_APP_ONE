<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void { if (!Schema::hasTable('hardware_devices')) Schema::create('hardware_devices', function(Blueprint $t){ $t->id(); $t->string('name',120); $t->string('device_code',120)->unique(); $t->string('device_type',50); $t->string('location',120)->nullable(); $t->string('connection_type',30); $t->json('connection_settings')->nullable(); $t->string('printer_type',40)->nullable(); $t->string('paper_size',20)->nullable(); $t->string('print_mode',30)->nullable(); $t->boolean('cash_drawer_enabled')->default(false); $t->boolean('is_default')->default(false); $t->boolean('is_enabled')->default(true); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['device_type','is_enabled']); }); if (Schema::hasTable('permissions')) DB::table('permissions')->updateOrInsert(['key'=>'hardware.manage'],['module'=>'Hardware','description'=>'Manage hardware device configuration and connection tests','created_at'=>now(),'updated_at'=>now()]); }
    public function down(): void { Schema::dropIfExists('hardware_devices'); if (Schema::hasTable('permissions')) DB::table('permissions')->where('key','hardware.manage')->delete(); }
};
