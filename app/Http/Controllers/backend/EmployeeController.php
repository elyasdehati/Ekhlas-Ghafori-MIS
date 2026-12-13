<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Employee;
use App\Support\TablePagination;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $perPage = TablePagination::perPage($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'branch_id' => ['nullable', 'integer', 'exists:branches,branch_id'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $employees = Employee::query()->with('branch')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['branch_id'] ?? null, fn ($query, $branchId) => $query->where('branch_id', $branchId))
            ->orderBy('name')->orderBy('last_name')->paginate($perPage)->withQueryString();

        return view('user.backend.employee.index', [
            'employees' => $employees,
            'branches' => Branch::orderBy('name')->get(),
            'filters' => $filters,
            'search' => $search,
            'perPage' => $perPage,
            'employeeCount' => Employee::count(),
            'activeCount' => Employee::where('status', 'active')->count(),
        ]);
    }

    public function store(Request $request)
    {
        Employee::create($this->validatedEmployee($request));

        return redirect()->route('employees.index')->with('success', 'کارمند با موفقیت ثبت شد.');
    }

    public function update(Request $request, int $employeeId)
    {
        $employee = Employee::findOrFail($employeeId);
        $employee->update($this->validatedEmployee($request));

        return redirect()->route('employees.index')->with('success', 'اطلاعات کارمند به‌روز شد.');
    }

    public function destroy(int $employeeId)
    {
        $employee = Employee::findOrFail($employeeId);
        if ($employee->salaries()->exists()) {
            return back()->with('error', 'برای این کارمند سابقهٔ معاش ثبت شده است؛ برای حفظ تاریخچه حذف نمی‌شود.');
        }

        try {
            $employee->delete();
        } catch (QueryException) {
            return back()->with('error', 'این کارمند به اطلاعات دیگری وابسته است و حذف نشد.');
        }

        return redirect()->route('employees.index')->with('success', 'کارمند حذف شد.');
    }

    private function validatedEmployee(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:5000'],
            'salary_amount' => ['required', 'numeric', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/', 'gt:0'],
            'salary_type' => ['required', Rule::in(['monthly', 'weekly', 'daily'])],
            'salary_schedule_date' => ['required', 'date'],
            'salary_currency' => ['required', Rule::in(['USD', 'AFN'])],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'branch_id')],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'name.required' => 'نام کارمند را وارد کنید.',
            'last_name.required' => 'تخلص کارمند را وارد کنید.',
            'salary_amount.required' => 'مبلغ معاش را وارد کنید.',
            'salary_type.required' => 'نوع معاش را انتخاب کنید.',
            'salary_schedule_date.required' => 'تاریخ آغاز برنامهٔ معاش را انتخاب کنید.',
            'salary_currency.required' => 'واحد پول معاش را انتخاب کنید.',
            'branch_id.required' => 'شعبهٔ کارمند را انتخاب کنید.',
            'status.required' => 'وضعیت کارمند را انتخاب کنید.',
        ]);
    }
}
