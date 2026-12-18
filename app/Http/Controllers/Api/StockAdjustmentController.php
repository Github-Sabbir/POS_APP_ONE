<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAdjustmentController extends Controller
{
    public function store(Request $request)
    {
        $data=$request->validate(['reason'=>['required','string','max:120'],'notes'=>['nullable','string'],'items'=>['required','array','min:1'],'items.*.product_id'=>['required','integer','distinct','exists:products,id'],'items.*.quantity_change'=>['required','numeric','not_in:0']]);
        $id=DB::transaction(function() use($data,$request){
            $ref='ADJ-'.now()->format('Ymd-His').'-'.strtoupper(bin2hex(random_bytes(3)));
            $adjustmentId=DB::table('stock_adjustments')->insertGetId(['reference_number'=>$ref,'user_id'=>$request->user()->id,'reason'=>$data['reason'],'notes'=>$data['notes']??null,'created_at'=>now(),'updated_at'=>now()]);
            foreach($data['items'] as $item){
                $product=Product::query()->lockForUpdate()->findOrFail($item['product_id']);
                $before=(float)$product->quantity; $change=(float)$item['quantity_change']; $after=round($before+$change,3);
                if($after < 0) throw ValidationException::withMessages(['items'=>"Adjustment would make {$product->name} stock negative."]);
                $product->quantity=$after; $product->save();
                DB::table('stock_adjustment_items')->insert(['adjustment_id'=>$adjustmentId,'product_id'=>$product->id,'quantity_change'=>$change,'created_at'=>now(),'updated_at'=>now()]);
                StockMovement::create(['product_id'=>$product->id,'movement_type'=>'adjustment','quantity_change'=>$change,'quantity_before'=>$before,'quantity_after'=>$after,'reference_type'=>'stock_adjustment','reference_id'=>$adjustmentId,'user_id'=>$request->user()->id,'notes'=>$data['reason']]);
            }
            ActivityLogger::record($request,'Stock adjusted','Inventory','StockAdjustment',$adjustmentId,['reason'=>$data['reason'],'item_count'=>count($data['items'])]);
            return $adjustmentId;
        },3);
        return response()->json(['data'=>DB::table('stock_adjustments')->find($id)],201);
    }
}
