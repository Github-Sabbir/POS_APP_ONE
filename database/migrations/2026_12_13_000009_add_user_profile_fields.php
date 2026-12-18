<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'address')) $table->text('address')->nullable()->after('phone');
            if (!Schema::hasColumn('users', 'profile_image')) $table->string('profile_image')->nullable()->after('address');
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            $columns=[]; if (Schema::hasColumn('users','profile_image')) $columns[]='profile_image'; if (Schema::hasColumn('users','address')) $columns[]='address'; if ($columns) $table->dropColumn($columns);
        });
    }
};
