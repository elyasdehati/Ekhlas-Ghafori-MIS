<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Branch;
use App\Models\Due;
use App\Models\EmployeeSalary;
use App\Models\EmployeeSalaryPayment;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleReturn;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountPosting
{
    public function mainPaymentAccounts()
    {
        $mainBranchId = $this->mainBranchId();
        return Account::query()->where('branch_id', $mainBranchId)->whereIn('account_type', ['cash', 'bank'])
            ->where('status', 'active')->orderBy('account_type')->orderBy('name')->get();
    }

    public function validMainPaymentAccount(int|string|null $id): bool
    {
        return $id !== null && Account::query()->where('account_id', $id)->where('branch_id', $this->mainBranchId())
            ->whereIn('account_type', ['cash', 'bank'])->where('status', 'active')->exists();
    }

    public function branchExpenseAccounts(int $branchId)
    {
        return Account::query()->where('branch_id', $branchId)->where('account_type', 'expense')
            ->where('status', 'active')->orderBy('name')->get();
    }

    public function recordSale(Sale $sale, ?int $paymentAccountId, ?int $branchExpenseAccountId = null): void
    {
        $overpaid = DB::selectOne('SELECT CAST(? AS DECIMAL(18,2)) > CAST(? AS DECIMAL(18,2)) AS overpaid', [(string) $sale->amount_paid, (string) $sale->total_amount])->overpaid;
        if ($overpaid) throw ValidationException::withMessages(['amount_paid' => 'مبلغ دریافتی نمی‌تواند از مجموع فروش بیشتر باشد.']);
        $receivable = $this->controlAccount('receivables');
        $total = (string) $sale->total_amount;
        $paid = (string) $sale->amount_paid;
        $date = $sale->sale_date;
        $this->post($receivable, 'in', 'income', $total, $sale->currency, 'sale_receivable', $sale->sale_id, $date, 'قرض فروش #'.$sale->sale_id);

        $applied = $this->minDecimal($paid, $total);
        if ($applied !== '0.00') {
            $cash = $this->paymentAccount($paymentAccountId);
            $this->post($cash, 'in', 'adjustment', $paid, $sale->currency, 'sale_payment_cash', $sale->sale_id, $date, 'پرداخت هنگام ثبت فروش #'.$sale->sale_id);
            $this->post($receivable, 'out', 'adjustment', $applied, $sale->currency, 'sale_payment_receivable', $sale->sale_id, $date, 'کاهش قرض فروش #'.$sale->sale_id);
        }

        if ($sale->sale_type === 'BRANCH' && $branchExpenseAccountId !== null) {
            $branchExpense = Account::query()->where('account_id', $branchExpenseAccountId)
                ->where('branch_id', $sale->buyer_branch_id)->where('account_type', 'expense')
                ->where('status', 'active')->first();
            if (! $branchExpense) {
                throw ValidationException::withMessages(['branch_account_id' => 'حساب مصارف فعال متعلق به شعبهٔ خریدار را انتخاب کنید.']);
            }
            $this->post($branchExpense, 'in', 'expense', $total, $sale->currency, 'branch_sale_expense', $sale->sale_id, $date, 'خرید محصول از فروشگاه اصلی · فروش #'.$sale->sale_id);
        }
        $sale->financially_posted = true;
        $sale->save();
    }

    public function collectSalePayment(Sale $sale, int $paymentAccountId, string $amount, string $date): void
    {
        $cash = $this->paymentAccount($paymentAccountId);
        $receivable = $this->controlAccount('receivables');
        $this->post($cash, 'in', 'adjustment', $amount, $sale->currency, 'sale_payment_cash', $sale->sale_id, $date, 'دریافت پرداخت فروش #'.$sale->sale_id);
    }

    /** Reverse a reduction in a sale's recorded payments against the cash accounts that received them. */
    public function reverseSalePayment(Sale $sale, string $amount, string $date): void
    {
        $remainingMinor = $this->amountToMinorUnits($amount);
        $receipts = DB::table('account_transactions')
            ->where('source_id', $sale->sale_id)
            ->whereIn('source_type', ['sale_payment_cash', 'sale_payment_reversal'])
            ->select('account_id')
            ->selectRaw("SUM(CASE WHEN source_type = 'sale_payment_cash' AND direction = 'in' THEN amount WHEN source_type = 'sale_payment_reversal' AND direction = 'out' THEN -amount ELSE 0 END) AS refundable_amount")
            ->selectRaw("MAX(CASE WHEN source_type = 'sale_payment_cash' THEN transaction_id ELSE 0 END) AS last_receipt_id")
            ->groupBy('account_id')->havingRaw("SUM(CASE WHEN source_type = 'sale_payment_cash' AND direction = 'in' THEN amount WHEN source_type = 'sale_payment_reversal' AND direction = 'out' THEN -amount ELSE 0 END) > 0")
            ->orderByDesc('last_receipt_id')->get();

        foreach ($receipts as $receipt) {
            if ($remainingMinor === 0) break;
            $availableMinor = $this->amountToMinorUnits((string) $receipt->refundable_amount);
            $reversalMinor = min($remainingMinor, $availableMinor);
            $reversalAmount = $this->minorUnitsToAmount($reversalMinor);
            $account = Account::query()->find($receipt->account_id);
            if (! $account) continue;

            $this->post($account, 'out', 'adjustment', $reversalAmount, $sale->currency, 'sale_payment_reversal', $sale->sale_id, $date, 'اصلاح پرداخت فروش #'.$sale->sale_id);
            $remainingMinor -= $reversalMinor;
        }

        if ($remainingMinor > 0) {
            throw ValidationException::withMessages(['amount_paid' => 'برای کاهش این مبلغ، دریافت‌های قبلی آن در حساب‌ها پیدا نشد؛ ماندهٔ حساب به‌صورت امن تغییر نکرد.']);
        }
    }

    public function adjustSaleReceivable(Sale $sale, string $oldDue, string $newDue, string $date): void
    {
        $this->adjustControlBalance('receivables', $oldDue, $newDue, $sale->currency, 'sale_edit_adjustment', $sale->sale_id, $date, 'تعدیل ماندهٔ فروش #'.$sale->sale_id);
    }

    /** Reduce a sale receivable and issue any overpaid portion as a cash refund. */
    public function recordSaleReturn(Sale $sale, SaleReturn $return): void
    {
        $receivable = $this->controlAccount('receivables');
        if ((string) $return->due_reduction !== '0.00') {
            $this->post($receivable, 'out', 'adjustment', (string) $return->due_reduction, $sale->currency,
                'sale_return_receivable', $return->return_id, $return->return_date, 'کاهش قرض برگشت فروش #'.$sale->sale_id);
        }

        if ((string) $return->refund_amount !== '0.00') {
            $cash = $this->paymentAccount($return->account_id ? (int) $return->account_id : null);
            $this->assertFunds($cash, $sale->currency, (string) $return->refund_amount);
            $this->post($cash, 'out', 'adjustment', (string) $return->refund_amount, $sale->currency,
                'sale_return_cash', $return->return_id, $return->return_date, 'بازپرداخت برگشت فروش #'.$sale->sale_id);
        }

        if ((string) $return->credit_amount !== '0.00') {
            $this->post($this->controlAccount('payables'), 'in', 'adjustment', (string) $return->credit_amount, $sale->currency,
                'sale_return_customer_credit', $return->return_id, $return->return_date, 'اعتبار مشتری از برگشت فروش #'.$sale->sale_id);
        }
    }

    /** Read this sale's actual receivable balance from its ledger postings. */
    public function saleReceivableBalance(Sale $sale): string
    {
        return (string) (DB::table('account_transactions')
            ->where('source_id', $sale->sale_id)
            ->where('currency', $sale->currency)
            ->whereIn('source_type', ['sale_receivable', 'sale_payment_receivable', 'sale_edit_adjustment'])
            ->selectRaw("CAST(COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END), 0) AS DECIMAL(18,2)) AS balance")
            ->value('balance') ?? '0.00');
    }

    public function initializeLegacySaleReceivable(Sale $sale): void
    {
        $this->post($this->controlAccount('receivables'), 'in', 'income', (string) $sale->due_amount, $sale->currency,
            'sale_receivable', $sale->sale_id, $sale->sale_date, 'قرض فروش #'.$sale->sale_id);
        $sale->financially_posted = true;
        $sale->save();
    }

    public function recordPurchase(Purchase $purchase, ?int $paymentAccountId): void
    {
        $payables = $this->controlAccount('payables');
        $currency = $purchase->currency ?: 'USD';
        $this->post($payables, 'in', 'expense', (string) $purchase->total_cost, $currency, 'purchase_payable', $purchase->purchase_id, $purchase->date, 'بدهی خرید #'.$purchase->purchase_id);
        $paid = (string) $purchase->amount_paid;
        if ($paid !== '0.00') $this->payPurchase($purchase, $paymentAccountId, $paid, $purchase->date);
        $purchase->financially_posted = true;
        $purchase->save();
    }

    public function payPurchase(Purchase $purchase, ?int $paymentAccountId, string $amount, string $date): void
    {
        $cash = $this->paymentAccount($paymentAccountId);
        $payables = $this->controlAccount('payables');
        $currency = $purchase->currency ?: 'USD';
        $this->assertFunds($cash, $currency, $amount);
        $this->post($cash, 'out', 'adjustment', $amount, $currency, 'purchase_payment_cash', $purchase->purchase_id, $date, 'پرداخت خرید #'.$purchase->purchase_id);
        $this->post($payables, 'out', 'adjustment', $amount, $currency, 'purchase_payment_payable', $purchase->purchase_id, $date, 'پرداخت بدهی خرید #'.$purchase->purchase_id);
    }

    public function adjustPurchasePayable(Purchase $purchase, string $oldTotal, string $newTotal, string $date): void
    {
        $this->adjustControlBalance('payables', $oldTotal, $newTotal, $purchase->currency ?: 'USD', 'purchase_edit_adjustment', $purchase->purchase_id, $date, 'تعدیل خرید #'.$purchase->purchase_id);
    }

    /** Adjust a purchase's cumulative paid amount, preserving the accounts used for each payment. */
    public function adjustPurchasePayments(Purchase $purchase, string $oldPaid, string $newPaid, ?int $paymentAccountId, string $date): void
    {
        $currency = $purchase->currency ?: 'USD';
        $comparison = DB::selectOne('SELECT CAST(? AS DECIMAL(18,2)) >= CAST(? AS DECIMAL(18,2)) AS is_increase', [$newPaid, $oldPaid])->is_increase;
        $difference = DB::selectOne('SELECT ABS(CAST(? AS DECIMAL(18,2)) - CAST(? AS DECIMAL(18,2))) AS amount', [$newPaid, $oldPaid])->amount;
        if ((string) $difference === '0.00' || (string) $difference === '0') return;

        if ($comparison) {
            $this->payPurchase($purchase, $paymentAccountId, (string) $difference, $date);
            return;
        }

        $remainingMinor = $this->amountToMinorUnits((string) $difference);
        $receipts = DB::table('account_transactions')
            ->where('source_id', $purchase->purchase_id)
            ->where('currency', $currency)
            ->whereIn('source_type', ['purchase_payment_cash', 'purchase_payment_cash_reversal'])
            ->select('account_id')
            ->selectRaw("SUM(CASE WHEN source_type = 'purchase_payment_cash' AND direction = 'out' THEN amount WHEN source_type = 'purchase_payment_cash_reversal' AND direction = 'in' THEN -amount ELSE 0 END) AS refundable_amount")
            ->selectRaw("MAX(CASE WHEN source_type = 'purchase_payment_cash' THEN transaction_id ELSE 0 END) AS last_payment_id")
            ->groupBy('account_id')
            ->havingRaw("SUM(CASE WHEN source_type = 'purchase_payment_cash' AND direction = 'out' THEN amount WHEN source_type = 'purchase_payment_cash_reversal' AND direction = 'in' THEN -amount ELSE 0 END) > 0")
            ->orderByDesc('last_payment_id')->get();

        foreach ($receipts as $receipt) {
            if ($remainingMinor <= 0) break;
            $availableMinor = $this->amountToMinorUnits((string) $receipt->refundable_amount);
            $refundMinor = min($remainingMinor, $availableMinor);
            $account = Account::query()->find($receipt->account_id);
            if (! $account) continue;
            $this->post($account, 'in', 'adjustment', $this->minorUnitsToAmount($refundMinor), $currency,
                'purchase_payment_cash_reversal', $purchase->purchase_id, $date, 'اصلاح پرداخت خرید #'.$purchase->purchase_id);
            $remainingMinor -= $refundMinor;
        }
        if ($remainingMinor > 0) {
            throw ValidationException::withMessages(['amount_paid' => 'پرداخت‌های قبلی این خرید در حساب‌ها پیدا نشد؛ مبلغ پرداخت‌شده تغییر نکرد.']);
        }
        $this->post($this->controlAccount('payables'), 'in', 'adjustment', (string) $difference, $currency,
            'purchase_payment_payable_reversal', $purchase->purchase_id, $date, 'برگشت پرداخت بدهی خرید #'.$purchase->purchase_id);
    }

    public function reversePurchasePayable(Purchase $purchase, ?string $amount = null): void
    {
        $this->post($this->controlAccount('payables'), 'out', 'adjustment', $amount ?? (string) $purchase->total_cost, $purchase->currency ?: 'USD', 'purchase_reversal', $purchase->purchase_id, now(), 'برگشت بدهی خرید #'.$purchase->purchase_id);
    }

    /** Reverse all account postings for a purchase, refunding each payment to its original account. */
    public function reversePurchaseTransactions(Purchase $purchase): void
    {
        $transactions = AccountTransaction::query()
            ->where('source_id', $purchase->purchase_id)
            ->whereIn('source_type', [
                'purchase_payable',
                'purchase_payment_cash',
                'purchase_payment_payable',
                'purchase_payment_cash_reversal',
                'purchase_payment_payable_reversal',
                'purchase_reversal',
                'purchase_edit_adjustment',
            ])
            ->lockForUpdate()
            ->get();

        foreach ($transactions as $transaction) {
            AccountTransaction::create([
                'account_id' => $transaction->account_id,
                'direction' => $transaction->direction === 'in' ? 'out' : 'in',
                'category_type' => 'adjustment',
                'amount' => $transaction->amount,
                'currency' => $transaction->currency,
                'transaction_date' => now(),
                'description' => 'برگشت ثبت مالی خرید #'.$purchase->purchase_id,
                'source_type' => 'purchase_delete_reversal',
                'source_id' => $purchase->purchase_id,
            ]);
        }
    }

    /** Reverse every ledger posting attached to a branch sale, returning payments to their original accounts. */
    public function reverseSaleTransactions(Sale $sale): void
    {
        $transactions = AccountTransaction::query()
            ->where('source_id', $sale->sale_id)
            ->whereIn('source_type', [
                'sale_receivable',
                'sale_payment_cash',
                'sale_payment_receivable',
                'branch_sale_expense',
                'sale_edit_adjustment',
            ])
            ->lockForUpdate()
            ->get();

        foreach ($transactions as $transaction) {
            AccountTransaction::create([
                'account_id' => $transaction->account_id,
                'direction' => $transaction->direction === 'in' ? 'out' : 'in',
                'category_type' => 'adjustment',
                'amount' => $transaction->amount,
                'currency' => $transaction->currency,
                'transaction_date' => now(),
                'description' => 'برگشت ثبت مالی فروش شعبه #'.$sale->sale_id,
                'source_type' => 'branch_sale_reversal',
                'source_id' => $sale->sale_id,
            ]);
        }
    }

    public function recordDue(Due $due, ?int $paymentAccountId): void
    {
        $cash = $this->paymentAccount($paymentAccountId);
        $this->assertFunds($cash, $due->currency, (string) $due->amount);
        $receivable = $this->controlAccount('receivables');
        $this->post($cash, 'out', 'adjustment', (string) $due->amount, $due->currency, 'due_loan_cash', $due->id, $due->loan_date, 'پرداخت قرض متفرقه: '.$due->title);
        $this->post($receivable, 'in', 'adjustment', (string) $due->amount, $due->currency, 'due_receivable', $due->id, $due->loan_date, 'قرض متفرقه: '.$due->title);
        $due->financially_posted = true;
        $due->save();
    }

    public function reverseDueLoan(Due $due): void
    {
        $account = Account::query()->where('account_id', $due->payment_account_id)->firstOrFail();
        $this->post($account, 'in', 'adjustment', (string) $due->amount, $due->currency, 'due_loan_reversal', $due->id, now(), 'برگشت قرض متفرقه: '.$due->title);
    }

    public function collectDuePayment(Due $due, int $paymentAccountId, string $amount, string $date): void
    {
        $cash = $this->paymentAccount($paymentAccountId);
        $receivable = $this->controlAccount('receivables');
        $this->post($cash, 'in', 'adjustment', $amount, $due->currency, 'due_payment_cash', $due->id, $date, 'دریافت قرض: '.$due->title);
        $this->post($receivable, 'out', 'adjustment', $amount, $due->currency, 'due_payment_receivable', $due->id, $date, 'کاهش قرض: '.$due->title);
    }

    public function adjustDueReceivable(Due $due, string $oldDue, string $newDue): void
    {
        $this->adjustControlBalance('receivables', $oldDue, $newDue, $due->currency, 'due_edit_adjustment', $due->id, now(), 'تعدیل قرض: '.$due->title);
    }

    public function recordExpense(Expense $expense, ?int $accountId): void
    {
        $cash = $this->paymentAccount($accountId);
        $this->assertFunds($cash, $expense->currency, (string) $expense->amount);
        $this->post($cash, 'out', 'expense', (string) $expense->amount, $expense->currency, 'expense', $expense->id, $expense->expense_date, $expense->title);
    }

    /** Deduct a paid employee salary from its selected cash or bank account. */
    public function recordEmployeeSalaryPayment(EmployeeSalary $salary, int $accountId): void
    {
        $account = Account::query()->where('account_id', $accountId)->where('branch_id', $this->mainBranchId())
            ->whereIn('account_type', ['cash', 'bank'])->where('status', 'active')->lockForUpdate()->first();
        if (! $account) {
            throw ValidationException::withMessages(['account_id' => 'برای پرداخت معاش، حساب فعال نقد یا بانک فروشگاه اصلی را انتخاب کنید.']);
        }

        $this->assertFunds($account, (string) $salary->currency, (string) $salary->amount);
        $this->post($account, 'out', 'expense', (string) $salary->amount, (string) $salary->currency,
            'employee_salary', (int) $salary->salary_id, $salary->paid_at ?? now(), 'پرداخت معاش کارمند #'.$salary->employee_id.' · معاش #'.$salary->salary_id);
    }

    public function recordEmployeeSalaryInstallment(EmployeeSalaryPayment $payment, EmployeeSalary $salary, int $accountId): void
    {
        $account = Account::query()->where('account_id', $accountId)->where('branch_id', $this->mainBranchId())
            ->whereIn('account_type', ['cash', 'bank'])->where('status', 'active')->lockForUpdate()->first();
        if (! $account) {
            throw ValidationException::withMessages(['account_id' => 'برای پرداخت معاش، حساب فعال نقد یا بانک فروشگاه اصلی را انتخاب کنید.']);
        }

        $this->assertFunds($account, (string) $payment->currency, (string) $payment->amount);
        $this->post($account, 'out', 'expense', (string) $payment->amount, (string) $payment->currency,
            'employee_salary_payment', (int) $payment->payment_id, $payment->paid_at, 'قسط معاش کارمند #'.$salary->employee_id.' · معاش #'.$salary->salary_id);
    }

    public function reverseExpense(Expense $expense): void
    {
        $account = Account::findOrFail($expense->account_id);
        $this->post($account, 'in', 'adjustment', (string) $expense->amount, $expense->currency, 'expense_reversal', $expense->id, now(), 'برگشت مصرف: '.$expense->title);
    }

    private function controlAccount(string $type): Account
    {
        return Account::query()->where('branch_id', $this->mainBranchId())->where('account_type', $type)->where('status', 'active')->first()
            ?? throw ValidationException::withMessages(['account' => 'حساب پیش‌فرض فروشگاه اصلی برای '.$type.' پیدا نشد.']);
    }

    private function paymentAccount(?int $id): Account
    {
        $account = $id ? Account::query()->where('account_id', $id)->where('branch_id', $this->mainBranchId())
            ->whereIn('account_type', ['cash', 'bank'])->where('status', 'active')->first() : null;
        return $account ?? throw ValidationException::withMessages(['payment_account_id' => 'حساب فعال نقد یا بانک فروشگاه اصلی را انتخاب کنید.']);
    }

    private function mainBranchId(): ?int
    {
        $id = Branch::where('is_main', true)->value('branch_id');
        return $id === null ? null : (int) $id;
    }

    private function post(Account $account, string $direction, string $category, string $amount, string $currency, string $sourceType, int $sourceId, mixed $date, string $description): void
    {
        AccountTransaction::create([
            'account_id' => $account->account_id, 'direction' => $direction, 'category_type' => $category,
            'amount' => $amount, 'currency' => $currency, 'transaction_date' => $date,
            'description' => $description, 'source_type' => $sourceType, 'source_id' => $sourceId,
        ]);
    }

    private function adjustControlBalance(string $type, string $old, string $new, string $currency, string $source, int $sourceId, mixed $date, string $description): void
    {
        $comparison = DB::selectOne('SELECT CAST(? AS DECIMAL(18,2)) >= CAST(? AS DECIMAL(18,2)) AS is_increase', [$new, $old])->is_increase;
        $difference = DB::selectOne('SELECT ABS(CAST(? AS DECIMAL(18,2)) - CAST(? AS DECIMAL(18,2))) AS amount', [$new, $old])->amount;
        if ((string) $difference === '0.00' || (string) $difference === '0') return;
        $this->post($this->controlAccount($type), $comparison ? 'in' : 'out', 'adjustment', (string) $difference, $currency, $source, $sourceId, $date, $description);
    }

    private function assertFunds(Account $account, string $currency, string $amount): void
    {
        $column = $currency === 'USD' ? 'opening_balance_usd' : 'opening_balance_afn';
        $hasFunds = DB::table('accounts')->where('account_id', $account->account_id)->whereRaw(
            "{$column} + COALESCE((SELECT SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END) FROM account_transactions WHERE account_id = accounts.account_id AND currency = ?), 0) >= ?",
            [$currency, $amount]
        )->exists();
        if (! $hasFunds) throw ValidationException::withMessages(['payment_account_id' => 'ماندهٔ حساب برای این پرداخت کافی نیست.']);
    }

    private function minDecimal(string $left, string $right): string
    {
        return DB::selectOne('SELECT LEAST(CAST(? AS DECIMAL(18,2)), CAST(? AS DECIMAL(18,2))) AS amount', [$left, $right])->amount;
    }

    private function amountToMinorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        return (int) (ltrim($whole, '0') ?: '0') * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function minorUnitsToAmount(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
