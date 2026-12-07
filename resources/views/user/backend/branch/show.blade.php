@extends('user.dashboard')
@section('page-key', 'branches')
@section('page-title', 'جزئیات شعبه')
@section('content')
<style>
  .branch-detail .summary-card{height:100%;border:1px solid var(--border);border-radius:14px;background:var(--surface);padding:1rem 1.1rem;display:flex;align-items:center;gap:.85rem}
  .branch-detail .summary-icon{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:rgba(99,102,241,.12);color:#4f46e5;font-size:1.25rem;flex:none}
  .branch-detail .summary-label{font-size:.85rem;color:var(--muted,#64748b)}.branch-detail .summary-value{font-size:1.2rem;font-weight:700}
  .branch-detail .summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem}
  .branch-detail .table-modern th,.branch-detail .table-modern td{vertical-align:middle;white-space:nowrap}
  .branch-detail .detail-note{white-space:pre-wrap;overflow-wrap:anywhere}
  .branch-detail .quantity{direction:ltr;text-align:right;unicode-bidi:isolate}
</style>
<main class="content branch-detail" id="main-content">
  <div class="page-intro anim"><div><h2>{{ $branch->name }}</h2><p>{{ $branch->location }} · شناسهٔ شعبه {{ $branch->branch_id }}</p></div><div class="page-actions"><a href="{{ route('all.branches') }}" class="btn btn-soft"><i class="bi bi-arrow-right me-1"></i> بازگشت به شعبه‌ها</a></div></div>
  <div class="summary-grid mb-3 anim">
    <div class="summary-card"><span class="summary-icon"><i class="bi bi-sun"></i></span><div><div class="summary-label">انتقال‌های امروز</div><div class="summary-value">{{ number_format($transferSummary['daily']) }}</div></div></div>
    <div class="summary-card"><span class="summary-icon"><i class="bi bi-calendar-week"></i></span><div><div class="summary-label">انتقال‌های این هفته</div><div class="summary-value">{{ number_format($transferSummary['weekly']) }}</div></div></div>
    <div class="summary-card"><span class="summary-icon"><i class="bi bi-calendar-month"></i></span><div><div class="summary-label">انتقال‌های این ماه</div><div class="summary-value">{{ number_format($transferSummary['monthly']) }}</div></div></div>
    <div class="summary-card"><span class="summary-icon"><i class="bi bi-calendar3"></i></span><div><div class="summary-label">انتقال‌های امسال</div><div class="summary-value">{{ number_format($transferSummary['yearly']) }}</div></div></div>
    <div class="summary-card"><span class="summary-icon"><i class="bi bi-calendar-range"></i></span><div><div class="summary-label">بازهٔ دلخواه</div><div class="summary-value">{{ $transferSummary['custom'] === null ? '—' : number_format($transferSummary['custom']) }}</div></div></div>
  </div>
  <form method="GET" action="{{ route('branches.show',$branch->branch_id) }}" class="panel p-3 mb-3 anim">
    <div class="row g-2 align-items-end"><div class="col-12 col-md-4"><label class="form-label" for="transferFromDate">از تاریخ</label><input class="form-control" type="date" id="transferFromDate" name="from_date" value="{{ $period['from_date'] ?? '' }}" required></div><div class="col-12 col-md-4"><label class="form-label" for="transferToDate">تا تاریخ</label><input class="form-control" type="date" id="transferToDate" name="to_date" value="{{ $period['to_date'] ?? '' }}" required></div><div class="col-12 col-md-auto"><button class="btn btn-soft" type="submit"><i class="bi bi-filter me-1"></i> محاسبهٔ بازه</button></div>@if(!empty($period['from_date']) || !empty($period['to_date']))<div class="col-12 col-md-auto"><a class="btn btn-soft" href="{{ route('branches.show',$branch->branch_id) }}">پاک‌کردن بازه</a></div>@endif</div>
  </form>
  <section class="panel anim mb-3"><div class="panel-head"><div><h3>اطلاعات شعبه</h3><p>مشخصات ثبت‌شده در سیستم</p></div><button type="button" class="btn btn-soft" data-bs-toggle="modal" data-bs-target="#editBranchDetailModal"><i class="bi bi-pencil-square me-1"></i> ویرایش</button></div><div class="p-3"><dl class="row mb-0"><dt class="col-sm-3 mb-2">نام شعبه</dt><dd class="col-sm-9">{{ $branch->name }}</dd><dt class="col-sm-3 mb-2">موقعیت</dt><dd class="col-sm-9">{{ $branch->location }}</dd><dt class="col-sm-3">یادداشت</dt><dd class="col-sm-9 detail-note">{{ $branch->note ?: '—' }}</dd></dl></div></section>

  <section class="panel anim mb-3"><div class="panel-head"><div><h3>موجودی محصولات</h3><p>موجودی جاری ثبت‌شده در این شعبه · {{ $stocks->total() }} ردیف</p></div></div><div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>محصول</th><th>شناسهٔ محصول</th><th>دسته‌بندی</th><th>بارکد</th><th>قیمت واحد خرید (USD)</th><th>تعداد</th><th>به‌روزرسانی</th></tr></thead><tbody>
    @forelse($stocks as $stock)<tr><td><strong>{{ $stock->product?->name ?? 'محصول حذف‌شده' }}</strong></td><td>{{ $stock->product_id }}</td><td>{{ $stock->product?->category ?: '—' }}</td><td dir="ltr">{{ $stock->product?->barcode ?: '—' }}</td><td dir="ltr">{{ isset($purchaseUnitCostsUsd[$stock->product_id]) ? number_format((float)$purchaseUnitCostsUsd[$stock->product_id],4).' $' : '—' }}</td><td class="quantity">{{ $stock->quantity }}</td><td>{{ $stock->updated_at?->format('Y/m/d H:i') }}</td></tr>@empty<tr><td colspan="7" class="text-center py-4">در این شعبه موجودی محصول ثبت نشده است.</td></tr>@endforelse
  </tbody></table></div>@if($stocks->hasPages())<div class="p-3">{{ $stocks->links() }}</div>@endif</section>

  <section class="panel anim mb-3"><div class="panel-head"><div><h3>گدام‌های مرتبط</h3><p>گدام‌هایی که با این شعبه انتقال تکمیل‌شده داشته‌اند.</p></div></div><div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>شناسهٔ گدام</th><th>موقعیت</th><th>مجموع موجودی فعلی گدام</th><th>یادداشت</th></tr></thead><tbody>
    @forelse($relatedWarehouses as $warehouse)<tr><td>{{ $warehouse->warehouse_id }}</td><td><strong>{{ $warehouse->location }}</strong></td><td class="quantity">{{ number_format((float)($warehouse->total_quantity ?? 0),3) }}</td><td>{{ $warehouse->note ?: '—' }}</td></tr>@empty<tr><td colspan="4" class="text-center py-4">انتقال تکمیل‌شده‌ای میان این شعبه و گدامی ثبت نشده است.</td></tr>@endforelse
  </tbody></table></div></section>

  <section class="panel anim"><div class="panel-head"><div><h3>انتقال‌های اخیر</h3><p>تاریخچهٔ ورودی و خروجی این شعبه · {{ $transfers->total() }} انتقال</p></div></div><div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>شناسه</th><th>محصول</th><th>مبدأ</th><th>مقصد</th><th>تعداد</th><th>تاریخ</th><th>وضعیت</th><th>یادداشت</th></tr></thead><tbody>
    @forelse($transfers as $transfer)
      @php($fromName = $transfer->from_location_type === 'warehouse' ? ($transfer->fromWarehouse?->location ?? 'گدام حذف‌شده') : ($transfer->fromBranch?->name ?? 'شعبه حذف‌شده'))
      @php($toName = $transfer->to_location_type === 'warehouse' ? ($transfer->toWarehouse?->location ?? 'گدام حذف‌شده') : ($transfer->toBranch?->name ?? 'شعبه حذف‌شده'))
      <tr><td>#{{ $transfer->transfer_id }}</td><td>{{ $transfer->product?->name ?? 'محصول حذف‌شده' }}</td><td>{{ $transfer->from_location_type === 'warehouse' ? 'گدام: ' : 'شعبه: ' }}{{ $fromName }}</td><td>{{ $transfer->to_location_type === 'warehouse' ? 'گدام: ' : 'شعبه: ' }}{{ $toName }}</td><td class="quantity">{{ $transfer->quantity }}</td><td>{{ $transfer->date?->format('Y/m/d H:i') }}</td><td><span class="badge {{ $transfer->status === 'completed' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $transfer->status === 'completed' ? 'تکمیل‌شده' : 'لغوشده' }}</span></td><td>{{ $transfer->note ?: '—' }}</td></tr>
    @empty<tr><td colspan="8" class="text-center py-4">سابقهٔ انتقالی برای این شعبه ثبت نشده است.</td></tr>@endforelse
  </tbody></table></div>@if($transfers->hasPages())<div class="p-3">{{ $transfers->links() }}</div>@endif</section>
</main>

<div class="modal fade" id="editBranchDetailModal" tabindex="-1" aria-labelledby="editBranchDetailTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('branches.update',$branch->branch_id) }}">@csrf @method('PATCH')<div class="modal-header"><h2 class="modal-title fs-5" id="editBranchDetailTitle">ویرایش شعبه</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div><div class="modal-body"><div class="mb-3"><label for="detailBranchName" class="form-label">نام شعبه</label><input id="detailBranchName" name="name" class="form-control" value="{{ $branch->name }}" maxlength="255" required></div><div class="mb-3"><label for="detailBranchLocation" class="form-label">موقعیت</label><input id="detailBranchLocation" name="location" class="form-control" value="{{ $branch->location }}" maxlength="255" required></div><div><label for="detailBranchNote" class="form-label">یادداشت</label><textarea id="detailBranchNote" name="note" class="form-control" rows="3" maxlength="5000">{{ $branch->note }}</textarea></div></div><div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">انصراف</button><button class="btn btn-gradient" type="submit">ذخیرهٔ تغییرات</button></div></form></div></div></div>
@endsection
