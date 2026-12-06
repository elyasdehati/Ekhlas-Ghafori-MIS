<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BranchController extends Controller
{
    public function AllBranches(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,warehouse_id'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $branches = Branch::query()
            ->withSum('stocks as total_quantity', 'quantity')
            ->withCount(['stocks as product_count' => fn ($query) => $query->where('quantity', '>', 0)])
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")
                ->orWhere('note', 'like', "%{$search}%")))
            ->when($filters['warehouse_id'] ?? null, function ($query, $warehouseId) {
                $query->where(function ($branches) use ($warehouseId) {
                    $branches->whereHas('incomingStockTransfers', fn ($transfers) => $transfers
                        ->where('status', 'completed')->where('from_location_type', 'warehouse')
                        ->where('from_location_id', $warehouseId))
                        ->orWhereHas('outgoingStockTransfers', fn ($transfers) => $transfers
                            ->where('status', 'completed')->where('to_location_type', 'warehouse')
                            ->where('to_location_id', $warehouseId));
                });
            })
            ->orderBy('name')->orderBy('branch_id')
            ->paginate(12)->withQueryString();

        $warehouses = Warehouse::orderBy('location')->get();
        $pipelineTransfers = StockTransfer::query()
            ->where('status', 'completed')
            ->where(function ($query) {
                $query->where(fn ($q) => $q->where('from_location_type', 'warehouse')->where('to_location_type', 'branch'))
                    ->orWhere(fn ($q) => $q->where('from_location_type', 'branch')->where('to_location_type', 'warehouse'));
            })
            ->get(['from_location_type', 'from_location_id', 'to_location_type', 'to_location_id', 'quantity']);

        $connections = [];
        foreach ($pipelineTransfers as $transfer) {
            $warehouseId = $transfer->from_location_type === 'warehouse' ? $transfer->from_location_id : $transfer->to_location_id;
            $branchId = $transfer->from_location_type === 'branch' ? $transfer->from_location_id : $transfer->to_location_id;
            $key = $warehouseId.':'.$branchId;
            if (! isset($connections[$key])) {
                $connections[$key] = ['warehouse_id' => (int) $warehouseId, 'branch_id' => (int) $branchId, 'transfers' => 0, 'quantity' => 0.0];
            }
            $connections[$key]['transfers']++;
            $connections[$key]['quantity'] += (float) $transfer->quantity;
        }

        return view('user.backend.branch.index', [
            'branches' => $branches,
            'warehouses' => $warehouses,
            'connections' => array_values($connections),
            'search' => $search,
            'selectedWarehouse' => $filters['warehouse_id'] ?? '',
            'branchCount' => Branch::count(),
            'stockedBranchCount' => Branch::whereHas('stocks', fn ($query) => $query->where('quantity', '>', 0))->count(),
            'connectionCount' => count($connections),
        ]);
    }

    public function StoreBranch(Request $request)
    {
        $data = $this->validatedData($request);
        Branch::create($data);

        return redirect()->route('all.branches')->with('success', 'شعبه با موفقیت افزوده شد.');
    }

    public function UpdateBranch(Request $request, int $branchId)
    {
        $data = $this->validatedData($request);
        Branch::where('branch_id', $branchId)->firstOrFail()->update($data);

        return redirect()->route('all.branches')->with('success', 'اطلاعات شعبه به‌روز شد.');
    }

    public function DeleteBranch(int $branchId)
    {
        try {
            DB::transaction(function () use ($branchId) {
                $branch = Branch::where('branch_id', $branchId)->lockForUpdate()->firstOrFail();
                $hasStock = $branch->stocks()->exists();
                $hasTransfers = StockTransfer::query()->where(function ($query) use ($branchId) {
                    $query->where(fn ($q) => $q->where('from_location_type', 'branch')->where('from_location_id', $branchId))
                        ->orWhere(fn ($q) => $q->where('to_location_type', 'branch')->where('to_location_id', $branchId));
                })->exists();

                if ($hasStock || $hasTransfers) {
                    throw ValidationException::withMessages(['branch' => 'این شعبه موجودی یا سابقهٔ انتقال دارد و برای حفظ تاریخچه قابل حذف نیست.']);
                }
                $branch->delete();
            });
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->errors()['branch'][0] ?? 'حذف شعبه ممکن نیست.');
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                return back()->with('error', 'این شعبه به اطلاعات دیگری وابسته است و حذف نشد.');
            }
            throw $exception;
        }

        return redirect()->route('all.branches')->with('success', 'شعبه حذف شد.');
    }

    public function ShowBranch(int $branchId)
    {
        $branch = Branch::withSum('stocks as total_quantity', 'quantity')
            ->withCount(['stocks as product_count' => fn ($query) => $query->where('quantity', '>', 0)])
            ->findOrFail($branchId);

        $stocks = $branch->stocks()->with('product')->where('quantity', '>', 0)
            ->orderBy('product_id')->paginate(15, ['*'], 'stocks_page')->withQueryString();

        $transfers = StockTransfer::query()->with(['product', 'fromWarehouse', 'fromBranch', 'toWarehouse', 'toBranch'])
            ->where(function ($query) use ($branchId) {
                $query->where(fn ($q) => $q->where('from_location_type', 'branch')->where('from_location_id', $branchId))
                    ->orWhere(fn ($q) => $q->where('to_location_type', 'branch')->where('to_location_id', $branchId));
            })->orderByDesc('date')->orderByDesc('transfer_id')
            ->paginate(10, ['*'], 'transfers_page')->withQueryString();

        $relatedTransfers = StockTransfer::query()->where('status', 'completed')->where(function ($query) use ($branchId) {
            $query->where(fn ($q) => $q->where('from_location_type', 'warehouse')->where('to_location_type', 'branch')->where('to_location_id', $branchId))
                ->orWhere(fn ($q) => $q->where('from_location_type', 'branch')->where('from_location_id', $branchId)->where('to_location_type', 'warehouse'));
        })->get(['from_location_type', 'from_location_id', 'to_location_type', 'to_location_id']);
        $relatedWarehouseIds = $relatedTransfers->map(fn (StockTransfer $transfer) => (int) ($transfer->from_location_type === 'warehouse' ? $transfer->from_location_id : $transfer->to_location_id))->unique();
        $relatedWarehouses = Warehouse::query()->whereIn('warehouse_id', $relatedWarehouseIds)
            ->withSum('stocks as total_quantity', 'quantity')->orderBy('location')->get();

        return view('user.backend.branch.show', compact('branch', 'stocks', 'transfers', 'relatedWarehouses'));
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
        ], [
            'name.required' => 'نام شعبه را وارد کنید.',
            'location.required' => 'موقعیت شعبه را وارد کنید.',
        ]);
    }
}
