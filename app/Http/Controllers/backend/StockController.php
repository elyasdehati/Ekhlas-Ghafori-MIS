<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Support\TablePagination;
use App\Support\DatePeriodFilter;
use App\Services\ExchangeRateService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockController extends Controller
{
    private const LOCATION_TYPES = ['warehouse', 'branch'];

    public function AllStocks(Request $request)
    {
        $perPage = TablePagination::perPage($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'warehouse_id' => ['nullable', 'integer', Rule::exists('warehouses', 'warehouse_id')],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'branch_id')],
            'transfer_status' => ['nullable', Rule::in(['completed', 'cancelled'])],
            'transfer_location_type' => ['nullable', Rule::in(self::LOCATION_TYPES)],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        $transferQuery = StockTransfer::query()->with(['product', 'fromWarehouse', 'fromBranch', 'toWarehouse', 'toBranch', 'sale'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('transfer_id', 'like', "%{$search}%")
                        ->orWhere('note', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($product) => $product->where('name', 'like', "%{$search}%")
                            ->orWhere('barcode', 'like', "%{$search}%"))
                        ->orWhere(function ($locations) use ($search) {
                            $matchingWarehouses = Warehouse::where('location', 'like', "%{$search}%")->select('warehouse_id');
                            $matchingBranches = Branch::where('name', 'like', "%{$search}%")
                                ->orWhere('location', 'like', "%{$search}%")->select('branch_id');
                            $locations->where(function ($source) use ($matchingWarehouses, $matchingBranches) {
                                $source->where(fn ($q) => $q->where('from_location_type', 'warehouse')->whereIn('from_location_id', $matchingWarehouses))
                                    ->orWhere(fn ($q) => $q->where('from_location_type', 'branch')->whereIn('from_location_id', $matchingBranches));
                            })->orWhere(function ($destination) use ($matchingWarehouses, $matchingBranches) {
                                $destination->where(fn ($q) => $q->where('to_location_type', 'warehouse')->whereIn('to_location_id', $matchingWarehouses))
                                    ->orWhere(fn ($q) => $q->where('to_location_type', 'branch')->whereIn('to_location_id', $matchingBranches));
                            });
                        });
                });
            })
            ->when($filters['transfer_status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['transfer_location_type'] ?? null, function ($query, $type) {
                $query->where(fn ($query) => $query->where('from_location_type', $type)->orWhere('to_location_type', $type));
            })
            ->when($filters['warehouse_id'] ?? null, function ($query, $id) {
                $query->where(fn ($q) => $q->where(fn ($from) => $from->where('from_location_type', 'warehouse')->where('from_location_id', $id))
                    ->orWhere(fn ($to) => $to->where('to_location_type', 'warehouse')->where('to_location_id', $id)));
            })
            ->when($filters['branch_id'] ?? null, function ($query, $id) {
                $query->where(fn ($q) => $q->where(fn ($from) => $from->where('from_location_type', 'branch')->where('from_location_id', $id))
                    ->orWhere(fn ($to) => $to->where('to_location_type', 'branch')->where('to_location_id', $id)));
            })
            ->orderByDesc('date')->orderByDesc('transfer_id');
        $period = DatePeriodFilter::apply($transferQuery, $request, 'date');

        $products = Product::orderBy('name')->get();
        $transferStockBalances = Stock::query()->get()->mapWithKeys(fn (Stock $stock) => [
            $stock->product_id.':'.($stock->warehouse_id ? 'warehouse' : 'branch').':'.($stock->warehouse_id ?: $stock->branch_id) => (string) $stock->quantity,
        ]);
        $inventoryCostLayers = app(\App\Services\InventoryCosting::class)->layersByProduct();
        $mainBranch = Branch::where('is_main', true)->first();
        $inventoryQuantities = DB::table('stocks')->select('product_id')
            ->selectRaw('COALESCE(SUM(CASE WHEN warehouse_id IS NOT NULL THEN quantity ELSE 0 END), 0) AS warehouse_quantity')
            ->selectRaw('COALESCE(SUM(CASE WHEN branch_id = ? THEN quantity ELSE 0 END), 0) AS main_branch_quantity', [$mainBranch?->branch_id ?? 0])
            ->groupBy('product_id')->get()->keyBy('product_id');
        $warehouseQuantities = DB::table('stocks')->whereNotNull('warehouse_id')
            ->select('product_id', 'warehouse_id')->selectRaw('COALESCE(SUM(quantity), 0) AS quantity')
            ->groupBy('product_id', 'warehouse_id')->get()
            ->groupBy('product_id')->map(fn ($rows) => $rows->mapWithKeys(fn ($row) => [(string) $row->warehouse_id => (string) $row->quantity])->all());
        $inventoryProducts = $products->map(function (Product $product) use ($inventoryQuantities, $warehouseQuantities, $inventoryCostLayers, $mainBranch) {
            $quantity = $inventoryQuantities->get($product->product_id);
            $layers = $inventoryCostLayers[$product->product_id] ?? [];
            $warehouseLayers = collect($layers)->filter(fn ($rows, $key) => str_starts_with($key, 'warehouse:'))->flatMap(fn ($rows) => $rows)
                ->groupBy(fn ($layer) => number_format((float) $layer['unit_cost_usd'], 4, '.', ''))
                ->map(function ($sameCost) {
                    $quantity = '0.000';
                    foreach ($sameCost as $layer) $quantity = bcadd($quantity, (string) $layer['quantity'], 3);
                    return ['quantity' => $quantity, 'unit_cost_usd' => (string) $sameCost->first()['unit_cost_usd']];
                })->values();
            return [
                'product_id' => $product->product_id,
                'name' => $product->name,
                'barcode' => $product->barcode,
                'category' => $product->category,
                'brand' => $product->brand,
                'description' => $product->description,
                'sell_price' => (string) $product->sell_price,
                'sell_currency' => $product->sell_currency,
                'cost_layers' => [
                    'warehouse' => $warehouseLayers,
                    'main_branch' => $layers['branch:'.($mainBranch?->branch_id ?? 0)] ?? [],
                ],
                'location_cost_layers' => $layers,
                'status' => $product->status,
                'image' => $product->image ? (str_starts_with($product->image, 'assets/img/products/') ? asset($product->image) : asset('storage/'.$product->image)) : null,
                'created_at' => $product->created_at?->format('Y-m-d'),
                'warehouse_quantity' => (string) ($quantity->warehouse_quantity ?? '0.000'),
                'warehouse_quantities' => $warehouseQuantities->get($product->product_id, []),
                'main_branch_quantity' => (string) ($quantity->main_branch_quantity ?? '0.000'),
            ];
        })->values();
        return view('user.backend.stock.index', [
            'transfers' => $transferQuery->paginate($perPage, ['*'], 'transfers_page')->withQueryString(),
            'perPage' => $perPage,
            'products' => $products,
            'inventoryCostLayers' => $inventoryCostLayers,
            'transferStockBalances' => $transferStockBalances,
            'usdToAfnRate' => app(ExchangeRateService::class)->saved()['rate'] ?? null,
            'warehouses' => Warehouse::orderBy('location')->get(),
            'branches' => Branch::orderBy('name')->get(),
            'paymentAccounts' => app(\App\Services\AccountPosting::class)->mainPaymentAccounts(),
            'mainBranch' => $mainBranch,
            'inventoryProducts' => $inventoryProducts,
            'branchOptions' => Branch::orderBy('name')->get()->map(fn (Branch $branch) => [
                'id' => $branch->branch_id,
                'label' => ($branch->is_main ? 'شعبهٔ اصلی · ' : '').trim($branch->name.' — '.$branch->location, ' —'),
            ])->values(),
            'totalQuantity' => (string) (Stock::query()->sum('quantity') ?? 0),
            'productCount' => Stock::query()->distinct('product_id')->count('product_id'),
            'warehouseStockCount' => Stock::query()->whereNotNull('warehouse_id')->distinct('warehouse_id')->count('warehouse_id'),
            'branchStockCount' => Stock::query()->whereNotNull('branch_id')->distinct('branch_id')->count('branch_id'),
            'search' => $search,
            'selectedWarehouse' => $filters['warehouse_id'] ?? '',
            'selectedBranch' => $filters['branch_id'] ?? '',
            'selectedTransferStatus' => $filters['transfer_status'] ?? '',
            'selectedTransferLocationType' => $filters['transfer_location_type'] ?? '',
            'period' => $period,
        ]);
    }

    public function StoreTransfer(Request $request)
    {
        $items = $request->input('items');
        if (! is_array($items) || $items === []) {
            $items = [[
                'product_id' => $request->input('product_id'),
                'quantity' => $request->input('quantity'),
                'cost_layer_id' => $request->input('cost_layer_id'),
            ]];
        }
        $request->validate([
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'product_id')],
            'items.*.quantity' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,14})(?:\.\d{1,3})?$/', 'gt:0'],
            'items.*.cost_layer_id' => ['nullable', 'integer', Rule::exists('inventory_cost_layers', 'layer_id')],
        ]);
        $items = array_values($items);
        $ids = array_map(fn ($item) => (int) $item['product_id'], $items);
        if (count(array_unique($ids)) !== count($ids)) {
            throw ValidationException::withMessages(['items' => 'یک محصول را فقط یک‌بار در فهرست انتخاب کنید.']);
        }
        if (($request->input('transfer_action') ?? 'transfer') === 'branch_sale' && count($items) > 1) {
            throw ValidationException::withMessages(['items' => 'برای فروش شعبه‌ای، هر محصول را جداگانه ثبت کنید.']);
        }
        $request->merge(['product_id' => $items[0]['product_id'], 'quantity' => $items[0]['quantity'], 'cost_layer_id' => $items[0]['cost_layer_id'] ?? null]);
        $data = $this->validatedTransfer($request);
        $data['items'] = $items;
        try {
            $duplicate = DB::transaction(function () use ($data) {
            if (StockTransfer::where('request_token', $data['request_token'])->exists()) {
                return true;
            }
            $this->lockProducts(array_map(fn ($item) => (int) $item['product_id'], $data['items']));
            if (StockTransfer::where('request_token', $data['request_token'])->exists()) {
                return true;
            }
            $transfer = null;
            foreach ($data['items'] as $index => $item) {
                $transfer = $this->createTransferItem($data, (int) $item['product_id'], (string) $item['quantity'], ! empty($item['cost_layer_id']) ? (int) $item['cost_layer_id'] : null, $index === 0 ? $data['request_token'] : (string) \Illuminate\Support\Str::uuid());
            }
            if (($data['transfer_action'] ?? 'transfer') === 'branch_sale') {
                $data['product_id'] = (int) $data['items'][0]['product_id'];
                $data['quantity'] = (string) $data['items'][0]['quantity'];
                $sale = app(\App\Http\Controllers\SaleController::class)->createBranchSaleFromTransfer($data, $transfer);
                app(\App\Services\AccountPosting::class)->recordSale($sale, !empty($data['payment_account_id']) ? (int) $data['payment_account_id'] : null);
            }
            return false;
            });
        } catch (QueryException $exception) {
            if (StockTransfer::where('request_token', $data['request_token'])->exists()) {
                return redirect()->route('all.stocks')->with('success', 'این درخواست انتقال قبلاً ثبت شده بود.');
            }
            throw $exception;
        }

        return redirect()->route('all.stocks')->with('success', $duplicate ? 'این درخواست انتقال قبلاً ثبت شده بود.' : 'انتقال موجودی با موفقیت ثبت شد.');
    }

    private function createTransferItem(array $data, int $productId, string $quantityText, ?int $costLayerId, string $requestToken): StockTransfer
    {
        $from = $this->getStock($productId, $data['from_location_type'], (int) $data['from_location_id'], true);
        $quantity = $this->toScaledInteger($quantityText, 3);
        if (! $from || $this->bigCompare($this->toScaledInteger($from->quantity ?? '0', 3), $quantity) < 0) {
            throw ValidationException::withMessages(['items' => 'موجودی محصول «'.Product::where('product_id', $productId)->value('name').'» در موقعیت مبدأ کافی نیست.']);
        }
        $to = $this->getStock($productId, $data['to_location_type'], (int) $data['to_location_id'], true)
            ?? $this->createStock($productId, $data['to_location_type'], (int) $data['to_location_id']);
        $fromQuantity = $this->toScaledInteger($from->quantity, 3);
        $destinationQuantity = $this->bigAdd($this->toScaledInteger($to->quantity, 3), $quantity);
        $this->assertQuantityFits($destinationQuantity);
        $from->quantity = $this->formatScaled($this->bigSubtract($fromQuantity, $quantity), 3);
        $to->quantity = $this->formatScaled($destinationQuantity, 3);
        $from->save();
        $to->save();
        $transfer = StockTransfer::create([
            'product_id' => $productId,
            'from_location_type' => $data['from_location_type'], 'from_location_id' => $data['from_location_id'],
            'to_location_type' => $data['to_location_type'], 'to_location_id' => $data['to_location_id'],
            'quantity' => $quantityText, 'date' => $data['date'], 'request_token' => $requestToken,
            'status' => 'completed', 'note' => $data['note'] ?? null,
        ]);
        app(\App\Services\InventoryCosting::class)->move($transfer, $costLayerId);
        return $transfer;
    }

    public function UpdateTransfer(Request $request, int $transferId)
    {
        $items = $request->input('items');
        if (! is_array($items) || $items === []) {
            $items = [[
                'product_id' => $request->input('product_id'),
                'quantity' => $request->input('quantity'),
                'cost_layer_id' => $request->input('cost_layer_id'),
            ]];
        }
        $request->validate([
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'product_id')],
            'items.*.quantity' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,14})(?:\.\d{1,3})?$/', 'gt:0'],
            'items.*.cost_layer_id' => ['nullable', 'integer', Rule::exists('inventory_cost_layers', 'layer_id')],
        ]);
        $items = array_values($items);
        $ids = array_map(fn ($item) => (int) $item['product_id'], $items);
        if (count(array_unique($ids)) !== count($ids)) {
            throw ValidationException::withMessages(['items' => 'یک محصول را فقط یک‌بار در فهرست انتخاب کنید.']);
        }
        $request->merge(['product_id' => $items[0]['product_id'], 'quantity' => $items[0]['quantity'], 'cost_layer_id' => $items[0]['cost_layer_id'] ?? null]);
        $data = $this->validatedTransferChanges($request);
        $data['items'] = $items;
        $costLayerId = ! empty($data['cost_layer_id']) ? (int) $data['cost_layer_id'] : null;
        unset($data['cost_layer_id']);

        DB::transaction(function () use ($transferId, $data, $costLayerId, $items, $ids) {
            $transfer = StockTransfer::where('transfer_id', $transferId)->lockForUpdate()->firstOrFail();
            if ($transfer->sale()->exists()) {
                throw ValidationException::withMessages(['transfer' => 'فروش ثبت‌شده از بخش فروش قابل اصلاح است؛ انتقال و فروش آن را جداگانه تغییر ندهید.']);
            }
            if ($transfer->status !== 'completed') {
                throw ValidationException::withMessages(['transfer' => 'فقط انتقال تکمیل‌شده قابل ویرایش است.']);
            }

            $productIds = array_merge([(int) $transfer->product_id], $ids);
            $this->lockProducts($productIds);

            $locations = [
                [(int) $transfer->product_id, $transfer->from_location_type, (int) $transfer->from_location_id],
                [(int) $transfer->product_id, $transfer->to_location_type, (int) $transfer->to_location_id],
                [(int) $data['product_id'], $data['from_location_type'], (int) $data['from_location_id']],
                [(int) $data['product_id'], $data['to_location_type'], (int) $data['to_location_id']],
            ];
            $locationKeys = [];
            foreach ($locations as [$productId, $type, $locationId]) {
                $locationKeys[$productId.':'.$type.':'.$locationId] = [$productId, $type, $locationId];
            }
            ksort($locationKeys, SORT_STRING);

            $stocks = [];
            $quantities = [];
            foreach ($locationKeys as $key => [$productId, $type, $locationId]) {
                $stock = $this->getStock($productId, $type, $locationId, true);
                if ($stock) {
                    $stocks[$key] = $stock;
                    $quantities[$key] = $this->toScaledInteger($stock->quantity, 3);
                }
            }

            $oldSourceKey = $transfer->product_id.':'.$transfer->from_location_type.':'.$transfer->from_location_id;
            $oldDestinationKey = $transfer->product_id.':'.$transfer->to_location_type.':'.$transfer->to_location_id;
            $newSourceKey = $data['product_id'].':'.$data['from_location_type'].':'.$data['from_location_id'];
            $newDestinationKey = $data['product_id'].':'.$data['to_location_type'].':'.$data['to_location_id'];
            if (! isset($stocks[$oldSourceKey], $stocks[$oldDestinationKey])) {
                throw ValidationException::withMessages(['transfer' => 'رکورد موجودی مبدأ یا مقصد انتقال قبلی پیدا نشد؛ ویرایش امن نیست.']);
            }

            $oldQuantity = $this->toScaledInteger($transfer->quantity, 3);
            if ($this->bigCompare($quantities[$oldDestinationKey], $oldQuantity) < 0) {
                throw ValidationException::withMessages(['quantity' => 'ویرایش ممکن نیست؛ موجودی مقصد انتقال قبلی از آن زمان مصرف یا منتقل شده است.']);
            }
            $quantities[$oldSourceKey] = $this->bigAdd($quantities[$oldSourceKey], $oldQuantity);
            $this->assertQuantityFits($quantities[$oldSourceKey]);
            $quantities[$oldDestinationKey] = $this->bigSubtract($quantities[$oldDestinationKey], $oldQuantity);

            if (! isset($stocks[$newSourceKey])) {
                throw ValidationException::withMessages(['quantity' => 'در موقعیت مبدأ جدید برای این محصول موجودی ثبت نشده است.']);
            }
            if (! isset($stocks[$newDestinationKey])) {
                [$productId, $type, $locationId] = $locationKeys[$newDestinationKey];
                $stocks[$newDestinationKey] = $this->createStock($productId, $type, $locationId);
                $quantities[$newDestinationKey] = '0';
            }

            $newQuantity = $this->toScaledInteger($data['quantity'], 3);
            if ($this->bigCompare($quantities[$newSourceKey], $newQuantity) < 0) {
                throw ValidationException::withMessages(['quantity' => 'موجودی موقعیت مبدأ برای انتقال جدید کافی نیست.']);
            }
            $quantities[$newSourceKey] = $this->bigSubtract($quantities[$newSourceKey], $newQuantity);
            $quantities[$newDestinationKey] = $this->bigAdd($quantities[$newDestinationKey], $newQuantity);
            $this->assertQuantityFits($quantities[$newDestinationKey]);

            foreach ($stocks as $key => $stock) {
                $stock->quantity = $this->formatScaled($quantities[$key], 3);
                $stock->save();
            }

            app(\App\Services\InventoryCosting::class)->reverseTransfer($transfer);
            $transferData = $data;
            unset($transferData['items']);
            $transfer->update($transferData);
            app(\App\Services\InventoryCosting::class)->move($transfer, $costLayerId);
            foreach (array_slice($items, 1) as $item) {
                $this->createTransferItem($data, (int) $item['product_id'], (string) $item['quantity'], ! empty($item['cost_layer_id']) ? (int) $item['cost_layer_id'] : null, (string) \Illuminate\Support\Str::uuid());
            }
        });

        return redirect()->route('all.stocks')->with('success', 'اطلاعات انتقال و موجودی موقعیت‌ها به‌روز شد.');
    }

    public function CancelTransfer(int $transferId)
    {
        $wasBranchSale = DB::transaction(function () use ($transferId) {
            $transfer = StockTransfer::where('transfer_id', $transferId)->lockForUpdate()->firstOrFail();
            if ($transfer->status !== 'completed') {
                throw ValidationException::withMessages(['transfer' => 'این انتقال قبلاً لغو شده است.']);
            }

            $sale = $transfer->sale()->lockForUpdate()->first();
            if ($sale) {
                if ($sale->sale_type !== 'BRANCH' || (int) $sale->stock_transfer_id !== (int) $transfer->transfer_id) {
                    throw ValidationException::withMessages(['transfer' => 'فروش مرتبط با این انتقال قابل برگشت خودکار نیست.']);
                }
                app(\App\Services\AccountPosting::class)->reverseSaleTransactions($sale);
                $sale->delete();
            }

            app(\App\Services\InventoryCosting::class)->reverseTransfer($transfer);

            $this->lockProducts([(int) $transfer->product_id]);
            $source = $this->getStock((int) $transfer->product_id, $transfer->from_location_type, (int) $transfer->from_location_id, true);
            $destination = $this->getStock((int) $transfer->product_id, $transfer->to_location_type, (int) $transfer->to_location_id, true);
            $quantity = $this->toScaledInteger($transfer->quantity, 3);

            if (! $source || ! $destination || $this->bigCompare($this->toScaledInteger($destination->quantity, 3), $quantity) < 0) {
                throw ValidationException::withMessages(['transfer' => 'لغو انتقال ممکن نیست؛ موجودی مقصد از زمان انتقال کاهش یافته است.']);
            }

            $sourceQuantity = $this->bigAdd($this->toScaledInteger($source->quantity, 3), $quantity);
            $this->assertQuantityFits($sourceQuantity);
            $source->quantity = $this->formatScaled($sourceQuantity, 3);
            $destination->quantity = $this->formatScaled($this->bigSubtract($this->toScaledInteger($destination->quantity, 3), $quantity), 3);
            $source->save();
            $destination->save();
            $transfer->status = 'cancelled';
            $transfer->save();

            return (bool) $sale;
        });

        return redirect()->route('all.stocks')->with('success', $wasBranchSale
            ? 'فروش شعبه لغو شد، پرداخت‌ها به حساب‌های اصلی برگشت و موجودی به مبدأ بازگردانده شد.'
            : 'انتقال لغو و موجودی آن به‌صورت امن بازگردانده شد.');
    }

    public function DeleteCancelledTransfer(int $transferId)
    {
        $deleted = DB::transaction(function () use ($transferId) {
            $transfer = StockTransfer::where('transfer_id', $transferId)->lockForUpdate()->firstOrFail();
            if ($transfer->sale()->exists()) {
                throw ValidationException::withMessages(['transfer' => 'انتقال دارای سابقهٔ فروش را نمی‌توان حذف کرد.']);
            }
            if ($transfer->status !== 'cancelled') {
                throw ValidationException::withMessages(['transfer' => 'فقط انتقال‌های لغوشده را می‌توان حذف کرد.']);
            }

            return $transfer->delete();
        });

        return redirect()->route('all.stocks')->with($deleted ? 'success' : 'error', $deleted ? 'انتقال لغوشده حذف شد.' : 'انتقال حذف نشد.');
    }

    /** Apply a received purchase once. Call inside the purchase database transaction. */
    public function applyPurchaseReceipt(Purchase $purchase): void
    {
        if (! $purchase->warehouse_id) {
            throw ValidationException::withMessages(['warehouse_id' => 'برای دریافت خرید، گدام مقصد را انتخاب کنید.']);
        }
        $purchase->loadMissing('items');
        $quantities = $this->aggregateProductQuantities($purchase->items);
        $this->lockProducts(array_keys($quantities));

        foreach ($quantities as $productId => $quantity) {
            $stock = $this->getStock((int) $productId, 'warehouse', (int) $purchase->warehouse_id, true);
            if (! $stock) {
                $stock = $this->createStock((int) $productId, 'warehouse', (int) $purchase->warehouse_id);
            }
            $next = $this->bigAdd($this->toScaledInteger($stock->quantity, 3), $quantity);
            $this->assertQuantityFits($next);
            $stock->quantity = $this->formatScaled($next, 3);
            $stock->save();
        }
        app(\App\Services\InventoryCosting::class)->receivePurchase($purchase);
    }

    /** Reverse a recorded purchase receipt once. Call inside the purchase database transaction. */
    public function reversePurchaseReceipt(Purchase $purchase): void
    {
        if (! $purchase->warehouse_id) {
            throw ValidationException::withMessages(['warehouse_id' => 'گدام خرید ثبت نشده و برگشت موجودی ممکن نیست.']);
        }
        $purchase->loadMissing('items');
        app(\App\Services\InventoryCosting::class)->reversePurchase($purchase);
        $quantities = $this->aggregateProductQuantities($purchase->items);
        $this->lockProducts(array_keys($quantities));
        $stocks = [];

        foreach ($quantities as $productId => $quantity) {
            $stock = $this->getStock((int) $productId, 'warehouse', (int) $purchase->warehouse_id, true);
            if (! $stock || $this->bigCompare($this->toScaledInteger($stock->quantity, 3), $quantity) < 0) {
                throw ValidationException::withMessages(['status' => 'لغو دریافت ممکن نیست؛ بخشی از موجودی خرید قبلاً مصرف یا منتقل شده است.']);
            }
            $stocks[$productId] = [$stock, $quantity];
        }

        foreach ($stocks as [$stock, $quantity]) {
            $stock->quantity = $this->formatScaled($this->bigSubtract($this->toScaledInteger($stock->quantity, 3), $quantity), 3);
            $stock->save();
        }
    }

    private function validatedTransfer(Request $request): array
    {
        $data = $request->validate([
            'transfer_action' => ['nullable', Rule::in(['transfer', 'branch_sale'])],
            'request_token' => ['required', 'uuid'],
            'product_id' => ['required', 'integer', Rule::exists('products', 'product_id')],
            'cost_layer_id' => ['nullable', 'integer', Rule::exists('inventory_cost_layers', 'layer_id')],
            'from_location_type' => ['required', Rule::in(self::LOCATION_TYPES)],
            'from_location_id' => ['required', 'integer', 'min:1'],
            'to_location_type' => ['required', Rule::in(self::LOCATION_TYPES)],
            'to_location_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,14})(?:\.\d{1,3})?$/', 'gt:0'],
            'date' => ['required', 'date'],
            'note' => ['nullable', 'string'],
            'currency' => ['required_if:transfer_action,branch_sale', Rule::in(['USD', 'AFN'])],
            'exchange_rate' => [$request->input('transfer_action') === 'branch_sale' && $request->input('currency') === 'AFN' ? 'required' : 'nullable', 'numeric', 'regex:/^(?:0|[1-9]\\d{0,11})(?:\\.\\d{1,6})?$/', 'gt:0'],
            'unit_price' => [
                'required_if:transfer_action,branch_sale', 'nullable', 'numeric',
                $request->input('transfer_action') === 'branch_sale' && $request->input('currency') === 'AFN'
                    ? 'regex:/^(?:0|[1-9]\\d{0,13})$/'
                    : 'regex:/^(?:0|[1-9]\\d{0,13})(?:\\.\\d{1,4})?$/',
                'gte:0',
            ],
            'amount_paid' => ['nullable', 'numeric', 'regex:/^(?:0|[1-9]\\d{0,15})(?:\\.\\d{1,2})?$/', 'gte:0'],
            'payment_account_id' => ['nullable', 'integer', Rule::exists('accounts', 'account_id')],
        ], [
            'quantity.gt' => 'مقدار انتقال باید بیشتر از صفر باشد.',
            'from_location_type.in' => 'موقعیت مبدأ معتبر نیست.',
            'to_location_type.in' => 'موقعیت مقصد معتبر نیست.',
        ]);

        $this->assertLocationExists($data['from_location_type'], (int) $data['from_location_id'], 'from_location_id');
        $this->assertLocationExists($data['to_location_type'], (int) $data['to_location_id'], 'to_location_id');
        if ($data['from_location_type'] === $data['to_location_type'] && (int) $data['from_location_id'] === (int) $data['to_location_id']) {
            throw ValidationException::withMessages(['to_location_id' => 'موقعیت مبدأ و مقصد باید متفاوت باشند.']);
        }
        $mainBranchId = Branch::where('is_main', true)->value('branch_id');
        $isBranchSale = ($data['transfer_action'] ?? 'transfer') === 'branch_sale';
        if ($isBranchSale && ($data['to_location_type'] !== 'branch'
            || ($data['from_location_type'] === 'branch'
                && (int) $data['from_location_id'] === (int) $data['to_location_id']))) {
            throw ValidationException::withMessages(['transfer_action' => 'برای فروش، گدام یا شعبهٔ فروشنده و شعبهٔ خریدار را جداگانه انتخاب کنید.']);
        }
        if ($isBranchSale) {
            $posting = app(\App\Services\AccountPosting::class);
            if ($this->toScaledInteger($data['amount_paid'] ?? '0', 2) !== '0' && ! $posting->validMainPaymentAccount($data['payment_account_id'] ?? null)) {
                throw ValidationException::withMessages(['payment_account_id' => 'برای دریافت نقدی، حساب نقد یا بانک فروشگاه اصلی را انتخاب کنید.']);
            }
        }
        if (! $isBranchSale && $mainBranchId && $data['from_location_type'] === 'branch'
            && (int) $data['from_location_id'] === (int) $mainBranchId && $data['to_location_type'] === 'branch'
            && (int) $data['to_location_id'] !== (int) $mainBranchId) {
            throw ValidationException::withMessages(['transfer_action' => 'انتقال از شعبهٔ اصلی به شعبهٔ دیگر باید به‌صورت فروش شعبه‌ای ثبت شود.']);
        }
        $data['transfer_action'] = $data['transfer_action'] ?? 'transfer';
        if ($this->toScaledInteger($data['quantity'], 3) === '0') {
            throw ValidationException::withMessages(['quantity' => 'مقدار انتقال باید بیشتر از صفر باشد.']);
        }

        return $data;
    }

    private function validatedTransferChanges(Request $request): array
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'product_id')],
            'cost_layer_id' => ['nullable', 'integer', Rule::exists('inventory_cost_layers', 'layer_id')],
            'from_location_type' => ['required', Rule::in(self::LOCATION_TYPES)],
            'from_location_id' => ['required', 'integer', 'min:1'],
            'to_location_type' => ['required', Rule::in(self::LOCATION_TYPES)],
            'to_location_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,14})(?:\.\d{1,3})?$/', 'gt:0'],
            'date' => ['required', 'date'],
            'note' => ['nullable', 'string'],
        ], [
            'quantity.gt' => 'مقدار انتقال باید بیشتر از صفر باشد.',
            'from_location_type.in' => 'موقعیت مبدأ معتبر نیست.',
            'to_location_type.in' => 'موقعیت مقصد معتبر نیست.',
        ]);

        $this->assertLocationExists($data['from_location_type'], (int) $data['from_location_id'], 'from_location_id');
        $this->assertLocationExists($data['to_location_type'], (int) $data['to_location_id'], 'to_location_id');
        if ($data['from_location_type'] === $data['to_location_type'] && (int) $data['from_location_id'] === (int) $data['to_location_id']) {
            throw ValidationException::withMessages(['to_location_id' => 'موقعیت مبدأ و مقصد باید متفاوت باشند.']);
        }
        if ($this->toScaledInteger($data['quantity'], 3) === '0') {
            throw ValidationException::withMessages(['quantity' => 'مقدار انتقال باید بیشتر از صفر باشد.']);
        }

        return $data;
    }

    private function assertLocationExists(string $type, int $id, string $field): void
    {
        $exists = $type === 'warehouse'
            ? Warehouse::where('warehouse_id', $id)->exists()
            : Branch::where('branch_id', $id)->exists();
        if (! $exists) {
            throw ValidationException::withMessages([$field => 'موقعیت انتخاب‌شده وجود ندارد.']);
        }
    }

    private function lockProducts(array $productIds): void
    {
        if ($productIds === []) {
            throw ValidationException::withMessages(['items' => 'خرید باید حداقل یک محصول داشته باشد.']);
        }
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        $locked = Product::whereIn('product_id', $ids)->orderBy('product_id')->lockForUpdate()->pluck('product_id')->map(fn ($id) => (int) $id)->all();
        sort($ids);
        if ($locked !== $ids) {
            throw ValidationException::withMessages(['product_id' => 'یکی از محصولات انتخاب‌شده دیگر وجود ندارد.']);
        }
    }

    private function getStock(int $productId, string $locationType, int $locationId, bool $lock): ?Stock
    {
        $query = Stock::where('product_id', $productId);
        if ($locationType === 'warehouse') {
            $query->where('warehouse_id', $locationId)->whereNull('branch_id');
        } else {
            $query->where('branch_id', $locationId)->whereNull('warehouse_id');
        }
        if ($lock) {
            $query->lockForUpdate();
        }
        return $query->first();
    }

    private function createStock(int $productId, string $locationType, int $locationId): Stock
    {
        $attributes = [
            'product_id' => $productId,
            'warehouse_id' => $locationType === 'warehouse' ? $locationId : null,
            'branch_id' => $locationType === 'branch' ? $locationId : null,
            'quantity' => '0.000',
        ];

        try {
            return Stock::create($attributes);
        } catch (QueryException $exception) {
            // A unique-location constraint is the final guard against concurrent duplicate creation.
            $existing = $this->getStock($productId, $locationType, $locationId, true);
            if ($existing) {
                return $existing;
            }
            throw $exception;
        }
    }

    private function aggregateProductQuantities($items): array
    {
        $quantities = [];
        foreach ($items as $item) {
            $productId = (int) $item->product_id;
            $scaled = $this->toScaledInteger($item->quantity, 3);
            $quantities[$productId] = $this->bigAdd($quantities[$productId] ?? '0', $scaled);
        }
        ksort($quantities, SORT_NUMERIC);
        return $quantities;
    }

    private function assertQuantityFits(string $scaled): void
    {
        if (strlen($scaled) > 18) {
            throw ValidationException::withMessages(['quantity' => 'موجودی از ظرفیت قابل ذخیره بیشتر می‌شود.']);
        }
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

    private function bigCompare(string $left, string $right): int
    {
        $left = ltrim($left, '0') ?: '0'; $right = ltrim($right, '0') ?: '0';
        return strlen($left) <=> strlen($right) ?: strcmp($left, $right);
    }

    private function bigSubtract(string $left, string $right): string
    {
        if ($this->bigCompare($left, $right) < 0) {
            throw ValidationException::withMessages(['quantity' => 'موجودی نمی‌تواند منفی شود.']);
        }
        $left = strrev($left); $right = strrev($right); $borrow = 0; $result = '';
        for ($i = 0; $i < strlen($left); $i++) {
            $digit = (int) $left[$i] - $borrow - (int) ($right[$i] ?? '0');
            $borrow = $digit < 0 ? 1 : 0;
            $result .= (string) ($digit < 0 ? $digit + 10 : $digit);
        }
        return ltrim(strrev($result), '0') ?: '0';
    }
}
