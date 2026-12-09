<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Support\TablePagination;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function AllWarehouses(Request $request)
    {
        $perPage = TablePagination::perPage($request);
        return view('user.backend.warehouse.index', [
            'warehouses' => Warehouse::orderByDesc('warehouse_id')->paginate($perPage)->withQueryString(),
            'perPage' => $perPage,
        ]);
    }

    public function StoreWarehouse(Request $request)
    {
        $validated = $request->validate([
            'location' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);

        Warehouse::create($validated);

        return redirect()->route('all.warehouses')->with('success', 'گدام با موفقیت افزوده شد.');
    }

    public function UpdateWarehouse(Request $request, int $warehouseId)
    {
        $validated = $request->validate([
            'location' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);

        Warehouse::findOrFail($warehouseId)->update($validated);

        return redirect()->route('all.warehouses')->with('success', 'اطلاعات گدام با موفقیت ویرایش شد.');
    }

    public function DeleteWarehouse(int $warehouseId)
    {
        try {
            Warehouse::findOrFail($warehouseId)->delete();
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                return back()->with('error', 'گدامی که خرید یا موجودی ثبت‌شده دارد قابل حذف نیست.');
            }
            throw $exception;
        }

        return redirect()->route('all.warehouses')->with('success', 'گدام با موفقیت حذف شد.');
    }
}
