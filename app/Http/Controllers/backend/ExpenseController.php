<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Services\AccountPosting;
use App\Support\TablePagination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    private const EXPENSE_CATEGORIES = ['بل برق', 'بل وای فای', 'کرایه دوکان', 'پول غذای کارمندان', 'مصارف دوکان', 'بقیه'];

    public function AllExpenses(Request $request)
    {
        $perPage = TablePagination::perPage($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'currency' => ['nullable', Rule::in(['USD', 'AFN'])],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        $expenses = Expense::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('category', 'like', "%{$search}%")
                ->orWhere('note', 'like', "%{$search}%")))
            ->when($filters['currency'] ?? null, fn ($query, $currency) => $query->where('currency', $currency))
            ->orderByDesc('expense_date')->orderByDesc('id')
            ->paginate($perPage)->withQueryString();

        return view('user.backend.expense.index', [
            'expenses' => $expenses,
            'search' => $search,
            'filters' => $filters,
            'expenseCount' => Expense::count(),
            'perPage' => $perPage,
            'totalUsd' => Expense::where('currency', 'USD')->sum('amount'),
            'totalAfn' => Expense::where('currency', 'AFN')->sum('amount'),
            'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts(),
            'expenseCategories' => self::EXPENSE_CATEGORIES,
        ]);
    }

    public function CreateExpense()
    {
        return view('user.backend.expense.form', ['expense' => null, 'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts(), 'expenseCategories' => self::EXPENSE_CATEGORIES]);
    }

    public function StoreExpense(Request $request)
    {
        $data = $this->validatedExpense($request);
        DB::transaction(function () use ($data) { $expense = Expense::create($data); app(AccountPosting::class)->recordExpense($expense, (int)$data['account_id']); $expense->update(['financially_posted' => true]); });

        return redirect()->route('all.expenses')->with('success', 'مصرف با موفقیت ثبت شد.');
    }

    public function ShowExpense(int $expenseId)
    {
        $expense = Expense::findOrFail($expenseId);

        return view('user.backend.expense.show', compact('expense'));
    }

    public function EditExpense(int $expenseId)
    {
        $expense = Expense::findOrFail($expenseId);

        return view('user.backend.expense.form', ['expense' => $expense, 'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts(), 'expenseCategories' => self::EXPENSE_CATEGORIES]);
    }

    public function UpdateExpense(Request $request, int $expenseId)
    {
        $data = $this->validatedExpense($request);
        DB::transaction(function () use ($expenseId, $data) { $expense = Expense::whereKey($expenseId)->lockForUpdate()->firstOrFail(); if ($expense->financially_posted) app(AccountPosting::class)->reverseExpense($expense); $expense->update($data); app(AccountPosting::class)->recordExpense($expense, (int)$data['account_id']); $expense->update(['financially_posted' => true]); });

        return redirect()->route('all.expenses')->with('success', 'اطلاعات مصرف به‌روز شد.');
    }

    public function DeleteExpense(int $expenseId)
    {
        DB::transaction(function () use ($expenseId) { $expense = Expense::whereKey($expenseId)->lockForUpdate()->firstOrFail(); if ($expense->financially_posted) app(AccountPosting::class)->reverseExpense($expense); $expense->delete(); });

        return redirect()->route('all.expenses')->with('success', 'مصرف حذف شد.');
    }

    private function validatedExpense(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', Rule::in(self::EXPENSE_CATEGORIES)],
            'amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gt:0'],
            'currency' => ['required', Rule::in(['USD', 'AFN'])],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'account_id')],
            'expense_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:5000'],
        ], [
            'title.required' => 'عنوان مصرف را وارد کنید.',
            'amount.required' => 'مبلغ مصرف را وارد کنید.',
            'amount.gt' => 'مبلغ مصرف باید بیشتر از صفر باشد.',
            'currency.required' => 'واحد پول را انتخاب کنید.',
            'expense_date.required' => 'تاریخ مصرف را وارد کنید.',
        ]);
        if (! app(AccountPosting::class)->validMainPaymentAccount($data['account_id'])) throw ValidationException::withMessages(['account_id' => 'برای مصرف، حساب نقد یا بانک فروشگاه اصلی را انتخاب کنید.']);
        return $data;
    }
}
