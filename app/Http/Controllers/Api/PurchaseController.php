<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(DB::table('purchases')->leftJoin('suppliers','suppliers.id','=','purchases.supplier_id')->select('purchases.*','suppliers.name as supplier_name')->orderByDesc('purchases.id')->paginate(min(max((int)$request->input('per_page',25),1),100)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'reference_number'=>['required','string','max:80','unique:purchases,reference_number'],
            'supplier_id'=>['nullable','integer','exists:suppliers,id'], 'discount_total'=>['nullable','numeric','min:0'],
            'paid_total'=>['nullable','numeric','min:0'], 'status'=>['nullable','in:received'],
            'items'=>['required','array','min:1'],'items.*.product_id'=>['required','integer','distinct','exists:products,id'],
            'items.*.quantity'=>['required','numeric','gt:0'],'items.*.unit_cost'=>['required','numeric','min:0'],
            'payments'=>['sometimes','array'],'payments.*.amount'=>['required','numeric','gt:0'],'payments.*.method'=>['required','string','max:80'],'payments.*.reference'=>['nullable','string','max:120'],
        ]);
        foreach (($data['payments'] ?? []) as $payment) { $method=DB::table('payment_methods')->whereRaw('LOWER(name)=?',[strtolower(trim($payment['method']))])->where('is_active',true)->first(); if(!$method || strtolower($method->name)==='bkash') throw ValidationException::withMessages(['payments'=>'Select an active supplier payment method other than bKash.']); }
        $purchase = DB::transaction(function () use ($data,$request) {
            $subtotal = 0; $lines = [];
            foreach ($data['items'] as $line) {
                $product = Product::query()->lockForUpdate()->findOrFail($line['product_id']);
                $qty = (float)$line['quantity']; $cost = (float)$line['unit_cost'];
                $before = (float)$product->quantity; $subtotal += round($qty*$cost,2);
                $lines[] = compact('product','qty','cost','before');
            }
            $discount = (float)($data['discount_total'] ?? 0);
            if ($discount > $subtotal) throw ValidationException::withMessages(['discount_total'=>'Discount cannot exceed purchase subtotal.']);
            $grand = round($subtotal-$discount,2);
            $payments = $data['payments'] ?? [];
            $paid = round(array_sum(array_column($payments,'amount')),2);
            if (!$payments && isset($data['paid_total'])) $paid = (float)$data['paid_total'];
            if (!$payments && $paid > 0) throw ValidationException::withMessages(['payments'=>'Provide a configured payment method when recording a paid amount.']);
            if ($paid > $grand) throw ValidationException::withMessages(['paid_total'=>'Paid amount cannot exceed purchase total.']);
            $purchaseId = DB::table('purchases')->insertGetId([
                'reference_number'=>$data['reference_number'],
                'supplier_id'=>$data['supplier_id'] ?? null,'user_id'=>$request->user()->id,'subtotal'=>round($subtotal,2),
                'discount_total'=>$discount,'grand_total'=>$grand,'paid_total'=>$paid,'status'=>$data['status'] ?? 'received','created_at'=>now(),'updated_at'=>now()
            ]);
            foreach ($lines as $line) {
                $p=$line['product']; $after=round($line['before']+$line['qty'],3);
                DB::table('purchase_items')->insert(['purchase_id'=>$purchaseId,'product_id'=>$p->id,'quantity'=>$line['qty'],'unit_cost'=>$line['cost'],'line_total'=>round($line['qty']*$line['cost'],2),'created_at'=>now(),'updated_at'=>now()]);
                if (($data['status'] ?? 'received') === 'received') {
                    $p->quantity=$after; $p->purchase_price=$line['cost']; $p->save();
                    StockMovement::create(['product_id'=>$p->id,'movement_type'=>'purchase','quantity_change'=>$line['qty'],'quantity_before'=>$line['before'],'quantity_after'=>$after,'reference_type'=>'purchase','reference_id'=>$purchaseId,'user_id'=>$request->user()->id]);
                }
            }
            foreach ($payments as $payment) DB::table('purchase_payments')->insert(['purchase_id'=>$purchaseId,'amount'=>$payment['amount'],'method'=>$payment['method'],'reference'=>$payment['reference']??null,'user_id'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);
            ActivityLogger::record($request,'Purchase received','Purchases','Purchase',$purchaseId,['grand_total'=>$grand,'item_count'=>count($lines)]);
            return $purchaseId;
        },3);
        return response()->json(['data'=>DB::table('purchases')->find($purchase)],201);
    }
}
