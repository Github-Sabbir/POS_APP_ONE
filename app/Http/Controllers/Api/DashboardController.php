<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $sales = DB::table('sales')->where('status','completed');
        $todaySales = (clone $sales)->whereDate('created_at',$today);
        $monthSales = (clone $sales)->whereDate('created_at','>=',$monthStart);
        return response()->json([
            'today'=>['sales_count'=>(clone $todaySales)->count(),'sales_total'=>(float)(clone $todaySales)->sum('grand_total'),'paid_total'=>(float)(clone $todaySales)->sum('paid_total')],
            'month'=>['sales_count'=>(clone $monthSales)->count(),'sales_total'=>(float)(clone $monthSales)->sum('grand_total'),'paid_total'=>(float)(clone $monthSales)->sum('paid_total')],
            'inventory'=>['products'=>DB::table('products')->where('is_active',true)->count(),'low_stock'=>DB::table('products')->where('is_active',true)->whereColumn('quantity','<=','min_stock')->where('quantity','>',0)->count(),'out_of_stock'=>DB::table('products')->where('is_active',true)->where('quantity','<=',0)->count(),'stock_cost_value'=>(float)DB::table('products')->where('is_active',true)->selectRaw('COALESCE(SUM(quantity * purchase_price),0) as total')->value('total')],
            'recent_sales'=>DB::table('sales')->leftJoin('customers','customers.id','=','sales.customer_id')->leftJoin('users','users.id','=','sales.user_id')->select('sales.id','sales.invoice_number','sales.grand_total','sales.paid_total','sales.payment_status','sales.created_at','customers.name as customer_name','users.name as cashier_name')->latest('sales.id')->limit(10)->get(),
            'restock_attention'=>DB::table('products')->where('is_active',true)->whereColumn('quantity','<=','min_stock')->orderBy('quantity')->limit(10)->get(['id','name','sku','quantity','min_stock']),
        ]);
    }

    public function analytics(Request $request)
    {
        $data = $request->validate([
            'from' => ['nullable','date'],
            'to' => ['nullable','date','after_or_equal:from'],
            'hour_date' => ['nullable','date'],
            'product_id' => ['nullable','integer','min:1'],
        ]);
        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to = $data['to'] ?? now()->toDateString();
        $range = fn ($q) => $q->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);
        $sales = DB::table('sales')->where('status', 'completed');
        $filtered = $range(clone $sales);
        $summary = (clone $filtered)->selectRaw('COUNT(*) sales_count, COALESCE(SUM(grand_total),0) gross_sales, COALESCE(SUM(discount_total),0) discounts, COALESCE(SUM(tax_total),0) tax, COALESCE(SUM(paid_total),0) collected')->first();
        $expenses = DB::table('expenses')->whereBetween('expense_date', [$from, $to])->sum('amount');
        $daily = (clone $filtered)->selectRaw('DATE(created_at) as day, COUNT(*) as orders, COALESCE(SUM(grand_total),0) as total')->groupBy('day')->orderBy('day')->get();
        $topProducts = DB::table('sale_items')->join('sales','sales.id','=','sale_items.sale_id')->where('sales.status','completed')->whereBetween('sales.created_at',[$from.' 00:00:00',$to.' 23:59:59'])->select('sale_items.product_id','sale_items.product_name')->selectRaw('SUM(sale_items.quantity) quantity, SUM(sale_items.line_total) revenue')->groupBy('sale_items.product_id','sale_items.product_name')->orderByDesc('revenue')->limit(10)->get();
        $payments = DB::table('sale_payments')->join('sales','sales.id','=','sale_payments.sale_id')->where('sales.status','completed')->whereBetween('sales.created_at',[$from.' 00:00:00',$to.' 23:59:59'])->where('sale_payments.status','completed')->select('sale_payments.method_name')->selectRaw('COUNT(*) transactions, SUM(sale_payments.amount) amount')->groupBy('sale_payments.method_name')->orderByDesc('amount')->get();
        $hourDate = $data['hour_date'] ?? now()->toDateString();
        $hourly = DB::table('sales')->where('status','completed')->whereDate('created_at',$hourDate)
            ->selectRaw("DATE_FORMAT(created_at, '%H:00') as hour, COUNT(*) as orders, COALESCE(SUM(grand_total),0) as total")
            ->groupBy('hour')->orderBy('hour')->get()->keyBy('hour');
        $hourly = collect(range(0, 23))->map(function ($hour) use ($hourly) { $key = sprintf('%02d:00', $hour); $row = $hourly->get($key); return ['hour'=>$key, 'orders'=>(int)($row->orders ?? 0), 'total'=>(float)($row->total ?? 0)]; });
        $productTrendQuery = DB::table('sale_items')->join('sales','sales.id','=','sale_items.sale_id')
            ->where('sales.status','completed')->whereBetween('sales.created_at',[$from.' 00:00:00',$to.' 23:59:59']);
        if (!empty($data['product_id'])) $productTrendQuery->where('sale_items.product_id',(int)$data['product_id']);
        $productTrend = $productTrendQuery->selectRaw('DATE(sales.created_at) as day, SUM(sale_items.quantity) as quantity, SUM(sale_items.line_total) as revenue')
            ->groupBy('day')->orderBy('day')->get();
        $staffPerformance = DB::table('sales')->leftJoin('users','users.id','=','sales.user_id')
            ->where('sales.status','completed')->whereBetween('sales.created_at',[$from.' 00:00:00',$to.' 23:59:59'])
            ->selectRaw("COALESCE(users.name, 'Unknown Staff') as staff, COUNT(sales.id) as orders, COALESCE(SUM(sales.grand_total),0) as revenue, COALESCE(SUM(sales.grand_total - sales.paid_total),0) as due")
            ->groupBy('users.id','users.name')->orderByDesc('revenue')->limit(20)->get();
        $stock = DB::table('products')->where('is_active',true)->selectRaw('COUNT(*) products, COALESCE(SUM(quantity * purchase_price),0) stock_cost, SUM(CASE WHEN quantity <= min_stock AND quantity > 0 THEN 1 ELSE 0 END) low_stock, SUM(CASE WHEN quantity <= 0 THEN 1 ELSE 0 END) out_of_stock')->first();
        return response()->json(['period'=>['from'=>$from,'to'=>$to], 'summary'=>$summary, 'expenses'=>(float)$expenses, 'net_after_expenses'=>(float)$summary->gross_sales-(float)$expenses, 'daily'=>$daily, 'top_products'=>$topProducts, 'payment_methods'=>$payments, 'inventory'=>$stock, 'hourly'=>$hourly, 'hour_date'=>$hourDate, 'product_trend'=>$productTrend, 'staff_performance'=>$staffPerformance]);
    }

    public function salesReport(Request $request)
    {
        $data=$request->validate(['from'=>['required','date'],'to'=>['required','date','after_or_equal:from'],'per_page'=>['nullable','integer','min:1','max:100']]);
        $query=DB::table('sales')->leftJoin('customers','customers.id','=','sales.customer_id')->leftJoin('users','users.id','=','sales.user_id')->whereBetween('sales.created_at',[$data['from'].' 00:00:00',$data['to'].' 23:59:59'])->select('sales.*','customers.name as customer_name','users.name as cashier_name')->orderByDesc('sales.id');
        $totals=DB::table('sales')->whereBetween('created_at',[$data['from'].' 00:00:00',$data['to'].' 23:59:59'])->selectRaw('COUNT(*) as sales_count, COALESCE(SUM(grand_total),0) as gross_total, COALESCE(SUM(paid_total),0) as collected_total')->first();
        return response()->json(['summary'=>$totals,'data'=>$query->paginate($data['per_page']??25)]);
    }
}
