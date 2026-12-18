<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        $now=now();
        foreach(['Cash','Card','Bank','Mobile Banking','bKash','Other'] as $name) DB::table('payment_methods')->insertOrIgnore(['name'=>$name,'is_active'=>true,'created_at'=>$now,'updated_at'=>$now]);
        if(DB::table('permissions')->where('key','payments.manage')->doesntExist()) DB::table('permissions')->insert(['key'=>'payments.manage','module'=>'Payments','description'=>'Manage configurable payment methods','created_at'=>$now,'updated_at'=>$now]);
    }
    public function down(): void {
        // Keep configured payment methods and permission data intact during rollback.
    }
};
