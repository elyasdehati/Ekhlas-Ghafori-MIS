<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Services\AccountPosting;
use App\Services\ExchangeRateService;
use App\Support\TablePagination;
use App\Support\DatePeriodFilter;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    private const LOCATION_TYPES = ['warehouse', 'branch'];

    public function AllSales(Request $request)
    {
        $perPage = TablePagination::perPage($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'currency' => ['nullable', Rule::in(['USD', 'AFN'])],
            'payment' => ['nullable', Rule::in(['due', 'paid'])],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $sales = Sale::query()->where('sale_type', 'CUSTOMER')->with(['customer', 'sellerBranch', 'sellerWarehouse'])
            ->with(['items'])
            ->withCount('items')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('sale_id', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%"))
                ->orWhereHas('sellerBranch', fn ($branch) => $branch->where('name', 'like', "%{$search}%"))
                ->orWhereHas('buyerBranch', fn ($branch) => $branch->where('name', 'like', "%{$search}%"))))
            ->when($filters['currency'] ?? null, fn ($query, $currency) => $query->where('currency', $currency))
            ->when(($filters['payment'] ?? null) === 'due', fn ($query) => $query->whereRaw(Sale::calculatedDueSql().' > 0'))
            ->when(($filters['payment'] ?? null) === 'paid', fn ($query) => $query->whereRaw(Sale::calculatedDueSql().' = 0'))
            ->orderByDesc('sale_date')->orderByDesc('sale_id');
        $period = DatePeriodFilter::apply($sales, $request, 'sale_date');
        if (($period['period'] ?? '') === 'custom') {
            $request->validate([
                'from_date' => ['required', 'date'],
                'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            ]);
        }
        $totalsQuery = (clone $sales)->setEagerLoads([]);
        $totalsQuery->getQuery()->columns = null;
        $totalsQuery->getQuery()->orders = null;
        $saleTotals = $totalsQuery->selectRaw('currency, COALESCE(SUM(total_amount),0) AS total_amount, COALESCE(SUM(total_cost),0) AS total_cost, COALESCE(SUM(amount_paid),0) AS amount_paid, COALESCE(SUM(due_amount),0) AS due_amount, COALESCE(SUM(profit_loss),0) AS profit_loss')->groupBy('currency')->get()->keyBy('currency');
        $itemTotalsQuery = (clone $sales)->setEagerLoads([]);
        $itemTotalsQuery->getQuery()->columns = null;
        $itemTotalsQuery->getQuery()->orders = null;
        $saleItemTotals = $itemTotalsQuery->join('sale_items', 'sale_items.sale_id', '=', 'sales.sale_id')
            ->selectRaw('sales.currency, COUNT(sale_items.sale_item_id) AS items_count')->groupBy('sales.currency')->get()->keyBy('currency');
        $summaryQuery = Sale::query()->where('sale_type', 'CUSTOMER')
            ->when($period['from_date'] ?? null, fn ($query, $date) => $query->whereDate('sale_date', '>=', $date))
            ->when($period['to_date'] ?? null, fn ($query, $date) => $query->whereDate('sale_date', '<=', $date));
        $periodSales = (clone $summaryQuery)->count();
        $periodTotals = $summaryQuery->selectRaw('currency, COALESCE(SUM(total_amount),0) AS total_amount, COALESCE(SUM(total_cost),0) AS total_cost, COALESCE(SUM(amount_paid),0) AS amount_paid, COALESCE(SUM(due_amount),0) AS due_amount')
            ->groupBy('currency')->get()->keyBy('currency');
        $applyPeriod = function ($query, string $column) use ($period) {
            return $query
                ->when($period['from_date'] ?? null, fn ($builder, $date) => $builder->whereDate($column, '>=', $date))
                ->when($period['to_date'] ?? null, fn ($builder, $date) => $builder->whereDate($column, '<=', $date));
        };
        $returnedByItem = DB::table('sale_return_items')->select('sale_item_id')
            ->selectRaw('SUM(quantity) AS returned_quantity, SUM(amount) AS returned_amount, SUM(cost_amount) AS returned_cost')->groupBy('sale_item_id');
        $soldProducts = $applyPeriod(DB::table('sale_items as si')
            ->join('sales as s', 's.sale_id', '=', 'si.sale_id')
            ->join('products as p', 'p.product_id', '=', 'si.product_id')
            ->leftJoinSub($returnedByItem, 'returns', 'returns.sale_item_id', '=', 'si.sale_item_id')
            ->where('s.sale_type', 'CUSTOMER'), 's.sale_date')
            ->selectRaw("p.product_id, p.name, s.currency, SUM(GREATEST(si.quantity - COALESCE(returns.returned_quantity, 0), 0)) AS quantity, SUM(GREATEST(ROUND(si.quantity * si.unit_price, 2) - COALESCE(returns.returned_amount, 0), 0)) AS sales_total, SUM(GREATEST(si.cost_amount - COALESCE(returns.returned_cost, 0), 0)) AS purchase_total")
            ->groupBy('p.product_id', 'p.name', 's.currency')->orderBy('p.name')->get();
        $receivedByCustomer = $applyPeriod(DB::table('sales as s')->join('customers as c', 'c.customer_id', '=', 's.customer_id')
            ->where('s.sale_type', 'CUSTOMER'), 's.sale_date')
            ->selectRaw('c.customer_id, c.name, s.currency, COUNT(*) AS sales_count, COALESCE(SUM(s.amount_paid),0) AS amount_paid')
            ->groupBy('c.customer_id', 'c.name', 's.currency')->havingRaw('SUM(s.amount_paid) > 0')->orderBy('c.name')->get();
        $itemTotalsBySale = DB::table('sale_items')->select('sale_id')
            ->selectRaw('SUM(ROUND(quantity * unit_price, 2)) AS sale_total')->groupBy('sale_id');
        $returnsBySale = DB::table('sale_returns')->select('sale_id')->selectRaw('SUM(return_amount) AS returned_total')->groupBy('sale_id');
        $dueByCustomer = $applyPeriod(DB::table('sales as s')
            ->leftJoinSub($itemTotalsBySale, 'item_totals', 'item_totals.sale_id', '=', 's.sale_id')
            ->leftJoinSub($returnsBySale, 'return_totals', 'return_totals.sale_id', '=', 's.sale_id')
            ->join('customers as c', 'c.customer_id', '=', 's.customer_id')
            ->where('s.sale_type', 'CUSTOMER'), 's.sale_date')
            ->whereRaw('GREATEST(COALESCE(item_totals.sale_total, 0) - COALESCE(return_totals.returned_total, 0) - s.amount_paid, 0) > 0')
            ->selectRaw('c.customer_id, c.name, s.currency, COUNT(*) AS sales_count, SUM(GREATEST(COALESCE(item_totals.sale_total, 0) - COALESCE(return_totals.returned_total, 0) - s.amount_paid, 0)) AS due_total')
            ->groupBy('c.customer_id', 'c.name', 's.currency')->orderBy('c.name')->get();
        $sales = $sales->paginate($perPage)->withQueryString();
        $sales->getCollection()->each(fn (Sale $sale) => $this->decorateSaleFinancials($sale));
        $saleReturns = SaleReturn::query()->with(['sale.customer', 'items.saleItem.product'])
            ->whereHas('sale', fn ($query) => $query->where('sale_type', 'CUSTOMER'))
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('return_id', 'like', "%{$search}%")
                ->orWhere('sale_id', 'like', "%{$search}%")
                ->orWhereHas('sale.customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%"))))
            ->when($filters['currency'] ?? null, fn ($query, $currency) => $query->where('currency', $currency));
        DatePeriodFilter::apply($saleReturns, $request, 'return_date');
        $saleReturns = $saleReturns->orderByDesc('return_date')->orderByDesc('return_id')
            ->paginate($perPage, ['*'], 'returns_page')->withQueryString();
        $saleFormProducts = Product::where('status', 'active')->orderBy('name')->get();
        $mainBranch = Branch::where('is_main', true)->first();

        return view('user.backend.sale.index', [
            'sales' => $sales,
            'saleReturns' => $saleReturns,
            'perPage' => $perPage,
            'search' => $search,
            'filters' => $filters,
            'period' => $period,
            'saleTotals' => $saleTotals,
            'saleItemTotals' => $saleItemTotals,
            'periodSales' => $periodSales,
            'periodTotals' => $periodTotals,
            'soldProducts' => $soldProducts,
            'receivedByCustomer' => $receivedByCustomer,
            'dueByCustomer' => $dueByCustomer,
            'products' => $saleFormProducts,
            'customers' => Customer::orderBy('name')->get(),
            'mainBranch' => $mainBranch,
            'purchaseUnitCostsUsd' => Product::purchaseUnitCostsUsd($saleFormProducts->pluck('product_id')),
            'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts(),
            'usdToAfnRate' => app(ExchangeRateService::class)->saved()['rate'] ?? null,
            'purchaseUnitCosts' => Product::purchaseUnitCostsInLatestCurrency($saleFormProducts->pluck('product_id')),
        ]);
    }

    public function CreateSale()
    {
        $products = Product::where('status', 'active')->orderBy('name')->get();
        return view('user.backend.sale.create', [
            'products' => $products,
            'customers' => Customer::orderBy('name')->get(),
            'mainBranch' => Branch::where('is_main', true)->first(),
            'purchaseUnitCostsUsd' => Product::purchaseUnitCostsUsd($products->pluck('product_id')),
            'purchaseUnitCosts' => Product::purchaseUnitCostsInLatestCurrency($products->pluck('product_id')),
            'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts(),
            'usdToAfnRate' => app(ExchangeRateService::class)->saved()['rate'] ?? null,
        ]);
    }

    public function StoreSale(Request $request)
    {
        $data = $this->validatedSale($request);

        try {
            $duplicate = DB::transaction(function () use ($data) {
                if (Sale::where('request_token', $data['request_token'])->exists()) {
                    return true;
                }

                $productIds = array_values(array_unique(array_map(fn ($item) => (int) $item['product_id'], $data['items'])));
                sort($productIds, SORT_NUMERIC);
                $lockedProductIds = Product::whereIn('product_id', $productIds)->orderBy('product_id')->lockForUpdate()
                    ->pluck('product_id')->map(fn ($id) => (int) $id)->all();
                if ($lockedProductIds !== $productIds) {
                    throw ValidationException::withMessages(['items' => 'یکی از محصولات دیگر در دسترس نیست.']);
                }

                $quantities = [];
                foreach ($data['items'] as $item) {
                    $productId = (int) $item['product_id'];
                    $quantities[$productId] = $this->bigAdd($quantities[$productId] ?? '0', $this->toScaledInteger($item['quantity'], 3));
                }
                ksort($quantities, SORT_NUMERIC);

                $buyerBranchId = $data['sale_type'] === 'BRANCH' ? (int) $data['buyer_branch_id'] : null;
                if ($buyerBranchId && $data['source_type'] === 'branch' && (int) $data['source_id'] === $buyerBranchId) {
                    throw ValidationException::withMessages(['buyer_branch_id' => 'شعبهٔ فروشنده و خریدار باید متفاوت باشند.']);
                }

                $sellerStocks = [];
                $buyerStocks = [];
                foreach ($quantities as $productId => $quantity) {
                    $stock = $this->stockAt($productId, $data['source_type'], (int) $data['source_id'], true);
                    if (! $stock || $this->bigCompare($this->toScaledInteger($stock->quantity, 3), $quantity) < 0) {
                        throw ValidationException::withMessages(['items' => 'موجودی کافی برای یکی از محصولات در موقعیت فروشنده وجود ندارد.']);
                    }
                    $sellerStocks[$productId] = $stock;

                    if ($buyerBranchId) {
                        $buyer = $this->stockAt($productId, 'branch', $buyerBranchId, true);
                        if (! $buyer) {
                            $buyer = $this->createStock($productId, 'branch', $buyerBranchId);
                        }
                        $buyerStocks[$productId] = $buyer;
                    }
                }

                $exchangeRate = $data['currency'] === 'USD' ? '1000000' : $this->toScaledInteger($data['exchange_rate'], 6);
                $itemsToCreate = [];
                $totalMinor = '0';
                $costMinor = '0';
                foreach ($data['items'] as $index => $item) {
                    $productId = (int) $item['product_id'];
                    $quantityScaled = $this->toScaledInteger($item['quantity'], 3);
                    $unitPriceScaled = $this->toScaledInteger($item['unit_price'], 4);
                    $lineTotal = $this->lineAmountMinor($quantityScaled, $unitPriceScaled);
                    $unitCostUsd = $this->weightedPurchaseCost($productId);
                    $unitCostInSaleCurrency = $this->weightedPurchaseCostInCurrency($productId, $data['currency'], $exchangeRate);
                    $lineCost = $this->lineAmountMinor($quantityScaled, $unitCostInSaleCurrency);
                    $totalMinor = $this->bigAdd($totalMinor, $lineTotal);
                    $costMinor = $this->bigAdd($costMinor, $lineCost);
                    $itemsToCreate[] = [
                        'product_id' => $productId,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'total_price' => $this->formatMinor($lineTotal),
                        'unit_cost_usd' => $this->formatScaled($unitCostUsd, 4),
                        'cost_amount' => $this->formatMinor($lineCost),
                    ];
                }
                if (strlen($totalMinor) > 18 || strlen($costMinor) > 18) {
                    throw ValidationException::withMessages(['items' => 'مبلغ فروش از ظرفیت قابل ذخیره بیشتر است.']);
                }

                $paidMinor = $this->toScaledInteger($data['amount_paid'] ?? '0', 2);
                if ($this->bigCompare($paidMinor, $totalMinor) > 0) {
                    throw ValidationException::withMessages(['amount_paid' => 'مبلغ پرداخت‌شده نمی‌تواند از مجموع فروش بیشتر باشد.']);
                }
                if ($paidMinor !== '0' && empty($data['payment_account_id'])) {
                    throw ValidationException::withMessages(['payment_account_id' => 'برای مبلغ پرداخت‌شده، حساب نقد یا بانک مقصد را انتخاب کنید.']);
                }
                if ($paidMinor !== '0' && ! app(AccountPosting::class)->validMainPaymentAccount($data['payment_account_id'])) {
                    throw ValidationException::withMessages(['payment_account_id' => 'حساب فعال نقد یا بانک فروشگاه اصلی را انتخاب کنید.']);
                }
                $profitMinor = $this->signedDifference($totalMinor, $costMinor);

                if ($data['sale_type'] === 'CUSTOMER') {
                    $customerId = $data['customer_id'] ?? Customer::create($data['new_customer'])->customer_id;
                    $buyerBranchId = null;
                } else {
                    $customerId = null;
                }

                $sale = Sale::create([
                    'sale_type' => $data['sale_type'],
                    'customer_id' => $customerId,
                    'branch_id' => $data['source_type'] === 'branch' ? $data['source_id'] : null,
                    'warehouse_id' => $data['source_type'] === 'warehouse' ? $data['source_id'] : null,
                    'buyer_branch_id' => $buyerBranchId,
                    'currency' => $data['currency'],
                    'exchange_rate' => $data['currency'] === 'USD' ? '1.000000' : $data['exchange_rate'],
                    'total_amount' => $this->formatMinor($totalMinor),
                    'total_cost' => $this->formatMinor($costMinor),
                    'amount_paid' => $this->formatMinor($paidMinor),
                    'due_amount' => $this->formatMinor($this->bigCompare($paidMinor, $totalMinor) > 0 ? '0' : $this->bigSubtract($totalMinor, $paidMinor)),
                    'profit_loss' => $this->formatSignedMinor($profitMinor),
                    'sale_date' => $data['sale_date'],
                    'request_token' => $data['request_token'],
                ]);

                foreach ($itemsToCreate as $item) {
                    $sale->items()->create($item);
                }

                foreach ($quantities as $productId => $quantity) {
                    $sellerStock = $sellerStocks[$productId];
                    $sellerStock->quantity = $this->formatScaled(
                        $this->bigSubtract($this->toScaledInteger($sellerStock->quantity, 3), $quantity), 3
                    );
                    $sellerStock->save();

                    if ($buyerBranchId) {
                        $buyerStock = $buyerStocks[$productId];
                        $buyerStock->quantity = $this->formatScaled(
                            $this->bigAdd($this->toScaledInteger($buyerStock->quantity, 3), $quantity), 3
                        );
                        $this->assertQuantityFits($this->toScaledInteger($buyerStock->quantity, 3));
                        $buyerStock->save();

                    }
                }

                app(AccountPosting::class)->recordSale($sale, !empty($data['payment_account_id']) ? (int) $data['payment_account_id'] : null);

                return false;
            }, 3);
        } catch (QueryException $exception) {
            if (Sale::where('request_token', $data['request_token'])->exists()) {
                return redirect()->route('all.sales')->with('success', 'این فروش قبلاً ثبت شده بود.');
            }
            throw $exception;
        }

        return redirect()->route('all.sales')->with('success', $duplicate ? 'این درخواست فروش قبلاً ثبت شده بود.' : 'فروش با موفقیت ثبت شد.');
    }

    public function ShowSale(Request $request, int $saleId)
    {
        $perPage = TablePagination::perPage($request);
        $sale = Sale::with(['customer', 'sellerBranch', 'sellerWarehouse', 'buyerBranch', 'items.product', 'saleReturns.items.saleItem.product', 'saleReturns.account'])
            ->findOrFail($saleId);
        [$revenue, $cost] = $this->calculateSaleItemTotals($sale);
        $paid = $this->toScaledInteger((string) $sale->amount_paid, 2);
        $returnedQuantities = DB::table('sale_return_items as sri')
            ->join('sale_returns as sr', 'sr.return_id', '=', 'sri.return_id')
            ->where('sr.sale_id', $sale->sale_id)
            ->select('sri.sale_item_id')->selectRaw('SUM(sri.quantity) AS returned_quantity')
            ->groupBy('sri.sale_item_id')->pluck('returned_quantity', 'sale_item_id');
        $remainingQuantity = '0';
        foreach ($sale->items as $saleItem) {
            $soldScaled = $this->toScaledInteger((string) $saleItem->quantity, 3);
            $returnedScaled = $this->toScaledInteger((string) ($returnedQuantities[$saleItem->sale_item_id] ?? '0'), 3);
            $remaining = $this->bigSubtract($soldScaled, $returnedScaled);
            $saleItem->setAttribute('display_returned_quantity', $this->formatScaled($returnedScaled, 3));
            $saleItem->setAttribute('display_returnable_quantity', $this->formatScaled($remaining, 3));
            $remainingQuantity = $this->bigAdd($remainingQuantity, $remaining);
        }
        $sale->setAttribute('display_total_amount', $this->formatMinor($revenue));
        $sale->setAttribute('display_total_cost', $this->formatMinor($cost));
        $sale->setAttribute('display_total_quantity', $this->formatScaled($remainingQuantity, 3));
        $sale->setAttribute('display_amount_paid', $this->formatMinor($paid));
        $sale->setAttribute('display_due_amount', $this->formatMinor($this->bigCompare($paid, $revenue) >= 0 ? '0' : $this->bigSubtract($revenue, $paid)));
        $sale->setAttribute('display_profit_loss', $this->formatSignedMinor($this->signedDifference($revenue, $cost)));
        $sale->setAttribute('display_paid_profit_loss', $this->formatSignedMinor($this->signedDifference($paid, $cost)));
        $items = $sale->items()->with('product')->paginate($perPage)->withQueryString();
        foreach ($items as $item) {
            $returnedScaled = $this->toScaledInteger((string) ($returnedQuantities[$item->sale_item_id] ?? '0'), 3);
            $item->setAttribute('display_returned_quantity', $this->formatScaled($returnedScaled, 3));
            $item->setAttribute('display_returnable_quantity', $this->formatScaled($this->bigSubtract($this->toScaledInteger((string) $item->quantity, 3), $returnedScaled), 3));
        }
        foreach ($items as $item) {
            $quantity = $this->toScaledInteger((string) $item->quantity, 3);
            $returned = DB::table('sale_return_items as sri')
                ->join('sale_returns as sr', 'sr.return_id', '=', 'sri.return_id')
                ->where('sr.sale_id', $sale->sale_id)->where('sri.sale_item_id', $item->sale_item_id)
                ->selectRaw('COALESCE(SUM(sri.amount), 0) AS amount, COALESCE(SUM(sri.cost_amount), 0) AS cost_amount')
                ->first();
            $lineRevenue = $this->bigSubtract(
                $this->lineAmountMinor($quantity, $this->toScaledInteger((string) $item->unit_price, 4)),
                $this->toScaledInteger((string) $returned->amount, 2)
            );
            $lineCost = $this->bigSubtract($this->toScaledInteger((string) $item->cost_amount, 2), $this->toScaledInteger((string) $returned->cost_amount, 2));
            $allocatedPaid = $revenue === '0' ? '0' : $this->divideRounded($this->bigMultiply($lineRevenue, $paid), $revenue);
            $item->setAttribute('display_total_price', $this->formatMinor($lineRevenue));
            $item->setAttribute('display_allocated_paid', $this->formatMinor($allocatedPaid));
            $item->setAttribute('display_allocated_due', $this->formatMinor($this->bigSubtract($lineRevenue, $allocatedPaid)));
            $item->setAttribute('display_cost_amount', $this->formatMinor($lineCost));
            $item->setAttribute('display_unit_cost', $quantity === '0' ? '0.0000' : $this->formatScaled($this->divideRounded($this->bigMultiply($lineCost, '100000'), $quantity), 4));
            $item->setAttribute('display_paid_profit_loss', $this->formatSignedMinor($this->signedDifference($allocatedPaid, $lineCost)));
        }

        $products = Product::where('status', 'active')->orWhereIn('product_id', $sale->items->pluck('product_id')->unique())->orderBy('name')->get();
        return view('user.backend.sale.show', [
            'sale' => $sale,
            'items' => $items,
            'perPage' => $perPage,
            'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts(),
            'products' => $products,
            'customers' => Customer::orderBy('name')->get(),
            'mainBranch' => $sale->sellerBranch ?: Branch::where('is_main', true)->first(),
            'purchaseUnitCostsUsd' => Product::purchaseUnitCostsUsd($products->pluck('product_id')),
            'purchaseUnitCosts' => Product::purchaseUnitCostsInLatestCurrency($products->pluck('product_id')),
            'usdToAfnRate' => app(ExchangeRateService::class)->saved()['rate'] ?? null,
        ]);
    }

    public function EditSale(int $saleId)
    {
        $sale = Sale::with(['items', 'sellerBranch', 'sellerWarehouse'])->where('sale_type', 'CUSTOMER')->findOrFail($saleId);
        $existingProductIds = $sale->items->pluck('product_id')->unique();
        $products = Product::where('status', 'active')->orWhereIn('product_id', $existingProductIds)->orderBy('name')->get();
        $sellerBranch = $sale->branch_id ? Branch::find($sale->branch_id) : null;
        $mainBranch = $sellerBranch ?: Branch::where('is_main', true)->first();

        return view('user.backend.sale.edit', [
            'sale' => $sale,
            'products' => $products,
            'customers' => Customer::orderBy('name')->get(),
            'mainBranch' => $mainBranch,
            'purchaseUnitCostsUsd' => Product::purchaseUnitCostsUsd($products->pluck('product_id')),
            'purchaseUnitCosts' => Product::purchaseUnitCostsInLatestCurrency($products->pluck('product_id')),
            'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts(),
            'usdToAfnRate' => app(ExchangeRateService::class)->saved()['rate'] ?? null,
        ]);
    }

    public function UpdateSale(Request $request, int $saleId)
    {
        if ($request->input('customer_id') === 'new') {
            $request->merge(['customer_id' => null]);
        }
        $newCustomerRequired = ! $request->filled('customer_id');
        $saleData = $request->validate([
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'customer_id')],
            'new_customer.name' => [Rule::requiredIf($newCustomerRequired), 'nullable', 'string', 'max:255'],
            'new_customer.phone' => ['nullable', 'string', 'max:50'],
            'new_customer.email' => ['nullable', 'email', 'max:255'],
            'new_customer.address' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', Rule::in(['USD', 'AFN'])],
            'exchange_rate' => [$request->input('currency') === 'AFN' ? 'required' : 'nullable', 'numeric', 'regex:/^(?:0|[1-9]\\d{0,11})(?:\\.\\d{1,6})?$/', 'gt:0'],
            'sale_date' => ['required', 'date'],
            'amount_paid' => ['nullable', 'numeric', 'regex:/^(?:0|[1-9]\\d{0,15})(?:\\.\\d{1,2})?$/', 'gte:0'],
            'payment_account_id' => ['nullable', 'integer', Rule::exists('accounts', 'account_id')],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'product_id')->where(function ($query) use ($saleId) {
                $query->where('status', 'active')->orWhereIn('product_id', DB::table('sale_items')->select('product_id')->where('sale_id', $saleId));
            })],
            'items.*.quantity' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\\d{0,14})(?:\\.\\d{1,3})?$/', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\\d{0,13})(?:\\.\\d{1,4})?$/', 'gte:0'],
        ]);
        $saleData['customer_id'] = $saleData['customer_id'] ?? null;
        $saleData['new_customer'] = $saleData['customer_id']
            ? []
            : array_filter($saleData['new_customer'] ?? [], fn ($value) => $value !== null && $value !== '');

        DB::transaction(function () use ($saleId, $saleData) {
            $sale = Sale::where('sale_id', $saleId)->lockForUpdate()->firstOrFail();
            if ($sale->sale_type !== 'CUSTOMER' || $sale->stock_transfer_id) {
                throw ValidationException::withMessages(['sale' => 'فقط فروش مستقیم به مشتری از این صفحه قابل ویرایش است.']);
            }
            if ($sale->saleReturns()->exists()) throw ValidationException::withMessages(['sale' => 'فروش دارای سابقهٔ برگشت است و برای حفظ تاریخچه قابل ویرایش نیست.']);
            if ($sale->financially_posted && $saleData['currency'] !== $sale->currency) throw ValidationException::withMessages(['currency' => 'ارز فروش پس از ثبت مالی قابل تغییر نیست.']);
            $oldPaid = $this->toScaledInteger((string) $sale->amount_paid, 2);
            $legacyPaid = $oldPaid;

            $locationType = $sale->branch_id ? 'branch' : 'warehouse';
            $locationId = (int) ($sale->branch_id ?: $sale->warehouse_id);
            if (! $locationId) {
                throw ValidationException::withMessages(['sale' => 'موقعیت فروشندهٔ این فروش پیدا نشد؛ ویرایش امن نیست.']);
            }

            $oldItems = $sale->items()->get();
            $oldQuantities = [];
            foreach ($oldItems as $item) {
                $id = (int) $item->product_id;
                $oldQuantities[$id] = $this->bigAdd($oldQuantities[$id] ?? '0', $this->toScaledInteger($item->quantity, 3));
            }
            $newQuantities = [];
            foreach ($saleData['items'] as $item) {
                $id = (int) $item['product_id'];
                $newQuantities[$id] = $this->bigAdd($newQuantities[$id] ?? '0', $this->toScaledInteger($item['quantity'], 3));
            }
            $productIds = array_values(array_unique(array_merge(array_keys($oldQuantities), array_keys($newQuantities))));
            sort($productIds, SORT_NUMERIC);
            Product::whereIn('product_id', $productIds)->orderBy('product_id')->lockForUpdate()->get();

            $stockChanges = [];
            foreach ($productIds as $productId) {
                $stock = $this->stockAt($productId, $locationType, $locationId, true);
                $current = $stock ? $this->toScaledInteger($stock->quantity, 3) : '0';
                $available = $this->bigAdd($current, $oldQuantities[$productId] ?? '0');
                $newQuantity = $newQuantities[$productId] ?? '0';
                if ($this->bigCompare($available, $newQuantity) < 0) {
                    throw ValidationException::withMessages(['items' => 'موجودی کافی برای ویرایش این فروش وجود ندارد.']);
                }
                $stockChanges[$productId] = [$stock, $this->bigSubtract($available, $newQuantity)];
            }

            $exchangeRate = $saleData['currency'] === 'USD' ? '1000000' : $this->toScaledInteger($saleData['exchange_rate'], 6);
            $totalMinor = '0';
            $costMinor = '0';
            $itemsToCreate = [];
            foreach ($saleData['items'] as $index => $item) {
                $productId = (int) $item['product_id'];
                $quantity = $this->toScaledInteger($item['quantity'], 3);
                $unitPrice = $this->toScaledInteger($item['unit_price'], 4);
                $unitCostUsd = $this->weightedPurchaseCost($productId);
                $lineTotal = $this->lineAmountMinor($quantity, $unitPrice);
                $unitCostInSaleCurrency = $this->weightedPurchaseCostInCurrency($productId, $saleData['currency'], $exchangeRate);
                $lineCost = $this->lineAmountMinor($quantity, $unitCostInSaleCurrency);
                $totalMinor = $this->bigAdd($totalMinor, $lineTotal);
                $costMinor = $this->bigAdd($costMinor, $lineCost);
                $itemsToCreate[] = [
                    'product_id' => $productId, 'quantity' => $item['quantity'], 'unit_price' => $item['unit_price'],
                    'total_price' => $this->formatMinor($lineTotal), 'unit_cost_usd' => $this->formatScaled($unitCostUsd, 4),
                    'cost_amount' => $this->formatMinor($lineCost),
                ];
            }
            $paid = $this->toScaledInteger($saleData['amount_paid'] ?? '0', 2);
            if ($this->bigCompare($paid, $totalMinor) > 0) throw ValidationException::withMessages(['amount_paid' => 'مبلغ پرداخت‌شده نمی‌تواند از مجموع فروش بیشتر باشد.']);
            $due = $this->bigCompare($paid, $totalMinor) > 0 ? '0' : $this->bigSubtract($totalMinor, $paid);

            foreach ($stockChanges as $productId => [$stock, $quantity]) {
                $stock ??= $this->createStock((int) $productId, $locationType, $locationId);
                $stock->quantity = $this->formatScaled($quantity, 3);
                $stock->save();
            }
            $customerId = $saleData['customer_id'] ?? Customer::create($saleData['new_customer'])->customer_id;
            $sale->update([
                'customer_id' => $customerId, 'currency' => $saleData['currency'],
                'exchange_rate' => $saleData['currency'] === 'USD' ? '1.000000' : $saleData['exchange_rate'],
                'total_amount' => $this->formatMinor($totalMinor), 'total_cost' => $this->formatMinor($costMinor),
                'amount_paid' => $this->formatMinor($paid), 'due_amount' => $this->formatMinor($due),
                'profit_loss' => $this->formatSignedMinor($this->signedDifference($totalMinor, $costMinor)),
                'sale_date' => $saleData['sale_date'],
            ]);
            $sale->items()->delete();
            foreach ($itemsToCreate as $item) {
                $sale->items()->create($item);
            }
            $posting = app(AccountPosting::class);
            $newPaid = $this->toScaledInteger((string) $sale->amount_paid, 2);
            if (! $sale->financially_posted) {
                $posting->initializeLegacySaleReceivable($sale);
                $addedPaid = $this->bigSubtract($newPaid, $legacyPaid);
                if ($addedPaid !== '0') {
                    if (! $posting->validMainPaymentAccount($saleData['payment_account_id'] ?? null)) throw ValidationException::withMessages(['payment_account_id' => 'برای پرداخت افزوده‌شده، حساب نقد یا بانک را انتخاب کنید.']);
                    $posting->collectSalePayment($sale, (int) $saleData['payment_account_id'], $this->formatMinor($addedPaid), $saleData['sale_date']);
                }
            } else {
                $paidComparison = $this->bigCompare($newPaid, $oldPaid);
                if ($paidComparison > 0) {
                    $addedPaid = $this->bigSubtract($newPaid, $oldPaid);
                    if (! $posting->validMainPaymentAccount($saleData['payment_account_id'] ?? null)) throw ValidationException::withMessages(['payment_account_id' => 'برای پرداخت افزوده‌شده، حساب نقد یا بانک را انتخاب کنید.']);
                    $posting->collectSalePayment($sale, (int) $saleData['payment_account_id'], $this->formatMinor($addedPaid), $saleData['sale_date']);
                } elseif ($paidComparison < 0) {
                    $reducedPaid = $this->bigSubtract($oldPaid, $newPaid);
                    $posting->reverseSalePayment($sale, $this->formatMinor($reducedPaid), $saleData['sale_date']);
                }
                $ledgerDue = $posting->saleReceivableBalance($sale);
                $posting->adjustSaleReceivable($sale, $ledgerDue, (string) $sale->due_amount, $saleData['sale_date']);
            }
        }, 3);

        return redirect()->route('sales.show', $saleId)->with('success', 'فروش و موجودی به‌روز شد.');
    }

    public function DeleteSale(int $saleId)
    {
        DB::transaction(function () use ($saleId) {
            $sale = Sale::where('sale_id', $saleId)->lockForUpdate()->firstOrFail();
            if ($sale->sale_type !== 'CUSTOMER' || $sale->stock_transfer_id) {
                throw ValidationException::withMessages(['sale' => 'از این صفحه فقط می‌توان فروش مستقیم به مشتری را حذف کرد.']);
            }
            if ($sale->saleReturns()->exists()) throw ValidationException::withMessages(['sale' => 'فروش دارای سابقهٔ برگشت است و برای حفظ تاریخچه حذف نمی‌شود.']);
            if ((float) $sale->amount_paid > 0) throw ValidationException::withMessages(['sale' => 'فروش دارای دریافت ثبت‌شده را حذف نکنید؛ سابقهٔ مالی باید حفظ شود.']);
            $locationType = $sale->branch_id ? 'branch' : 'warehouse';
            $locationId = (int) ($sale->branch_id ?: $sale->warehouse_id);
            if (! $locationId) {
                throw ValidationException::withMessages(['sale' => 'موقعیت فروشندهٔ این فروش پیدا نشد؛ برگشت موجودی امن نیست.']);
            }
            $items = $sale->items()->get();
            $productIds = $items->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
            Product::whereIn('product_id', $productIds)->orderBy('product_id')->lockForUpdate()->get();
            $restore = [];
            foreach ($items as $item) {
                $productId = (int) $item->product_id;
                $restore[$productId] = $this->bigAdd($restore[$productId] ?? '0', $this->toScaledInteger($item->quantity, 3));
            }
            foreach ($restore as $productId => $quantity) {
                $stock = $this->stockAt($productId, $locationType, $locationId, true)
                    ?? $this->createStock($productId, $locationType, $locationId);
                $newQuantity = $this->bigAdd($this->toScaledInteger($stock->quantity, 3), $quantity);
                $this->assertQuantityFits($newQuantity);
                $stock->quantity = $this->formatScaled($newQuantity, 3);
                $stock->save();
            }
            if ($sale->financially_posted) app(AccountPosting::class)->adjustSaleReceivable($sale, (string) $sale->due_amount, '0.00', now());
            $sale->delete();
        }, 3);

        return redirect()->route('all.sales')->with('success', 'فروش حذف و موجودی آن به موقعیت فروشنده بازگردانده شد.');
    }

    public function ReturnSale(Request $request, int $saleId)
    {
        $data = $request->validate([
            'request_token' => ['required', 'uuid'],
            'return_date' => ['required', 'date'],
            'refund_amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gte:0'],
            'payment_account_id' => ['nullable', 'integer', Rule::exists('accounts', 'account_id')],
            'note' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.sale_item_id' => ['required', 'integer', 'distinct', Rule::exists('sale_items', 'sale_item_id')],
            'items.*.quantity' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,14})(?:\.\d{1,3})?$/', 'gte:0'],
        ], [
            'items.required' => 'برای برگشت، مقدار حداقل یک قلم را وارد کنید.',
            'return_date.required' => 'تاریخ برگشت را وارد کنید.',
        ]);

        try {
            $duplicate = DB::transaction(function () use ($data, $saleId, $request) {
                if (SaleReturn::where('request_token', $data['request_token'])->exists()) return true;

                $sale = Sale::query()->lockForUpdate()->findOrFail($saleId);
                if (! in_array($sale->sale_type, ['CUSTOMER', 'BRANCH'], true)) {
                    throw ValidationException::withMessages(['sale' => 'برگشت برای این نوع فروش قابل ثبت نیست.']);
                }
                $sellerType = $sale->branch_id ? 'branch' : 'warehouse';
                $sellerId = (int) ($sale->branch_id ?: $sale->warehouse_id);
                if (! $sellerId || ($sale->sale_type === 'BRANCH' && ! $sale->buyer_branch_id)) {
                    throw ValidationException::withMessages(['sale' => 'موقعیت فروشنده یا خریدار شعبه‌ای پیدا نشد؛ برگشت امن نیست.']);
                }

                $saleItems = $sale->items()->orderBy('sale_item_id')->lockForUpdate()->get()->keyBy('sale_item_id');
                $selected = [];
                foreach ($data['items'] as $input) {
                    $quantity = $this->toScaledInteger($input['quantity'], 3);
                    if ($quantity === '0') continue;
                    $itemId = (int) $input['sale_item_id'];
                    if (! $saleItems->has($itemId)) {
                        throw ValidationException::withMessages(['items' => 'یکی از اقلام انتخاب‌شده متعلق به این فروش نیست.']);
                    }
                    $selected[$itemId] = $quantity;
                }
                if ($selected === []) {
                    throw ValidationException::withMessages(['items' => 'مقدار حداقل یک قلم باید بیشتر از صفر باشد.']);
                }

                $productIds = $saleItems->only(array_keys($selected))->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
                $lockedProducts = Product::query()->whereIn('product_id', $productIds)->orderBy('product_id')->lockForUpdate()->pluck('product_id')->map(fn ($id) => (int) $id)->all();
                if ($lockedProducts !== $productIds) {
                    throw ValidationException::withMessages(['items' => 'محصول یکی از اقلام دیگر در دسترس نیست.']);
                }

                $returnLines = [];
                $quantityByProduct = [];
                $returnAmount = '0';
                $returnCost = '0';
                foreach ($selected as $itemId => $quantity) {
                    /** @var SaleItem $saleItem */
                    $saleItem = $saleItems->get($itemId);
                    $prior = DB::table('sale_return_items as sri')
                        ->join('sale_returns as sr', 'sr.return_id', '=', 'sri.return_id')
                        ->where('sr.sale_id', $sale->sale_id)->where('sri.sale_item_id', $itemId)
                        ->selectRaw('COALESCE(SUM(sri.quantity), 0) AS returned_quantity, COALESCE(SUM(sri.amount), 0) AS returned_amount, COALESCE(SUM(sri.cost_amount), 0) AS returned_cost')
                        ->first();
                    $soldQuantity = $this->toScaledInteger((string) $saleItem->quantity, 3);
                    $priorQuantity = $this->toScaledInteger((string) $prior->returned_quantity, 3);
                    $remainingQuantity = $this->bigSubtract($soldQuantity, $priorQuantity);
                    if ($this->bigCompare($quantity, $remainingQuantity) > 0) {
                        throw ValidationException::withMessages(['items' => 'مقدار برگشت از مقدار باقی‌ماندهٔ این قلم بیشتر است.']);
                    }

                    $originalAmount = $this->lineAmountMinor($soldQuantity, $this->toScaledInteger((string) $saleItem->unit_price, 4));
                    $remainingAmount = $this->bigSubtract($originalAmount, $this->toScaledInteger((string) $prior->returned_amount, 2));
                    $lineAmount = $this->bigCompare($quantity, $remainingQuantity) === 0
                        ? $remainingAmount
                        : $this->lineAmountMinor($quantity, $this->toScaledInteger((string) $saleItem->unit_price, 4));
                    if ($this->bigCompare($lineAmount, $remainingAmount) > 0) $lineAmount = $remainingAmount;

                    $originalCost = $this->toScaledInteger((string) $saleItem->cost_amount, 2);
                    $remainingCost = $this->bigSubtract($originalCost, $this->toScaledInteger((string) $prior->returned_cost, 2));
                    $lineCost = $this->bigCompare($quantity, $remainingQuantity) === 0
                        ? $remainingCost
                        : $this->divideRounded($this->bigMultiply($remainingCost, $quantity), $remainingQuantity);

                    $returnLines[] = [
                        'sale_item' => $saleItem,
                        'quantity' => $quantity,
                        'amount' => $lineAmount,
                        'cost_amount' => $lineCost,
                    ];
                    $productId = (int) $saleItem->product_id;
                    $quantityByProduct[$productId] = $this->bigAdd($quantityByProduct[$productId] ?? '0', $quantity);
                    $returnAmount = $this->bigAdd($returnAmount, $lineAmount);
                    $returnCost = $this->bigAdd($returnCost, $lineCost);
                }
                ksort($quantityByProduct, SORT_NUMERIC);

                $stockChanges = [];
                foreach ($quantityByProduct as $productId => $quantity) {
                    $sellerStock = $this->stockAt($productId, $sellerType, $sellerId, true);
                    $sellerCurrent = $sellerStock ? $this->toScaledInteger((string) $sellerStock->quantity, 3) : '0';
                    $sellerNew = $this->bigAdd($sellerCurrent, $quantity);
                    $this->assertQuantityFits($sellerNew);

                    $buyerStock = null;
                    $buyerNew = null;
                    if ($sale->sale_type === 'BRANCH') {
                        $buyerStock = $this->stockAt($productId, 'branch', (int) $sale->buyer_branch_id, true);
                        if (! $buyerStock || $this->bigCompare($this->toScaledInteger((string) $buyerStock->quantity, 3), $quantity) < 0) {
                            throw ValidationException::withMessages(['items' => 'موجودی شعبهٔ خریدار برای برگشت کافی نیست.']);
                        }
                        $buyerNew = $this->bigSubtract($this->toScaledInteger((string) $buyerStock->quantity, 3), $quantity);
                    }
                    $stockChanges[$productId] = [$sellerStock, $sellerNew, $buyerStock, $buyerNew];
                }

                [$currentTotal, $currentCost] = $this->calculateSaleItemTotals($sale);
                $paid = $this->toScaledInteger((string) $sale->amount_paid, 2);
                $currentDue = $this->bigCompare($currentTotal, $paid) > 0 ? $this->bigSubtract($currentTotal, $paid) : '0';
                $refundAmount = $this->toScaledInteger($data['refund_amount'], 2);
                $maxRefund = $this->bigCompare($returnAmount, $paid) < 0 ? $returnAmount : $paid;
                if ($this->bigCompare($refundAmount, $maxRefund) > 0) {
                    throw ValidationException::withMessages(['refund_amount' => 'بازپرداخت نمی‌تواند از مبلغ برگشت یا مبلغ پرداخت‌شدهٔ فروش بیشتر باشد.']);
                }
                $returnAfterRefund = $this->bigSubtract($returnAmount, $refundAmount);
                $dueReduction = $this->bigCompare($returnAfterRefund, $currentDue) < 0 ? $returnAfterRefund : $currentDue;
                $creditAmount = $this->bigSubtract($returnAfterRefund, $dueReduction);
                $netTotal = $this->bigSubtract($currentTotal, $returnAmount);
                $netCost = $this->bigSubtract($currentCost, $returnCost);
                $netPaid = $this->bigSubtract($paid, $refundAmount);
                $netDue = $this->bigCompare($netTotal, $netPaid) > 0 ? $this->bigSubtract($netTotal, $netPaid) : '0';

                $posting = app(AccountPosting::class);
                if ($refundAmount !== '0' && ! $posting->validMainPaymentAccount($data['payment_account_id'] ?? null)) {
                    throw ValidationException::withMessages(['payment_account_id' => 'برای بازپرداخت، حساب نقد یا بانک فعال فروشگاه اصلی را انتخاب کنید.']);
                }
                $sale->total_amount = $this->formatMinor($currentTotal);
                $sale->total_cost = $this->formatMinor($currentCost);
                $sale->due_amount = $this->formatMinor($currentDue);
                if (! $sale->financially_posted) $posting->initializeLegacySaleReceivable($sale);

                $return = SaleReturn::create([
                    'sale_id' => $sale->sale_id,
                    'account_id' => $refundAmount === '0' ? null : (int) $data['payment_account_id'],
                    'request_token' => $data['request_token'],
                    'return_date' => $data['return_date'],
                    'currency' => $sale->currency,
                    'return_amount' => $this->formatMinor($returnAmount),
                    'cost_amount' => $this->formatMinor($returnCost),
                    'due_reduction' => $this->formatMinor($dueReduction),
                    'refund_amount' => $this->formatMinor($refundAmount),
                    'credit_amount' => $this->formatMinor($creditAmount),
                    'note' => $data['note'] ?? null,
                    'created_by' => $request->user()?->id,
                ]);

                foreach ($returnLines as $line) {
                    $return->items()->create([
                        'sale_item_id' => $line['sale_item']->sale_item_id,
                        'quantity' => $this->formatScaled($line['quantity'], 3),
                        'amount' => $this->formatMinor($line['amount']),
                        'cost_amount' => $this->formatMinor($line['cost_amount']),
                    ]);
                }

                foreach ($stockChanges as $productId => [$sellerStock, $sellerNew, $buyerStock, $buyerNew]) {
                    $sellerStock ??= $this->createStock((int) $productId, $sellerType, $sellerId);
                    $sellerStock->quantity = $this->formatScaled($sellerNew, 3);
                    $sellerStock->save();
                    if ($buyerStock) {
                        $buyerStock->quantity = $this->formatScaled($buyerNew, 3);
                        $buyerStock->save();
                    }
                }

                $sale->update([
                    'total_amount' => $this->formatMinor($netTotal),
                    'total_cost' => $this->formatMinor($netCost),
                    'amount_paid' => $this->formatMinor($netPaid),
                    'due_amount' => $this->formatMinor($netDue),
                    'profit_loss' => $this->formatSignedMinor($this->signedDifference($netTotal, $netCost)),
                ]);
                $return->load('sale');
                $posting->recordSaleReturn($sale, $return);

                return false;
            }, 3);
        } catch (QueryException $exception) {
            if (SaleReturn::where('request_token', $data['request_token'])->exists()) {
                return redirect()->route('sales.show', $saleId)->with('success', 'این برگشت قبلاً ثبت شده بود.');
            }
            throw $exception;
        }

        return redirect()->route('sales.show', $saleId)->with('success', $duplicate ? 'این برگشت قبلاً ثبت شده بود.' : 'برگشت فروش، موجودی و حساب‌ها با موفقیت به‌روز شد.');
    }

    /** Create the financial sale record for an already-applied stock transfer. */
    public function createBranchSaleFromTransfer(array $data, \App\Models\StockTransfer $transfer): Sale
    {
        if (Sale::where('stock_transfer_id', $transfer->transfer_id)->exists()) {
            return Sale::where('stock_transfer_id', $transfer->transfer_id)->firstOrFail();
        }

        $quantity = $this->toScaledInteger($transfer->quantity, 3);
        $unitPrice = $this->toScaledInteger($data['unit_price'], 4);
        $total = $this->lineAmountMinor($quantity, $unitPrice);
        $paid = $this->toScaledInteger($data['amount_paid'] ?? '0', 2);
        $exchangeRate = $data['currency'] === 'USD' ? '1000000' : $this->toScaledInteger($data['exchange_rate'], 6);
        $unitCostUsd = $this->weightedPurchaseCost((int) $transfer->product_id);
        $unitCostInSaleCurrency = $this->weightedPurchaseCostInCurrency((int) $transfer->product_id, $data['currency'], $exchangeRate);
        $cost = $this->lineAmountMinor($quantity, $unitCostInSaleCurrency);

        $sale = Sale::create([
            'sale_type' => 'BRANCH', 'customer_id' => null,
            'branch_id' => $transfer->from_location_type === 'branch' ? $transfer->from_location_id : null,
            'warehouse_id' => $transfer->from_location_type === 'warehouse' ? $transfer->from_location_id : null,
            'buyer_branch_id' => $transfer->to_location_id,
            'stock_transfer_id' => $transfer->transfer_id,
            'currency' => $data['currency'], 'exchange_rate' => $data['currency'] === 'USD' ? '1.000000' : $data['exchange_rate'],
            'total_amount' => $this->formatMinor($total), 'total_cost' => $this->formatMinor($cost),
            'amount_paid' => $this->formatMinor($paid), 'due_amount' => $this->formatMinor($this->bigCompare($paid, $total) > 0 ? '0' : $this->bigSubtract($total, $paid)),
            'profit_loss' => $this->formatSignedMinor($this->signedDifference($total, $cost)),
            'sale_date' => $transfer->date, 'request_token' => $transfer->request_token,
        ]);
        $sale->items()->create([
            'product_id' => $transfer->product_id, 'quantity' => $transfer->quantity,
            'unit_price' => $data['unit_price'], 'total_price' => $this->formatMinor($total),
            'unit_cost_usd' => $this->formatScaled($unitCostUsd, 4), 'cost_amount' => $this->formatMinor($cost),
        ]);
        return $sale;
    }

    public function RecordPayment(Request $request, int $saleId)
    {
        $data = $request->validate([
            'payment_amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gt:0'],
            'payment_account_id' => ['required', 'integer', Rule::exists('accounts', 'account_id')],
            'payment_date' => ['required', 'date'],
        ], ['payment_amount.gt' => 'مبلغ پرداخت باید بیشتر از صفر باشد.']);
        $posting = app(AccountPosting::class);
        if (! $posting->validMainPaymentAccount($data['payment_account_id'])) throw ValidationException::withMessages(['payment_account_id' => 'حساب فعال نقد یا بانک فروشگاه اصلی را انتخاب کنید.']);
        $paymentMinor = $this->toScaledInteger($data['payment_amount'], 2);
        if ($paymentMinor === '0') {
            throw ValidationException::withMessages(['payment_amount' => 'مبلغ پرداخت باید بیشتر از صفر باشد.']);
        }

        DB::transaction(function () use ($saleId, $paymentMinor, $data, $posting) {
            $sale = Sale::where('sale_id', $saleId)->lockForUpdate()->firstOrFail();
            if (! in_array($sale->sale_type, ['CUSTOMER', 'BRANCH'], true)) {
                throw ValidationException::withMessages(['sale' => 'دریافت برای این نوع فروش قابل ثبت نیست.']);
            }
            $sale->load('items');
            [$totalMinor, $costMinor] = $this->calculateSaleItemTotals($sale);
            $oldDue = (string) $sale->due_amount;
            if (! $sale->financially_posted) {
                $posting->adjustSaleReceivable($sale, '0.00', $oldDue, $data['payment_date']);
                $sale->financially_posted = true;
            }
            $currentPaidMinor = $this->toScaledInteger($sale->amount_paid, 2);
            if ($this->bigCompare($paymentMinor, $this->toScaledInteger((string) $sale->due_amount, 2)) > 0) throw ValidationException::withMessages(['payment_amount' => 'مبلغ دریافت از ماندهٔ فروش بیشتر است.']);
            $newPaidMinor = $this->bigAdd($currentPaidMinor, $paymentMinor);
            $sale->amount_paid = $this->formatMinor($newPaidMinor);
            $sale->due_amount = $this->formatMinor($this->bigCompare($newPaidMinor, $totalMinor) >= 0
                ? '0'
                : $this->bigSubtract($totalMinor, $newPaidMinor));
            $sale->profit_loss = $this->formatSignedMinor($this->signedDifference($totalMinor, $costMinor));
            $sale->save();
            $posting->collectSalePayment($sale, (int) $data['payment_account_id'], $data['payment_amount'], $data['payment_date']);
            $posting->adjustSaleReceivable($sale, $oldDue, (string) $sale->due_amount, $data['payment_date']);
        });

        return redirect()->route('sales.show', $saleId)->with('success', 'پرداخت ثبت شد.');
    }

    private function validatedSale(Request $request): array
    {
        if ($request->input('customer_id') === 'new') {
            $request->merge(['customer_id' => null]);
        }
        $mainBranch = Branch::where('is_main', true)->first();
        if (! $mainBranch) {
            throw ValidationException::withMessages(['sale' => 'پیش از ثبت فروش، شعبهٔ اصلی را در مدیریت شعبه‌ها تعیین کنید.']);
        }
        $newCustomerRequired = ! $request->filled('customer_id');
        $data = $request->validate([
            'request_token' => ['required', 'uuid'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'customer_id')],
            'new_customer.name' => [Rule::requiredIf($newCustomerRequired), 'nullable', 'string', 'max:255'],
            'new_customer.phone' => ['nullable', 'string', 'max:50'],
            'new_customer.email' => ['nullable', 'email', 'max:255'],
            'new_customer.address' => ['nullable', 'string', 'max:255'],
            'payment_account_id' => [Rule::requiredIf((float) $request->input('amount_paid', 0) > 0), 'nullable', 'integer', Rule::exists('accounts', 'account_id')],
            'currency' => ['required', Rule::in(['USD', 'AFN'])],
            'exchange_rate' => [$request->input('currency') === 'AFN' ? 'required' : 'nullable', 'numeric', 'regex:/^(?:0|[1-9]\d{0,11})(?:\.\d{1,6})?$/', 'gt:0'],
            'sale_date' => ['required', 'date'],
            'amount_paid' => ['nullable', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gte:0'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'product_id')->where('status', 'active')],
            'items.*.quantity' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,14})(?:\.\d{1,3})?$/', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,13})(?:\.\d{1,4})?$/', 'gte:0'],
        ], [
            'new_customer.name.required' => 'نام مشتری جدید را وارد کنید.',
            'currency.required' => 'واحد پول را انتخاب کنید.',
            'exchange_rate.required' => 'نرخ تبدیل ارز را وارد کنید.',
            'items.required' => 'حداقل یک محصول به فروش اضافه کنید.',
            'items.min' => 'حداقل یک محصول به فروش اضافه کنید.',
            'items.*.quantity.gt' => 'تعداد هر محصول باید بیشتر از صفر باشد.',
            'items.*.unit_price.gte' => 'قیمت واحد نمی‌تواند منفی باشد.',
            'payment_account_id.required' => 'برای مبلغ پرداخت‌شده، حساب نقد یا بانک مقصد را انتخاب کنید.',
        ]);

        $data['sale_type'] = 'CUSTOMER';
        $data['source_type'] = 'branch';
        $data['source_id'] = $mainBranch->branch_id;
        $data['buyer_branch_id'] = null;
        $data['customer_id'] = $data['customer_id'] ?? null;
        $data['new_customer'] = $data['customer_id'] ? [] : array_filter($data['new_customer'] ?? [], fn ($value) => $value !== null && $value !== '');
        foreach ($data['items'] as $index => $item) {
            if ($this->toScaledInteger($item['quantity'], 3) === '0') {
                throw ValidationException::withMessages(["items.{$index}.quantity" => 'تعداد هر محصول باید بیشتر از صفر باشد.']);
            }
        }
        if ($data['currency'] === 'AFN' && $this->toScaledInteger($data['exchange_rate'], 6) === '0') {
            throw ValidationException::withMessages(['exchange_rate' => 'نرخ تبدیل باید بیشتر از صفر باشد.']);
        }
        if ($this->toScaledInteger($data['amount_paid'] ?? '0', 2) !== '0' && ! app(AccountPosting::class)->validMainPaymentAccount($data['payment_account_id'] ?? null)) {
            throw ValidationException::withMessages(['payment_account_id' => 'برای پرداخت، حساب فعال نقد یا بانک فروشگاه اصلی را انتخاب کنید.']);
        }

        return $data;
    }

    private function stockAt(int $productId, string $type, int $locationId, bool $lock): ?Stock
    {
        $query = Stock::where('product_id', $productId);
        if ($type === 'warehouse') {
            $query->where('warehouse_id', $locationId)->whereNull('branch_id');
        } else {
            $query->where('branch_id', $locationId)->whereNull('warehouse_id');
        }
        if ($lock) {
            $query->lockForUpdate();
        }
        return $query->first();
    }

    private function createStock(int $productId, string $type, int $locationId): Stock
    {
        try {
            return Stock::create([
                'product_id' => $productId,
                'warehouse_id' => $type === 'warehouse' ? $locationId : null,
                'branch_id' => $type === 'branch' ? $locationId : null,
                'quantity' => '0.000',
            ]);
        } catch (QueryException $exception) {
            $stock = $this->stockAt($productId, $type, $locationId, true);
            if ($stock) {
                return $stock;
            }
            throw $exception;
        }
    }

    /** Weighted average acquisition cost for a product, normalized to USD at purchase time. */
    private function weightedPurchaseCost(int $productId): string
    {
        $weightedCost = '0';
        $quantity = '0';
        $receivedItems = PurchaseItem::query()->where('product_id', $productId)
            ->whereHas('purchase', fn ($purchase) => $purchase->where('status', 'received'))
            ->get(['quantity', 'unit_cost_usd']);

        foreach ($receivedItems as $item) {
            $itemQuantity = $this->toScaledInteger($item->quantity, 3);
            $quantity = $this->bigAdd($quantity, $itemQuantity);
            $weightedCost = $this->bigAdd($weightedCost,
                $this->bigMultiply($itemQuantity, $this->toScaledInteger($item->unit_cost_usd, 4)));
        }

        return $quantity === '0' ? '0' : $this->divideRounded($weightedCost, $quantity);
    }

    /** Weighted acquisition cost in the sale currency, preserving native same-currency purchase prices. */
    private function weightedPurchaseCostInCurrency(int $productId, string $currency, string $saleExchangeRate): string
    {
        $weightedCost = '0';
        $quantity = '0';
        $receivedItems = PurchaseItem::query()->where('product_id', $productId)
            ->join('purchases', 'purchases.purchase_id', '=', 'purchase_items.purchase_id')
            ->where('purchases.status', 'received')
            ->get(['purchase_items.quantity', 'purchase_items.unit_cost', 'purchase_items.unit_cost_usd', 'purchases.currency']);

        foreach ($receivedItems as $item) {
            $itemQuantity = $this->toScaledInteger($item->quantity, 3);
            $purchaseCurrency = $item->currency ?: 'USD';
            if ($purchaseCurrency === $currency) {
                $unitCost = $this->toScaledInteger($item->unit_cost, 4);
            } elseif ($currency === 'USD') {
                $unitCost = $this->toScaledInteger($item->unit_cost_usd, 4);
            } else {
                $unitCostUsd = $this->toScaledInteger($item->unit_cost_usd, 4);
                $unitCost = $this->divideRounded($this->bigMultiply($unitCostUsd, $saleExchangeRate), '1000000');
            }

            $quantity = $this->bigAdd($quantity, $itemQuantity);
            $weightedCost = $this->bigAdd($weightedCost, $this->bigMultiply($itemQuantity, $unitCost));
        }

        return $quantity === '0' ? '0' : $this->divideRounded($weightedCost, $quantity);
    }

    /** Recompute display totals from item prices and their captured purchase costs. */
    public function decorateSaleFinancials(Sale $sale): void
    {
        [$total, $cost] = $this->calculateSaleItemTotals($sale);
        $paid = $this->toScaledInteger($sale->amount_paid, 2);
        $sale->setAttribute('display_total_amount', $this->formatMinor($total));
        $sale->setAttribute('display_total_cost', $this->formatMinor($cost));
        $sale->setAttribute('display_amount_paid', $this->formatMinor($paid));
        $sale->setAttribute('display_due_amount', $this->formatMinor($this->bigCompare($paid, $total) >= 0 ? '0' : $this->bigSubtract($total, $paid)));
        $sale->setAttribute('display_profit_loss', $this->formatSignedMinor($this->signedDifference($total, $cost)));
        $sale->setAttribute('display_paid_profit_loss', $this->formatSignedMinor($this->signedDifference($paid, $cost)));
    }

    /** Sale profit is based on item revenue less the captured purchase cost; payments are excluded. */
    private function calculateSaleItemTotals(Sale $sale): array
    {
        $total = '0';
        $cost = '0';
        $returned = DB::table('sale_return_items as sri')->join('sale_returns as sr', 'sr.return_id', '=', 'sri.return_id')
            ->where('sr.sale_id', $sale->sale_id)->select('sri.sale_item_id')
            ->selectRaw('SUM(sri.amount) AS amount, SUM(sri.cost_amount) AS cost_amount')->groupBy('sri.sale_item_id')->get()->keyBy('sale_item_id');
        foreach ($sale->items as $item) {
            $quantity = $this->toScaledInteger($item->quantity, 3);
            $grossTotal = $this->lineAmountMinor($quantity, $this->toScaledInteger($item->unit_price, 4));
            $grossCost = $this->toScaledInteger((string) $item->cost_amount, 2);
            $return = $returned->get($item->sale_item_id);
            $lineTotal = $this->bigSubtract($grossTotal, $this->toScaledInteger((string) ($return->amount ?? '0'), 2));
            $lineCost = $this->bigSubtract($grossCost, $this->toScaledInteger((string) ($return->cost_amount ?? '0'), 2));
            $total = $this->bigAdd($total, $lineTotal);
            $cost = $this->bigAdd($cost, $lineCost);
            $item->setAttribute('display_total_price', $this->formatMinor($lineTotal));
            $item->setAttribute('display_cost_amount', $this->formatMinor($lineCost));
            $item->setAttribute('display_unit_cost', $quantity === '0' ? '0.0000' : $this->formatScaled($this->divideRounded($this->bigMultiply($lineCost, '100000'), $quantity), 4));
            $item->setAttribute('display_profit_loss', $this->formatSignedMinor($this->signedDifference($lineTotal, $lineCost)));
        }

        return [$total, $cost];
    }

    private function lineAmountMinor(string $quantityScaled, string $unitPriceScaled): string
    {
        return $this->divideRounded($this->bigMultiply($quantityScaled, $unitPriceScaled), '100000');
    }

    private function toScaledInteger(string|int|float $value, int $scale): string
    {
        $value = trim((string) $value);
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $digits = ltrim($whole.str_pad(substr($fraction, 0, $scale), $scale, '0'), '0');
        return $digits === '' ? '0' : $digits;
    }

    private function formatScaled(string $value, int $scale): string
    {
        $value = str_pad($value, $scale + 1, '0', STR_PAD_LEFT);
        return substr($value, 0, -$scale).'.'.substr($value, -$scale);
    }

    private function formatMinor(string $minor): string
    {
        $minor = str_pad($minor, 3, '0', STR_PAD_LEFT);
        return substr($minor, 0, -2).'.'.substr($minor, -2);
    }

    private function formatSignedMinor(string $minor): string
    {
        $negative = str_starts_with($minor, '-');
        $value = $negative ? substr($minor, 1) : $minor;

        return ($negative && $value !== '0' ? '-' : '').$this->formatMinor($value);
    }

    private function signedDifference(string $left, string $right): string
    {
        return $this->bigCompare($left, $right) >= 0
            ? $this->bigSubtract($left, $right)
            : '-'.$this->bigSubtract($right, $left);
    }

    private function bigAdd(string $left, string $right): string
    {
        $left = strrev($left); $right = strrev($right); $carry = 0; $result = '';
        for ($i = 0, $length = max(strlen($left), strlen($right)); $i < $length; $i++) {
            $sum = (int) ($left[$i] ?? '0') + (int) ($right[$i] ?? '0') + $carry;
            $result .= (string) ($sum % 10); $carry = intdiv($sum, 10);
        }
        if ($carry) $result .= (string) $carry;
        return strrev($result);
    }

    private function bigMultiply(string $left, string $right): string
    {
        $left = strrev($left); $right = strrev($right); $digits = array_fill(0, strlen($left) + strlen($right), 0);
        for ($i = 0; $i < strlen($left); $i++) for ($j = 0; $j < strlen($right); $j++) $digits[$i + $j] += (int) $left[$i] * (int) $right[$j];
        for ($i = 0; $i < count($digits) - 1; $i++) { $digits[$i + 1] += intdiv($digits[$i], 10); $digits[$i] %= 10; }
        return ltrim(implode('', array_reverse($digits)), '0') ?: '0';
    }

    private function bigCompare(string $left, string $right): int
    {
        $left = ltrim($left, '0') ?: '0'; $right = ltrim($right, '0') ?: '0';
        return strlen($left) <=> strlen($right) ?: strcmp($left, $right);
    }

    private function bigSubtract(string $left, string $right): string
    {
        if ($this->bigCompare($left, $right) < 0) {
            throw ValidationException::withMessages(['amount' => 'مبلغ نمی‌تواند منفی شود.']);
        }
        $left = strrev($left); $right = strrev($right); $borrow = 0; $result = '';
        for ($i = 0; $i < strlen($left); $i++) {
            $digit = (int) $left[$i] - $borrow - (int) ($right[$i] ?? '0');
            $borrow = $digit < 0 ? 1 : 0;
            $result .= (string) ($digit < 0 ? $digit + 10 : $digit);
        }
        return ltrim(strrev($result), '0') ?: '0';
    }

    private function bigDivide(string $numerator, string $denominator): array
    {
        $quotient = ''; $remainder = '0';
        foreach (str_split($numerator) as $digit) {
            $remainder = ltrim(($remainder === '0' ? '' : $remainder).$digit, '0') ?: '0';
            $q = 0;
            while ($this->bigCompare($remainder, $denominator) >= 0) {
                $remainder = $this->bigSubtract($remainder, $denominator);
                $q++;
            }
            $quotient .= (string) $q;
        }
        return [ltrim($quotient, '0') ?: '0', $remainder];
    }

    private function divideRounded(string $numerator, string $denominator): string
    {
        [$quotient, $remainder] = $this->bigDivide($numerator, $denominator);
        return $this->bigCompare($this->bigMultiply($remainder, '2'), $denominator) >= 0
            ? $this->bigAdd($quotient, '1') : $quotient;
    }

    private function assertQuantityFits(string $scaled): void
    {
        if (strlen($scaled) > 18) {
            throw ValidationException::withMessages(['quantity' => 'موجودی از ظرفیت قابل ذخیره بیشتر می‌شود.']);
        }
    }
}
