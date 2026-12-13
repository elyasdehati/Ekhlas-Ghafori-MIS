<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AccountExchange;
use App\Models\AccountTransaction;
use App\Models\Branch;
use App\Support\MoneyFormatter;
use App\Services\ExchangeRateService;
use App\Support\TablePagination;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    private const MAIN_TYPES = ['cash', 'bank', 'receivables', 'payables', 'general'];
    private const BRANCH_TYPES = ['income', 'expense', 'general'];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $filters['status'] = $filters['status'] ?? 'active';
        $accounts = Account::with('branch')
            ->when(($filters['search'] ?? '') !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'like', '%'.$filters['search'].'%')->orWhere('account_code', 'like', '%'.$filters['search'].'%')))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->orderByRaw('branch_id IS NOT NULL')->orderBy('branch_id')->orderBy('account_id')->get();
        $rateInfo = app(ExchangeRateService::class)->saved();
        $rate = $rateInfo['rate'] ?? DB::table('financial_settings')->where('id', 1)->value('usd_to_afn_rate');

        $mainBranch = Branch::where('is_main', true)->first();

        return view('user.backend.account.index', [
            'accounts' => $accounts, 'branches' => Branch::orderBy('name')->get(), 'filters' => $filters,
            'mainBranchId' => $mainBranch?->branch_id,
            'mainBranch' => $mainBranch,
            'exchangeRate' => (string) ($rate ?? ''), 'exchangeRateSource' => $rateInfo['source_label'] ?? 'نرخ ذخیره‌شده در دسترس نیست',
        ]);
    }

    public function transactions(Request $request)
    {
        $perPage = TablePagination::perPage($request);
        $filters = $request->validate([
            'currency' => ['nullable', Rule::in(['USD', 'AFN'])],
            'account_id' => ['nullable', 'integer', 'exists:accounts,account_id'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $transactions = AccountTransaction::with(['account.branch', 'exchange'])
            ->when($filters['currency'] ?? null, fn ($q, $v) => $q->where('currency', $v))
            ->when($filters['account_id'] ?? null, fn ($q, $v) => $q->where('account_id', $v))
            ->when($filters['from_date'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '>=', $v))
            ->when($filters['to_date'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '<=', $v))
            ->latest('transaction_date')->latest('transaction_id')->paginate($perPage)->withQueryString();

        return view('user.backend.account.transactions', [
            'transactions' => $transactions, 'accounts' => Account::with('branch')->orderBy('account_id')->get(), 'filters' => $filters, 'perPage' => $perPage,
        ]);
    }

    public function store(Request $request)
    {
        Account::create($this->validated($request));
        return redirect()->route('accounts.index')->with('success', 'حساب با موفقیت ایجاد شد.');
    }

    public function show(Request $request, int $accountId)
    {
        $perPage = TablePagination::perPage($request);
        $filters = $request->validate([
            'currency' => ['nullable', Rule::in(['USD', 'AFN'])],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $account = Account::with('branch')->findOrFail($accountId);
        $transactions = $account->transactions()->with('exchange')
            ->when($filters['currency'] ?? null, fn ($q, $v) => $q->where('currency', $v))
            ->when($filters['from_date'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '>=', $v))
            ->when($filters['to_date'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '<=', $v))
            ->latest('transaction_date')->latest('transaction_id')->paginate($perPage)->withQueryString();
        $totals = $account->transactions()->selectRaw("currency, COALESCE(SUM(CASE WHEN category_type = 'income' THEN amount ELSE 0 END),0) as income_total, COALESCE(SUM(CASE WHEN category_type = 'expense' THEN amount ELSE 0 END),0) as expense_total")
            ->groupBy('currency')->get()->keyBy('currency');
        if ($account->branch_id && $account->account_type === 'general') {
            $isMainBranch = (bool) Branch::where('branch_id', $account->branch_id)->value('is_main');
            $operatingAccounts = Account::query()->whereIn('account_type', ['income', 'expense'])->where('status', 'active')
                ->when($isMainBranch, fn ($query) => $query->whereNotNull('branch_id')->where('branch_id', '!=', $account->branch_id),
                    fn ($query) => $query->where('branch_id', $account->branch_id))->get();
            $incomeBalances = ['USD' => '0.00', 'AFN' => '0.00'];
            $expenseBalances = ['USD' => '0.00', 'AFN' => '0.00'];
            foreach ($operatingAccounts as $operatingAccount) {
                $accountBalances = $operatingAccount->balances();
                foreach (['USD', 'AFN'] as $currency) {
                    $target = $operatingAccount->account_type === 'income' ? 'incomeBalances' : 'expenseBalances';
                    $targetValues = $$target;
                    $targetValues[$currency] = (string) DB::selectOne(
                        'SELECT CAST(CAST(? AS DECIMAL(18,2)) + CAST(? AS DECIMAL(18,2)) AS DECIMAL(18,2)) AS amount',
                        [$targetValues[$currency], $accountBalances[$currency]]
                    )->amount;
                    $$target = $targetValues;
                }
            }
            $totals = collect();
            foreach (['USD', 'AFN'] as $currency) {
                $totals->put($currency, (object) [
                    'income_total' => $incomeBalances[$currency],
                    'expense_total' => $expenseBalances[$currency],
                ]);
            }
        }
        $rateInfo = app(ExchangeRateService::class)->saved();
        $rate = (string) ($rateInfo['rate'] ?? '');

        return view('user.backend.account.show', compact('account', 'transactions', 'totals', 'filters', 'rate', 'rateInfo', 'perPage'));
    }

    public function deposit(Request $request, int $accountId)
    {
        $data = $request->validate([
            'currency' => ['required', Rule::in(['USD', 'AFN'])],
            'amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\\d{0,15})(?:\\.\\d{1,2})?$/', 'gt:0'],
            'transaction_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ], ['amount.gt' => 'مبلغ باید بیشتر از صفر باشد.']);

        $account = DB::transaction(function () use ($accountId, $data) {
            $account = Account::query()->whereKey($accountId)->where('status', 'active')->lockForUpdate()->firstOrFail();
            $category = match ($account->account_type) {
                'income' => 'income',
                'expense' => 'expense',
                default => 'adjustment',
            };
            AccountTransaction::create([
                'account_id' => $account->account_id,
                'direction' => 'in', 'category_type' => $category,
                'amount' => $data['amount'], 'currency' => $data['currency'],
                'transaction_date' => $data['transaction_date'],
                'description' => $data['description'] ?: 'ثبت ورودی دستی در حساب',
                'source_type' => 'manual_deposit', 'source_id' => $account->account_id,
            ]);

            return $account;
        });

        return redirect()->route('accounts.show', $account->account_id)->with('success', 'تراکنش حساب با موفقیت ثبت شد.');
    }

    public function withdraw(Request $request, int $accountId)
    {
        $data = $request->validate([
            'currency' => ['required', Rule::in(['USD', 'AFN'])],
            'amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\\d{0,15})(?:\\.\\d{1,2})?$/', 'gt:0'],
            'transaction_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ], ['amount.gt' => 'مبلغ باید بیشتر از صفر باشد.']);

        $account = DB::transaction(function () use ($accountId, $data) {
            $account = Account::query()->with('branch')->whereKey($accountId)->where('status', 'active')->lockForUpdate()->firstOrFail();
            $allowed = ($account->branch?->is_main && in_array($account->account_type, ['cash', 'bank'], true))
                || ($account->branch && ! $account->branch->is_main && $account->account_type === 'general');
            if (! $allowed) {
                throw ValidationException::withMessages(['account' => 'برداشت فقط از حساب نقد یا بانک شعبهٔ اصلی و حساب عمومی شعبه‌های دیگر مجاز است.']);
            }

            $balance = $account->balances()[$data['currency']];
            $hasFunds = (bool) DB::selectOne(
                'SELECT CAST(? AS DECIMAL(18,2)) >= CAST(? AS DECIMAL(18,2)) AS has_funds',
                [$balance, $data['amount']]
            )->has_funds;
            if (! $hasFunds) {
                throw ValidationException::withMessages(['amount' => 'ماندهٔ حساب برای این برداشت کافی نیست.']);
            }

            AccountTransaction::create([
                'account_id' => $account->account_id,
                'direction' => 'out', 'category_type' => 'adjustment',
                'amount' => $data['amount'], 'currency' => $data['currency'],
                'transaction_date' => $data['transaction_date'],
                'description' => $data['description'] ?: 'برداشت دستی از حساب',
                'source_type' => 'manual_withdrawal', 'source_id' => $account->account_id,
            ]);

            return $account;
        }, 3);

        return redirect()->route('accounts.show', $account->account_id)->with('success', 'برداشت از حساب با موفقیت ثبت شد.');
    }

    public function update(Request $request, int $accountId)
    {
        $account = Account::findOrFail($accountId);
        $account->update($this->validated($request, $account));
        return redirect()->route('accounts.index')->with('success', 'حساب با موفقیت به‌روز شد.');
    }

    public function updateExchangeRate(Request $request)
    {
        abort_unless($request->user()?->is_admin, 403);
        $data = $request->validate([
            'usd_to_afn_rate' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,5})(?:\.\d{1,6})?$/', 'gt:0'],
        ], [
            'usd_to_afn_rate.required' => 'نرخ تبدیل را وارد کنید.',
            'usd_to_afn_rate.regex' => 'نرخ تبدیل باید حداکثر ۶ رقم اعشار داشته باشد.',
            'usd_to_afn_rate.gt' => 'نرخ تبدیل باید بیشتر از صفر باشد.',
        ]);
        DB::table('financial_settings')->where('id', 1)->update([
            'usd_to_afn_rate' => $data['usd_to_afn_rate'], 'rate_source' => 'manual', 'rate_date' => null,
            'updated_by' => $request->user()->id, 'updated_at' => now(),
        ]);
        return redirect()->route('accounts.index')->with('success', 'نرخ تبدیل به‌روز شد. نرخ تراکنش‌های قبلی تغییر نمی‌کند.');
    }

    public function refreshExchangeRate(Request $request, ExchangeRateService $rates)
    {
        abort_unless($request->user()?->is_admin, 403);

        try {
            return response()->json($rates->refresh());
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => $exception->errors()['exchange_rate'][0] ?? 'نرخ دریافت نشد؛ آخرین نرخ معتبر حفظ شده است.',
                'saved' => $rates->saved(),
            ], 503);
        }
    }

    public function exchange(Request $request, int $accountId)
    {
        $data = $request->validate([
            'source_currency' => ['required', Rule::in(['USD', 'AFN'])],
            'target_amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gt:0'],
            'source_amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,9})(?:\.\d{1,2})?$/', 'gt:0'],
            'exchange_rate' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,5})(?:\.\d{1,6})?$/', 'gt:0'],
            'exchange_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
            'request_token' => ['required', 'uuid', 'unique:account_exchanges,request_token'],
        ], [
            'source_currency.required' => 'واحد پول مبدا را انتخاب کنید.',
            'source_amount.required' => 'مبلغ تبدیل را وارد کنید.',
            'source_amount.gt' => 'مبلغ باید بیشتر از صفر باشد.',
            'exchange_rate.required' => 'نرخ تبدیل را وارد کنید.',
            'exchange_rate.gt' => 'نرخ تبدیل باید بیشتر از صفر باشد.',
            'exchange_date.required' => 'تاریخ تبدیل را وارد کنید.',
            'request_token.unique' => 'این درخواست تبدیل قبلاً ثبت شده است.',
        ]);

        try {
            $exchange = DB::transaction(function () use ($request, $accountId, $data) {
                $account = Account::query()->whereKey($accountId)->lockForUpdate()->firstOrFail();
                if ($account->status !== 'active') {
                    throw ValidationException::withMessages(['account' => 'حساب غیرفعال است و نمی‌توان از آن تبدیل انجام داد.']);
                }

                $source = $data['source_currency'];
                $target = $source === 'USD' ? 'AFN' : 'USD';
                $openingColumn = $source === 'USD' ? 'opening_balance_usd' : 'opening_balance_afn';
                $hasFunds = DB::table('accounts')->where('account_id', $accountId)->whereRaw(
                    "{$openingColumn} + COALESCE((SELECT SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END) FROM account_transactions WHERE account_id = accounts.account_id AND currency = ?), 0) >= ?",
                    [$source, $data['source_amount']]
                )->exists();
                if (! $hasFunds) {
                    throw ValidationException::withMessages(['source_amount' => 'ماندهٔ حساب برای این تبدیل کافی نیست.']);
                }

                $rate = (string) DB::table('financial_settings')->where('id', 1)->lockForUpdate()->value('usd_to_afn_rate');
                $rateMatches = DB::selectOne('SELECT CAST(? AS DECIMAL(18,6)) = CAST(? AS DECIMAL(18,6)) AS matches', [$data['exchange_rate'], $rate])->matches;
                if (! $rateMatches) {
                    throw ValidationException::withMessages(['exchange_rate' => 'نرخ تبدیل تغییر کرده است؛ صفحه را تازه‌سازی کرده و مبلغ را دوباره بررسی کنید.']);
                }
                $operator = $source === 'USD' ? '*' : '/';
                $calculatedAmount = DB::selectOne("SELECT CAST(ROUND(CAST(? AS DECIMAL(18,2)) {$operator} CAST(? AS DECIMAL(18,6)), 2) AS DECIMAL(18,2)) AS amount", [$data['source_amount'], $rate])->amount;
                $targetAmount = $data['target_amount'] ?: $calculatedAmount;
                if ($targetAmount === null || (string) $targetAmount === '0.00') {
                    throw ValidationException::withMessages(['source_amount' => 'مبلغ تبدیل‌شده پس از گرد کردن صفر می‌شود.']);
                }

                $exchange = AccountExchange::create([
                    'exchange_id' => (string) \Illuminate\Support\Str::uuid(),
                    'account_id' => $accountId,
                    'source_currency' => $source, 'target_currency' => $target,
                    'source_amount' => $data['source_amount'], 'target_amount' => $targetAmount,
                    'exchange_rate' => $rate, 'exchange_date' => $data['exchange_date'],
                    'description' => $data['description'] ?? null,
                    'request_token' => $data['request_token'], 'created_by' => $request->user()->id,
                ]);
                $details = ($data['description'] ?? '') ?: 'تبدیل ارز';
                AccountTransaction::create([
                    'account_id' => $accountId, 'direction' => 'out', 'category_type' => 'adjustment',
                    'amount' => $data['source_amount'], 'currency' => $source, 'transaction_date' => $data['exchange_date'],
                    'description' => $details.' · تبدیل به '.$target, 'exchange_id' => $exchange->exchange_id,
                ]);
                AccountTransaction::create([
                    'account_id' => $accountId, 'direction' => 'in', 'category_type' => 'adjustment',
                    'amount' => $targetAmount, 'currency' => $target, 'transaction_date' => $data['exchange_date'],
                    'description' => $details.' · تبدیل از '.$source, 'exchange_id' => $exchange->exchange_id,
                ]);

                return $exchange;
            });
        } catch (QueryException $exception) {
            if (str_contains($exception->getMessage(), 'request_token')) {
                throw ValidationException::withMessages(['request_token' => 'این درخواست تبدیل قبلاً ثبت شده است.']);
            }
            throw $exception;
        }

        return redirect()->route('accounts.show', $accountId)->with('success', 'تبدیل ارز با موفقیت ثبت شد.');
    }

    public function destroy(int $accountId)
    {
        $account = Account::findOrFail($accountId);
        if ($account->is_system) return back()->with('error', 'حساب‌های پیش‌فرض سیستم قابل حذف نیستند.');
        if ($account->transactions()->exists()) return back()->with('error', 'این حساب سابقهٔ تراکنش مالی دارد و قابل حذف نیست.');
        try { $account->delete(); } catch (QueryException) { return back()->with('error', 'این حساب به اطلاعات دیگری پیوند دارد و قابل حذف نیست.'); }
        return redirect()->route('accounts.index')->with('success', 'حساب حذف شد.');
    }

    private function validated(Request $request, ?Account $account = null): array
    {
        $branchId = $account?->branch_id ?? $request->input('branch_id');
        $branch = $branchId ? Branch::find($branchId) : null;
        $types = $branchId === null || $branchId === '' || $branch?->is_main ? self::MAIN_TYPES : self::BRANCH_TYPES;
        $codeRule = Rule::unique('accounts', 'account_code');
        if ($account) $codeRule->ignore($account->account_id, 'account_id');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'account_code' => ['required', 'string', 'max:40', $codeRule],
            'account_type' => ['required', Rule::in($types)],
            'branch_id' => [$account ? 'prohibited' : 'nullable', 'integer', 'exists:branches,branch_id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'opening_balance_usd' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gte:0'],
            'opening_balance_afn' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gte:0'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'name.required' => 'نام حساب را وارد کنید.',
            'account_code.required' => 'کد حساب را وارد کنید.',
            'account_code.unique' => 'این کد حساب قبلاً استفاده شده است.',
            'account_type.required' => 'نوع حساب را انتخاب کنید.',
            'account_type.in' => 'نوع حساب با مالک آن سازگار نیست.',
            'branch_id.prohibited' => 'مالک حساب پس از ایجاد قابل تغییر نیست.',
            'branch_id.exists' => 'شعبهٔ انتخاب‌شده معتبر نیست.',
            'opening_balance_usd.required' => 'ماندهٔ افتتاحیهٔ USD را وارد کنید.',
            'opening_balance_afn.required' => 'ماندهٔ افتتاحیهٔ AFN را وارد کنید.',
            'status.required' => 'وضعیت حساب را انتخاب کنید.',
        ]);
        if ($account?->is_system) unset($data['account_type'], $data['account_code']);
        return $data;
    }
}
