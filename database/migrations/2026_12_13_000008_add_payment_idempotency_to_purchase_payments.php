<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { if(Schema::hasTable('purchase_payments')&&!Schema::hasColumn('purchase_payments','idempotency_key')) Schema::table('purchase_payments',function(Blueprint $t){$t->string('idempotency_key',100)->nullable()->unique();}); }
    public function down(): void { if(Schema::hasTable('purchase_payments')&&Schema::hasColumn('purchase_payments','idempotency_key')) Schema::table('purchase_payments',function(Blueprint $t){$t->dropUnique(['idempotency_key']);$t->dropColumn('idempotency_key');}); }
};
