<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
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
        $search = trim((string) $request->query('search', ''));
        $purchases = Purchase::query()
            ->with(['supplier', 'items'])
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('purchase_id', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%")
                        ->orWhere('date', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('date')->orderByDesc('purchase_id')->paginate(15)->withQueryString();

        $purchases->getCollection()->each(function (Purchase $purchase) {
            $purchase->purchase_currency = $this->purchaseCurrency($purchase);
        });

        return view('user.backend.purchase.index', [
            'purchases' => $purchases,
            'suppliers' => Supplier::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
            'search' => $search,
        ]);
    }

    public function StorePurchase(Request $request)
    {
        $data = $this->validatedData($request);
        DB::transaction(function () use ($data) {
            $totals = $this->calculateTotals($data);
            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'],
                'date' => $data['date'],
                'amount_cny' => $totals['amount_cny'],
                'amount_usd' => $totals['amount_usd'],
                'cny_to_usd_rate' => $data['currency'] === 'CNY' ? $data['cny_to_usd_rate'] : ($data['cny_to_usd_rate'] ?: null),
                'shipping_cost' => $data['shipping_cost'] ?? '0',
                'other_costs' => $data['other_costs'] ?? '0',
                'total_cost' => $totals['total_cost'],
                'status' => $data['status'],
            ]);
            $this->syncItems($purchase, $data);
        });

        return redirect()->route('all.purchases')->with('success', 'خرید با موفقیت ثبت شد.');
    }

    public function ViewPurchase(int $purchaseId)
    {
        $purchase = Purchase::with(['supplier', 'items.product'])->findOrFail($purchaseId);
        $purchase->purchase_currency = $this->purchaseCurrency($purchase);
        $purchase->items->each(function (PurchaseItem $item) {
            $item->line_total = $this->formatMinor($this->lineTotalMinor($item->quantity, $item->unit_cost));
        });
        $productsMinor = '0';
        foreach ($purchase->items as $item) {
            $productsMinor = $this->bigAdd($productsMinor, $this->lineTotalMinor($item->quantity, $item->unit_cost));
        }
        $purchase->products_total = $this->formatMinor($productsMinor);

        return view('user.backend.purchase.show', compact('purchase'));
    }

    public function UpdatePurchase(Request $request, int $purchaseId)
    {
        $purchase = Purchase::findOrFail($purchaseId);
        $data = $this->validatedData($request);
        DB::transaction(function () use ($purchase, $data) {
            $totals = $this->calculateTotals($data);
            $purchase->update([
                'supplier_id' => $data['supplier_id'],
                'date' => $data['date'],
                'amount_cny' => $totals['amount_cny'],
                'amount_usd' => $totals['amount_usd'],
                'cny_to_usd_rate' => $data['currency'] === 'CNY' ? $data['cny_to_usd_rate'] : ($data['cny_to_usd_rate'] ?: null),
                'shipping_cost' => $data['shipping_cost'] ?? '0',
                'other_costs' => $data['other_costs'] ?? '0',
                'total_cost' => $totals['total_cost'],
                'status' => $data['status'],
            ]);
            $purchase->items()->delete();
            $this->syncItems($purchase, $data);
        });

        return redirect()->route('all.purchases')->with('success', 'خرید با موفقیت ویرایش شد.');
    }

    public function DeletePurchase(int $purchaseId)
    {
        $purchase = Purchase::findOrFail($purchaseId);
        try {
            DB::transaction(function () use ($purchase) {
                $purchase->items()->delete();
                $purchase->delete();
            });
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                return back()->with('error', 'این خرید به اطلاعات دیگری وابسته است و حذف نشد.');
            }
            throw $exception;
        }

        return redirect()->route('all.purchases')->with('success', 'خرید حذف شد.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'supplier_id')],
            'date' => ['required', 'date'],
            'currency' => ['required', Rule::in(['CNY', 'USD'])],
            'cny_to_usd_rate' => ['nullable', 'numeric', 'regex:/^\d{1,12}(?:\.\d{1,6})?$/', 'gt:0', 'required_if:currency,CNY'],
            'shipping_cost' => ['nullable', 'numeric', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'other_costs' => ['nullable', 'numeric', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'product_id')],
            'items.*.quantity' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,14})(?:\.\d{1,3})?$/', 'gt:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,13})(?:\.\d{1,4})?$/', 'gte:0'],
        ], [
            'supplier_id.required' => 'تأمین‌کننده را انتخاب کنید.',
            'date.required' => 'تاریخ خرید را وارد کنید.',
            'currency.required' => 'ارز خرید را انتخاب کنید.',
            'cny_to_usd_rate.required_if' => 'برای خرید به یوان، نرخ تبدیل را وارد کنید.',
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
        if (!empty($data['cny_to_usd_rate']) && $this->toScaledInteger($data['cny_to_usd_rate'], 6) === '0') {
            throw ValidationException::withMessages(['cny_to_usd_rate' => 'نرخ تبدیل باید بیشتر از صفر باشد.']);
        }
        return $data;
    }

    private function syncItems(Purchase $purchase, array $data): void
    {
        foreach ($data['items'] as $item) {
            $purchase->items()->create([
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'unit_cost' => $item['unit_cost'],
                'cost_currency' => $data['currency'],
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
        $rate = $data['cny_to_usd_rate'] ?? '';
        if ($data['currency'] === 'CNY') {
            $usdMinor = $this->divideRounded($this->bigMultiply($grandMinor, $this->toScaledInteger($rate, 6)), '1000000');
            $cnyMinor = $grandMinor;
        } else {
            $usdMinor = $grandMinor;
            $cnyMinor = $rate !== '' && $this->toScaledInteger($rate, 6) !== '0'
                ? $this->divideRounded($this->bigMultiply($grandMinor, '1000000'), $this->toScaledInteger($rate, 6))
                : '0';
        }
        if (max(strlen($grandMinor), strlen($cnyMinor), strlen($usdMinor)) > 18) {
            throw ValidationException::withMessages(['items' => 'مبلغ نهایی از حداکثر ظرفیت قابل ذخیره بیشتر است.']);
        }
        return [
            'amount_cny' => $this->formatMinor($cnyMinor),
            'amount_usd' => $this->formatMinor($usdMinor),
            'total_cost' => $this->formatMinor($grandMinor),
        ];
    }

    private function lineTotalMinor(string $quantity, string $unitCost): string
    {
        // quantity is stored to 3 decimals and unit cost to 4; convert their product to cents.
        return $this->divideRounded($this->bigMultiply($this->toScaledInteger($quantity, 3), $this->toScaledInteger($unitCost, 4)), '100000');
    }

    private function purchaseCurrency(Purchase $purchase): string
    {
        return (string) ($purchase->items->first()?->cost_currency ?? 'USD');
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
            while ($this->bigCompare($remainder, $denominator) >= 0) { $remainder = $this->bigSubtract($remainder, $denominator); $q++; }
            $quotient .= (string) $q;
        }
        return [ltrim($quotient, '0') ?: '0', $remainder];
    }

    private function bigCompare(string $left, string $right): int
    {
        $left = ltrim($left, '0') ?: '0'; $right = ltrim($right, '0') ?: '0';
        return strlen($left) <=> strlen($right) ?: strcmp($left, $right);
    }

    private function bigSubtract(string $left, string $right): string
    {
        $left = strrev($left); $right = strrev($right); $borrow = 0; $result = '';
        for ($i = 0; $i < strlen($left); $i++) {
            $digit = (int) $left[$i] - $borrow - (int) ($right[$i] ?? '0');
            $borrow = $digit < 0 ? 1 : 0; $result .= (string) ($digit < 0 ? $digit + 10 : $digit);
        }
        return ltrim(strrev($result), '0') ?: '0';
    }
}
