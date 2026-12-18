<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\ActivityLogger;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('expenses')->orderByDesc('expense_date')->orderByDesc('id');
        if ($request->filled('from')) $query->whereDate('expense_date','>=',$request->input('from'));
        if ($request->filled('to')) $query->whereDate('expense_date','<=',$request->input('to'));
        if ($request->filled('category')) $query->where('category',$request->input('category'));
        return response()->json($query->paginate(min(max((int)$request->input('per_page',25),1),100)));
    }
    public function store(Request $request)
    {
        $data=$request->validate(['title'=>['required','string','max:190'],'category'=>['nullable','string','max:100'],'amount'=>['required','numeric','gt:0'],'expense_date'=>['required','date'],'notes'=>['nullable','string']]);
        $id=DB::table('expenses')->insertGetId($data+['user_id'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);
        ActivityLogger::record($request,'Expense created','Expenses','Expense',$id,['amount'=>$data['amount']]);
        return response()->json(['data'=>DB::table('expenses')->find($id)],201);
    }
    public function update(Request $request, int $id)
    {
        abort_unless(DB::table('expenses')->where('id',$id)->exists(),404);
        $data=$request->validate(['title'=>['sometimes','required','string','max:190'],'category'=>['nullable','string','max:100'],'amount'=>['sometimes','required','numeric','gt:0'],'expense_date'=>['sometimes','required','date'],'notes'=>['nullable','string']]);
        DB::table('expenses')->where('id',$id)->update($data+['updated_at'=>now()]);
        ActivityLogger::record($request,'Expense updated','Expenses','Expense',$id);
        return response()->json(['data'=>DB::table('expenses')->find($id)]);
    }
    public function destroy(Request $request, int $id)
    {
        abort_unless(DB::table('expenses')->where('id',$id)->exists(),404);
        DB::table('expenses')->where('id',$id)->delete();
        ActivityLogger::record($request,'Expense deleted','Expenses','Expense',$id);
        return response()->json(['deleted'=>true]);
    }
}
