<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Intervention\Image\Laravel\Facades\Image;

class ProductController extends Controller
{
    public function AllProduct(){
        $mainBranchId = Branch::where('is_main', true)->value('branch_id');
        $products = Product::query()
            ->withSum(['stocks as warehouse_stock' => fn ($query) => $query->whereNotNull('warehouse_id')], 'quantity')
            ->withSum(['stocks as main_branch_stock' => fn ($query) => $query->where('branch_id', $mainBranchId)], 'quantity')
            ->orderByDesc('created_at')->get();
        return view('user.backend.product.index', [
            'products' => $products,
            'purchaseCostHistory' => Product::receivedPurchaseCostHistory($products->pluck('product_id')),
            'categories' => Product::query()->whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function StoreProduct(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:255', 'unique:products,barcode'],
            'description' => ['nullable', 'string'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'sell_currency' => ['required', 'in:USD,AFN'],
            'status' => ['required', 'in:active,inactive'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($request->hasFile('image')) {
            $imagePath = 'assets/img/products/'.Str::uuid().'.jpg';
            $processedImage = Image::decode($request->file('image'))
                ->scaleDown(width: 1600, height: 1600)
                ->encodeUsingFileExtension('jpg', quality: 85);

            File::ensureDirectoryExists(public_path('assets/img/products'));
            if (File::put(public_path($imagePath), (string) $processedImage) === false) {
                return back()->withErrors(['image' => 'ذخیرهٔ تصویر انجام نشد؛ دوباره تلاش کنید.'])->withInput();
            }

            $validated['image'] = $imagePath;
        }

        Product::create($validated);

        return redirect()->route('all.product')->with('success', 'محصول با موفقیت افزوده شد.');
    }

    public function UpdateProduct(Request $request, $productId)
    {
        $product = Product::findOrFail($productId);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:255', Rule::unique('products', 'barcode')->ignore($product->product_id, 'product_id')],
            'description' => ['nullable', 'string'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'sell_currency' => ['required', 'in:USD,AFN'],
            'status' => ['required', 'in:active,inactive'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($request->hasFile('image')) {
            $imagePath = 'assets/img/products/'.Str::uuid().'.jpg';
            $processedImage = Image::decode($request->file('image'))
                ->scaleDown(width: 1600, height: 1600)
                ->encodeUsingFileExtension('jpg', quality: 85);

            File::ensureDirectoryExists(public_path('assets/img/products'));
            if (File::put(public_path($imagePath), (string) $processedImage) === false) {
                return back()->withErrors(['image' => 'ذخیرهٔ تصویر انجام نشد؛ دوباره تلاش کنید.'])->withInput();
            }

            $previousImage = $product->image;
            $validated['image'] = $imagePath;
            $product->update($validated);
            if ($previousImage) $this->deleteProductImage($previousImage);
        } else {
            $product->update($validated);
        }

        return redirect()->route('all.product')->with('success', 'محصول با موفقیت ویرایش شد.');
    }

    public function DeleteProduct($productId)
    {
        $product = Product::findOrFail($productId);
        $imagePath = $product->image;
        try {
            $product->delete();
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                return redirect()->route('all.product')->with('error', 'محصولی که در موجودی، انتقال یا خرید استفاده شده قابل حذف نیست.');
            }
            throw $exception;
        }

        if ($imagePath) $this->deleteProductImage($imagePath);

        return redirect()->route('all.product')->with('success', 'محصول با موفقیت حذف شد.');
    }

    private function deleteProductImage(string $path): void
    {
        if (str_starts_with($path, 'assets/img/products/')) {
            File::delete(public_path($path));
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
