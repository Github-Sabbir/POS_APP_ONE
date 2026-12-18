<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleReturnController extends Controller
{
    public function index(Request $request)
    {
        $query=DB::table('sale_returns')->join('sales','sales.id','=','sale_returns.sale_id')->leftJoin('users','users.id','=','sale_returns.user_id')->select('sale_returns.*','sales.invoice_number','users.name as processed_by')->orderByDesc('sale_returns.id');
        if($request->filled('sale_id')) $query->where('sale_returns.sale_id',$request->integer('sale_id'));
        return response()->json($query->paginate(min(max((int)$request->input('per_page',25),1),100)));
    }

    public function store(Request $request)
    {
        $data=$request->validate([
            'sale_id'=>['required','integer','exists:sales,id'],'reason'=>['nullable','string'],
            'refund_method'=>['nullable','string','max:80'],'refund_reference'=>['nullable','string','max:120'],
            'items'=>['required','array','min:1'],'items.*.sale_item_id'=>['required','integer','distinct','exists:sale_items,id'],
            'items.*.quantity'=>['required','numeric','gt:0'],'items.*.restock'=>['sometimes','boolean'],
        ]);
        $returnId=DB::transaction(function() use($data,$request){
            $sale=Sale::query()->lockForUpdate()->findOrFail($data['sale_id']);
            if($sale->status !== 'completed') throw ValidationException::withMessages(['sale_id'=>'Only completed sales can be returned.']);
            $returnItems=[]; $total=0.0;
            foreach($data['items'] as $line){
                $saleItem=DB::table('sale_items')->where('id',$line['sale_item_id'])->where('sale_id',$sale->id)->lockForUpdate()->first();
                if(!$saleItem) throw ValidationException::withMessages(['items'=>'A sale item does not belong to the selected invoice.']);
                $already=(float)DB::table('sale_return_items')->where('sale_item_id',$saleItem->id)->sum('quantity');
                $qty=(float)$line['quantity'];
                if($qty > ((float)$saleItem->quantity-$already)) throw ValidationException::withMessages(['items'=>'Return quantity exceeds the remaining sold quantity.']);
                $unitRefund=round(((float)$saleItem->line_total)/max((float)$saleItem->quantity,0.001),2);
                $lineAmount=round($unitRefund*$qty,2); $total += $lineAmount;
                $returnItems[]=['sale_item'=>$saleItem,'quantity'=>$qty,'unit_refund'=>$unitRefund,'restock'=>(bool)($line['restock']??true)];
            }
            $available=max(0,round((float)$sale->paid_total,2));
            $refundAmount=min(round($total,2),$available);
            $returnId=DB::table('sale_returns')->insertGetId(['return_number'=>'RET-'.now()->format('Ymd-His').'-'.strtoupper(bin2hex(random_bytes(3))),'sale_id'=>$sale->id,'user_id'=>$request->user()->id,'total_amount'=>round($total,2),'status'=>'completed','reason'=>$data['reason']??null,'created_at'=>now(),'updated_at'=>now()]);
            foreach($returnItems as $line){
                $si=$line['sale_item'];
                DB::table('sale_return_items')->insert(['sale_return_id'=>$returnId,'sale_item_id'=>$si->id,'product_id'=>$si->product_id,'quantity'=>$line['quantity'],'unit_refund'=>$line['unit_refund'],'restocked'=>$line['restock'],'created_at'=>now(),'updated_at'=>now()]);
                if($line['restock']){
                    $product=Product::query()->lockForUpdate()->findOrFail($si->product_id);
                    $before=(float)$product->quantity; $after=round($before+$line['quantity'],3); $product->quantity=$after; $product->save();
                    StockMovement::create(['product_id'=>$product->id,'movement_type'=>'sale_return','quantity_change'=>$line['quantity'],'quantity_before'=>$before,'quantity_after'=>$after,'reference_type'=>'sale_return','reference_id'=>$returnId,'user_id'=>$request->user()->id,'notes'=>'Returned goods restocked']);
                }
            }
            if($refundAmount>0){
                DB::table('refunds')->insert(['sale_return_id'=>$returnId,'amount'=>round($refundAmount,2),'method'=>$data['refund_method']??'store_credit','reference'=>$data['refund_reference']??null,'user_id'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);
                $sale->paid_total=max(0,round((float)$sale->paid_total-$refundAmount,2));
            }
            $returnedBefore=(float)DB::table('sale_returns')->where('sale_id',$sale->id)->where('id','!=',$returnId)->sum('total_amount');
            $remaining=max(0,round((float)$sale->grand_total-$returnedBefore-$total,2));
            $sale->payment_status=(float)$sale->paid_total<=0?'unpaid':((float)$sale->paid_total >= $remaining?'paid':'partial');
            $sale->status=$remaining<=0?'returned':'completed';
            $sale->save();
            ActivityLogger::record($request,'Sale returned','Sales','SaleReturn',$returnId,['sale_id'=>$sale->id,'return_total'=>$total,'refund_amount'=>$refundAmount]);
            return $returnId;
        },3);
        return response()->json(['data'=>DB::table('sale_returns')->find($returnId)],201);
    }
}
