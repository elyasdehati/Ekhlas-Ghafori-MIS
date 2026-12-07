<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function AllExpenses(Request $request)
    {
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
            ->paginate(15)->withQueryString();

        return view('user.backend.expense.index', [
            'expenses' => $expenses,
            'search' => $search,
            'filters' => $filters,
            'expenseCount' => Expense::count(),
            'totalUsd' => Expense::where('currency', 'USD')->sum('amount'),
            'totalAfn' => Expense::where('currency', 'AFN')->sum('amount'),
        ]);
    }

    public function CreateExpense()
    {
        return view('user.backend.expense.form', ['expense' => null]);
    }

    public function StoreExpense(Request $request)
    {
        Expense::create($this->validatedExpense($request));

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

        return view('user.backend.expense.form', compact('expense'));
    }

    public function UpdateExpense(Request $request, int $expenseId)
    {
        Expense::findOrFail($expenseId)->update($this->validatedExpense($request));

        return redirect()->route('expenses.show', $expenseId)->with('success', 'اطلاعات مصرف به‌روز شد.');
    }

    public function DeleteExpense(int $expenseId)
    {
        Expense::findOrFail($expenseId)->delete();

        return redirect()->route('all.expenses')->with('success', 'مصرف حذف شد.');
    }

    private function validatedExpense(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gt:0'],
            'currency' => ['required', Rule::in(['USD', 'AFN'])],
            'expense_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:5000'],
        ], [
            'title.required' => 'عنوان مصرف را وارد کنید.',
            'amount.required' => 'مبلغ مصرف را وارد کنید.',
            'amount.gt' => 'مبلغ مصرف باید بیشتر از صفر باشد.',
            'currency.required' => 'واحد پول را انتخاب کنید.',
            'expense_date.required' => 'تاریخ مصرف را وارد کنید.',
        ]);
    }
}
