@extends('user.dashboard')
@section('page-key', 'stocks')
@section('page-title', 'مدیریت موجودی')
@section('content')
<style>
  #createTransferModal .modal-dialog,#editTransferModal .modal-dialog,#stockDetailsModal .modal-dialog,#transferDetailsModal .modal-dialog{height:min(90vh,800px);height:min(90dvh,800px);max-height:calc(100vh - 1rem);max-height:calc(100dvh - 1rem);min-height:0}
  #createTransferModal .modal-content,#editTransferModal .modal-content,#stockDetailsModal .modal-content,#transferDetailsModal .modal-content{height:100%;max-height:100%;min-height:0;overflow:hidden}
  #createTransferModal #createTransferForm,#editTransferModal #editTransferForm{display:flex;flex:1 1 auto;flex-direction:column;height:100%;min-height:0;overflow:hidden}
  #createTransferModal .modal-body,#editTransferModal .modal-body,#stockDetailsModal .modal-body,#transferDetailsModal .modal-body{height:0;min-height:0;flex:1 1 auto;overflow-x:hidden;overflow-y:scroll!important;overscroll-behavior:contain;scrollbar-gutter:stable;scrollbar-width:auto;scrollbar-color:#64748b #e2e8f0}
  #createTransferModal .modal-body::-webkit-scrollbar,#editTransferModal .modal-body::-webkit-scrollbar,#stockDetailsModal .modal-body::-webkit-scrollbar,#transferDetailsModal .modal-body::-webkit-scrollbar{width:12px}
  #createTransferModal .modal-body::-webkit-scrollbar-track,#editTransferModal .modal-body::-webkit-scrollbar-track,#stockDetailsModal .modal-body::-webkit-scrollbar-track,#transferDetailsModal .modal-body::-webkit-scrollbar-track{background:#e2e8f0;border-radius:8px}
  #createTransferModal .modal-body::-webkit-scrollbar-thumb,#editTransferModal .modal-body::-webkit-scrollbar-thumb,#stockDetailsModal .modal-body::-webkit-scrollbar-thumb,#transferDetailsModal .modal-body::-webkit-scrollbar-thumb{background:#64748b;border:2px solid #e2e8f0;border-radius:8px}
  html[data-bs-theme="dark"] #createTransferModal .modal-body,html[data-bs-theme="dark"] #editTransferModal .modal-body,html[data-bs-theme="dark"] #stockDetailsModal .modal-body,html[data-bs-theme="dark"] #transferDetailsModal .modal-body{scrollbar-color:#94a3b8 #334155}
  html[data-bs-theme="dark"] #createTransferModal .modal-body::-webkit-scrollbar-track,html[data-bs-theme="dark"] #editTransferModal .modal-body::-webkit-scrollbar-track,html[data-bs-theme="dark"] #stockDetailsModal .modal-body::-webkit-scrollbar-track,html[data-bs-theme="dark"] #transferDetailsModal .modal-body::-webkit-scrollbar-track{background:#334155}
  html[data-bs-theme="dark"] #createTransferModal .modal-body::-webkit-scrollbar-thumb,html[data-bs-theme="dark"] #editTransferModal .modal-body::-webkit-scrollbar-thumb,html[data-bs-theme="dark"] #stockDetailsModal .modal-body::-webkit-scrollbar-thumb,html[data-bs-theme="dark"] #transferDetailsModal .modal-body::-webkit-scrollbar-thumb{background:#94a3b8;border-color:#334155}
  #createTransferModal .modal-header,#editTransferModal .modal-header,#stockDetailsModal .modal-header,#transferDetailsModal .modal-header{position:relative;padding-left:3.25rem}
  #createTransferModal .modal-header .btn-close,#editTransferModal .modal-header .btn-close,#stockDetailsModal .modal-header .btn-close,#transferDetailsModal .modal-header .btn-close{position:absolute;top:1rem;left:1rem;right:auto;margin:0}
  .stock-page .stock-toast{position:fixed;top:1rem;right:1rem;z-index:1090;width:min(370px,calc(100vw - 2rem))}
  .stock-page .table-modern th,.stock-page .table-modern td{vertical-align:middle;white-space:nowrap}
  .stock-page .summary-card>div{min-width:0;text-align:right}
  .stock-page .summary-label,.stock-page .summary-value{display:block;text-align:right}
  .stock-page .filter-form .form-select,#createTransferModal .form-select{direction:rtl;text-align:right;text-align-last:right}
  .stock-page .location-value{display:inline-flex;align-items:center;justify-content:flex-start;gap:.5rem;direction:rtl;white-space:nowrap;vertical-align:middle}
  .stock-page .location-value .location-name{display:inline-block;text-align:right;line-height:1.5}
  .stock-page .quantity-heading,.stock-page .quantity-cell{text-align:center!important;vertical-align:middle!important}
  .stock-page .quantity-number{display:inline-flex;min-width:5.5rem;align-items:center;justify-content:center;direction:ltr;unicode-bidi:isolate;text-align:center}
  .stock-page .summary-value[dir="ltr"]{direction:ltr;unicode-bidi:isolate;text-align:right}
  #transferQuantity{direction:ltr;text-align:left}
  #detailStockQuantity,#detailTransferQuantity{direction:ltr;text-align:right;unicode-bidi:isolate}
  .stock-page .stock-note{max-width:360px;overflow-wrap:anywhere;white-space:pre-wrap}
  .stock-page .summary-card{height:100%;border:1px solid var(--border);border-radius:14px;background:var(--surface);padding:1rem 1.1rem;display:flex;align-items:center;gap:.85rem}
  .stock-page .summary-icon{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:rgba(99,102,241,.12);color:#4f46e5;font-size:1.25rem;flex:none}
  .stock-page .summary-label{font-size:.85rem;color:var(--muted,#64748b)}
  .stock-page .summary-value{font-size:1.2rem;font-weight:700}
  .stock-page .stock-action{border:0;background:transparent;padding:.35rem .5rem;color:#4f46e5}
  .stock-page .stock-action.cancel{color:#e11d48}
  .stock-page .transfer-date-filter{max-width:100%}
  .stock-page .transfer-table select,.stock-page .transfer-table input{min-width:150px}
  @media(max-width:575.98px){.stock-page .page-actions,.stock-page .page-actions .btn{width:100%}.stock-page .filter-form>*{width:100%}}
</style>
<main class="content stock-page" id="main-content">
  @php($totalQuantityDisplay = rtrim(rtrim((string) $totalQuantity, '0'), '.') ?: '0')
  <div class="page-intro anim"><div><h2>مدیریت موجودی و انتقال</h2><p>موجودی محصولات در گدام‌ها و شعبه‌ها را مشاهده و جابه‌جایی‌ها را ثبت کنید.</p></div><div class="page-actions"><button type="button" class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#createTransferModal"><i class="bi bi-arrow-left-right me-1"></i> انتقال موجودی</button></div></div>

  @if(session('success') || session('error'))
    <div class="toast-container stock-toast"><div id="stockToast" class="toast baz-toast {{ session('error') ? 'toast-error' : 'toast-success' }}" role="status" data-bs-delay="5000"><div class="toast-body"><span class="toast-ico"><i class="bi {{ session('error') ? 'bi-exclamation-lg' : 'bi-check-lg' }}"></i></span><p>{{ session('success') ?? session('error') }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div></div></div>
  @endif
  @if($errors->any())<div class="alert alert-danger alert-dismissible fade show" role="alert"><strong>لطفاً اطلاعات را بررسی کنید:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button></div>@endif

  <div class="row g-3 mb-3 anim">
    <div class="col-12 col-sm-6 col-xl-3"><div class="summary-card"><span class="summary-icon"><i class="bi bi-box-seam"></i></span><div><div class="summary-label">مجموع تعداد موجودی</div><div class="summary-value" dir="ltr">{{ $totalQuantityDisplay }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="summary-card"><span class="summary-icon"><i class="bi bi-tags"></i></span><div><div class="summary-label">نوع جنس‌های موجود</div><div class="summary-value">{{ $productCount }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="summary-card"><span class="summary-icon"><i class="bi bi-building"></i></span><div><div class="summary-label">گدام‌های دارای موجودی</div><div class="summary-value">{{ $warehouseStockCount }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="summary-card"><span class="summary-icon"><i class="bi bi-shop"></i></span><div><div class="summary-label">شعبه‌های دارای موجودی</div><div class="summary-value">{{ $branchStockCount }}</div></div></div></div>
  </div>

  <section class="panel anim mb-3">
    <div class="panel-head flex-wrap gap-3"><div><h3>موجودی فعلی</h3><p>تغییر موجودی فقط از طریق دریافت خرید و انتقال انجام می‌شود.</p></div>
      <form class="filter-form d-flex flex-wrap gap-2" method="GET" action="{{ route('all.stocks') }}" role="search">
        <input type="search" class="form-control" name="search" value="{{ $search }}" placeholder="جستجوی محصول یا موقعیت" aria-label="جستجوی موجودی">
        <select name="warehouse_id" class="form-select" aria-label="فیلتر گدام"><option value="">همهٔ گدام‌ها</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->warehouse_id }}" @selected((string)$selectedWarehouse === (string)$warehouse->warehouse_id)>{{ $warehouse->location }}</option>@endforeach</select>
        <select name="branch_id" class="form-select" aria-label="فیلتر شعبه"><option value="">همهٔ شعبه‌ها</option>@foreach($branches as $branch)<option value="{{ $branch->branch_id }}" @selected((string)$selectedBranch === (string)$branch->branch_id)>{{ $branch->name }}</option>@endforeach</select>
        <select name="transfer_status" class="form-select" aria-label="فیلتر وضعیت انتقال"><option value="">همهٔ وضعیت‌های انتقال</option><option value="completed" @selected($selectedTransferStatus==='completed')>تکمیل‌شده</option><option value="cancelled" @selected($selectedTransferStatus==='cancelled')>لغوشده</option></select>
        <select name="transfer_location_type" class="form-select" aria-label="فیلتر نوع موقعیت انتقال"><option value="">همهٔ موقعیت‌های انتقال</option><option value="warehouse" @selected($selectedTransferLocationType==='warehouse')>شامل گدام</option><option value="branch" @selected($selectedTransferLocationType==='branch')>شامل شعبه</option></select>
        <button class="btn btn-soft" type="submit"><i class="bi bi-search"></i> جستجو</button>
      </form>
    </div>
    <div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>محصول</th><th>موقعیت</th><th class="quantity-heading">تعداد</th><th>وضعیت موجودی</th><th>جزئیات</th></tr></thead><tbody>
      @forelse($stocks as $stock)
        @php($locationName = $stock->warehouse?->location ?? ($stock->branch?->name ?? 'موقعیت حذف‌شده'))
        @php($locationType = $stock->warehouse_id ? 'گدام' : 'شعبه')
        @php($hasQuantity = preg_match('/[1-9]/', (string) $stock->quantity) === 1)
        <tr><td><strong>{{ $stock->product?->name ?? 'محصول حذف‌شده' }}</strong><small class="d-block text-muted">شناسه: {{ $stock->product_id }}</small></td><td><span class="location-value"><span class="badge {{ $stock->warehouse_id ? 'text-bg-primary' : 'text-bg-info' }}">{{ $locationType }}</span><span class="location-name">{{ $locationName }}</span></span></td><td class="quantity-cell"><span class="quantity-number">{{ $stock->quantity }}</span></td><td><span class="badge {{ $hasQuantity ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $hasQuantity ? 'موجود' : 'ناموجود' }}</span></td><td><button type="button" class="stock-action" data-bs-toggle="modal" data-bs-target="#stockDetailsModal" data-product="{{ $stock->product?->name ?? 'محصول حذف‌شده' }}" data-product-id="{{ $stock->product_id }}" data-location="{{ $locationType }}: {{ $locationName }}" data-quantity="{{ $stock->quantity }}" data-updated="{{ $stock->updated_at?->format('Y/m/d H:i') }}" aria-label="مشاهدهٔ جزئیات موجودی"><i class="bi bi-eye"></i></button></td></tr>
      @empty<tr><td colspan="5" class="text-center py-4">موجودی‌ای برای نمایش ثبت نشده است.</td></tr>@endforelse
    </tbody></table></div>
    @if($stocks->hasPages())<div class="p-3">{{ $stocks->links() }}</div>@endif
  </section>

  <section class="panel anim">
    <div class="panel-head"><div><h3>تاریخچهٔ انتقال موجودی</h3><p>تعداد انتقال‌ها: {{ $transfers->total() }}</p></div></div>
    <div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>شناسه</th><th>محصول</th><th>از موقعیت</th><th>به موقعیت</th><th class="quantity-heading">تعداد</th><th>تاریخ</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>
      @forelse($transfers as $transfer)
        @php($fromName = $transfer->from_location_type === 'warehouse' ? ($transfer->fromWarehouse?->location ?? 'گدام') : ($transfer->fromBranch?->name ?? 'شعبه'))
        @php($toName = $transfer->to_location_type === 'warehouse' ? ($transfer->toWarehouse?->location ?? 'گدام') : ($transfer->toBranch?->name ?? 'شعبه'))
        <tr><td>#{{ $transfer->transfer_id }}</td><td>{{ $transfer->product?->name ?? 'محصول حذف‌شده' }}</td><td><span class="location-value"><span class="badge {{ $transfer->from_location_type === 'warehouse' ? 'text-bg-primary' : 'text-bg-info' }}">{{ $transfer->from_location_type === 'warehouse' ? 'گدام' : 'شعبه' }}</span><span class="location-name">{{ $fromName }}</span></span></td><td><span class="location-value"><span class="badge {{ $transfer->to_location_type === 'warehouse' ? 'text-bg-primary' : 'text-bg-info' }}">{{ $transfer->to_location_type === 'warehouse' ? 'گدام' : 'شعبه' }}</span><span class="location-name">{{ $toName }}</span></span></td><td class="quantity-cell"><span class="quantity-number">{{ $transfer->quantity }}</span></td><td>{{ $transfer->date?->format('Y/m/d H:i') }}</td><td><span class="badge {{ $transfer->status === 'completed' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $transfer->status === 'completed' ? 'تکمیل‌شده' : 'لغوشده' }}</span></td><td><div class="d-flex gap-1">
          <button type="button" class="stock-action" data-bs-toggle="modal" data-bs-target="#transferDetailsModal" data-id="{{ $transfer->transfer_id }}" data-product="{{ $transfer->product?->name ?? 'محصول حذف‌شده' }}" data-from="{{ ($transfer->from_location_type === 'warehouse' ? 'گدام: ' : 'شعبه: ').$fromName }}" data-to="{{ ($transfer->to_location_type === 'warehouse' ? 'گدام: ' : 'شعبه: ').$toName }}" data-quantity="{{ $transfer->quantity }}" data-date="{{ $transfer->date?->format('Y/m/d H:i') }}" data-status="{{ $transfer->status === 'completed' ? 'تکمیل‌شده' : 'لغوشده' }}" data-note="{{ $transfer->note }}" aria-label="جزئیات انتقال"><i class="bi bi-eye"></i></button>
          @if($transfer->status === 'completed')
            <button type="button" class="stock-action" data-bs-toggle="modal" data-bs-target="#editTransferModal" data-id="{{ $transfer->transfer_id }}" data-action="{{ route('stock-transfers.update',$transfer->transfer_id) }}" data-product-id="{{ $transfer->product_id }}" data-quantity="{{ $transfer->quantity }}" data-from-type="{{ $transfer->from_location_type }}" data-from-id="{{ $transfer->from_location_id }}" data-to-type="{{ $transfer->to_location_type }}" data-to-id="{{ $transfer->to_location_id }}" data-date="{{ $transfer->date?->format('Y-m-d\TH:i') }}" data-note="{{ $transfer->note }}" aria-label="ویرایش انتقال"><i class="bi bi-pencil-square"></i></button>
            <form method="POST" action="{{ route('stock-transfers.cancel',$transfer->transfer_id) }}" class="cancel-transfer-form">@csrf<button type="submit" class="stock-action cancel" aria-label="لغو انتقال"><i class="bi bi-arrow-counterclockwise"></i></button></form>
          @else
            <form method="POST" action="{{ route('stock-transfers.destroy',$transfer->transfer_id) }}" class="delete-cancelled-transfer-form">@csrf @method('DELETE')<button type="submit" class="stock-action cancel" title="حذف انتقال لغوشده" aria-label="حذف انتقال لغوشده"><i class="bi bi-trash3"></i></button></form>
          @endif
        </div></td></tr>
      @empty<tr><td colspan="8" class="text-center py-4">انتقالی ثبت نشده است.</td></tr>@endforelse
    </tbody></table></div>
    @if($transfers->hasPages())<div class="p-3">{{ $transfers->links() }}</div>@endif
  </section>
</main>

<div class="modal fade" id="createTransferModal" tabindex="-1" aria-labelledby="createTransferTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><form id="createTransferForm" method="POST" action="{{ route('stock-transfers.store') }}">@csrf<input type="hidden" name="request_token" value="{{ old('request_token') ?: (string) \Illuminate\Support\Str::uuid() }}">
  <div class="modal-header"><h2 class="modal-title fs-5" id="createTransferTitle">انتقال موجودی</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div>
  <div class="modal-body"><div class="row g-3">
    <div class="col-12 col-md-6"><label class="form-label" for="transferProduct">محصول <span class="text-danger">*</span></label><select id="transferProduct" name="product_id" class="form-select" required><option value="">انتخاب محصول</option>@foreach($products as $product)<option value="{{ $product->product_id }}">{{ $product->name }}</option>@endforeach</select></div>
    <div class="col-12 col-md-6"><label class="form-label" for="transferQuantity">تعداد انتقال <span class="text-danger">*</span></label><input id="transferQuantity" name="quantity" class="form-control" type="number" min="0.001" step="0.001" required value="{{ old('quantity') }}"></div>
    <div class="col-12 col-md-6"><label class="form-label" for="transferFromType">نوع مبدأ <span class="text-danger">*</span></label><select id="transferFromType" name="from_location_type" class="form-select" required><option value="">انتخاب نوع</option><option value="warehouse" @selected(old('from_location_type')==='warehouse')>گدام</option><option value="branch" @selected(old('from_location_type')==='branch')>شعبه</option></select></div>
    <div class="col-12 col-md-6"><label class="form-label" for="transferFromId">موقعیت مبدأ <span class="text-danger">*</span></label><select id="transferFromId" name="from_location_id" class="form-select" required><option value="">ابتدا نوع مبدأ را انتخاب کنید</option></select></div>
    <div class="col-12 col-md-6"><label class="form-label" for="transferToType">نوع مقصد <span class="text-danger">*</span></label><select id="transferToType" name="to_location_type" class="form-select" required><option value="">انتخاب نوع</option><option value="warehouse" @selected(old('to_location_type')==='warehouse')>گدام</option><option value="branch" @selected(old('to_location_type')==='branch')>شعبه</option></select></div>
    <div class="col-12 col-md-6"><label class="form-label" for="transferToId">موقعیت مقصد <span class="text-danger">*</span></label><select id="transferToId" name="to_location_id" class="form-select" required><option value="">ابتدا نوع مقصد را انتخاب کنید</option></select></div>
    <div class="col-12 col-md-6"><label class="form-label" for="transferDate">تاریخ انتقال <span class="text-danger">*</span></label><input id="transferDate" name="date" type="datetime-local" class="form-control" value="{{ old('date',now()->format('Y-m-d\TH:i')) }}" required></div>
    <div class="col-12"><label class="form-label" for="transferNote">یادداشت</label><textarea id="transferNote" name="note" class="form-control" rows="3">{{ old('note') }}</textarea></div>
  </div></div><div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">انصراف</button><button type="submit" class="btn btn-gradient" id="saveTransfer">ثبت انتقال</button></div>
</form></div></div></div>

<div class="modal fade" id="editTransferModal" tabindex="-1" aria-labelledby="editTransferTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><form id="editTransferForm" method="POST">@csrf @method('PATCH')<input type="hidden" name="transfer_id" id="editTransferId">
  <div class="modal-header"><h2 class="modal-title fs-5" id="editTransferTitle">ویرایش انتقال موجودی</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div>
  <div class="modal-body"><p class="text-muted small">با تغییر محصول، مبدأ، مقصد یا تعداد، موجودی هر دو موقعیت به‌صورت امن دوباره محاسبه می‌شود.</p><div class="row g-3">
    <div class="col-12 col-md-6"><label class="form-label" for="editTransferProduct">محصول <span class="text-danger">*</span></label><select id="editTransferProduct" name="product_id" class="form-select" required><option value="">انتخاب محصول</option>@foreach($products as $product)<option value="{{ $product->product_id }}">{{ $product->name }}</option>@endforeach</select></div>
    <div class="col-12 col-md-6"><label class="form-label" for="editTransferQuantity">تعداد انتقال <span class="text-danger">*</span></label><input id="editTransferQuantity" name="quantity" class="form-control" type="number" min="0.001" step="0.001" required></div>
    <div class="col-12 col-md-6"><label class="form-label" for="editTransferFromType">نوع مبدأ <span class="text-danger">*</span></label><select id="editTransferFromType" name="from_location_type" class="form-select" required><option value="">انتخاب نوع</option><option value="warehouse">گدام</option><option value="branch">شعبه</option></select></div>
    <div class="col-12 col-md-6"><label class="form-label" for="editTransferFromId">موقعیت مبدأ <span class="text-danger">*</span></label><select id="editTransferFromId" name="from_location_id" class="form-select" required><option value="">ابتدا نوع مبدأ را انتخاب کنید</option></select></div>
    <div class="col-12 col-md-6"><label class="form-label" for="editTransferToType">نوع مقصد <span class="text-danger">*</span></label><select id="editTransferToType" name="to_location_type" class="form-select" required><option value="">انتخاب نوع</option><option value="warehouse">گدام</option><option value="branch">شعبه</option></select></div>
    <div class="col-12 col-md-6"><label class="form-label" for="editTransferToId">موقعیت مقصد <span class="text-danger">*</span></label><select id="editTransferToId" name="to_location_id" class="form-select" required><option value="">ابتدا نوع مقصد را انتخاب کنید</option></select></div>
    <div class="col-12 col-md-6"><label class="form-label" for="editTransferDate">تاریخ انتقال <span class="text-danger">*</span></label><input id="editTransferDate" name="date" type="datetime-local" class="form-control" required></div>
    <div class="col-12"><label class="form-label" for="editTransferNote">یادداشت</label><textarea id="editTransferNote" name="note" class="form-control" rows="3"></textarea></div>
  </div></div>
  <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">انصراف</button><button type="submit" class="btn btn-gradient" id="saveTransferEdit">ذخیرهٔ تغییرات</button></div>
</form></div></div></div>

<div class="modal fade" id="stockDetailsModal" tabindex="-1" aria-labelledby="stockDetailsTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="stockDetailsTitle">جزئیات موجودی</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div><div class="modal-body"><dl class="row mb-0"><dt class="col-5 mb-2">محصول</dt><dd class="col-7" id="detailStockProduct"></dd><dt class="col-5 mb-2">شناسهٔ محصول</dt><dd class="col-7" id="detailStockProductId"></dd><dt class="col-5 mb-2">موقعیت</dt><dd class="col-7" id="detailStockLocation"></dd><dt class="col-5 mb-2">تعداد</dt><dd class="col-7" id="detailStockQuantity" dir="ltr"></dd><dt class="col-5">آخرین به‌روزرسانی</dt><dd class="col-7" id="detailStockUpdated"></dd></dl></div></div></div></div>

<div class="modal fade" id="transferDetailsModal" tabindex="-1" aria-labelledby="transferDetailsTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="transferDetailsTitle">جزئیات انتقال</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div><div class="modal-body"><dl class="row mb-0"><dt class="col-5 mb-2">شناسهٔ انتقال</dt><dd class="col-7" id="detailTransferId"></dd><dt class="col-5 mb-2">محصول</dt><dd class="col-7" id="detailTransferProduct"></dd><dt class="col-5 mb-2">مبدأ</dt><dd class="col-7" id="detailTransferFrom"></dd><dt class="col-5 mb-2">مقصد</dt><dd class="col-7" id="detailTransferTo"></dd><dt class="col-5 mb-2">تعداد</dt><dd class="col-7" id="detailTransferQuantity" dir="ltr"></dd><dt class="col-5 mb-2">تاریخ</dt><dd class="col-7" id="detailTransferDate"></dd><dt class="col-5 mb-2">وضعیت</dt><dd class="col-7" id="detailTransferStatus"></dd><dt class="col-5">یادداشت</dt><dd class="col-7 stock-note" id="detailTransferNote"></dd></dl></div></div></div></div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded',function(){
  const locationOptions={warehouse:@json($warehouses->map(fn($w)=>['id'=>$w->warehouse_id,'label'=>$w->location])->values()),branch:@json($branchOptions)};
  function fillLocations(typeSelect,targetSelect,selected=''){const type=typeSelect.value;targetSelect.innerHTML='<option value="">انتخاب موقعیت</option>';if(!type)return;(locationOptions[type]||[]).forEach(location=>{const option=document.createElement('option');option.value=location.id;option.textContent=location.label;if(String(selected)===String(location.id))option.selected=true;targetSelect.appendChild(option);});}
  const fromType=document.getElementById('transferFromType'),fromId=document.getElementById('transferFromId'),toType=document.getElementById('transferToType'),toId=document.getElementById('transferToId');
  fromType.addEventListener('change',()=>fillLocations(fromType,fromId));toType.addEventListener('change',()=>fillLocations(toType,toId));
  if(fromType.value)fillLocations(fromType,fromId,@json(old('from_location_id','')));if(toType.value)fillLocations(toType,toId,@json(old('to_location_id','')));
  const editForm=document.getElementById('editTransferForm'),editFromType=document.getElementById('editTransferFromType'),editFromId=document.getElementById('editTransferFromId'),editToType=document.getElementById('editTransferToType'),editToId=document.getElementById('editTransferToId');
  editFromType.addEventListener('change',()=>fillLocations(editFromType,editFromId));editToType.addEventListener('change',()=>fillLocations(editToType,editToId));
  document.querySelectorAll('[data-bs-target="#stockDetailsModal"]').forEach(button=>button.addEventListener('click',function(){[['detailStockProduct','product'],['detailStockProductId','productId'],['detailStockLocation','location'],['detailStockQuantity','quantity'],['detailStockUpdated','updated']].forEach(([id,key])=>document.getElementById(id).textContent=this.dataset[key]||'—');}));
  document.querySelectorAll('[data-bs-target="#transferDetailsModal"]').forEach(button=>button.addEventListener('click',function(){[['detailTransferId','id'],['detailTransferProduct','product'],['detailTransferFrom','from'],['detailTransferTo','to'],['detailTransferQuantity','quantity'],['detailTransferDate','date'],['detailTransferStatus','status'],['detailTransferNote','note']].forEach(([id,key])=>document.getElementById(id).textContent=this.dataset[key]||'—');}));
  document.querySelectorAll('[data-bs-target="#editTransferModal"]').forEach(button=>button.addEventListener('click',function(){editForm.action=this.dataset.action;document.getElementById('editTransferId').value=this.dataset.id;document.getElementById('editTransferProduct').value=this.dataset.productId;document.getElementById('editTransferQuantity').value=this.dataset.quantity;document.getElementById('editTransferDate').value=this.dataset.date;document.getElementById('editTransferNote').value=this.dataset.note||'';editFromType.value=this.dataset.fromType;fillLocations(editFromType,editFromId,this.dataset.fromId);editToType.value=this.dataset.toType;fillLocations(editToType,editToId,this.dataset.toId);}));
  editForm.addEventListener('submit',function(event){if(!this.reportValidity()){event.preventDefault();return;}const button=document.getElementById('saveTransferEdit');if(button.disabled){event.preventDefault();return;}button.disabled=true;button.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span> در حال ذخیره…';});
  document.getElementById('createTransferForm').addEventListener('submit',function(event){if(!this.reportValidity()){event.preventDefault();return;}const button=document.getElementById('saveTransfer');if(button.disabled){event.preventDefault();return;}button.disabled=true;button.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span> در حال ثبت…';});
  document.querySelectorAll('.cancel-transfer-form').forEach(form=>form.addEventListener('submit',event=>{event.preventDefault();Swal.fire({title:'لغو انتقال؟',text:'موجودی به مبدأ برمی‌گردد، اگر مقصد هنوز موجودی کافی داشته باشد.',icon:'warning',showCancelButton:true,confirmButtonText:'لغو انتقال',cancelButtonText:'بازگشت',reverseButtons:true,background:document.documentElement.dataset.bsTheme==='dark'?'#1e293b':undefined,color:document.documentElement.dataset.bsTheme==='dark'?'#f1f5f9':undefined}).then(result=>{if(result.isConfirmed)form.submit();});}));
  document.querySelectorAll('.delete-cancelled-transfer-form').forEach(form=>form.addEventListener('submit',event=>{event.preventDefault();Swal.fire({title:'حذف انتقال لغوشده؟',text:'این انتقال فقط از تاریخچه حذف می‌شود و موجودی را تغییر نمی‌دهد.',icon:'warning',showCancelButton:true,confirmButtonText:'حذف انتقال',cancelButtonText:'انصراف',reverseButtons:true,background:document.documentElement.dataset.bsTheme==='dark'?'#1e293b':undefined,color:document.documentElement.dataset.bsTheme==='dark'?'#f1f5f9':undefined}).then(result=>{if(result.isConfirmed)form.submit();});}));
  const toast=document.getElementById('stockToast');if(toast)bootstrap.Toast.getOrCreateInstance(toast).show();
  @if($errors->any())
    const oldTransferId=@json(old('transfer_id',''));
    if(oldTransferId){const editButton=document.querySelector('[data-bs-target="#editTransferModal"][data-id="'+CSS.escape(String(oldTransferId))+'"]');if(editButton){editButton.click();document.getElementById('editTransferProduct').value=@json(old('product_id',''));document.getElementById('editTransferQuantity').value=@json(old('quantity',''));editFromType.value=@json(old('from_location_type',''));fillLocations(editFromType,editFromId,@json(old('from_location_id','')));editToType.value=@json(old('to_location_type',''));fillLocations(editToType,editToId,@json(old('to_location_id','')));document.getElementById('editTransferDate').value=@json(old('date',''));document.getElementById('editTransferNote').value=@json(old('note',''));bootstrap.Modal.getOrCreateInstance(document.getElementById('editTransferModal')).show();}}
    else bootstrap.Modal.getOrCreateInstance(document.getElementById('createTransferModal')).show();
  @endif
});
</script>
@endsection
