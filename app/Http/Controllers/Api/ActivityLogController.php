<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query=ActivityLog::query()->with('user')->latest('id');
        if($request->filled('action')) $query->where('action','like','%'.$request->string('action')->toString().'%');
        if($request->filled('user_id')) $query->where('user_id',$request->integer('user_id'));
        if($request->filled('from')) $query->whereDate('created_at','>=',$request->input('from'));
        if($request->filled('to')) $query->whereDate('created_at','<=',$request->input('to'));
        return response()->json($query->paginate(min(max((int)$request->input('per_page',25),1),100)));
    }
}
