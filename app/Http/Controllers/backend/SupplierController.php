<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Support\TablePagination;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function AllSuppliers(Request $request){
        $perPage = TablePagination::perPage($request);
        return view('user.backend.supplier.index', [
            'suppliers' => Supplier::query()->orderBy('supplier_id')->paginate($perPage)->withQueryString(),
            'perPage' => $perPage,
        ]);
    }

    public function StoreSupplier(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'contact_info' => ['nullable', 'string'],
        ]);

        Supplier::create($validated);

        return redirect()->route('all.suppliers')->with('success', 'تأمین‌کننده با موفقیت افزوده شد.');
    }

    public function UpdateSupplier(Request $request, $supplierId)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'contact_info' => ['nullable', 'string'],
        ]);

        Supplier::findOrFail($supplierId)->update($validated);

        return redirect()->route('all.suppliers')->with('success', 'اطلاعات تأمین‌کننده با موفقیت ویرایش شد.');
    }

    public function DeleteSupplier($supplierId)
    {
        Supplier::findOrFail($supplierId)->delete();

        return redirect()->route('all.suppliers')->with('success', 'تأمین‌کننده با موفقیت حذف شد.');
    }
}
