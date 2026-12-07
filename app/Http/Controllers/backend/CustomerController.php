<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SaleController;
use App\Models\Customer;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function AllCustomers(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $customers = Customer::query()
            ->withCount('sales')
            ->withSum(['sales as outstanding_due_usd' => fn ($query) => $query->where('currency', 'USD')], 'due_amount')
            ->withSum(['sales as outstanding_due_afn' => fn ($query) => $query->where('currency', 'AFN')], 'due_amount')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('user.backend.customer.index', compact('customers', 'search'));
    }

    public function ShowCustomer(int $customerId)
    {
        $customer = Customer::withCount('sales')
            ->withSum(['sales as outstanding_due_usd' => fn ($query) => $query->where('currency', 'USD')], 'due_amount')
            ->withSum(['sales as outstanding_due_afn' => fn ($query) => $query->where('currency', 'AFN')], 'due_amount')
            ->findOrFail($customerId);
        $sales = $customer->sales()->with(['items.product', 'sellerBranch', 'sellerWarehouse', 'buyerBranch'])
            ->orderByDesc('sale_date')->orderByDesc('sale_id')->paginate(15)->withQueryString();
        $sales->getCollection()->each(fn ($sale) => app(SaleController::class)->decorateSaleFinancials($sale));

        return view('user.backend.customer.show', compact('customer', 'sales'));
    }

    public function StoreCustomer(Request $request)
    {
        Customer::create($this->validatedCustomer($request));

        return redirect()->route('all.customers')->with('success', 'مشتری با موفقیت ثبت شد.');
    }

    public function UpdateCustomer(Request $request, int $customerId)
    {
        Customer::where('customer_id', $customerId)->firstOrFail()->update($this->validatedCustomer($request));

        return redirect()->route('all.customers')->with('success', 'اطلاعات مشتری به‌روز شد.');
    }

    public function DeleteCustomer(int $customerId)
    {
        try {
            $customer = Customer::where('customer_id', $customerId)->firstOrFail();
            if ($customer->sales()->exists()) {
                throw ValidationException::withMessages(['customer' => 'مشتری دارای سابقهٔ فروش است و برای حفظ تاریخچه قابل حذف نیست.']);
            }
            $customer->delete();
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->errors()['customer'][0] ?? 'حذف مشتری ممکن نیست.');
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                return back()->with('error', 'این مشتری به اطلاعات دیگری وابسته است و حذف نشد.');
            }
            throw $exception;
        }

        return redirect()->route('all.customers')->with('success', 'مشتری حذف شد.');
    }

    private function validatedCustomer(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
        ], [
            'name.required' => 'نام مشتری را وارد کنید.',
            'email.email' => 'نشانی ایمیل معتبر نیست.',
        ]);
    }
}
