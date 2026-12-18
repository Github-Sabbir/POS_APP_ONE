<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\ActivityLogger;

class DirectoryController extends Controller
{
    private const TABLES = ['customers','suppliers','product_categories','brands','units'];

    private function table(string $table): string
    {
        abort_unless(in_array($table, self::TABLES, true), 404);
        return $table;
    }

    public function index(Request $request, string $table)
    {
        $table = $this->table($table);
        $query = DB::table($table);
        if ($table === 'customers') $query->addSelect(DB::raw('(customers.opening_balance + COALESCE((SELECT SUM(s.grand_total - s.paid_total) FROM sales s WHERE s.customer_id = customers.id),0)) AS outstanding_due'));
        if ($table === 'suppliers') $query->addSelect(DB::raw('(suppliers.opening_balance + COALESCE((SELECT SUM(p.grand_total - p.paid_total) FROM purchases p WHERE p.supplier_id = suppliers.id),0)) AS outstanding_due'));
        if ($table === 'product_categories') $query->addSelect(DB::raw('(SELECT COUNT(*) FROM products p WHERE p.category_id = product_categories.id) AS products_count'));
        if ($request->filled('search')) {
            $search = '%'.$request->string('search')->toString().'%';
            $query->where(function ($w) use ($search, $table) {
                $w->where('name', 'like', $search);
                if (in_array($table, ['customers','suppliers'], true)) $w->orWhere('phone', 'like', $search);
            });
        }
        if (in_array($table, ['suppliers','product_categories','brands'], true) && $request->has('active')) $query->where('is_active', $request->boolean('active'));
        return response()->json($query->orderBy('id','desc')->paginate(min(max((int)$request->input('per_page',25),1),100)));
    }

    public function store(Request $request, string $table)
    {
        $table = $this->table($table);
        $data = $this->validated($request, $table);
        $id = DB::table($table)->insertGetId($data + ['created_at'=>now(),'updated_at'=>now()]);
        ActivityLogger::record($request,ucfirst($table).' record created','Directory',ucfirst($table),$id);
        return response()->json(['data'=>DB::table($table)->find($id)],201);
    }

    public function update(Request $request, string $table, int $id)
    {
        $table = $this->table($table);
        abort_unless(DB::table($table)->where('id',$id)->exists(),404);
        $data = $this->validated($request, $table, $id);
        DB::table($table)->where('id',$id)->update($data + ['updated_at'=>now()]);
        ActivityLogger::record($request,ucfirst($table).' record updated','Directory',ucfirst($table),$id);
        return response()->json(['data'=>DB::table($table)->find($id)]);
    }

    public function destroy(Request $request, string $table, int $id)
    {
        $table = $this->table($table);
        abort_unless(DB::table($table)->where('id',$id)->exists(),404);
        if (in_array($table,['customers','suppliers','product_categories'],true)) {
            $column = $table === 'product_categories' ? 'category_id' : ($table === 'customers' ? 'customer_id' : 'supplier_id');
            $related = $table === 'customers' ? 'sales' : ($table === 'suppliers' ? 'purchases' : 'products');
            if (DB::table($related)->where($column,$id)->exists()) {
                if ($table === 'suppliers') {
                    DB::table($table)->where('id',$id)->update(['is_active'=>false,'updated_at'=>now()]);
                    ActivityLogger::record($request,ucfirst($table).' record deactivated','Directory',ucfirst($table),$id);
                    return response()->json(['deactivated'=>true,'message'=>'Record has transaction history and was deactivated instead.']);
                }
                return response()->json(['message'=>'This record is in use and cannot be deleted.'],409);
            }
        }
        if (in_array($table,['brands','units'],true)) {
            $column = $table === 'brands' ? 'brand_id' : 'unit_id';
            if (DB::table('products')->where($column,$id)->exists()) {
                return response()->json(['message'=>'This record is assigned to products and cannot be deleted.'],409);
            }
        }
        DB::table($table)->where('id',$id)->delete();
        ActivityLogger::record($request,ucfirst($table).' record deleted','Directory',ucfirst($table),$id);
        return response()->json(['deleted'=>true]);
    }

    private function validated(Request $request, string $table, ?int $ignoreId = null): array
    {
        $rules = match ($table) {
            'customers' => ['name'=>['required','string','max:160'],'phone'=>['nullable','string','max:40'],'email'=>['nullable','email','max:190'],'address'=>['nullable','string'],'credit_limit'=>['nullable','numeric','min:0'],'opening_balance'=>['nullable','numeric'],],
            'suppliers' => ['name'=>['required','string','max:160'],'phone'=>['nullable','string','max:40'],'email'=>['nullable','email','max:190'],'address'=>['nullable','string'],'opening_balance'=>['nullable','numeric'],'is_active'=>['sometimes','boolean']],
            'product_categories' => ['name'=>['required','string','max:120',Rule::unique($table,'name')->ignore($ignoreId)],'parent_id'=>['nullable','integer','exists:product_categories,id'],'description'=>['nullable','string'],'is_active'=>['sometimes','boolean']],
            'brands' => ['name'=>['required','string','max:120',Rule::unique($table,'name')->ignore($ignoreId)],'is_active'=>['sometimes','boolean']],
            'units' => ['name'=>['required','string','max:80',Rule::unique($table,'name')->ignore($ignoreId)],'short_name'=>['nullable','string','max:20']],
        };
        return $request->validate($rules);
    }
}
