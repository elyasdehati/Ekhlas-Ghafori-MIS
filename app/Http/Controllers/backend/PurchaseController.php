<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\AccountPosting;
use App\Services\ExchangeRateService;
use App\Support\TablePagination;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    private const STATUSES = ['pending', 'received', 'cancelled'];

    public function AllPurchases(Request $request)
    {
        $perPage = TablePagination::perPage($request);
        $search = trim((string) $request->query('search', ''));
        $purchases = Purchase::query()
            ->with(['supplier', 'warehouse', 'items'])
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('purchase_id', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%")
                        ->orWhere('date', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('date')->orderByDesc('purchase_id')->paginate($perPage)->withQueryString();

        $products = Product::orderBy('name')->get();
        return view('user.backend.purchase.index', [
            'purchases' => $purchases,
            'suppliers' => Supplier::orderBy('name')->get(),
            'warehouses' => Warehouse::orderBy('location')->get(),
            'products' => $products,
            'purchaseUnitCostsUsd' => Product::latestReceivedPurchaseCostsUsd($products->pluck('product_id')),
            'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts(),
            'usdToAfnRate' => app(ExchangeRateService::class)->saved()['rate'] ?? null,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    public function StorePurchase(Request $request)
    {
        $data = $this->validatedData($request);
        DB::transaction(function () use ($data) {
            $totals = $this->calculateTotals($data);
            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'date' => $data['date'],
                'currency' => $data['currency'],
                'exchange_rate' => $data['exchange_rate'],
                'amount_usd' => $totals['amount_usd'],
                'shipping_cost' => $data['shipping_cost'] ?? '0',
                'other_costs' => $data['other_costs'] ?? '0',
                'total_cost' => $totals['total_cost'],
                'amount_paid' => $data['amount_paid'] ?? '0.00',
                'status' => $data['status'],
            ]);
            $this->syncItems($purchase, $data);
            if ($purchase->status === 'received') {
                app(StockController::class)->applyPurchaseReceipt($purchase->load('items'));
                $purchase->stock_updated_at = now();
                $purchase->save();
            }
            if ($purchase->status !== 'cancelled') {
                app(AccountPosting::class)->recordPurchase($purchase, isset($data['payment_account_id']) ? (int) $data['payment_account_id'] : null);
            }
        });

        return redirect()->route('all.purchases')->with('success', 'خرید با موفقیت ثبت شد.');
    }

    public function UpdateStatusFromNotification(Request $request, int $purchaseId)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['received', 'cancelled'])],
        ]);

        $updated = DB::transaction(function () use ($purchaseId, $data) {
            $purchase = Purchase::with('items')
                ->where('purchase_id', $purchaseId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($purchase->status !== 'pending') {
                return false;
            }

            if ($data['status'] === 'received') {
                app(StockController::class)->applyPurchaseReceipt($purchase);
                $purchase->stock_updated_at = now();
            } elseif ($purchase->financially_posted) {
                app(AccountPosting::class)->reversePurchasePayable($purchase);
                $purchase->financially_posted = false;
            }

            $purchase->status = $data['status'];
            $purchase->save();

            return true;
        });

        if (! $updated) {
            return back()->with('error', 'وضعیت این خرید قبلاً تغییر کرده است.');
        }

        return back()->with('success', $data['status'] === 'received'
            ? 'خرید دریافت شد و موجودی گدام به‌روز شد.'
            : 'خرید لغو شد.');
    }

    public function ViewPurchase(Request $request, int $purchaseId)
    {
        $perPage = TablePagination::perPage($request);
        $purchase = Purchase::with(['supplier', 'warehouse'])->findOrFail($purchaseId);
        $items = $purchase->items()->with('product')->paginate($perPage)->withQueryString();
        $items->getCollection()->each(function (PurchaseItem $item) {
            $item->line_total = $this->formatMinor($this->lineTotalMinor($item->quantity, $item->unit_cost));
        });
        $productsMinor = PurchaseItem::query()->where('purchase_id', $purchaseId)
            ->sum(DB::raw('ROUND(quantity * unit_cost, 2)'));
        $purchase->products_total = number_format((float) $productsMinor, 2, '.', '');

        return view('user.backend.purchase.show', [
            'purchase' => $purchase,
            'items' => $items,
            'perPage' => $perPage,
            'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts(),
            'remainingDue' => $this->formatMinor($this->bigCompare($this->toScaledInteger($purchase->total_cost, 2), $this->toScaledInteger($purchase->amount_paid, 2)) > 0
                ? $this->bigSubtract($this->toScaledInteger($purchase->total_cost, 2), $this->toScaledInteger($purchase->amount_paid, 2)) : '0'),
        ]);
    }

    public function UpdatePurchase(Request $request, int $purchaseId)
    {
        $data = $this->validatedData($request, allowMissingWarehouse: true, requirePaymentAccount: false);
        DB::transaction(function () use ($purchaseId, $data) {
            $purchase = Purchase::with('items')->where('purchase_id', $purchaseId)->lockForUpdate()->firstOrFail();
            $previousStatus = $purchase->status;
            $nextStatus = $data['status'];
            $oldTotal = (string) $purchase->total_cost;
            if ($purchase->financially_posted && $data['currency'] !== ($purchase->currency ?: 'USD')) {
                throw ValidationException::withMessages(['currency' => 'ارز خرید پس از ثبت مالی قابل تغییر نیست.']);
            }
            $newTotals = $this->calculateTotals($data);
            $oldPaid = (string) $purchase->amount_paid;
            $newPaid = $data['amount_paid'] ?? '0.00';
            $paid = $this->toScaledInteger($newPaid, 2);
            if ($this->bigCompare($paid, $this->toScaledInteger($newTotals['total_cost'], 2)) > 0) {
                throw ValidationException::withMessages(['total_cost' => 'مبلغ نهایی نمی‌تواند از پرداخت‌های ثبت‌شده کمتر باشد.']);
            }

            if ($previousStatus === 'received' && $nextStatus === 'pending') {
                throw ValidationException::withMessages(['status' => 'خرید دریافت‌شده را نمی‌توان دوباره در حالت انتظار گذاشت؛ برای برگشت موجودی آن را لغو کنید.']);
            }

            if ($previousStatus === 'received' && $nextStatus === 'received' && ! $purchase->stock_updated_at) {
                throw ValidationException::withMessages(['status' => 'برای خریدهای دریافت‌شدهٔ قدیمی، ابتدا وضعیت را لغو کنید و سپس با گدام مقصد دوباره دریافت کنید.']);
            }

            // A received purchase can be edited in place: remove its old receipt first,
            // then apply the edited lines below. StockCosting validates that the old
            // receipt has not already been consumed or transferred.
            if ($previousStatus === 'received' && $purchase->stock_updated_at) {
                app(StockController::class)->reversePurchaseReceipt($purchase);
            }

            $totals = $newTotals;
            $purchase->update([
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'date' => $data['date'],
                'currency' => $data['currency'],
                'exchange_rate' => $data['exchange_rate'],
                'amount_usd' => $totals['amount_usd'],
                'shipping_cost' => $data['shipping_cost'] ?? '0',
                'other_costs' => $data['other_costs'] ?? '0',
                'total_cost' => $totals['total_cost'],
                'amount_paid' => $newPaid,
                'status' => $data['status'],
            ]);
            $purchase->items()->delete();
            $this->syncItems($purchase, $data);

            if ($purchase->financially_posted && $oldPaid !== $newPaid) {
                app(AccountPosting::class)->adjustPurchasePayments(
                    $purchase, $oldPaid, $newPaid,
                    isset($data['payment_account_id']) ? (int) $data['payment_account_id'] : null,
                    $purchase->date->format('Y-m-d')
                );
            }

            if ($previousStatus !== 'cancelled' && $nextStatus === 'cancelled') {
                if ($purchase->financially_posted) app(AccountPosting::class)->reversePurchasePayable($purchase, $oldTotal);
                $purchase->financially_posted = false;
            } elseif ($previousStatus === 'cancelled' && $nextStatus !== 'cancelled') {
                app(AccountPosting::class)->recordPurchase($purchase, isset($data['payment_account_id']) ? (int) $data['payment_account_id'] : null);
            } elseif ($nextStatus !== 'cancelled') {
                if ($purchase->financially_posted) {
                    app(AccountPosting::class)->adjustPurchasePayable($purchase, $oldTotal, (string) $purchase->total_cost, $purchase->date);
                } else {
                    app(AccountPosting::class)->recordPurchase($purchase, isset($data['payment_account_id']) ? (int) $data['payment_account_id'] : null);
                }
            }

            if ($nextStatus === 'received') {
                app(StockController::class)->applyPurchaseReceipt($purchase->load('items'));
                $purchase->stock_updated_at = now();
                $purchase->save();
            }
        });

        return redirect()->route('all.purchases')->with('success', 'خرید با موفقیت ویرایش شد.');
    }

    public function DeletePurchase(int $purchaseId)
    {
        try {
            DB::transaction(function () use ($purchaseId) {
                $purchase = Purchase::where('purchase_id', $purchaseId)->lockForUpdate()->firstOrFail();
                if ($purchase->status === 'received' && ! $purchase->stock_updated_at) {
                    throw ValidationException::withMessages(['purchase' => 'برگشت موجودی این خرید قابل تأیید نیست؛ خرید حذف نشد.']);
                }
                if ($purchase->status === 'received') {
                    app(StockController::class)->reversePurchaseReceipt($purchase);
                }
                app(AccountPosting::class)->reversePurchaseTransactions($purchase);
                $purchase->items()->delete();
                $purchase->delete();
            });
        } catch (ValidationException $exception) {
            $firstError = collect($exception->errors())->flatten()->first();
            return back()->with('error', $firstError ?? 'این خرید قابل حذف نیست.');
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                return back()->with('error', 'این خرید به اطلاعات دیگری وابسته است و حذف نشد.');
            }
            throw $exception;
        }

        return redirect()->route('all.purchases')->with('success', 'خرید حذف شد.');
    }

    public function RecordPayment(Request $request, int $purchaseId)
    {
        $data = $request->validate([
            'payment_amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\\d{0,15})(?:\\.\\d{1,2})?$/', 'gt:0'],
            'payment_account_id' => ['required', 'integer', Rule::exists('accounts', 'account_id')],
            'payment_date' => ['required', 'date'],
        ], ['payment_amount.gt' => 'مبلغ پرداخت باید بیشتر از صفر باشد.']);
        DB::transaction(function () use ($purchaseId, $data) {
            $purchase = Purchase::where('purchase_id', $purchaseId)->lockForUpdate()->firstOrFail();
            if ($purchase->status === 'cancelled') throw ValidationException::withMessages(['purchase' => 'برای خرید لغوشده پرداخت ثبت نمی‌شود.']);
            if (! $purchase->financially_posted) app(AccountPosting::class)->recordPurchase($purchase, null);
            $paid = $this->toScaledInteger($purchase->amount_paid, 2);
            $amount = $this->toScaledInteger($data['payment_amount'], 2);
            $total = $this->toScaledInteger($purchase->total_cost, 2);
            if ($this->bigCompare($this->bigAdd($paid, $amount), $total) > 0) {
                throw ValidationException::withMessages(['payment_amount' => 'مبلغ پرداخت از باقی‌ماندهٔ بدهی بیشتر است.']);
            }
            app(AccountPosting::class)->payPurchase($purchase, (int) $data['payment_account_id'], $data['payment_amount'], $data['payment_date']);
            $purchase->amount_paid = $this->formatMinor($this->bigAdd($paid, $amount));
            $purchase->save();
        });
        return redirect()->route('purchases.show', $purchaseId)->with('success', 'پرداخت خرید ثبت شد.');
    }

    private function validatedData(Request $request, bool $allowMissingWarehouse = false, bool $requirePaymentAccount = true): array
    {
        $warehouseRules = $allowMissingWarehouse && $request->input('status') === 'cancelled'
            ? ['nullable', 'integer', Rule::exists('warehouses', 'warehouse_id')]
            : ['required', 'integer', Rule::exists('warehouses', 'warehouse_id')];
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'supplier_id')],
            'warehouse_id' => $warehouseRules,
            'date' => ['required', 'date'],
            'currency' => ['required', Rule::in(['USD', 'AFN'])],
            'exchange_rate' => [($request->input('currency') === 'AFN' ? 'required' : 'nullable'), 'numeric', 'regex:/^(?:0|[1-9]\d{0,11})(?:\.\d{1,6})?$/', 'gt:0'],
            'shipping_cost' => ['nullable', 'numeric', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'other_costs' => ['nullable', 'numeric', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'amount_paid' => ['nullable', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gte:0'],
            'payment_account_id' => ['nullable', 'integer', Rule::exists('accounts', 'account_id')],
            'status' => ['required', Rule::in(self::STATUSES)],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'product_id')],
            'items.*.quantity' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,14})(?:\.\d{1,3})?$/', 'gt:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,13})(?:\.\d{1,4})?$/', 'gte:0'],
        ], [
            'supplier_id.required' => 'تأمین‌کننده را انتخاب کنید.',
            'date.required' => 'تاریخ خرید را وارد کنید.',
            'items.required' => 'حداقل یک محصول به خرید اضافه کنید.',
            'items.min' => 'حداقل یک محصول به خرید اضافه کنید.',
            'items.*.product_id.required' => 'محصول هر ردیف را انتخاب کنید.',
            'items.*.quantity.gt' => 'تعداد باید بیشتر از صفر باشد.',
            'items.*.unit_cost.gte' => 'قیمت واحد نمی‌تواند منفی باشد.',
        ]);

        foreach ($data['items'] as $index => $item) {
            if ($this->toScaledInteger($item['quantity'], 3) === '0') {
                throw ValidationException::withMessages(["items.{$index}.quantity" => 'تعداد باید بیشتر از صفر باشد.']);
            }
        }
        $data['amount_paid'] = $data['amount_paid'] ?? '0.00';
        $data['exchange_rate'] = $data['currency'] === 'USD' ? '1.000000' : $data['exchange_rate'];
        if ($data['status'] === 'cancelled' && $this->toScaledInteger($data['amount_paid'], 2) !== '0') {
            throw ValidationException::withMessages(['amount_paid' => 'برای خرید لغوشده پرداخت ثبت نمی‌شود.']);
        }
        if ($requirePaymentAccount && $this->toScaledInteger($data['amount_paid'], 2) !== '0'
            && ! app(AccountPosting::class)->validMainPaymentAccount($data['payment_account_id'] ?? null)) {
            throw ValidationException::withMessages(['payment_account_id' => 'برای پرداخت، حساب فعال نقد یا بانک فروشگاه اصلی را انتخاب کنید.']);
        }
        return $data;
    }

    private function sameInventoryLines(Purchase $purchase, array $data): bool
    {
        if ((int) $purchase->warehouse_id !== (int) ($data['warehouse_id'] ?? 0)) {
            return false;
        }

        $existing = [];
        foreach ($purchase->items as $item) {
            $productId = (int) $item->product_id;
            $quantity = $this->toScaledInteger($item->quantity, 3);
            $key = $productId.'|'.$this->toScaledInteger($item->unit_cost, 4).'|'.$this->toScaledInteger($item->unit_cost_usd, 4);
            $existing[$key] = $this->bigAdd($existing[$key] ?? '0', $quantity);
        }
        $submitted = [];
        foreach ($data['items'] as $item) {
            $productId = (int) $item['product_id'];
            $quantity = $this->toScaledInteger($item['quantity'], 3);
            $unitCostUsd = $this->convertToUsd($item['unit_cost'], 4, $data['currency'], (string) ($data['exchange_rate'] ?: '1'));
            $key = $productId.'|'.$this->toScaledInteger($item['unit_cost'], 4).'|'.$this->toScaledInteger($unitCostUsd, 4);
            $submitted[$key] = $this->bigAdd($submitted[$key] ?? '0', $quantity);
        }
        ksort($existing, SORT_NUMERIC);
        ksort($submitted, SORT_NUMERIC);
        return $existing === $submitted;
    }

    private function syncItems(Purchase $purchase, array $data): void
    {
        foreach ($data['items'] as $item) {
            $purchase->items()->create([
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'unit_cost' => $item['unit_cost'],
                'unit_cost_usd' => $this->convertToUsd($item['unit_cost'], 4, $purchase->currency ?: 'USD', (string) ($purchase->exchange_rate ?: '1')),
            ]);
        }
    }

    private function calculateTotals(array $data): array
    {
        $productsMinor = '0';
        foreach ($data['items'] as $item) {
            $productsMinor = $this->bigAdd($productsMinor, $this->lineTotalMinor($item['quantity'], $item['unit_cost']));
        }
        $grandMinor = $this->bigAdd($productsMinor, $this->toScaledInteger($data['shipping_cost'] ?? '0', 2));
        $grandMinor = $this->bigAdd($grandMinor, $this->toScaledInteger($data['other_costs'] ?? '0', 2));
        if (strlen($grandMinor) > 18) {
            throw ValidationException::withMessages(['items' => 'مبلغ نهایی از حداکثر ظرفیت قابل ذخیره بیشتر است.']);
        }
        $exchangeRate = $data['currency'] === 'USD' ? '1000000' : $this->toScaledInteger($data['exchange_rate'], 6);
        $grandUsdMinor = $data['currency'] === 'USD'
            ? $grandMinor
            : $this->divideRounded($this->bigMultiply($grandMinor, '1000000'), $exchangeRate);
        if (strlen($grandUsdMinor) > 18) {
            throw ValidationException::withMessages(['exchange_rate' => 'مبلغ تبدیل‌شده از ظرفیت قابل ذخیره بیشتر است.']);
        }
        return [
            'amount_usd' => $this->formatMinor($grandUsdMinor),
            'total_cost' => $this->formatMinor($grandMinor),
        ];
    }

    private function convertToUsd(string $amount, int $scale, string $currency, string $rate): string
    {
        $scaled = $this->toScaledInteger($amount, $scale);
        if ($currency === 'USD') return $this->formatScaled($scaled, $scale);
        $rateScaled = $this->toScaledInteger($rate, 6);
        $usdScaled = $this->divideRounded($this->bigMultiply($scaled, '1000000'), $rateScaled);
        if (strlen($usdScaled) > 18) {
            throw ValidationException::withMessages(['items' => 'قیمت تبدیل‌شدهٔ محصول از ظرفیت قابل ذخیره بیشتر است.']);
        }
        return $this->formatScaled($usdScaled, $scale);
    }

    private function formatScaled(string $value, int $scale): string
    {
        $value = str_pad($value, $scale + 1, '0', STR_PAD_LEFT);
        return substr($value, 0, -$scale).'.'.substr($value, -$scale);
    }

    private function lineTotalMinor(string $quantity, string $unitCost): string
    {
        // quantity is stored to 3 decimals and unit cost to 4; convert their product to cents.
        return $this->divideRounded($this->bigMultiply($this->toScaledInteger($quantity, 3), $this->toScaledInteger($unitCost, 4)), '100000');
    }

    private function toScaledInteger(string|int|float $value, int $scale): string
    {
        $value = trim((string) $value);
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $digits = ltrim($whole.str_pad(substr($fraction, 0, $scale), $scale, '0'), '0');
        return $digits === '' ? '0' : $digits;
    }

    private function formatMinor(string $minor): string
    {
        $minor = str_pad($minor, 3, '0', STR_PAD_LEFT);
        return substr($minor, 0, -2).'.'.substr($minor, -2);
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
        for ($i = 0; $i < strlen($left); $i++) for ($j = 0; $j < strlen($right); $j++) $digits[$i + $j] += ((int) $left[$i]) * ((int) $right[$j]);
        for ($i = 0; $i < count($digits) - 1; $i++) { $digits[$i + 1] += intdiv($digits[$i], 10); $digits[$i] %= 10; }
        return ltrim(implode('', array_reverse($digits)), '0') ?: '0';
    }

    private function divideRounded(string $numerator, string $denominator): string
    {
        [$quotient, $remainder] = $this->bigDivide($numerator, $denominator);
        return $this->bigCompare($this->bigMultiply($remainder, '2'), $denominator) >= 0
            ? $this->bigAdd($quotient, '1') : $quotient;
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

    private function bigCompare(string $left, string $right): int
    {
        $left = ltrim($left, '0') ?: '0';
        $right = ltrim($right, '0') ?: '0';
        return strlen($left) <=> strlen($right) ?: strcmp($left, $right);
    }

    private function bigSubtract(string $left, string $right): string
    {
        $left = strrev($left); $right = strrev($right); $borrow = 0; $result = '';
        for ($i = 0; $i < strlen($left); $i++) {
            $digit = (int) $left[$i] - $borrow - (int) ($right[$i] ?? '0');
            $borrow = $digit < 0 ? 1 : 0;
            $result .= (string) ($digit < 0 ? $digit + 10 : $digit);
        }
        return ltrim(strrev($result), '0') ?: '0';
    }
}
