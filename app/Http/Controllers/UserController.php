<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;

class UserController extends Controller
{
    // user dashboard
    public function Dashboard(){
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfDay();
        $monthlyRows = Sale::query()->where('sale_type', 'CUSTOMER')->whereBetween('sale_date', [$monthStart, $monthEnd])
            ->selectRaw('currency, COUNT(*) AS sales_count, COALESCE(SUM(total_amount),0) AS revenue, COALESCE(SUM(total_amount - total_cost),0) AS profit')
            ->groupBy('currency')->get()->keyBy('currency');
        $monthlyRevenue = ['USD' => '0.00', 'AFN' => '0.00'];
        $monthlyProfit = ['USD' => '0.00', 'AFN' => '0.00'];
        foreach (['USD', 'AFN'] as $currency) {
            $monthlyRevenue[$currency] = (string) ($monthlyRows->get($currency)->revenue ?? '0.00');
            $monthlyProfit[$currency] = (string) ($monthlyRows->get($currency)->profit ?? '0.00');
        }

        $customerDueRows = Sale::query()->where('sale_type', 'CUSTOMER')
            ->selectRaw('currency, COALESCE(SUM(GREATEST(due_amount, 0)),0) AS amount')->groupBy('currency')->get()->keyBy('currency');
        $customerDue = ['USD' => (string) ($customerDueRows->get('USD')->amount ?? '0.00'), 'AFN' => (string) ($customerDueRows->get('AFN')->amount ?? '0.00')];
        $monthlySalesCount = (int) ($monthlyRows->sum('sales_count'));
        $monthlyItemQuantity = (string) DB::table('sale_items')->join('sales', 'sales.sale_id', '=', 'sale_items.sale_id')
            ->where('sales.sale_type', 'CUSTOMER')->whereBetween('sales.sale_date', [$monthStart, $monthEnd])->sum('sale_items.quantity');
        $newCustomers = DB::table('customers')->whereBetween('created_at', [$monthStart, $monthEnd])->count();

        $returnedByItem = DB::table('sale_return_items')->select('sale_item_id')
            ->selectRaw('SUM(quantity) AS returned_quantity, SUM(amount) AS returned_amount')
            ->groupBy('sale_item_id');
        $soldProductQuery = DB::table('sale_items as items')
            ->join('sales', 'sales.sale_id', '=', 'items.sale_id')
            ->join('products', 'products.product_id', '=', 'items.product_id')
            ->leftJoinSub($returnedByItem, 'returns', 'returns.sale_item_id', '=', 'items.sale_item_id')
            ->where('sales.sale_type', 'CUSTOMER')->whereBetween('sales.sale_date', [$monthStart, $monthEnd]);
        $topProducts = (clone $soldProductQuery)
            ->selectRaw('products.product_id, products.name, products.category, SUM(GREATEST(items.quantity - COALESCE(returns.returned_quantity,0),0)) AS quantity')
            ->selectRaw("SUM(CASE WHEN sales.currency='USD' THEN GREATEST(ROUND(items.quantity * items.unit_price,2) - COALESCE(returns.returned_amount,0),0) ELSE 0 END) AS sales_usd")
            ->selectRaw("SUM(CASE WHEN sales.currency='AFN' THEN GREATEST(ROUND(items.quantity * items.unit_price,2) - COALESCE(returns.returned_amount,0),0) ELSE 0 END) AS sales_afn")
            ->groupBy('products.product_id', 'products.name', 'products.category')->orderByDesc('quantity')->limit(5)->get();
        $categoryRows = (clone $soldProductQuery)
            ->selectRaw('products.category, SUM(GREATEST(items.quantity - COALESCE(returns.returned_quantity,0),0)) AS quantity')
            ->groupBy('products.category')->orderByDesc('quantity')->get();
        $categories = $categoryRows->groupBy(fn ($row) => trim((string) $row->category) ?: 'سایر')
            ->map(fn ($rows, $category) => (object) ['category' => $category, 'quantity' => $rows->sum('quantity')])
            ->sortByDesc('quantity')->take(5)->values();

        $recentSales = Sale::query()->with('customer')->withCount('items')->where('sale_type', 'CUSTOMER')
            ->orderByDesc('sale_date')->orderByDesc('sale_id')->limit(6)->get();
        $chartPeriods = $this->dashboardChartPeriods($today);

        return view('user.index', compact(
            'monthlyRevenue', 'monthlyProfit', 'customerDue', 'monthlySalesCount', 'monthlyItemQuantity',
            'newCustomers', 'topProducts', 'categories', 'recentSales', 'chartPeriods'
        ));
    }

    private function dashboardChartPeriods(Carbon $today): array
    {
        $periods = [];
        $weekdayNames = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
        $monthNames = ['جنوری', 'فبروری', 'مارچ', 'اپریل', 'می', 'جون', 'جولای', 'اگست', 'سپتمبر', 'اکتوبر', 'نومبر', 'دسمبر'];

        foreach (['week', 'month', 'year'] as $period) {
            if ($period === 'week') {
                $start = $today->copy()->startOfWeek(Carbon::SATURDAY);
                $keys = $labels = [];
                for ($index = 0; $index < 7; $index++) {
                    $day = $start->copy()->addDays($index);
                    $keys[] = $day->toDateString();
                    $labels[] = $weekdayNames[$index];
                }
                $bucketSql = 'DATE(sale_date)';
            } elseif ($period === 'month') {
                $start = $today->copy()->startOfMonth();
                $keys = $labels = [];
                for ($day = 1; $day <= $today->day; $day++) {
                    $date = $start->copy()->day($day);
                    $keys[] = $date->toDateString();
                    $labels[] = (string) $day;
                }
                $bucketSql = 'DATE(sale_date)';
            } else {
                $start = $today->copy()->startOfYear();
                $keys = $labels = [];
                foreach ($monthNames as $index => $name) {
                    $keys[] = $today->format('Y').'-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                    $labels[] = $name;
                }
                $bucketSql = "DATE_FORMAT(sale_date, '%Y-%m')";
            }

            $end = $period === 'year' ? $today->copy()->endOfYear() : $start->copy()->endOfMonth();
            if ($period === 'week') $end = $start->copy()->addDays(6)->endOfDay();
            if ($period !== 'year' && $end->gt($today)) $end = $today->copy()->endOfDay();
            $rows = Sale::query()->where('sale_type', 'CUSTOMER')->whereBetween('sale_date', [$start, $end])
                ->selectRaw("{$bucketSql} AS bucket, currency, COALESCE(SUM(total_amount),0) AS revenue, COALESCE(SUM(total_amount - total_cost),0) AS profit")
                ->groupByRaw("{$bucketSql}, currency")->get();
            $byBucket = $rows->keyBy(fn ($row) => $row->bucket.'|'.$row->currency);
            $values = ['USD' => ['revenue' => [], 'profit' => []], 'AFN' => ['revenue' => [], 'profit' => []]];
            foreach ($keys as $key) {
                foreach (['USD', 'AFN'] as $currency) {
                    $row = $byBucket->get($key.'|'.$currency);
                    $values[$currency]['revenue'][] = (float) ($row->revenue ?? 0);
                    $values[$currency]['profit'][] = (float) ($row->profit ?? 0);
                }
            }
            $periods[$period] = ['labels' => $labels, 'values' => $values];
        }

        return $periods;
    }

    // user profile settings
    public function Profile(Request $request){
        return view('user.profile.prfile', ['user' => $request->user()]);
    }

    // user logout
    public function UserLogout(Request $request){
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return Redirect::route('login');
    }
}
