<?php
namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogger
{
    public static function record(Request $request, string $action, string $module, ?string $recordType = null, int|string|null $recordId = null, array $details = []): void
    {
        $user=$request->user();
        ActivityLog::create([
            'user_id'=>$user?->id,
            'user_name'=>$user?->name,
            'user_role'=>$user ? ($user->roles()->pluck('name')->implode(', ') ?: 'User') : null,
            'action'=>$action,'module'=>$module,'record_type'=>$recordType,'record_id'=>$recordId === null ? null : (string)$recordId,
            'ip_address'=>$request->ip(),'user_agent'=>substr((string)$request->userAgent(),0,2000),
            'result'=>'Success','details'=>$details ?: null,
        ]);
    }
}
