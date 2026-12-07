<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SaleController;
use App\Models\Due;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DueController extends Controller
{
    public function AllDues(Request $request)
    {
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
            ->paginate(10, ['*'], 'product_dues_page')->withQueryString();

        $branchDues = Sale::query()->where('sale_type', 'BRANCH')->whereRaw(Sale::calculatedDueSql().' > 0')
            ->with(['buyerBranch', 'items'])->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('sale_id', 'like', "%{$search}%")
                ->orWhereHas('buyerBranch', fn ($branch) => $branch->where('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%"))))
            ->orderByDesc('sale_date')->orderByDesc('sale_id')
            ->paginate(10, ['*'], 'branch_dues_page')->withQueryString();

        $saleController = app(SaleController::class);
        $productDues->getCollection()->each(fn (Sale $sale) => $saleController->decorateSaleFinancials($sale));
        $branchDues->getCollection()->each(fn (Sale $sale) => $saleController->decorateSaleFinancials($sale));

        $otherDues = Due::query()->where('due_type', 'OTHER')->where('due_amount', '>', 0)
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('debtor_name', 'like', "%{$search}%")
                ->orWhere('note', 'like', "%{$search}%")))
            ->orderByDesc('due_date')->orderByDesc('id')
            ->paginate(10, ['*'], 'other_dues_page')->withQueryString();

        return view('user.backend.due.index', [
            'productDues' => $productDues,
            'branchDues' => $branchDues,
            'otherDues' => $otherDues,
            'search' => $search,
            'productDueCount' => Sale::where('sale_type', 'CUSTOMER')->whereRaw(Sale::calculatedDueSql().' > 0')->count(),
            'branchDueCount' => Sale::where('sale_type', 'BRANCH')->whereRaw(Sale::calculatedDueSql().' > 0')->count(),
            'otherDueCount' => Due::where('due_type', 'OTHER')->where('due_amount', '>', 0)->count(),
            'productDueUsd' => Sale::where('sale_type', 'CUSTOMER')->where('currency', 'USD')->sum(DB::raw(Sale::calculatedDueSql())),
            'productDueAfn' => Sale::where('sale_type', 'CUSTOMER')->where('currency', 'AFN')->sum(DB::raw(Sale::calculatedDueSql())),
            'branchDueUsd' => Sale::where('sale_type', 'BRANCH')->where('currency', 'USD')->sum(DB::raw(Sale::calculatedDueSql())),
            'branchDueAfn' => Sale::where('sale_type', 'BRANCH')->where('currency', 'AFN')->sum(DB::raw(Sale::calculatedDueSql())),
            'otherDueUsd' => Due::where('due_type', 'OTHER')->where('currency', 'USD')->sum('due_amount'),
            'otherDueAfn' => Due::where('due_type', 'OTHER')->where('currency', 'AFN')->sum('due_amount'),
        ]);
    }

    public function CreateDue()
    {
        return view('user.backend.due.form', ['due' => null]);
    }

    public function StoreDue(Request $request)
    {
        Due::create($this->validatedDue($request));

        return redirect()->route('all.dues')->with('success', 'قرض متفرقه با موفقیت ثبت شد.');
    }

    public function ShowDue(int $dueId)
    {
        $due = Due::where('due_type', 'OTHER')->findOrFail($dueId);

        return view('user.backend.due.show', compact('due'));
    }

    public function EditDue(int $dueId)
    {
        $due = Due::where('due_type', 'OTHER')->findOrFail($dueId);

        return view('user.backend.due.form', compact('due'));
    }

    public function UpdateDue(Request $request, int $dueId)
    {
        $due = Due::where('due_type', 'OTHER')->findOrFail($dueId);
        $due->update($this->validatedDue($request));

        return redirect()->route('dues.show', $dueId)->with('success', 'اطلاعات قرض متفرقه به‌روز شد.');
    }

    public function DeleteDue(int $dueId)
    {
        Due::where('due_type', 'OTHER')->findOrFail($dueId)->delete();

        return redirect()->route('all.dues')->with('success', 'قرض متفرقه حذف شد.');
    }

    private function validatedDue(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'debtor_name' => ['required', 'string', 'max:255'],
            'currency' => ['required', 'in:USD,AFN'],
            'amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gt:0'],
            'amount_paid' => ['nullable', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gte:0'],
            'due_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:5000'],
        ], [
            'title.required' => 'عنوان قرض را وارد کنید.',
            'debtor_name.required' => 'نام قرض‌گیرنده را وارد کنید.',
            'amount.gt' => 'مبلغ قرض باید بیشتر از صفر باشد.',
        ]);

        $amount = $this->toMinor($data['amount']);
        $paid = $this->toMinor($data['amount_paid'] ?? '0');
        if ($paid > $amount) {
            throw ValidationException::withMessages(['amount_paid' => 'مبلغ پرداخت‌شده نمی‌تواند از مبلغ قرض بیشتر باشد.']);
        }

        return [
            'due_type' => 'OTHER',
            'title' => $data['title'],
            'debtor_name' => $data['debtor_name'],
            'currency' => $data['currency'],
            'amount' => $data['amount'],
            'amount_paid' => $data['amount_paid'] ?? '0.00',
            'due_amount' => $this->formatMinor($amount - $paid),
            'due_date' => $data['due_date'] ?? null,
            'note' => $data['note'] ?? null,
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
