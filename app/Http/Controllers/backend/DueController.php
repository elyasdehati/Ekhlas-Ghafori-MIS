<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SaleController;
use App\Models\Due;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\AccountPosting;
use App\Support\TablePagination;
use App\Support\DatePeriodFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DueController extends Controller
{
    public function AllDues(Request $request)
    {
        $perPage = TablePagination::perPage($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        $productDues = Sale::query()->where('sale_type', 'CUSTOMER')->whereRaw(Sale::calculatedDueSql().' > 0')
            ->with(['customer', 'items'])->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('sale_id', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%"))))
            ->orderByDesc('sale_date')->orderByDesc('sale_id')
            ;

        $branchDues = Sale::query()->where('sale_type', 'BRANCH')->whereRaw(Sale::calculatedDueSql().' > 0')
            ->with(['buyerBranch', 'items'])->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('sale_id', 'like', "%{$search}%")
                ->orWhereHas('buyerBranch', fn ($branch) => $branch->where('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%"))))
            ->orderByDesc('sale_date')->orderByDesc('sale_id')
            ;

        $purchaseDues = Purchase::query()->where('status', '!=', 'cancelled')
            ->whereRaw('CAST(total_cost AS DECIMAL(18,2)) > CAST(amount_paid AS DECIMAL(18,2))')
            ->with('supplier')->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('purchase_id', 'like', "%{$search}%")
                ->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'like', "%{$search}%"))))
            ->orderByDesc('date')->orderByDesc('purchase_id')
            ;

        $otherDues = Due::query()->where('due_type', 'OTHER')->where('due_amount', '>', 0)
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('debtor_name', 'like', "%{$search}%")
                ->orWhere('note', 'like', "%{$search}%")))
            ->orderByDesc('loan_date')->orderByDesc('id')
            ;

        $period = DatePeriodFilter::apply($productDues, $request, 'sale_date');
        DatePeriodFilter::apply($branchDues, $request, 'sale_date');
        DatePeriodFilter::apply($purchaseDues, $request, 'date');
        DatePeriodFilter::apply($otherDues, $request, 'loan_date');

        $productDueTotals = $this->saleDueTotals($productDues);
        $branchDueTotals = $this->saleDueTotals($branchDues);
        $purchaseDueTotals = (clone $purchaseDues)->reorder()->selectRaw(
            'currency, COUNT(*) AS records_count, COALESCE(SUM(total_cost), 0) AS total_amount, COALESCE(SUM(amount_paid), 0) AS amount_paid, COALESCE(SUM(CAST(total_cost AS DECIMAL(18,2)) - CAST(amount_paid AS DECIMAL(18,2))), 0) AS due_amount'
        )->groupBy('currency')->get()->keyBy('currency');
        $otherDueTotals = (clone $otherDues)->reorder()->selectRaw(
            'currency, COUNT(*) AS records_count, COALESCE(SUM(amount), 0) AS total_amount, COALESCE(SUM(amount_paid), 0) AS amount_paid, COALESCE(SUM(due_amount), 0) AS due_amount'
        )->groupBy('currency')->get()->keyBy('currency');

        $productDues = $productDues->paginate($perPage, ['*'], 'product_dues_page')->withQueryString();
        $branchDues = $branchDues->paginate($perPage, ['*'], 'branch_dues_page')->withQueryString();
        $purchaseDues = $purchaseDues->paginate($perPage, ['*'], 'purchase_dues_page')->withQueryString();
        $otherDues = $otherDues->paginate($perPage, ['*'], 'other_dues_page')->withQueryString();

        $saleController = app(SaleController::class);
        $productDues->getCollection()->each(fn (Sale $sale) => $saleController->decorateSaleFinancials($sale));
        $branchDues->getCollection()->each(fn (Sale $sale) => $saleController->decorateSaleFinancials($sale));

        return view('user.backend.due.index', [
            'productDues' => $productDues,
            'branchDues' => $branchDues,
            'purchaseDues' => $purchaseDues,
            'otherDues' => $otherDues,
            'search' => $search,
            'period' => $period,
            'perPage' => $perPage,
            'productDueTotals' => $productDueTotals,
            'branchDueTotals' => $branchDueTotals,
            'purchaseDueTotals' => $purchaseDueTotals,
            'otherDueTotals' => $otherDueTotals,
            'productDueCount' => (int) $productDueTotals->sum('records_count'),
            'branchDueCount' => (int) $branchDueTotals->sum('records_count'),
            'purchaseDueCount' => (int) $purchaseDueTotals->sum('records_count'),
            'otherDueCount' => (int) $otherDueTotals->sum('records_count'),
            'productDueUsd' => $productDueTotals->get('USD')?->due_amount ?? 0,
            'productDueAfn' => $productDueTotals->get('AFN')?->due_amount ?? 0,
            'branchDueUsd' => $branchDueTotals->get('USD')?->due_amount ?? 0,
            'branchDueAfn' => $branchDueTotals->get('AFN')?->due_amount ?? 0,
            'purchaseDueUsd' => $purchaseDueTotals->get('USD')?->due_amount ?? 0,
            'purchaseDueAfn' => $purchaseDueTotals->get('AFN')?->due_amount ?? 0,
            'otherDueUsd' => $otherDueTotals->get('USD')?->due_amount ?? 0,
            'otherDueAfn' => $otherDueTotals->get('AFN')?->due_amount ?? 0,
            'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts(),
        ]);
    }

    public function CreateDue()
    {
        return view('user.backend.due.form', ['due' => null, 'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts()]);
    }

    private function saleDueTotals($salesQuery)
    {
        $filteredSales = (clone $salesQuery)->reorder()->setEagerLoads([])
            ->select(['sales.sale_id', 'sales.currency', 'sales.amount_paid']);
        $itemTotals = DB::table('sale_items')->select('sale_id')
            ->selectRaw('SUM(ROUND(quantity * unit_price, 2)) AS item_total')
            ->groupBy('sale_id');
        $returnTotals = DB::table('sale_returns')->select('sale_id')->selectRaw('SUM(return_amount) AS returned_total')->groupBy('sale_id');

        return DB::query()->fromSub($filteredSales, 'filtered_sales')
            ->leftJoinSub($itemTotals, 'item_totals', 'item_totals.sale_id', '=', 'filtered_sales.sale_id')
            ->leftJoinSub($returnTotals, 'return_totals', 'return_totals.sale_id', '=', 'filtered_sales.sale_id')
            ->selectRaw('filtered_sales.currency, COUNT(*) AS records_count, COALESCE(SUM(GREATEST(COALESCE(item_totals.item_total, 0) - COALESCE(return_totals.returned_total, 0), 0)), 0) AS total_amount, COALESCE(SUM(filtered_sales.amount_paid), 0) AS amount_paid, COALESCE(SUM(GREATEST(COALESCE(item_totals.item_total, 0) - COALESCE(return_totals.returned_total, 0) - filtered_sales.amount_paid, 0)), 0) AS due_amount')
            ->groupBy('filtered_sales.currency')->get()->keyBy('currency');
    }

    public function StoreDue(Request $request)
    {
        $data = $this->validatedDue($request);
        DB::transaction(function () use ($data) { $paymentAccountId = $data['_payment_account_id'] ?? null; unset($data['_payment_account_id']); $due = Due::create($data); app(AccountPosting::class)->recordDue($due, $paymentAccountId); });

        return redirect()->route('all.dues')->with('success', 'قرض متفرقه با موفقیت ثبت شد.');
    }

    public function ShowDue(int $dueId)
    {
        $due = Due::where('due_type', 'OTHER')->findOrFail($dueId);

        return view('user.backend.due.show', ['due' => $due, 'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts()]);
    }

    public function EditDue(int $dueId)
    {
        $due = Due::where('due_type', 'OTHER')->findOrFail($dueId);

        return view('user.backend.due.form', ['due' => $due, 'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts()]);
    }

    public function UpdateDue(Request $request, int $dueId)
    {
        $due = Due::where('due_type', 'OTHER')->findOrFail($dueId);
        DB::transaction(function () use ($request, $dueId) {
            $due = Due::where('due_type', 'OTHER')->lockForUpdate()->findOrFail($dueId);
            $oldDue = (string) $due->due_amount;
            $data = $this->validatedDue($request, $due);
            if ($due->financially_posted && $data['currency'] !== $due->currency) throw ValidationException::withMessages(['currency' => 'ارز قرض پس از ثبت مالی قابل تغییر نیست.']);
            unset($data['_payment_account_id']);
            $due->update($data);
            if ($due->financially_posted) app(AccountPosting::class)->adjustDueReceivable($due, $oldDue, (string) $due->due_amount);
        });

        return redirect()->route('dues.show', $dueId)->with('success', 'اطلاعات قرض متفرقه به‌روز شد.');
    }

    public function DeleteDue(int $dueId)
    {
        DB::transaction(function () use ($dueId) {
            $due = Due::where('due_type', 'OTHER')->lockForUpdate()->findOrFail($dueId);
            if ((float) $due->amount_paid > 0) throw ValidationException::withMessages(['due' => 'دریافت‌شدهٔ قرض‌دار را حذف نکنید؛ سابقهٔ مالی باید حفظ شود.']);
            if ($due->financially_posted) {
                app(AccountPosting::class)->adjustDueReceivable($due, (string) $due->due_amount, '0.00');
                app(AccountPosting::class)->reverseDueLoan($due);
            }
            $due->delete();
        });

        return redirect()->route('all.dues')->with('success', 'قرض متفرقه حذف شد.');
    }

    public function RecordPayment(Request $request, int $dueId)
    {
        $data = $request->validate(['payment_amount' => ['required','numeric','regex:/^(?:0|[1-9]\\d{0,15})(?:\\.\\d{1,2})?$/','gt:0'], 'payment_account_id' => ['required','integer','exists:accounts,account_id'], 'payment_date' => ['required','date']]);
        $posting = app(AccountPosting::class);
        if (! $posting->validMainPaymentAccount($data['payment_account_id'])) throw ValidationException::withMessages(['payment_account_id' => 'حساب فعال نقد یا بانک فروشگاه اصلی را انتخاب کنید.']);
        DB::transaction(function () use ($dueId, $data, $posting) {
            $due = Due::where('due_type','OTHER')->lockForUpdate()->findOrFail($dueId);
            $amount = $this->toMinor($data['payment_amount']); $remaining = $this->toMinor((string)$due->due_amount);
            if ($amount <= 0 || $amount > $remaining) throw ValidationException::withMessages(['payment_amount' => 'مبلغ پرداخت از ماندهٔ قرض بیشتر است.']);
            if (! $due->financially_posted) { $posting->adjustDueReceivable($due, '0.00', (string)$due->due_amount); $due->financially_posted = true; }
            $due->amount_paid = $this->formatMinor($this->toMinor((string)$due->amount_paid) + $amount);
            $due->due_amount = $this->formatMinor($remaining - $amount); $due->save();
            $posting->collectDuePayment($due, (int)$data['payment_account_id'], $data['payment_amount'], $data['payment_date']);
        });
        return redirect()->route('dues.show',$dueId)->with('success','پرداخت قرض ثبت شد.');
    }

    private function validatedDue(Request $request, ?Due $existing = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'debtor_name' => ['required', 'string', 'max:255'],
            'currency' => ['required', 'in:USD,AFN'],
            'amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gt:0'],
            'payment_account_id' => [$existing ? 'nullable' : 'required', 'integer', 'exists:accounts,account_id'],
            'loan_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:5000'],
        ], [
            'title.required' => 'عنوان قرض را وارد کنید.',
            'debtor_name.required' => 'نام قرض‌گیرنده را وارد کنید.',
            'amount.gt' => 'مبلغ قرض باید بیشتر از صفر باشد.',
        ]);

        $amount = $this->toMinor($data['amount']);
        $paid = $existing ? $this->toMinor((string) $existing->amount_paid) : 0;
        if ($paid > $amount) {
            throw ValidationException::withMessages(['amount_paid' => 'مبلغ پرداخت‌شده نمی‌تواند از مبلغ قرض بیشتر باشد.']);
        }

        if (! $existing && ! app(AccountPosting::class)->validMainPaymentAccount($data['payment_account_id'] ?? null)) throw ValidationException::withMessages(['payment_account_id' => 'حساب فعال نقد یا بانک فروشگاه اصلی را انتخاب کنید.']);
        return [
            'due_type' => 'OTHER',
            'title' => $data['title'],
            'debtor_name' => $data['debtor_name'],
            'currency' => $data['currency'],
            'amount' => $data['amount'],
            'amount_paid' => $existing ? $existing->amount_paid : '0.00',
            'due_amount' => $this->formatMinor($amount - $paid),
            'loan_date' => $data['loan_date'],
            'note' => $data['note'] ?? null,
            'payment_account_id' => $existing ? $existing->payment_account_id : (int) $data['payment_account_id'],
            '_payment_account_id' => $existing ? null : (int) $data['payment_account_id'],
        ];
    }

    private function toMinor(string|int|float $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '');
        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function formatMinor(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
