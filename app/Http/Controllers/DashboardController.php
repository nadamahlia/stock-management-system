<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Models\CostEntry;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $period = (string) $request->input('period', 'all');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        [$from, $to] = match ($period) {
            'today' => [now()->toDateString(), now()->toDateString()],
            'week' => [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()],
            'month' => [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
            'year' => [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
            'custom' => [
                is_string($dateFrom) && $dateFrom !== '' ? $dateFrom : null,
                is_string($dateTo) && $dateTo !== '' ? $dateTo : null,
            ],
            default => [null, null],
        };

        $stockValue = (float) DB::table('stock_balances')
            ->join('products', 'products.id', '=', 'stock_balances.product_id')
            ->selectRaw('COALESCE(SUM(stock_balances.quantity * COALESCE(products.purchase_cost, 0)), 0) as total_value')
            ->value('total_value');

        $salesQuery = Sale::where('status', 'validated')
            ->when($from, fn ($q) => $q->whereDate('sale_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sale_date', '<=', $to));

        $revenue = (float) (clone $salesQuery)->sum('total_amount');

        $purchasesQuery = Purchase::where('status', 'validated')
            ->when($from, fn ($q) => $q->whereDate('purchase_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('purchase_date', '<=', $to));

        $totalPurchases = (float) (clone $purchasesQuery)->sum('total_amount');

        $cogs = (float) DB::table('sale_lines')
            ->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
            ->join('products', 'products.id', '=', 'sale_lines.product_id')
            ->where('sales.status', 'validated')
            ->when($from, fn ($q) => $q->whereDate('sales.sale_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sales.sale_date', '<=', $to))
            ->selectRaw('COALESCE(SUM(sale_lines.quantity * COALESCE(sale_lines.unit_cost, products.purchase_cost, 0)), 0) as total_cogs')
            ->value('total_cogs');

        $actualExpenses = (float) CostEntry::where('nature', 'actual_expense')
            ->when($from, fn ($q) => $q->whereDate('incurred_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('incurred_date', '<=', $to))
            ->sum('amount');

        $estimatedLosses = (float) CostEntry::where('nature', 'estimated_loss')
            ->when($from, fn ($q) => $q->whereDate('incurred_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('incurred_date', '<=', $to))
            ->sum('amount');

        $grossProfit = round($revenue - $cogs, 2);
        $netOperatingResult = round($grossProfit - $actualExpenses, 2);
        $profitMargin = $revenue > 0 ? round(($grossProfit / $revenue) * 100, 2) : 0.0;

        $customerDebts = (float) Sale::where('status', 'validated')
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as debt')
            ->value('debt');

        $supplierDebts = (float) Purchase::where('status', 'validated')
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as debt')
            ->value('debt');

        $entriesCount = StockMovement::whereIn('type', ['entry', 'transfer_in'])
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->count();

        $exitsCount = StockMovement::whereIn('type', ['exit', 'transfer_out'])
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->count();

        $stockSumExpr = 'COALESCE((SELECT SUM(quantity) FROM stock_balances WHERE stock_balances.product_id = products.id), 0)';
        $outOfStockCount = Product::where('product_type', '!=', ProductType::Service->value)
            ->whereRaw("{$stockSumExpr} <= 0")
            ->count();
        $lowStockCount = Product::where('product_type', '!=', ProductType::Service->value)
            ->where('min_stock', '>', 0)
            ->whereRaw("{$stockSumExpr} > 0 AND {$stockSumExpr} <= products.min_stock")
            ->count();

        $profitExpr = 'SUM(sale_lines.line_total - (sale_lines.quantity * COALESCE(sale_lines.unit_cost, products.purchase_cost, 0)))';

        // Top 10 best-selling products
        $bestSellingProducts = DB::table('sale_lines')
            ->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
            ->join('products', 'products.id', '=', 'sale_lines.product_id')
            ->where('sales.status', 'validated')
            ->when($from, fn ($q) => $q->whereDate('sales.sale_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sales.sale_date', '<=', $to))
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->selectRaw("products.id, products.name, products.sku, SUM(sale_lines.quantity) as total_qty, SUM(sale_lines.line_total) as total_revenue, {$profitExpr} as total_profit, COUNT(DISTINCT sales.id) as sales_count")
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        // Top 5 most profitable products
        $mostProfitableProducts = DB::table('sale_lines')
            ->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
            ->join('products', 'products.id', '=', 'sale_lines.product_id')
            ->where('sales.status', 'validated')
            ->when($from, fn ($q) => $q->whereDate('sales.sale_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sales.sale_date', '<=', $to))
            ->groupBy('products.id', 'products.name')
            ->selectRaw("products.id, products.name, SUM(sale_lines.line_total) as total_revenue, {$profitExpr} as total_profit")
            ->orderByDesc('total_profit')
            ->limit(5)
            ->get();

        // Least selling active products (bottom 5)
        $leastSellingProducts = DB::table('products')
            ->leftJoin('sale_lines', 'sale_lines.product_id', '=', 'products.id')
            ->leftJoin('sales', function ($join) use ($from, $to) {
                $join->on('sales.id', '=', 'sale_lines.sale_id')
                    ->where('sales.status', '=', 'validated');
                if ($from) {
                    $join->whereDate('sales.sale_date', '>=', $from);
                }
                if ($to) {
                    $join->whereDate('sales.sale_date', '<=', $to);
                }
            })
            ->where('products.is_active', true)
            ->groupBy('products.id', 'products.name')
            ->selectRaw('products.id, products.name, COALESCE(SUM(CASE WHEN sales.id IS NOT NULL THEN sale_lines.quantity ELSE 0 END), 0) as total_qty')
            ->orderBy('total_qty')
            ->orderBy('products.name')
            ->limit(5)
            ->get();

        // Sales by category (family)
        $salesByCategory = DB::table('sale_lines')
            ->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
            ->join('products', 'products.id', '=', 'sale_lines.product_id')
            ->join('families', 'families.id', '=', 'products.family_id')
            ->where('sales.status', 'validated')
            ->when($from, fn ($q) => $q->whereDate('sales.sale_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sales.sale_date', '<=', $to))
            ->groupBy('families.id', 'families.name')
            ->selectRaw('families.id, families.name, SUM(sale_lines.line_total) as total_revenue, SUM(sale_lines.quantity) as total_qty')
            ->orderByDesc('total_revenue')
            ->limit(6)
            ->get();

        // Sales by customer
        $salesByCustomer = DB::table('sales')
            ->join('customers', 'customers.id', '=', 'sales.customer_id')
            ->where('sales.status', 'validated')
            ->when($from, fn ($q) => $q->whereDate('sales.sale_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sales.sale_date', '<=', $to))
            ->groupBy('customers.id', 'customers.name')
            ->selectRaw('customers.id, customers.name, SUM(sales.total_amount) as total_revenue, COUNT(sales.id) as sales_count')
            ->orderByDesc('total_revenue')
            ->limit(6)
            ->get();

        // Purchases vs Sales chronological series
        $salesSeries = (clone $salesQuery)
            ->selectRaw('sale_date as dt, SUM(total_amount) as total')
            ->groupBy('sale_date')
            ->orderBy('sale_date')
            ->pluck('total', 'dt');

        $purchasesSeries = (clone $purchasesQuery)
            ->selectRaw('purchase_date as dt, SUM(total_amount) as total')
            ->groupBy('purchase_date')
            ->orderBy('purchase_date')
            ->pluck('total', 'dt');

        $allDates = collect($salesSeries->keys())
            ->merge($purchasesSeries->keys())
            ->map(fn ($d) => substr((string) $d, 0, 10))
            ->unique()
            ->sort()
            ->values()
            ->take(-14);

        $chartSeries = $allDates->map(function (string $dt) use ($salesSeries, $purchasesSeries) {
            $s = (float) ($salesSeries[$dt] ?? $salesSeries["{$dt} 00:00:00"] ?? 0);
            $p = (float) ($purchasesSeries[$dt] ?? $purchasesSeries["{$dt} 00:00:00"] ?? 0);

            return [
                'date' => $dt,
                'sales_total' => round($s, 2),
                'purchases_total' => round($p, 2),
            ];
        })->values();

        $expiringLots = ProductLot::with(['product', 'warehouse'])
            ->where('quantity', '>', 0)
            ->whereNotNull('expiration_date')
            ->whereDate('expiration_date', '<=', now()->addDays(30)->toDateString())
            ->orderBy('expiration_date')
            ->limit(8)
            ->get();

        $recentMovements = StockMovement::with(['product', 'warehouse'])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return Inertia::render('Dashboard', [
            'kpis' => [
                'stock_value' => round($stockValue, 2),
                'revenue' => round($revenue, 2),
                'total_purchases' => round($totalPurchases, 2),
                'cogs' => round($cogs, 2),
                'gross_profit' => $grossProfit,
                'actual_expenses' => round($actualExpenses, 2),
                'net_operating_result' => $netOperatingResult,
                'estimated_losses' => round($estimatedLosses, 2),
                'profit_margin' => $profitMargin,
                'customer_debts' => round(max(0, $customerDebts), 2),
                'supplier_debts' => round(max(0, $supplierDebts), 2),
                'entries_count' => $entriesCount,
                'exits_count' => $exitsCount,
                'total_products' => Product::count(),
                'total_customers' => Customer::count(),
                'total_suppliers' => Supplier::count(),
                'out_of_stock_count' => $outOfStockCount,
                'low_stock_count' => $lowStockCount,
            ],
            'bestSellingProducts' => $bestSellingProducts,
            'mostProfitableProducts' => $mostProfitableProducts,
            'leastSellingProducts' => $leastSellingProducts,
            'salesByCategory' => $salesByCategory,
            'salesByCustomer' => $salesByCustomer,
            'chartSeries' => $chartSeries,
            'expiringLots' => $expiringLots,
            'recentMovements' => $recentMovements,
            'filters' => [
                'period' => $period,
                'date_from' => is_string($dateFrom) ? $dateFrom : '',
                'date_to' => is_string($dateTo) ? $dateTo : '',
            ],
        ]);
    }
}
