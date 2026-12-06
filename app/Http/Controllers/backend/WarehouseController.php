<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function AllWarehouses()
    {
        return view('user.backend.warehouse.index', [
            'warehouses' => Warehouse::orderByDesc('warehouse_id')->get(),
        ]);
    }

    public function StoreWarehouse(Request $request)
    {
        $validated = $request->validate([
            'location' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);

        Warehouse::create($validated);

        return redirect()->route('all.warehouses')->with('success', 'انبار با موفقیت افزوده شد.');
    }

    public function UpdateWarehouse(Request $request, int $warehouseId)
    {
        $validated = $request->validate([
            'location' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);

        Warehouse::findOrFail($warehouseId)->update($validated);

        return redirect()->route('all.warehouses')->with('success', 'اطلاعات انبار با موفقیت ویرایش شد.');
    }

    public function DeleteWarehouse(int $warehouseId)
    {
        Warehouse::findOrFail($warehouseId)->delete();

        return redirect()->route('all.warehouses')->with('success', 'انبار با موفقیت حذف شد.');
    }
}
