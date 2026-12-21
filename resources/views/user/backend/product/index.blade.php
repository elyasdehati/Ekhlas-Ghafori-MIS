@extends('user.dashboard')
@section('page-key', 'products')
@section('page-title', 'محصولات')
@section('content')
<style>
  #addProductModal .modal-header { position: relative; }
  #addProductModal .modal-header .btn-close { position: absolute; top: 1.25rem; left: 1.25rem; margin: 0; }
  #addProductModal .modal-title { padding-left: 2rem; }
  #addProductModal { overflow-y: auto; }
  #addProductModal .modal-dialog { margin: .5rem auto; }
  .product-toast { position: fixed; top: 1rem; right: 1rem; z-index: 1090; width: min(360px, calc(100vw - 2rem)); }
  .product-notification-toast { pointer-events: auto; }
  .product-barcode { direction: ltr; unicode-bidi: isolate; white-space: nowrap; font-size: .9em; }
  #productInfoModal .product-media { height: 240px; }
  #productInfoModal .product-media .product-image { position: absolute; inset: 0; width: 100%; height: 100%; padding: 8px; object-fit: contain; z-index: 1; }
  html[data-bs-theme="dark"] .product-delete-alert { background: var(--surface) !important; color: var(--text) !important; border: 1px solid var(--border); }
  html[data-bs-theme="dark"] .product-delete-alert .swal2-title,
  html[data-bs-theme="dark"] .product-delete-alert .swal2-html-container { color: var(--text) !important; }
  .row[data-products-grid] { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 1.5rem; margin: 0; }
  .row[data-products-grid] > .product-item { display: flex; width: auto; max-width: none; min-width: 0; margin: 0 !important; padding: 0; }
  [data-products-grid] .product-card { width: 100%; min-width: 0; height: 440px; min-height: 0; }
  [data-products-grid] .product-media { height: 200px; min-height: 200px; max-height: 200px; flex: 0 0 200px; }
  [data-products-grid] .product-media .product-image { position: absolute; inset: 0; display: block; width: 100% !important; height: 100% !important; max-width: none; padding: 0; object-fit: cover; z-index: 1; }
  [data-products-grid] .product-card-body { min-height: 0; flex: 1 1 auto; overflow: hidden; }
  [data-products-grid] .product-category { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  [data-products-grid] .product-title { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; min-height: 2.5em; }
  [data-products-grid] .product-rating { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 1; overflow: hidden; }
  [data-products-grid] .product-description { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; min-height: 2.6em; }
  @media (max-width: 575.98px) {
    [data-products-grid] .product-card { height: 420px; }
    [data-products-grid] .product-media { height: 190px; min-height: 190px; max-height: 190px; flex-basis: 190px; }
  }
</style>
<main class="content" id="main-content">
  <div class="page-intro anim">
    <div>
      <h2>کاتالوگ محصولات</h2>
      <p>محصولات فروشگاه را مرور و مدیریت کنید.</p>
    </div>
    <div class="page-actions">
      <button type="button" class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addProductModal"><i class="bi bi-plus-lg me-1"></i> افزودن محصول</button>
    </div>
  </div>

  @if(session('success') || session('error') || $errors->any())
    <div class="toast-container product-toast">
      <div id="productNotificationToast" class="toast baz-toast {{ ($errors->any() || session('error')) ? 'toast-danger' : 'toast-success' }} product-notification-toast" role="status" aria-live="polite" aria-atomic="true" data-bs-delay="7000">
        <div class="toast-body"><span class="toast-ico"><i class="bi {{ ($errors->any() || session('error')) ? 'bi-exclamation-lg' : 'bi-check-lg' }}"></i></span><p>{{ session('error') ?? session('success') ?? $errors->first() }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div>
      </div>
    </div>
  @endif

  <div class="products-bar anim" style="--delay: .06s">
    <div class="filter-pills" data-product-filters>
      <button type="button" class="filter-pill active" data-category="all">همه</button>
      @foreach($categories as $category)
        <button type="button" class="filter-pill" data-category="{{ $category }}">{{ $category }}</button>
      @endforeach
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <select class="form-select" data-product-stock-filter aria-label="فیلتر موجودی محصول" style="width:auto;min-width:190px">
            <option value="">همهٔ موجودی‌ها</option>
            <option value="warehouse">موجودی گدام</option>
            <option value="main-branch">موجودی شعبهٔ اصلی</option>
         </select>
      <div class="toolbar-search"><i class="bi bi-search"></i><input type="search" placeholder="جستجوی محصول…" data-product-search aria-label="جستجوی محصولات"></div>
      <span class="products-count" data-products-count>{{ $products->count() }} محصول</span>
    </div>
  </div>

  <div class="row g-4" data-products-grid>
    @forelse($products as $product)
      <div class="col-11 col-sm-5 col-lg-5 col-xl-4 col-xxl-3 product-item mx-auto" data-product-category="{{ $product->category }}" data-product-name="{{ $product->name }}" data-product-barcode="{{ $product->barcode }}" data-warehouse-stock="{{ $product->warehouse_stock ?? 0 }}" data-main-branch-stock="{{ $product->main_branch_stock ?? 0 }}">
        <article class="product-card" style="--accent:#6366f1">
          <div class="product-media">
            @if($product->image)
              <img class="product-image" src="{{ str_starts_with($product->image, 'assets/img/products/') ? asset($product->image) : asset('storage/'.$product->image) }}" alt="{{ $product->name }}">
            @else
              <i class="bi bi-box-seam"></i>
            @endif
            <span class="stock-badge {{ $product->status === 'active' ? 'stock-in' : 'stock-out' }}">{{ $product->status === 'active' ? 'فعال' : 'غیرفعال' }}</span>
          </div>
          <div class="product-card-body">
            <span class="product-category">{{ $product->category ?: 'بدون دسته‌بندی' }}</span>
            <h3 class="product-title">{{ $product->name }}</h3>
            <div class="product-rating"><i class="bi bi-upc"></i><span><bdi dir="ltr">{{ $product->barcode ?: 'ثبت نشده' }}</bdi></span></div>
            <div class="product-price-row">
              <div class="product-price"><strong>{{ number_format((float) $product->sell_price, $product->sell_currency === 'USD' ? 2 : 0, '.', ',') }} {{ $product->sell_currency === 'USD' ? '$' : '؋' }}</strong></div>
              <span class="product-sold">آیدی: {{ $product->product_id }}</span>
            </div>
          </div>
          <div class="product-actions">
            <button type="button" class="btn btn-soft" data-product-details
              data-id="{{ $product->product_id }}" data-name="{{ $product->name }}"
              data-category="{{ $product->category }}" data-brand="{{ $product->brand }}"
              data-barcode="{{ $product->barcode }}" data-description="{{ $product->description }}"
              data-price="{{ $product->sell_price }}" data-currency="{{ $product->sell_currency }}"
              data-purchase-history="{{ $purchaseCostHistory->get($product->product_id, collect())->map(fn ($item) => ['purchase_id' => $item->purchase_id, 'date' => $item->date, 'quantity' => $item->quantity, 'unit_cost' => $item->unit_cost, 'currency' => $item->currency])->values()->toJson() }}"
              data-main-stock="{{ $product->main_branch_stock ?? '0.000' }}"
              data-status="{{ $product->status }}"
              data-image="{{ $product->image ? (str_starts_with($product->image, 'assets/img/products/') ? asset($product->image) : asset('storage/'.$product->image)) : '' }}"
              data-created="{{ optional($product->created_at)->toIso8601String() }}"
              data-update-url="{{ route('products.update', $product->product_id) }}"
              data-delete-url="{{ route('products.destroy', $product->product_id) }}">
              <i class="bi bi-eye me-1"></i> جزئیات محصول
            </button>
          </div>
        </article>
      </div>
    @empty
      <div class="col-12"><div class="empty-state"><i class="bi bi-box-seam"></i><strong>هنوز محصولی ثبت نشده است</strong><p>برای افزودن محصول جدید از دکمهٔ بالای صفحه استفاده کنید.</p></div></div>
    @endforelse
  </div>
  <div class="empty-state d-none" data-products-empty><i class="bi bi-search"></i><strong>محصولی با جستجوی شما پیدا نشد</strong><p>عبارت جستجو یا دسته‌بندی دیگری را امتحان کنید.</p></div>
</main>

<div class="modal fade" id="productInfoModal" tabindex="-1" aria-labelledby="productInfoModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header"><h2 class="modal-title fs-5" id="productInfoModalLabel">جزئیات محصول</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button></div>
      <div class="modal-body">
        <div class="row g-4 align-items-start">
          <div class="col-12 col-md-5"><div class="product-media rounded-4"><img id="infoProductImage" class="product-image d-none" alt=""><i id="infoProductPlaceholder" class="bi bi-box-seam"></i></div></div>
          <div class="col-12 col-md-7">
            <dl class="row mb-0">
              <dt class="col-5 mb-2">آیدی</dt><dd class="col-7" id="infoProductId"></dd>
              <dt class="col-5 mb-2">نام محصول</dt><dd class="col-7" id="infoProductName"></dd>
              <dt class="col-5 mb-2">دسته‌بندی</dt><dd class="col-7" id="infoProductCategory"></dd>
              <dt class="col-5 mb-2">برند</dt><dd class="col-7" id="infoProductBrand"></dd>
              <dt class="col-5 mb-2">بارکد</dt><dd class="col-7"><code class="product-barcode" id="infoProductBarcode" dir="ltr"></code></dd>
              <dt class="col-5 mb-2">موجودی شعبهٔ اصلی</dt><dd class="col-1" id="infoProductMainStock" dir="ltr"></dd>
              <dt class="col-5 mb-2">قیمت فروش</dt><dd class="col-7" id="infoProductPrice"></dd>
              <dt class="col-5 mb-2">واحد پول</dt><dd class="col-7" id="infoProductCurrency"></dd>
              <dt class="col-5 mb-2">وضعیت</dt><dd class="col-7" id="infoProductStatus"></dd>
              <dt class="col-5 mb-2">تاریخ ثبت</dt><dd class="col-7" id="infoProductCreated" dir="ltr"></dd>
              <dt class="col-12 mb-2">توضیحات</dt><dd class="col-12" id="infoProductDescription" style="white-space:pre-wrap"></dd>
            </dl>
          </div>
          <div class="col-12">
            <h3 class="h6 mb-2">قیمت‌های ثبت‌شده در خریدهای دریافت‌شده</h3>
            <div class="table-responsive">
              <table class="table table-sm table-bordered align-middle mb-0">
                <thead><tr><th>شمارهٔ خرید</th><th>تاریخ</th><th>تعداد خرید</th><th>قیمت واحد خرید</th></tr></thead>
                <tbody id="infoProductPurchaseHistory"></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer justify-content-between">
        <form id="deleteProductForm" method="POST">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-danger"><i class="bi bi-trash3 me-1"></i> حذف محصول</button>
        </form>
        <div class="d-flex gap-2"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">بستن</button><button type="button" class="btn btn-gradient" id="openProductEdit"><i class="bi bi-pencil-square me-1"></i> ویرایش محصول</button></div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form id="editProductForm" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        <div class="modal-header"><h2 class="modal-title fs-5" id="editProductModalLabel">ویرایش محصول</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button></div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12 col-md-6"><label for="editProductName" class="form-label">نام محصول *</label><input id="editProductName" name="name" class="form-control" required maxlength="255"></div>
            <div class="col-12 col-md-6"><label for="editProductCategory" class="form-label">دسته‌بندی</label><input id="editProductCategory" name="category" class="form-control" maxlength="255"></div>
            <div class="col-12 col-md-6"><label for="editProductBrand" class="form-label">برند</label><input id="editProductBrand" name="brand" class="form-control" maxlength="255"></div>
            <div class="col-12 col-md-6"><label for="editProductBarcode" class="form-label">بارکد</label><input id="editProductBarcode" name="barcode" class="form-control" maxlength="255" dir="ltr"></div>
            <div class="col-12 col-md-6"><label for="editProductPrice" class="form-label">قیمت فروش *</label><input id="editProductPrice" name="sell_price" type="number" min="0" step="0.01" class="form-control" required></div>
            <div class="col-12 col-md-6"><label for="editProductCurrency" class="form-label">واحد پول</label><select id="editProductCurrency" name="sell_currency" class="form-select"><option value="AFN">افغانی</option><option value="USD">دلار</option></select></div>
            <div class="col-12 col-md-6"><label for="editProductStatus" class="form-label">وضعیت</label><select id="editProductStatus" name="status" class="form-select" required><option value="active">فعال</option><option value="inactive">غیرفعال</option></select></div>
            <div class="col-12 col-md-6"><label for="editProductDescription" class="form-label">توضیحات</label><textarea id="editProductDescription" name="description" rows="2" class="form-control"></textarea></div>
            <div class="col-12"><label for="editProductImage" class="form-label">تصویر جدید (اختیاری)</label><input id="editProductImage" name="image" type="file" class="form-control" accept="image/jpeg,image/png,image/webp" data-compress-image><div class="form-text" data-compress-feedback>تصاویر بزرگ پیش از ارسال کوچک‌سازی می‌شوند.</div></div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">انصراف</button><button type="submit" class="btn btn-gradient"><i class="bi bi-check-lg me-1"></i> ذخیرهٔ تغییرات</button></div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="modal-header">
          <h2 class="modal-title fs-5" id="addProductModalLabel">افزودن محصول</h2>
          <button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12 col-md-6"><label for="productName" class="form-label">نام محصول <span class="text-danger">*</span></label><input id="productName" name="name" class="form-control" value="{{ old('name') }}" required maxlength="255"></div>
            <div class="col-12 col-md-6"><label for="productCategory" class="form-label">دسته‌بندی</label><input id="productCategory" name="category" class="form-control" value="{{ old('category') }}" maxlength="255"></div>
            <div class="col-12 col-md-6"><label for="productBrand" class="form-label">برند</label><input id="productBrand" name="brand" class="form-control" value="{{ old('brand') }}" maxlength="255"></div>
            <div class="col-12 col-md-6"><label for="productBarcode" class="form-label">بارکد</label><input id="productBarcode" name="barcode" class="form-control" value="{{ old('barcode') }}" maxlength="255" dir="ltr"></div>
            <div class="col-12 col-md-6"><label for="productPrice" class="form-label">قیمت فروش <span class="text-danger">*</span></label><input id="productPrice" name="sell_price" type="number" min="0" step="0.01" class="form-control" value="{{ old('sell_price', 0) }}" required></div>
            <div class="col-12 col-md-6"><label for="productCurrency" class="form-label">واحد پول</label><select id="productCurrency" name="sell_currency" class="form-select"><option value="AFN" @selected(old('sell_currency', 'AFN') === 'AFN')>افغانی</option><option value="USD" @selected(old('sell_currency') === 'USD')>دلار</option></select></div>
            <div class="col-12 col-md-6"><label for="productStatus" class="form-label">وضعیت</label><select id="productStatus" name="status" class="form-select" required><option value="active" @selected(old('status', 'active') === 'active')>فعال</option><option value="inactive" @selected(old('status') === 'inactive')>غیرفعال</option></select></div>
            <div class="col-12 col-md-6"><label for="productDescription" class="form-label">توضیحات</label><textarea id="productDescription" name="description" rows="2" class="form-control">{{ old('description') }}</textarea></div>
            <div class="col-12"><label for="productImage" class="form-label">تصویر محصول</label><input id="productImage" name="image" type="file" class="form-control" accept="image/jpeg,image/png,image/webp" aria-describedby="productImageHelp" data-compress-image><div id="productImageHelp" class="form-text" data-compress-feedback>فرمت‌های مجاز: JPG، PNG و WEBP؛ تصاویر بزرگ پیش از ارسال کوچک‌سازی می‌شوند.</div></div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">انصراف</button>
          <button type="submit" class="btn btn-gradient"><i class="bi bi-check-lg me-1"></i> ثبت محصول</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const notificationToast = document.getElementById('productNotificationToast');
    if (notificationToast) bootstrap.Toast.getOrCreateInstance(notificationToast).show();

    const infoModal = document.getElementById('productInfoModal');
    const editModal = document.getElementById('editProductModal');
    const editForm = document.getElementById('editProductForm');
    let selectedProduct = null;
    function setText(id, value) { document.getElementById(id).textContent = value || '—'; }
    document.querySelectorAll('[data-product-details]').forEach(function (button) {
      button.addEventListener('click', function () {
        selectedProduct = button.dataset;
        setText('infoProductId', selectedProduct.id);
        setText('infoProductName', selectedProduct.name);
        setText('infoProductCategory', selectedProduct.category);
        setText('infoProductBrand', selectedProduct.brand);
        setText('infoProductBarcode', selectedProduct.barcode || 'ثبت نشده');
        setText('infoProductDescription', selectedProduct.description);
        const saleCurrency = selectedProduct.currency === 'USD' ? 'USD' : 'AFN';
        setText('infoProductPrice', Number(selectedProduct.price || 0).toLocaleString('en-US', { minimumFractionDigits: saleCurrency === 'USD' ? 2 : 0, maximumFractionDigits: saleCurrency === 'USD' ? 2 : 0 }) + ' ' + (saleCurrency === 'USD' ? '$' : '؋'));
        const purchaseHistoryBody = document.getElementById('infoProductPurchaseHistory');
        purchaseHistoryBody.replaceChildren();
        let purchaseHistory = [];
        try { purchaseHistory = JSON.parse(selectedProduct.purchaseHistory || '[]'); } catch (_) { purchaseHistory = []; }
        purchaseHistory.forEach(function (purchase) {
          const row = document.createElement('tr');
          [purchase.purchase_id, purchase.date, Number(purchase.quantity || 0).toLocaleString('fa-IR', { maximumFractionDigits: 3 }), Number(purchase.unit_cost || 0).toLocaleString('fa-IR', { minimumFractionDigits: 2, maximumFractionDigits: 4 }) + ' ' + (purchase.currency === 'USD' ? '$' : '؋')].forEach(function (value) {
            const cell = document.createElement('td');
            cell.textContent = value == null ? '—' : value;
            row.appendChild(cell);
          });
          purchaseHistoryBody.appendChild(row);
        });
        if (purchaseHistory.length === 0) {
          const row = document.createElement('tr');
          const cell = document.createElement('td');
          cell.colSpan = 4;
          cell.textContent = 'سابقهٔ خرید دریافت‌شده ندارد';
          row.appendChild(cell);
          purchaseHistoryBody.appendChild(row);
        }
        setText('infoProductMainStock', Number(selectedProduct.mainStock || 0).toLocaleString('fa-IR', { minimumFractionDigits: 0, maximumFractionDigits: 3 }));
        setText('infoProductCurrency', selectedProduct.currency === 'USD' ? 'دلار' : 'افغانی');
        setText('infoProductStatus', selectedProduct.status === 'active' ? 'فعال' : 'غیرفعال');
        const createdAt = new Date(selectedProduct.created);
        let formattedCreatedAt = selectedProduct.created;
        if (!Number.isNaN(createdAt.getTime())) {
          const dateParts = new Intl.DateTimeFormat('fa-IR-u-ca-persian', { year: 'numeric', month: 'numeric', day: 'numeric', hour: 'numeric', minute: '2-digit', hourCycle: 'h23', timeZone: 'Asia/Kabul' }).formatToParts(createdAt);
          const part = function (type) { return dateParts.find(function (item) { return item.type === type; })?.value || ''; };
          formattedCreatedAt = part('year') + '/' + part('month') + '/' + part('day') + '  ' + part('hour') + ':' + part('minute');
        }
        setText('infoProductCreated', formattedCreatedAt);
        const image = document.getElementById('infoProductImage');
        image.classList.toggle('d-none', !selectedProduct.image);
        image.src = selectedProduct.image || '';
        image.alt = selectedProduct.name || '';
        document.getElementById('infoProductPlaceholder').classList.toggle('d-none', !!selectedProduct.image);
        document.getElementById('deleteProductForm').action = selectedProduct.deleteUrl;
        bootstrap.Modal.getOrCreateInstance(infoModal).show();
      });
    });

    document.getElementById('openProductEdit').addEventListener('click', function () {
      if (!selectedProduct) return;
      editForm.action = selectedProduct.updateUrl;
      document.getElementById('editProductName').value = selectedProduct.name || '';
      document.getElementById('editProductCategory').value = selectedProduct.category || '';
      document.getElementById('editProductBrand').value = selectedProduct.brand || '';
      document.getElementById('editProductBarcode').value = selectedProduct.barcode || '';
      document.getElementById('editProductPrice').value = selectedProduct.price || '0';
      document.getElementById('editProductCurrency').value = selectedProduct.currency || 'AFN';
      document.getElementById('editProductStatus').value = selectedProduct.status || 'active';
      document.getElementById('editProductDescription').value = selectedProduct.description || '';
      document.getElementById('editProductImage').value = '';
      infoModal.addEventListener('hidden.bs.modal', function () { bootstrap.Modal.getOrCreateInstance(editModal).show(); }, { once: true });
      bootstrap.Modal.getOrCreateInstance(infoModal).hide();
    });

    document.getElementById('deleteProductForm').addEventListener('submit', function (event) {
      event.preventDefault();
      const form = event.currentTarget;
      Swal.fire({
        title: 'حذف محصول؟',
        text: 'این محصول برای همیشه حذف خواهد شد.',
        icon: 'warning',
        customClass: { popup: 'product-delete-alert' },
        background: document.documentElement.dataset.bsTheme === 'dark' ? '#1e293b' : undefined,
        color: document.documentElement.dataset.bsTheme === 'dark' ? '#f1f5f9' : undefined,
        showCancelButton: true,
        confirmButtonText: 'بله، حذف شود',
        cancelButtonText: 'انصراف',
        reverseButtons: true
      }).then(function (result) {
        if (result.isConfirmed) form.submit();
      });
    });

    document.querySelectorAll('[data-compress-image]').forEach(function (input) {
      input.addEventListener('change', async function () {
        const file = input.files && input.files[0];
        const feedback = input.parentElement.querySelector('[data-compress-feedback]');
        const submitButton = input.form.querySelector('[type="submit"]');
        input.setCustomValidity('');
        if (!file || file.size <= 1536 * 1024) {
          submitButton.disabled = false;
          return;
        }
        submitButton.disabled = true;
        let bitmap = null;
        try {
          bitmap = await createImageBitmap(file);
          const canvas = document.createElement('canvas');
          const initialScale = Math.min(1, 1600 / bitmap.width, 1600 / bitmap.height);
          canvas.width = Math.round(bitmap.width * initialScale);
          canvas.height = Math.round(bitmap.height * initialScale);
          let blob = null;
          for (let attempt = 0; attempt < 6; attempt++) {
            canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            const quality = [0.86, 0.76, 0.66, 0.58, 0.5, 0.44][attempt];
            blob = await new Promise(function (resolve) { canvas.toBlob(resolve, 'image/jpeg', quality); });
            if (blob && blob.size <= 1536 * 1024) break;
            canvas.width = Math.max(320, Math.round(canvas.width * 0.82));
            canvas.height = Math.max(320, Math.round(canvas.height * 0.82));
          }
          if (!blob || blob.size > 1536 * 1024) throw new Error('compression failed');
          bitmap.close();
          bitmap = null;
          const transfer = new DataTransfer();
          transfer.items.add(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }));
          input.files = transfer.files;
          submitButton.disabled = false;
          if (feedback) feedback.textContent = 'تصویر برای ارسال آماده شد.';
        } catch (error) {
          if (bitmap) bitmap.close();
          input.setCustomValidity('فشرده‌سازی انجام نشد؛ لطفاً تصویر کوچک‌تری انتخاب کنید.');
          submitButton.disabled = false;
          if (feedback) feedback.textContent = 'فشرده‌سازی تصویر انجام نشد؛ لطفاً تصویر کوچک‌تری انتخاب کنید.';
        }
      });
    });

    const items = Array.from(document.querySelectorAll('.product-item'));
    const search = document.querySelector('[data-product-search]');
    const stockFilter = document.querySelector('[data-product-stock-filter]');
    const count = document.querySelector('[data-products-count]');
    const empty = document.querySelector('[data-products-empty]');
    const grid = document.querySelector('[data-products-grid]');
    let category = 'all';
    function normalizeSearch(value) {
      return String(value || '').toLocaleLowerCase()
        .replace(/[۰-۹]/g, function (digit) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit)); })
        .replace(/[٠-٩]/g, function (digit) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit)); });
    }
    function filterProducts() {
      const query = normalizeSearch(search.value).trim();
      let visible = 0;
      items.forEach(function (item) {
        const matchesCategory = category === 'all' || item.dataset.productCategory === category;
        const searchableText = normalizeSearch(item.dataset.productName + ' ' + item.dataset.productBarcode);
        const matchesSearch = searchableText.includes(query);
        const matchesStock = stockFilter.value === 'warehouse'
          ? Number(item.dataset.warehouseStock || 0) > 0
          : stockFilter.value === 'main-branch'
            ? Number(item.dataset.mainBranchStock || 0) > 0
            : true;
        const show = matchesCategory && matchesSearch && matchesStock;
        item.classList.toggle('d-none', !show);
        if (show) visible++;
      });
      count.textContent = new Intl.NumberFormat('fa-IR').format(visible) + ' محصول';
      empty.classList.toggle('d-none', visible > 0 || items.length === 0);
      grid.classList.toggle('d-none', visible === 0 && items.length > 0);
    }
    search.addEventListener('input', filterProducts);
    stockFilter.addEventListener('change', filterProducts);
    document.querySelectorAll('[data-product-filters] [data-category]').forEach(function (button) {
      button.addEventListener('click', function () {
        category = button.dataset.category;
        document.querySelectorAll('[data-product-filters] .filter-pill').forEach(function (pill) { pill.classList.toggle('active', pill === button); });
        filterProducts();
      });
    });
  });
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endsection
