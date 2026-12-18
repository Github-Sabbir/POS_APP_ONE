<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query()->with('category')->when($request->filled('search'), fn($q) => $q->where(fn($w) => $w->where('name','like','%'.$request->search.'%')->orWhere('sku','like','%'.$request->search.'%')->orWhere('barcode','like','%'.$request->search.'%')))->when($request->filled('category_id'), fn($q) => $q->where('category_id',$request->integer('category_id')))->when($request->has('active'), fn($q) => $q->where('is_active',$request->boolean('active')))->when($request->boolean('low_stock'), fn($q) => $q->whereColumn('quantity','<=','min_stock'))->orderBy('name');
        return response()->json($query->paginate(min(max((int)$request->input('per_page',25),1),100)));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name'=>['required','string','max:190'],'description'=>['nullable','string'],'sku'=>['nullable','string','max:100','unique:products,sku'],'barcode'=>['nullable','string','max:100','unique:products,barcode'],'category_id'=>['nullable','integer','exists:product_categories,id'],'brand_id'=>['nullable','integer','exists:brands,id'],'unit_id'=>['nullable','integer','exists:units,id'],'purchase_price'=>['required','numeric','min:0'],'selling_price'=>['required','numeric','min:0'],'wholesale_price'=>['nullable','numeric','min:0'],'tax_rate'=>['nullable','numeric','between:0,100'],'discount_rate'=>['nullable','numeric','between:0,100'],'quantity'=>['nullable','numeric','min:0'],'min_stock'=>['nullable','numeric','min:0'],'max_stock'=>['nullable','numeric','min:0'],'expiry_date'=>['nullable','date'],'is_active'=>['sometimes','boolean']]);
        return DB::transaction(function () use ($data,$request) {
            $opening = (float)($data['quantity'] ?? 0); $data['quantity'] = $opening;
            $product = Product::create($data);
            if ($opening > 0) StockMovement::create(['product_id'=>$product->id,'movement_type'=>'opening','quantity_change'=>$opening,'quantity_before'=>0,'quantity_after'=>$opening,'user_id'=>$request->user()->id,'notes'=>'Opening stock']);
            ActivityLogger::record($request,'Product created','Products','Product',$product->id);
            return response()->json(['data'=>$product],201);
        });
    }

    public function barcode(string $barcode)
    {
        $product = Product::query()->where('barcode',$barcode)->orWhereHas('barcodes',fn($q) => $q->where('barcode',$barcode))->first();
        if (!$product) return response()->json(['message'=>'Product not found.'],404);
        return response()->json(['data'=>$product->load('category')]);
    }

    public function show(Product $product) { return response()->json(['data'=>$product->load('category','stockMovements')]); }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate(['name'=>['sometimes','required','string','max:190'],'description'=>['nullable','string'],'sku'=>['nullable','string','max:100',Rule::unique('products','sku')->ignore($product->id)],'barcode'=>['nullable','string','max:100',Rule::unique('products','barcode')->ignore($product->id)],'category_id'=>['nullable','integer','exists:product_categories,id'],'brand_id'=>['nullable','integer','exists:brands,id'],'unit_id'=>['nullable','integer','exists:units,id'],'purchase_price'=>['sometimes','numeric','min:0'],'selling_price'=>['sometimes','numeric','min:0'],'wholesale_price'=>['nullable','numeric','min:0'],'tax_rate'=>['nullable','numeric','between:0,100'],'discount_rate'=>['nullable','numeric','between:0,100'],'min_stock'=>['nullable','numeric','min:0'],'max_stock'=>['nullable','numeric','min:0'],'expiry_date'=>['nullable','date'],'is_active'=>['sometimes','boolean']]);
        $product->update($data); ActivityLogger::record($request,'Product updated','Products','Product',$product->id); return response()->json(['data'=>$product->fresh()]);
    }

    public function destroy(Request $request, Product $product)
    {
        if ($product->stockMovements()->exists() || DB::table('sale_items')->where('product_id',$product->id)->exists() || DB::table('purchase_items')->where('product_id',$product->id)->exists()) return response()->json(['message'=>'This product has transaction history. Deactivate it instead of deleting.'],409);
        $product->delete(); ActivityLogger::record($request,'Product deleted','Products','Product',$product->id); return response()->json(['deleted'=>true]);
    }
}
