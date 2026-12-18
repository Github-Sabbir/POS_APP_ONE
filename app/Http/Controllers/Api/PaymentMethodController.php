<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class PaymentMethodController extends Controller
{
    public function index(){ $rows=DB::table('payment_methods')->where('is_active',true)->orderByRaw("CASE WHEN LOWER(name)='cash' THEN 0 ELSE 1 END")->orderBy('name')->get(['id','name','is_active']); $bkash=DB::table('payment_gateway_configs')->where('gateway','bkash')->where('enabled',true)->exists(); if(!$bkash) $rows=$rows->reject(fn($m)=>strtolower($m->name)==='bkash')->values(); return response()->json(['data'=>$rows]); }
    public function manage(){return response()->json(['data'=>DB::table('payment_methods')->orderBy('name')->get(['id','name','is_active'])]);}
    public function store(Request $r){$d=$r->validate(['name'=>'required|string|max:80|unique:payment_methods,name','is_active'=>'sometimes|boolean']);$id=DB::table('payment_methods')->insertGetId(['name'=>trim($d['name']),'is_active'=>$d['is_active']??true,'created_at'=>now(),'updated_at'=>now()]);ActivityLogger::record($r,'Payment method created','Payments','PaymentMethod',$id,['name'=>$d['name']]);return response()->json(['data'=>DB::table('payment_methods')->find($id)],201);}
    public function update(Request $r,int $id){$row=DB::table('payment_methods')->find($id);abort_unless($row,404);$d=$r->validate(['name'=>['required','string','max:80',Rule::unique('payment_methods','name')->ignore($id)],'is_active'=>'required|boolean']);DB::table('payment_methods')->where('id',$id)->update(['name'=>trim($d['name']),'is_active'=>$d['is_active'],'updated_at'=>now()]);ActivityLogger::record($r,'Payment method updated','Payments','PaymentMethod',$id,['name'=>$d['name'],'is_active'=>$d['is_active']]);return response()->json(['data'=>DB::table('payment_methods')->find($id)]);}
    public function destroy(Request $r,int $id){$row=DB::table('payment_methods')->find($id);abort_unless($row,404);DB::table('payment_methods')->where('id',$id)->update(['is_active'=>false,'updated_at'=>now()]);ActivityLogger::record($r,'Payment method deactivated','Payments','PaymentMethod',$id,['name'=>$row->name]);return response()->json(['message'=>'Payment method deactivated. Historical payment records were preserved.']);}
}
