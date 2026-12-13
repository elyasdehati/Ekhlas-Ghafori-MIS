<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeSalary;
use App\Services\AccountPosting;
use App\Support\TablePagination;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;

class EmployeeSalaryController extends Controller
{
    public function index(Request $request)
    {
        $perPage = TablePagination::perPage($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['unpaid', 'paid'])],
            'branch_id' => ['nullable', 'integer', 'exists:branches,branch_id'],
            'period' => ['nullable', Rule::in(['today', 'weekly', 'monthly', 'yearly', 'custom'])],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $period = $filters['period'] ?? 'monthly';
        [$from, $to] = $this->periodRange($request, $period);
        $search = trim((string) ($filters['search'] ?? ''));

        $employeesQuery = Employee::query()->with('branch')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->when($filters['branch_id'] ?? null, fn ($query, $branchId) => $query->where('branch_id', $branchId));
        $employees = $employeesQuery->orderBy('name')->orderBy('last_name')->get();
        $salaryRows = collect();
        if ($from->lte($to)) {
            $existingRows = EmployeeSalary::query()->with(['employee.branch', 'account', 'payments.account'])
                ->whereIn('employee_id', $employees->pluck('employee_id'))
                ->whereBetween('salary_date', [$from->toDateString(), $to->toDateString()])
                ->get();
            $existingByEmployeeAndDate = $existingRows->keyBy(fn (EmployeeSalary $salary) => $salary->employee_id.'|'.$salary->salary_date->toDateString());

            foreach ($existingRows as $salary) {
                $salary->remaining_amount = max(0, round((float) $salary->amount - (float) $salary->amount_paid, 2));
                $salary->account = $salary->payments->last()?->account ?? $salary->account;
                if ($salary->status === 'paid' || ($salary->salary_date->lte(now()->startOfDay()) && $salary->status === 'unpaid')) {
                    $salary->is_scheduled = false;
                    $salaryRows->push($salary);
                }
            }

            $dueThrough = $to->copy()->min(Carbon::today());
            if ($from->lte($dueThrough)) {
                foreach ($employees->where('status', 'active') as $employee) {
                    foreach ($this->scheduledDates($employee, $from, $dueThrough) as $dueDate) {
                        $key = $employee->employee_id.'|'.$dueDate->toDateString();
                        $existing = $existingByEmployeeAndDate->get($key);
                        if ($existing?->status === 'paid') continue;
                        if ($existing) continue; // An unpaid row for this schedule is already present.

                        $row = new stdClass();
                        $row->salary_id = null;
                        $row->employee_id = $employee->employee_id;
                        $row->employee = $employee;
                        $row->amount = $employee->salary_amount;
                        $row->amount_paid = '0.00';
                        $row->remaining_amount = (float) $employee->salary_amount;
                        $row->currency = $employee->salary_currency ?: 'AFN';
                        $row->salary_date = $dueDate;
                        $row->status = 'unpaid';
                        $row->account = null;
                        $row->is_scheduled = true;
                        $salaryRows->push($row);
                    }
                }
            }
        }

        $salaryRows = $salaryRows->when($filters['status'] ?? null, fn ($rows, $status) => $rows->where('status', $status))
            ->sortByDesc(fn ($salary) => $salary->salary_date->format('Y-m-d').'|'.str_pad((string) $salary->employee_id, 12, '0', STR_PAD_LEFT))
            ->values();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $salaries = new LengthAwarePaginator(
            $salaryRows->forPage($page, $perPage)->values(), $salaryRows->count(), $perPage, $page,
            ['path' => $request->url(), 'query' => $request->query(), 'pageName' => 'page']
        );

        return view('user.backend.employee.salaries', [
            'salaries' => $salaries,
            'employees' => Employee::with('branch')->orderBy('name')->orderBy('last_name')->get(),
            'branches' => Branch::orderBy('name')->get(),
            'paymentAccounts' => app(AccountPosting::class)->mainPaymentAccounts(),
            'filters' => $filters,
            'search' => $search,
            'period' => $period,
            'fromDate' => $from->toDateString(),
            'toDate' => $to->toDateString(),
            'perPage' => $perPage,
            'unpaidCount' => $salaryRows->where('status', 'unpaid')->count(),
            'paidCount' => $salaryRows->where('status', 'paid')->count(),
        ]);
    }

    public function pay(Request $request)
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'employee_id')],
            'salary_date' => ['required', 'date'],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'account_id')],
            'amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\\d{0,15})(?:\\.\\d{1,2})?$/', 'gt:0'],
        ], [
            'employee_id.required' => 'کارمند را انتخاب کنید.',
            'salary_date.required' => 'تاریخ معاش را انتخاب کنید.',
            'account_id.required' => 'حساب پرداخت معاش را انتخاب کنید.',
        ]);

        $this->completePayment((int) $data['employee_id'], $data['salary_date'], (int) $data['account_id'], $data['amount']);

        return redirect()->route('salaries.index')->with('success', 'پرداخت معاش با موفقیت ثبت شد.');
    }

    public function manualPay(Request $request)
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'employee_id')],
            'salary_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\\d{0,15})(?:\\.\\d{1,2})?$/', 'gt:0'],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'account_id')],
        ], [
            'employee_id.required' => 'کارمند را انتخاب کنید.',
            'salary_date.required' => 'تاریخ سررسید معاش را انتخاب کنید.',
            'amount.required' => 'مبلغ معاش را وارد کنید.',
            'amount.gt' => 'مبلغ معاش باید بیشتر از صفر باشد.',
            'account_id.required' => 'حساب پرداخت معاش را انتخاب کنید.',
        ]);

        $this->completePayment((int) $data['employee_id'], $data['salary_date'], (int) $data['account_id'], $data['amount']);

        return redirect()->route('salaries.index')->with('success', 'معاش دستی با موفقیت ثبت و پرداخت شد.');
    }

    public function employeeDetails(int $employeeId)
    {
        $employee = Employee::with('branch')->findOrFail($employeeId);
        $anchor = $employee->salary_schedule_date ? Carbon::parse($employee->salary_schedule_date)->startOfDay() : null;
        $rows = collect();
        $salaryByDate = $employee->salaries()->with('payments.account')->get()->keyBy(fn (EmployeeSalary $salary) => $salary->salary_date->toDateString());
        $lastMonth = Carbon::today()->startOfMonth();
        $latestPaidDate = $salaryByDate->keys()->max();
        if ($latestPaidDate) $lastMonth = $lastMonth->max(Carbon::parse($latestPaidDate)->startOfMonth());
        if ($anchor && $employee->salary_type && (float) $employee->salary_amount > 0 && $anchor->lte($lastMonth->copy()->endOfMonth())) {
            $month = $anchor->copy()->startOfMonth();
            while ($month->lte($lastMonth)) {
                $monthEnd = $month->copy()->endOfMonth();
                $dates = $this->scheduledDates($employee, $month->copy()->max($anchor), $monthEnd);
                if ($dates !== []) {
                    $paidCount = 0;
                    $partialCount = 0;
                    $unpaidCount = 0;
                    $upcomingCount = 0;
                    $paidAmount = '0.00';
                    $unpaidAmount = 0.0;
                    foreach ($dates as $date) {
                        $salary = $salaryByDate->get($date->toDateString());
                        $paid = (float) ($salary?->amount_paid ?? 0);
                        $expected = (float) ($salary?->amount ?? $employee->salary_amount);
                        $remaining = max(0, round($expected - $paid, 2));
                        if ($paid > 0) {
                            if ($remaining <= 0) $paidCount++;
                            else $partialCount++;
                            $unpaidAmount += $remaining;
                            $paidAmount = number_format((float) $paidAmount + $paid, 2, '.', '');
                        }
                        if ($remaining <= 0) {
                            continue;
                        } elseif ($date->lte(Carbon::today())) {
                            $unpaidCount++;
                            $unpaidAmount += $paid > 0 ? 0 : $remaining;
                        } else {
                            $upcomingCount++;
                        }
                    }
                    $rows->push((object) [
                        'month' => $month->copy(),
                        'due_count' => count($dates),
                        'paid_count' => $paidCount,
                        'partial_count' => $partialCount,
                        'unpaid_count' => $unpaidCount,
                        'upcoming_count' => $upcomingCount,
                        'paid_amount' => $paidAmount,
                        'unpaid_amount' => number_format($unpaidAmount, 2, '.', ''),
                    ]);
                }
                $month->addMonthNoOverflow()->startOfMonth();
            }
        }

        $perPage = TablePagination::perPage(request());
        $page = LengthAwarePaginator::resolveCurrentPage();
        $months = new LengthAwarePaginator(
            $rows->reverse()->values()->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('user.backend.employee.salary-details', [
            'employee' => $employee,
            'months' => $months,
            'perPage' => $perPage,
        ]);
    }

    private function completePayment(int $employeeId, string $date, int $accountId, ?string $amount = null): void
    {
        DB::transaction(function () use ($employeeId, $date, $accountId, $amount) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employeeId);
            $salaryDate = Carbon::parse($date)->startOfDay();
            if (! $employee->isSalaryDueOn($salaryDate)) {
                throw ValidationException::withMessages(['salary_date' => 'این تاریخ با برنامهٔ معاش کارمند مطابقت ندارد.']);
            }

            $salary = EmployeeSalary::query()->where('employee_id', $employee->employee_id)
                ->whereDate('salary_date', $salaryDate->toDateString())->lockForUpdate()->first();
            if (! $salary) {
                $salary = EmployeeSalary::create([
                    'employee_id' => $employee->employee_id,
                    'salary_date' => $salaryDate->toDateString(),
                    'amount' => $employee->salary_amount,
                    'amount_paid' => 0,
                    'currency' => $employee->salary_currency ?: 'AFN',
                    'status' => 'unpaid',
                ]);
            }
            $remaining = round((float) $salary->amount - (float) $salary->amount_paid, 2);
            $paymentAmount = $amount === null ? $remaining : round((float) $amount, 2);
            if ($remaining <= 0 || $paymentAmount <= 0 || $paymentAmount > $remaining) {
                throw ValidationException::withMessages(['amount' => 'مبلغ پرداخت باید بیشتر از صفر و حداکثر برابر با باقی‌ماندهٔ معاش باشد.']);
            }
            $paidAt = now();
            $payment = \App\Models\EmployeeSalaryPayment::create([
                'salary_id' => $salary->salary_id,
                'account_id' => $accountId,
                'amount' => number_format($paymentAmount, 2, '.', ''),
                'currency' => $salary->currency,
                'paid_at' => $paidAt,
            ]);
            app(AccountPosting::class)->recordEmployeeSalaryInstallment($payment, $salary, $accountId);
            $newPaid = round((float) $salary->amount_paid + $paymentAmount, 2);
            $salary->update([
                'amount_paid' => number_format($newPaid, 2, '.', ''),
                'status' => $newPaid >= (float) $salary->amount ? 'paid' : 'unpaid',
                'account_id' => $accountId,
                'paid_at' => $newPaid >= (float) $salary->amount ? $paidAt : null,
            ]);
        }, 3);
    }

    private function periodRange(Request $request, string $period): array
    {
        $today = Carbon::today();
        if ($period === 'custom') {
            $dates = $request->validate([
                'from_date' => ['required', 'date'],
                'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            ]);
            return [Carbon::parse($dates['from_date'])->startOfDay(), Carbon::parse($dates['to_date'])->endOfDay()];
        }

        return match ($period) {
            'today' => [$today->copy()->startOfDay(), $today->copy()->endOfDay()],
            'weekly' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()],
            'yearly' => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
            default => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
        };
    }

    /** @return list<Carbon> */
    private function scheduledDates(Employee $employee, Carbon $from, Carbon $to): array
    {
        if (! $employee->salary_schedule_date || ! $employee->salary_type || (float) $employee->salary_amount <= 0) return [];
        $anchor = Carbon::parse($employee->salary_schedule_date)->startOfDay();
        $cursor = $anchor->copy();
        if ($employee->salary_type === 'weekly' && $cursor->lt($from)) {
            $days = $cursor->diffInDays($from);
            $cursor->addWeeks((int) ceil($days / 7));
        } elseif ($employee->salary_type === 'daily' && $cursor->lt($from)) {
            $cursor = $from->copy()->startOfDay();
        } elseif ($employee->salary_type === 'monthly' && $cursor->lt($from)) {
            $cursor = $from->copy()->startOfMonth();
            $cursor->day(min($anchor->day, $cursor->daysInMonth));
            if ($cursor->lt($from)) $cursor->addMonthNoOverflow()->day(min($anchor->day, $cursor->daysInMonth));
        }

        $dates = [];
        while ($cursor->lte($to)) {
            if ($cursor->gte($anchor) && $cursor->gte($from)) $dates[] = $cursor->copy();
            match ($employee->salary_type) {
                'monthly' => $cursor->addMonthNoOverflow()->day(min($anchor->day, $cursor->copy()->endOfMonth()->day)),
                'weekly' => $cursor->addWeek(),
                'daily' => $cursor->addDay(),
                default => $cursor->addYears(100),
            };
        }

        return $dates;
    }
}
