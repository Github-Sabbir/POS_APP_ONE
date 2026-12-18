<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\StockMovement;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(Sale::with(['items','payments','customer'])->latest()->paginate(min(max((int)$request->input('per_page',25),1),100)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'idempotency_key'=>['required','string','max:100'], 'customer_id'=>['nullable','integer','exists:customers,id'],
            'items'=>['required','array','min:1'], 'items.*.product_id'=>['required','integer','distinct','exists:products,id'], 'items.*.quantity'=>['required','numeric','gt:0'],
            'discount_total'=>['nullable','numeric','min:0'], 'payments'=>['sometimes','array'], 'payments.*.method'=>['required','string','max:80'], 'payments.*.amount'=>['required','numeric','gt:0'], 'notes'=>['nullable','string']
        ]);

        foreach (($data['payments'] ?? []) as $payment) { if (strtolower(trim((string)$payment['method'])) === 'bkash') throw ValidationException::withMessages(['payments'=>'bKash payments must use the verified gateway checkout flow.']); }

        $existing = Sale::with(['items','payments','customer'])->where('idempotency_key',$data['idempotency_key'])->first();
        if ($existing) return response()->json(['data'=>$existing,'duplicate'=>true]);

        try {
        $sale = DB::transaction(function () use ($data,$request) {
            $lines=[]; $subtotal=0.0; $taxTotal=0.0; $productDiscountTotal=0.0;
            foreach ($data['items'] as $item) {
                $product=Product::query()->lockForUpdate()->findOrFail($item['product_id']);
                $qty=(float)$item['quantity'];
                if (!$product->is_active) throw ValidationException::withMessages(['items'=>'A selected product is inactive.']);
                if ((float)$product->quantity < $qty) throw ValidationException::withMessages(['items'=>"Insufficient stock for {$product->name}."]);
                $unit=(float)$product->selling_price; $base=round($unit*$qty,2); $discount=round($base*((float)$product->discount_rate/100),2); $tax=round(($base-$discount)*((float)$product->tax_rate/100),2); $total=round($base-$discount+$tax,2);
                $lines[]=['product'=>$product,'qty'=>$qty,'unit'=>$unit,'discount'=>$discount,'tax'=>$tax,'total'=>$total,'before'=>(float)$product->quantity];
                $subtotal += $base; $taxTotal += $tax; $productDiscountTotal += $discount;
            }
            $requestedDiscount=(float)($data['discount_total']??0);
            $discountableSubtotal=max(0,round($subtotal-$productDiscountTotal,2));
            if ($requestedDiscount > $discountableSubtotal) throw ValidationException::withMessages(['discount_total'=>'Additional discount cannot exceed the subtotal after product discounts.']);
            $discountTotal=round($productDiscountTotal+$requestedDiscount,2);
            $grand=round($subtotal-$discountTotal+$taxTotal,2); $payments=$data['payments']??[]; $paid=round(array_sum(array_column($payments,'amount')),2);
            if ($paid > $grand) throw ValidationException::withMessages(['payments'=>'Payment total cannot exceed invoice total.']);
            $sale=Sale::create(['invoice_number'=>'INV-'.now()->format('Ymd-His').'-'.strtoupper(bin2hex(random_bytes(3))),'idempotency_key'=>$data['idempotency_key'],'customer_id'=>$data['customer_id']??null,'user_id'=>$request->user()->id,'subtotal'=>round($subtotal,2),'discount_total'=>$discountTotal,'tax_total'=>round($taxTotal,2),'grand_total'=>$grand,'paid_total'=>$paid,'payment_status'=>$paid >= $grand ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),'status'=>'completed','notes'=>$data['notes']??null]);
            foreach ($lines as $line) {
                $p=$line['product']; SaleItem::create(['sale_id'=>$sale->id,'product_id'=>$p->id,'product_name'=>$p->name,'sku'=>$p->sku,'quantity'=>$line['qty'],'unit_price'=>$line['unit'],'discount_amount'=>$line['discount'],'tax_amount'=>$line['tax'],'line_total'=>$line['total']]);
                $after=round($line['before']-$line['qty'],3); $p->quantity=$after; $p->save();
                StockMovement::create(['product_id'=>$p->id,'movement_type'=>'sale','quantity_change'=>-$line['qty'],'quantity_before'=>$line['before'],'quantity_after'=>$after,'reference_type'=>'sale','reference_id'=>$sale->id,'user_id'=>$request->user()->id]);
            }
            foreach ($payments as $payment) { $method=DB::table('payment_methods')->whereRaw('LOWER(name) = ?', [strtolower(trim($payment['method']))])->where('is_active',true)->first(); if(!$method) throw ValidationException::withMessages(['payments'=>'The selected payment method is not active or configured.']); SalePayment::create(['sale_id'=>$sale->id,'payment_method_id'=>$method->id,'method_name'=>$method->name,'amount'=>$payment['amount'],'status'=>'completed']); }
            ActivityLogger::record($request,'Sale completed','Sales','Sale',$sale->id,['invoice_number'=>$sale->invoice_number,'grand_total'=>$grand]);
            return $sale;
        },3);
        } catch (QueryException $e) {
            // A concurrent retry may win the unique idempotency key race. Return that committed sale.
            $duplicate = Sale::with(['items','payments','customer'])->where('idempotency_key',$data['idempotency_key'])->first();
            if ($duplicate) return response()->json(['data'=>$duplicate,'duplicate'=>true]);
            throw $e;
        }
        return response()->json(['data'=>$sale->load(['items','payments','customer'])],201);
    }
}
