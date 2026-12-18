<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class FactoryResetController extends Controller
{
    public function reset(Request $request)
    {
        $user = $request->user();
        $isSuperAdmin = $user->roles()->where('name', 'Super Admin')->exists();
        if (!$isSuperAdmin) {
            return response()->json(['message' => 'Only the Super Admin role can perform Factory Reset.'], 403);
        }

        $data = $request->validate([
            'confirm_text' => ['required', 'string', 'in:RESET'],
            'password' => ['required', 'string'],
        ]);
        if (!Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Password is incorrect. Factory Reset was cancelled.'], 422);
        }

        $userId = (int) $user->id;
        $roleIds = DB::table('role_user')->where('user_id', $userId)->pluck('role_id')->all();
        $sessionId = $request->hasSession() ? $request->session()->getId() : null;
        $tables = Schema::getTableListing();
        $preserved = ['migrations', 'users', 'roles', 'permissions', 'role_user', 'permission_role', 'permission_user', 'sessions'];

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            DB::transaction(function () use ($tables, $preserved, $userId, $roleIds, $sessionId) {
                foreach ($tables as $table) {
                    if (in_array($table, $preserved, true)) continue;
                    DB::table($table)->delete();
                }
                DB::table('users')->where('id', '<>', $userId)->delete();
                DB::table('role_user')->where('user_id', '<>', $userId)->delete();
                if ($roleIds) DB::table('role_user')->where('user_id', $userId)->whereNotIn('role_id', $roleIds)->delete();
                DB::table('roles')->whereNotIn('id', $roleIds ?: [0])->delete();
                DB::table('permission_role')->whereNotIn('role_id', $roleIds ?: [0])->delete();
                DB::table('permission_user')->where('user_id', '<>', $userId)->delete();
                DB::table('sessions')->when($sessionId, fn ($q) => $q->where('id', '<>', $sessionId))->delete();
                if (Schema::hasTable('password_reset_tokens')) DB::table('password_reset_tokens')->delete();
            });
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        return response()->json(['message' => 'Factory Reset completed. All application data was cleared; the current Super Admin account, its role assignments, permissions and active session were preserved.']);
    }
}
