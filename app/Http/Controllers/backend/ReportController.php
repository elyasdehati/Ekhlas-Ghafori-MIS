<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Due;
use App\Models\Employee;
use App\Models\EmployeeSalary;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function detailed(Request $request)
    {
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['today', 'weekly', 'monthly', 'yearly', 'custom'])],
            'from_date' => ['required_if:period,custom', 'nullable', 'date'],
            'to_date' => ['required_if:period,custom', 'nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $period = $filters['period'] ?? 'monthly';
        [$from, $to] = $this->periodRange($period, $filters);
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();

        $sales = Sale::query()->with(['customer', 'buyerBranch'])
            ->whereBetween('sale_date', [$from, $to])->orderByDesc('sale_date')->orderByDesc('sale_id')->get();
        $expenses = Expense::query()->with('account')->whereBetween('expense_date', [$fromDate, $toDate])
            ->orderByDesc('expense_date')->orderByDesc('id')->get();

        $summary = [];
        foreach (['USD', 'AFN'] as $currency) {
            $currencySales = $sales->where('currency', $currency);
            $currencyExpenses = $expenses->where('currency', $currency);
            $salesTotal = $currencySales->sum(fn (Sale $sale) => (float) $sale->total_amount);
            $salesCost = $currencySales->sum(fn (Sale $sale) => (float) $sale->total_cost);
            $expenseTotal = $currencyExpenses->sum(fn (Expense $expense) => (float) $expense->amount);
            $summary[$currency] = [
                'sales_count' => $currencySales->count(),
                'sales_total' => number_format($salesTotal, 2, '.', ''),
                'sales_paid' => number_format($currencySales->sum(fn (Sale $sale) => (float) $sale->amount_paid), 2, '.', ''),
                'sales_due' => number_format($currencySales->sum(fn (Sale $sale) => (float) $sale->due_amount), 2, '.', ''),
                'gross_profit' => number_format($salesTotal - $salesCost, 2, '.', ''),
                'expense_total' => number_format($expenseTotal, 2, '.', ''),
            ];
        }

        return view('user.backend.report.detailed', compact(
            'period', 'fromDate', 'toDate', 'sales', 'expenses', 'summary'
        ));
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['today', 'weekly', 'monthly', 'yearly', 'custom'])],
            'from_date' => ['required_if:period,custom', 'nullable', 'date'],
            'to_date' => ['required_if:period,custom', 'nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $period = $filters['period'] ?? 'monthly';
        [$from, $to] = $this->periodRange($period, $filters);
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();
        $mainBranch = Branch::query()->where('is_main', true)->first();
        $mainCashAccountIds = Account::query()->where('branch_id', $mainBranch?->branch_id)
            ->whereIn('account_type', ['cash', 'bank'])->pluck('account_id');

        $purchases = Purchase::query()->where('status', '!=', 'cancelled')->whereBetween('date', [$fromDate, $toDate])
            ->selectRaw('currency, COUNT(*) AS count, COALESCE(SUM(total_cost),0) AS total, COALESCE(SUM(amount_paid),0) AS paid, COALESCE(SUM(GREATEST(total_cost - amount_paid, 0)),0) AS due')
            ->groupBy('currency')->get()->keyBy('currency');
        $purchaseItems = DB::table('purchase_items')->join('purchases', 'purchases.purchase_id', '=', 'purchase_items.purchase_id')
            ->where('purchases.status', '!=', 'cancelled')->whereBetween('purchases.date', [$fromDate, $toDate])
            ->selectRaw('purchases.currency, COALESCE(SUM(purchase_items.quantity),0) AS quantity, COUNT(purchase_items.purchase_item_id) AS line_count')
            ->groupBy('purchases.currency')->get()->keyBy('currency');
        $purchasePayables = Purchase::query()->where('status', '!=', 'cancelled')
            ->selectRaw('currency, COALESCE(SUM(GREATEST(total_cost - amount_paid, 0)),0) AS due')->groupBy('currency')->get()->keyBy('currency');

        $customerSales = Sale::query()->where('sale_type', 'CUSTOMER')->whereBetween('sale_date', [$from, $to])
            ->selectRaw('currency, COUNT(*) AS count, COALESCE(SUM(total_amount),0) AS total, COALESCE(SUM(total_cost),0) AS cost')
            ->groupBy('currency')->get()->keyBy('currency');
        $customerSaleItems = DB::table('sale_items')->join('sales', 'sales.sale_id', '=', 'sale_items.sale_id')
            ->where('sales.sale_type', 'CUSTOMER')->whereBetween('sales.sale_date', [$from, $to])
            ->selectRaw('sales.currency, COALESCE(SUM(sale_items.quantity),0) AS quantity, COUNT(sale_items.sale_item_id) AS line_count')
            ->groupBy('sales.currency')->get()->keyBy('currency');
        $customerReceipts = $this->cashFlowForSales(['CUSTOMER'], $from, $to);
        $customerDue = Sale::query()->where('sale_type', 'CUSTOMER')
            ->selectRaw('currency, COALESCE(SUM(GREATEST(due_amount, 0)),0) AS due')->groupBy('currency')->get()->keyBy('currency');

        $salesReturns = DB::table('sale_returns')->join('sales', 'sales.sale_id', '=', 'sale_returns.sale_id')
            ->where('sales.sale_type', 'CUSTOMER')->whereBetween('sale_returns.return_date', [$from, $to])
            ->selectRaw('sale_returns.currency, COALESCE(SUM(sale_returns.return_amount),0) AS amount, COUNT(*) AS count')
            ->groupBy('sale_returns.currency')->get()->keyBy('currency');
        $returnItems = DB::table('sale_return_items')->join('sale_returns', 'sale_returns.return_id', '=', 'sale_return_items.return_id')
            ->join('sales', 'sales.sale_id', '=', 'sale_returns.sale_id')->where('sales.sale_type', 'CUSTOMER')
            ->whereBetween('sale_returns.return_date', [$from, $to])
            ->selectRaw('sale_returns.currency, COALESCE(SUM(sale_return_items.quantity),0) AS quantity')
            ->groupBy('sale_returns.currency')->get()->keyBy('currency');

        $branchSalesQuery = Sale::query()->where('sale_type', 'BRANCH')->whereNotNull('buyer_branch_id')
            ->whereBetween('sale_date', [$from, $to])
            ->where(function (Builder $query) use ($mainBranch) {
                if ($mainBranch) $query->where('branch_id', $mainBranch->branch_id);
                $query->orWhereNotNull('warehouse_id');
            });
        $branchPurchases = (clone $branchSalesQuery)->with('buyerBranch')
            ->selectRaw('buyer_branch_id, currency, COUNT(*) AS count, COALESCE(SUM(total_amount),0) AS total, COALESCE(SUM(amount_paid),0) AS paid, COALESCE(SUM(due_amount),0) AS due')
            ->groupBy('buyer_branch_id', 'currency')->get();
        $branchPurchaseQuantities = DB::table('sale_items')->join('sales', 'sales.sale_id', '=', 'sale_items.sale_id')
            ->where('sales.sale_type', 'BRANCH')->whereNotNull('sales.buyer_branch_id')->whereBetween('sales.sale_date', [$from, $to])
            ->where(function ($query) use ($mainBranch) {
                if ($mainBranch) $query->where('sales.branch_id', $mainBranch->branch_id);
                $query->orWhereNotNull('sales.warehouse_id');
            })
            ->selectRaw('sales.buyer_branch_id, sales.currency, COALESCE(SUM(sale_items.quantity),0) AS quantity')
            ->groupBy('sales.buyer_branch_id', 'sales.currency')->get()->keyBy(fn ($row) => $row->buyer_branch_id.'|'.$row->currency);
        $branchPurchaseTotals = $this->sumGrouped($branchPurchases, 'currency', ['count', 'total', 'paid', 'due']);
        foreach (['USD', 'AFN'] as $currency) {
            $branchPurchaseTotals[$currency]['quantity'] = number_format((float) $branchPurchaseQuantities->where('currency', $currency)->sum('quantity'), 3, '.', '');
        }
        $branchPurchaseDetails = $branchPurchases->groupBy('buyer_branch_id')->map(function ($rows, $branchId) use ($branchPurchaseQuantities) {
            $details = ['branch' => $rows->first()->buyerBranch, 'USD' => $this->emptyMoneyRow(), 'AFN' => $this->emptyMoneyRow()];
            foreach ($rows as $row) {
                $currency = $row->currency;
                $details[$currency] = [
                    'count' => (int) $row->count,
                    'quantity' => (string) ($branchPurchaseQuantities->get($branchId.'|'.$currency)->quantity ?? '0'),
                    'total' => (string) $row->total,
                    'paid' => (string) $row->paid,
                    'due' => (string) $row->due,
                ];
            }
            return $details;
        })->values();
        $branchDue = Sale::query()->where('sale_type', 'BRANCH')->whereNotNull('buyer_branch_id')
            ->selectRaw('currency, COALESCE(SUM(GREATEST(due_amount, 0)),0) AS due')->groupBy('currency')->get()->keyBy('currency');
        $branchReceipts = $this->cashFlowForSales(['BRANCH'], $from, $to);

        $expenses = Expense::query()->whereBetween('expense_date', [$fromDate, $toDate])
            ->selectRaw('currency, COUNT(*) AS count, COALESCE(SUM(amount),0) AS amount')->groupBy('currency')->get()->keyBy('currency');
        $salaryPaid = DB::table('account_transactions')->where('category_type', 'expense')
            ->whereIn('account_id', $mainCashAccountIds)
            ->whereIn('source_type', ['employee_salary', 'employee_salary_payment'])
            ->whereBetween('transaction_date', [$from, $to])
            ->selectRaw('currency, COALESCE(SUM(CASE WHEN direction = \'out\' THEN amount ELSE -amount END),0) AS amount')
            ->groupBy('currency')->get()->keyBy('currency');
        $expensesPaid = DB::table('account_transactions')->whereIn('account_id', $mainCashAccountIds)
            ->whereIn('source_type', ['expense', 'expense_reversal'])
            ->whereBetween('transaction_date', [$from, $to])
            ->selectRaw("currency, COALESCE(SUM(CASE WHEN direction = 'out' THEN amount ELSE -amount END),0) AS amount")
            ->groupBy('currency')->get()->keyBy('currency');
        $purchaseDebtPaid = DB::table('account_transactions')->whereIn('account_id', $mainCashAccountIds)
            ->whereIn('source_type', ['purchase_payment_cash', 'purchase_delete_reversal'])
            ->whereBetween('transaction_date', [$from, $to])
            ->selectRaw("currency, COALESCE(SUM(CASE WHEN direction = 'out' THEN amount ELSE -amount END),0) AS amount")
            ->groupBy('currency')->get()->keyBy('currency');
        $otherLoanFlow = DB::table('account_transactions')->whereIn('account_id', $mainCashAccountIds)
            ->whereIn('source_type', ['due_loan_cash', 'due_loan_reversal', 'due_payment_cash'])
            ->whereBetween('transaction_date', [$from, $to])
            ->selectRaw("currency, COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END),0) AS amount")
            ->groupBy('currency')->get()->keyBy('currency');
        $otherDueBalance = Due::query()->where('due_type', 'OTHER')
            ->selectRaw('currency, COALESCE(SUM(due_amount),0) AS amount')
            ->groupBy('currency')->get()->keyBy('currency');
        $soldProductCost = DB::table('sale_items')->join('sales', 'sales.sale_id', '=', 'sale_items.sale_id')
            ->whereIn('sales.sale_type', ['CUSTOMER', 'BRANCH'])->whereBetween('sales.sale_date', [$from, $to])
            ->selectRaw('sales.currency, COALESCE(SUM(sale_items.cost_amount),0) AS amount')
            ->groupBy('sales.currency')->get()->keyBy('currency');
        $customerSoldProductCost = DB::table('sale_items')->join('sales', 'sales.sale_id', '=', 'sale_items.sale_id')
            ->where('sales.sale_type', 'CUSTOMER')->whereBetween('sales.sale_date', [$from, $to])
            ->selectRaw('sales.currency, COALESCE(SUM(sale_items.cost_amount),0) AS amount')
            ->groupBy('sales.currency')->get()->keyBy('currency');
        $customerReturnedProductCost = DB::table('sale_return_items')->join('sale_returns', 'sale_returns.return_id', '=', 'sale_return_items.return_id')
            ->join('sales', 'sales.sale_id', '=', 'sale_returns.sale_id')
            ->where('sales.sale_type', 'CUSTOMER')->whereBetween('sale_returns.return_date', [$from, $to])
            ->selectRaw('sale_returns.currency, COALESCE(SUM(sale_return_items.cost_amount),0) AS amount')
            ->groupBy('sale_returns.currency')->get()->keyBy('currency');
        $customerNetSoldProductCost = [];
        foreach (['USD', 'AFN'] as $currency) {
            $customerNetSoldProductCost[$currency] = [
                'amount' => $this->decimalSubtract(
                    (string) ($customerSoldProductCost->get($currency)->amount ?? '0.00'),
                    (string) ($customerReturnedProductCost->get($currency)->amount ?? '0.00')
                ),
            ];
        }
        $returnedProductCost = DB::table('sale_return_items')->join('sale_returns', 'sale_returns.return_id', '=', 'sale_return_items.return_id')
            ->join('sales', 'sales.sale_id', '=', 'sale_returns.sale_id')
            ->whereIn('sales.sale_type', ['CUSTOMER', 'BRANCH'])->whereBetween('sale_returns.return_date', [$from, $to])
            ->selectRaw('sale_returns.currency, COALESCE(SUM(sale_return_items.cost_amount),0) AS amount')
            ->groupBy('sale_returns.currency')->get()->keyBy('currency');
        $salaryPending = $this->scheduledSalaryPending();

        $branchBalances = Branch::query()->with(['accounts' => fn ($query) => $query->where('account_type', 'general')->where('status', 'active')])
            ->orderByDesc('is_main')->orderBy('name')->get()->map(function (Branch $branch) {
                $general = $branch->accounts->first();
                $balances = $general ? $general->balances() : ['USD' => '0.00', 'AFN' => '0.00'];
                return [
                    'branch' => $branch,
                    'generalAccount' => $general,
                    'USD' => $balances['USD'],
                    'AFN' => $balances['AFN'],
                ];
            });
        $mainGeneral = $branchBalances->first(fn ($row) => $row['branch']->is_main);
        $otherBranchBalances = $branchBalances->reject(fn ($row) => $row['branch']->is_main)->values();
        $otherBranchLedgerTotals = ['USD' => '0.00', 'AFN' => '0.00'];
        $otherBranchCapitalTotals = ['USD' => '0.00', 'AFN' => '0.00'];
        foreach ($otherBranchBalances as $balance) {
            foreach (['USD', 'AFN'] as $currency) {
                $otherBranchCapitalTotals[$currency] = $this->decimalAdd($otherBranchCapitalTotals[$currency], $balance[$currency]);
            }
            if ($balance['generalAccount']) {
                $directBalance = $this->directAccountBalances($balance['generalAccount']);
                foreach (['USD', 'AFN'] as $currency) {
                    $otherBranchLedgerTotals[$currency] = $this->decimalAdd($otherBranchLedgerTotals[$currency], $directBalance[$currency]);
                }
            }
        }
        // The main general balance includes branch general ledgers, while branch general balances also include their income and expense accounts.
        $mainCapital = [
            'USD' => $mainGeneral ? $this->decimalSubtract($mainGeneral['USD'], $otherBranchLedgerTotals['USD']) : '0.00',
            'AFN' => $mainGeneral ? $this->decimalSubtract($mainGeneral['AFN'], $otherBranchLedgerTotals['AFN']) : '0.00',
        ];
        $totalCapital = [
            'USD' => $this->decimalAdd($mainCapital['USD'], $otherBranchCapitalTotals['USD']),
            'AFN' => $this->decimalAdd($mainCapital['AFN'], $otherBranchCapitalTotals['AFN']),
        ];
        $branchBalances = $branchBalances->map(function ($balance) use ($mainCapital) {
            if ($balance['branch']->is_main) {
                $balance['USD'] = $mainCapital['USD'];
                $balance['AFN'] = $mainCapital['AFN'];
            }
            return $balance;
        });
        $accounts = Account::query()->with('branch')->where('status', 'active')->orderByRaw('branch_id IS NOT NULL')->orderBy('branch_id')->orderBy('account_type')->get()
            ->map(fn (Account $account) => ['account' => $account, 'balances' => $account->balances()]);

        $netProfit = [];
        foreach (['USD', 'AFN'] as $currency) {
            $net = $this->decimalAdd($customerReceipts[$currency] ?? '0.00', $branchReceipts[$currency] ?? '0.00');
            $net = $this->decimalSubtract($net, (string) ($expensesPaid->get($currency)->amount ?? '0.00'));
            $net = $this->decimalSubtract($net, (string) ($salaryPaid->get($currency)->amount ?? '0.00'));
            $net = $this->decimalSubtract($net, (string) ($soldProductCost->get($currency)->amount ?? '0.00'));
            $net = $this->decimalAdd($net, (string) ($returnedProductCost->get($currency)->amount ?? '0.00'));
            $net = $this->decimalSubtract($net, (string) ($purchaseDebtPaid->get($currency)->amount ?? '0.00'));
            $netProfit[$currency] = $this->decimalAdd($net, (string) ($otherLoanFlow->get($currency)->amount ?? '0.00'));
        }

        return view('user.backend.report.index', [
            'period' => $period, 'fromDate' => $fromDate, 'toDate' => $toDate,
            'purchases' => $this->currencyRows($purchases), 'purchaseItems' => $this->currencyRows($purchaseItems),
            'purchasePayables' => $this->currencyRows($purchasePayables),
            'customerSales' => $this->currencyRows($customerSales), 'customerSaleItems' => $this->currencyRows($customerSaleItems),
            'customerReceipts' => $customerReceipts, 'customerDue' => $this->currencyRows($customerDue),
            'salesReturns' => $this->currencyRows($salesReturns), 'returnItems' => $this->currencyRows($returnItems),
            'branchPurchaseTotals' => $branchPurchaseTotals,
            'branchPurchaseDetails' => $branchPurchaseDetails, 'branchDue' => $this->currencyRows($branchDue), 'branchReceipts' => $branchReceipts,
            'expenses' => $this->currencyRows($expenses), 'expensesPaid' => $this->currencyRows($expensesPaid),
            'salaryPaid' => $this->currencyRows($salaryPaid), 'purchaseDebtPaid' => $this->currencyRows($purchaseDebtPaid),
            'otherLoanFlow' => $this->currencyRows($otherLoanFlow),
            'otherDueBalance' => $this->currencyRows($otherDueBalance),
            'soldProductCost' => $this->currencyRows($soldProductCost), 'returnedProductCost' => $this->currencyRows($returnedProductCost),
            'customerNetSoldProductCost' => $customerNetSoldProductCost,
            'netProfit' => $netProfit,
            'salaryPending' => $salaryPending, 'branchBalances' => $branchBalances,
            'mainCapital' => $mainCapital, 'totalCapital' => $totalCapital,
            'otherBranchBalances' => $otherBranchBalances, 'accounts' => $accounts,
        ]);
    }

    private function periodRange(string $period, array $filters): array
    {
        $today = Carbon::today();
        if ($period === 'custom') {
            return [Carbon::parse($filters['from_date'])->startOfDay(), Carbon::parse($filters['to_date'])->endOfDay()];
        }

        return match ($period) {
            'today' => [$today->copy()->startOfDay(), $today->copy()->endOfDay()],
            'weekly' => [$today->copy()->startOfWeek(), $today->copy()->endOfDay()],
            'yearly' => [$today->copy()->startOfYear(), $today->copy()->endOfDay()],
            default => [$today->copy()->startOfMonth(), $today->copy()->endOfDay()],
        };
    }

    private function cashFlowForSales(array $saleTypes, Carbon $from, Carbon $to): array
    {
        $paymentSources = ['sale_payment_cash', 'sale_payment_reversal'];
        if (in_array('BRANCH', $saleTypes, true)) $paymentSources[] = 'branch_sale_reversal';
        $payments = DB::table('account_transactions as transactions')->whereIn('transactions.source_type', $paymentSources)
            ->whereBetween('transactions.transaction_date', [$from, $to])
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('sales')
                ->whereColumn('sales.sale_id', 'transactions.source_id')->whereIn('sales.sale_type', $saleTypes))
            ->selectRaw("transactions.currency, COALESCE(SUM(CASE WHEN transactions.direction = 'in' THEN transactions.amount ELSE -transactions.amount END),0) AS amount")
            ->groupBy('transactions.currency')->get()->keyBy('currency');
        $refunds = DB::table('account_transactions as transactions')->join('sale_returns', 'sale_returns.return_id', '=', 'transactions.source_id')
            ->join('sales', 'sales.sale_id', '=', 'sale_returns.sale_id')->where('transactions.source_type', 'sale_return_cash')
            ->whereIn('sales.sale_type', $saleTypes)->whereBetween('transactions.transaction_date', [$from, $to])
            ->selectRaw('transactions.currency, COALESCE(SUM(transactions.amount),0) AS amount')->groupBy('transactions.currency')->get()->keyBy('currency');

        $result = [];
        foreach (['USD', 'AFN'] as $currency) {
            $paid = (float) ($payments->get($currency)->amount ?? 0) - (float) ($refunds->get($currency)->amount ?? 0);
            $result[$currency] = number_format($paid, 2, '.', '');
        }
        return $result;
    }

    private function scheduledSalaryPending(): array
    {
        $today = Carbon::today();
        $existing = EmployeeSalary::query()->get()->keyBy(fn (EmployeeSalary $salary) => $salary->employee_id.'|'.$salary->salary_date->toDateString());
        $totals = ['USD' => 0.0, 'AFN' => 0.0];
        foreach ($existing->where('status', 'unpaid') as $salary) {
            $totals[$salary->currency] += max(0, (float) $salary->amount - (float) $salary->amount_paid);
        }

        $employees = Employee::query()->where('status', 'active')->whereNotNull('salary_schedule_date')
            ->whereNotNull('salary_type')->whereNotNull('salary_amount')->get();
        foreach ($employees as $employee) {
            $anchor = Carbon::parse($employee->salary_schedule_date)->startOfDay();
            if ($anchor->gt($today)) continue;
            $currency = $employee->salary_currency ?: 'AFN';
            if ($employee->salary_type === 'monthly') {
                $month = $anchor->copy()->startOfMonth();
                while ($month->lte($today)) {
                    $date = $month->copy()->day(min($anchor->day, $month->daysInMonth));
                    if ($date->gte($anchor) && $date->lte($today) && ! $existing->has($employee->employee_id.'|'.$date->toDateString())) {
                        $totals[$currency] += (float) $employee->salary_amount;
                    }
                    $month->addMonthNoOverflow()->startOfMonth();
                }
            } elseif ($employee->salary_type === 'weekly') {
                $date = $anchor->copy();
                while ($date->lte($today)) {
                    if (! $existing->has($employee->employee_id.'|'.$date->toDateString())) $totals[$currency] += (float) $employee->salary_amount;
                    $date->addWeek();
                }
            } elseif ($employee->salary_type === 'daily') {
                $date = $anchor->copy();
                while ($date->lte($today)) {
                    if (! $existing->has($employee->employee_id.'|'.$date->toDateString())) $totals[$currency] += (float) $employee->salary_amount;
                    $date->addDay();
                }
            }
        }

        return [
            'USD' => ['amount' => number_format($totals['USD'], 2, '.', '')],
            'AFN' => ['amount' => number_format($totals['AFN'], 2, '.', '')],
        ];
    }

    private function currencyRows($rows): array
    {
        $result = ['USD' => [], 'AFN' => []];
        foreach ($rows as $currency => $row) {
            $result[$currency] = $row instanceof Model ? $row->getAttributes() : (array) $row;
        }
        return $result;
    }

    private function sumGrouped($rows, string $groupBy, array $fields): array
    {
        $result = ['USD' => array_fill_keys($fields, 0), 'AFN' => array_fill_keys($fields, 0)];
        foreach ($rows as $row) {
            $currency = $row->{$groupBy};
            foreach ($fields as $field) $result[$currency][$field] += (float) $row->{$field};
        }
        foreach ($result as &$values) foreach ($values as $field => $value) $values[$field] = number_format($value, 2, '.', '');
        return $result;
    }

    private function emptyMoneyRow(): array
    {
        return ['count' => 0, 'quantity' => '0.000', 'total' => '0.00', 'paid' => '0.00', 'due' => '0.00'];
    }

    private function decimalAdd(string $left, string $right): string
    {
        return (string) DB::selectOne('SELECT CAST(CAST(? AS DECIMAL(18,2)) + CAST(? AS DECIMAL(18,2)) AS DECIMAL(18,2)) AS amount', [$left, $right])->amount;
    }

    private function decimalSubtract(string $left, string $right): string
    {
        return (string) DB::selectOne('SELECT CAST(CAST(? AS DECIMAL(18,2)) - CAST(? AS DECIMAL(18,2)) AS DECIMAL(18,2)) AS amount', [$left, $right])->amount;
    }

    private function directAccountBalances(Account $account): array
    {
        $balances = DB::table('accounts')->where('account_id', $account->account_id)->selectRaw(<<<'SQL'
            CAST(opening_balance_usd + COALESCE((
                SELECT SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END)
                FROM account_transactions WHERE account_id = accounts.account_id AND currency = 'USD'
            ), 0) AS DECIMAL(18,2)) AS USD,
            CAST(opening_balance_afn + COALESCE((
                SELECT SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END)
                FROM account_transactions WHERE account_id = accounts.account_id AND currency = 'AFN'
            ), 0) AS DECIMAL(18,2)) AS AFN
        SQL)->first();

        return ['USD' => (string) ($balances->USD ?? '0.00'), 'AFN' => (string) ($balances->AFN ?? '0.00')];
    }
}
