<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SaleController;
use App\Models\Customer;
use App\Models\Sale;
use App\Support\TablePagination;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function AllCustomers(Request $request)
    {
        $perPage = TablePagination::perPage($request);
        $search = trim((string) $request->query('search', ''));
        $customers = Customer::query()
            ->withCount('sales')
            ->selectSub(fn ($query) => $query->from('sales as customer_sales')
                ->selectRaw('COALESCE(SUM('.Sale::calculatedDueSql('customer_sales').'), 0)')
                ->whereColumn('customer_sales.customer_id', 'customers.customer_id')->where('customer_sales.currency', 'USD'), 'outstanding_due_usd')
            ->selectSub(fn ($query) => $query->from('sales as customer_sales')
                ->selectRaw('COALESCE(SUM('.Sale::calculatedDueSql('customer_sales').'), 0)')
                ->whereColumn('customer_sales.customer_id', 'customers.customer_id')->where('customer_sales.currency', 'AFN'), 'outstanding_due_afn')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')->paginate($perPage)->withQueryString();

        return view('user.backend.customer.index', compact('customers', 'search', 'perPage'));
    }

    public function ShowCustomer(Request $request, int $customerId)
    {
        $perPage = TablePagination::perPage($request);
        $customer = Customer::withCount('sales')
            ->selectSub(fn ($query) => $query->from('sales as customer_sales')
                ->selectRaw('COALESCE(SUM('.Sale::calculatedDueSql('customer_sales').'), 0)')
                ->whereColumn('customer_sales.customer_id', 'customers.customer_id')->where('customer_sales.currency', 'USD'), 'outstanding_due_usd')
            ->selectSub(fn ($query) => $query->from('sales as customer_sales')
                ->selectRaw('COALESCE(SUM('.Sale::calculatedDueSql('customer_sales').'), 0)')
                ->whereColumn('customer_sales.customer_id', 'customers.customer_id')->where('customer_sales.currency', 'AFN'), 'outstanding_due_afn')
            ->findOrFail($customerId);
        $sales = $customer->sales()->with(['items.product', 'sellerBranch', 'sellerWarehouse', 'buyerBranch'])
            ->orderByDesc('sale_date')->orderByDesc('sale_id')->paginate($perPage)->withQueryString();
        $sales->getCollection()->each(fn ($sale) => app(SaleController::class)->decorateSaleFinancials($sale));

        return view('user.backend.customer.show', compact('customer', 'sales', 'perPage'));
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
