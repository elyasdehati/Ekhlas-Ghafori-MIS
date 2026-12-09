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
  <section class="panel anim mb-3"><div class="panel-head"><div><h3>اطلاعات شعبه</h3><p>مشخصات ثبت‌شده در سیستم</p></div><button type="button" class="btn btn-soft" data-bs-toggle="modal" data-bs-target="#editBranchDetailModal"><i class="bi bi-pencil-square me-1"></i> ویرایش</button></div><div class="p-3"><dl class="row mb-0"><dt class="col-sm-3 mb-2">نام شعبه</dt><dd class="col-sm-9">{{ $branch->name }}</dd><dt class="col-sm-3 mb-2">موقعیت</dt><dd class="col-sm-9">{{ $branch->location }}</dd><dt class="col-sm-3">یادداشت</dt><dd class="col-sm-9 detail-note">{{ $branch->note ?: '—' }}</dd></dl></div></section>

  <section class="panel anim"><div class="panel-head"><div><h3>انتقال‌های اخیر</h3><p>تاریخچهٔ ورودی و خروجی این شعبه · {{ $transfers->total() }} انتقال</p></div></div>
    <form method="GET" action="{{ route('branches.show',$branch->branch_id) }}" class="px-3 pb-3"><input type="hidden" name="per_page" value="{{ $perPage }}">
      <div class="row g-2 align-items-end">
        <div class="col-12 col-sm-5 col-md-3"><label class="form-label" for="transferPeriod">بازهٔ انتقال‌ها</label><select class="form-select form-select-sm" id="transferPeriod" name="period"><option value="all" @selected($periodKey === 'all')>همهٔ انتقال‌ها</option><option value="daily" @selected($periodKey === 'daily')>روزانه</option><option value="weekly" @selected($periodKey === 'weekly')>هفته‌وار</option><option value="monthly" @selected($periodKey === 'monthly')>ماهوار</option><option value="yearly" @selected($periodKey === 'yearly')>سالانه</option><option value="custom" @selected($periodKey === 'custom')>بازهٔ دلخواه</option></select></div>
        <div class="col-6 col-sm-3 col-md-2 transfer-custom-date"><label class="form-label" for="transferFromDate">از تاریخ</label><input class="form-control form-control-sm" type="date" id="transferFromDate" name="from_date" value="{{ $period['from_date'] ?? '' }}"></div>
        <div class="col-6 col-sm-3 col-md-2 transfer-custom-date"><label class="form-label" for="transferToDate">تا تاریخ</label><input class="form-control form-control-sm" type="date" id="transferToDate" name="to_date" value="{{ $period['to_date'] ?? '' }}"></div>
        <div class="col-12 col-sm-auto"><button class="btn btn-sm btn-soft" type="submit"><i class="bi bi-filter me-1"></i> نمایش</button></div>
      </div>
    </form>
    <x-table-toolbar :paginator="$transfers" :per-page="$perPage" page-name="transfers_page" /><div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>شناسه</th><th>محصول</th><th>مبدأ</th><th>مقصد</th><th>تعداد</th><th>تاریخ</th><th>وضعیت</th><th>یادداشت</th></tr></thead><tbody>
    @forelse($transfers as $transfer)
      @php($fromName = $transfer->from_location_type === 'warehouse' ? ($transfer->fromWarehouse?->location ?? 'گدام حذف‌شده') : ($transfer->fromBranch?->name ?? 'شعبه حذف‌شده'))
      @php($toName = $transfer->to_location_type === 'warehouse' ? ($transfer->toWarehouse?->location ?? 'گدام حذف‌شده') : ($transfer->toBranch?->name ?? 'شعبه حذف‌شده'))
      <tr><td>#{{ $transfer->transfer_id }}</td><td>{{ $transfer->product?->name ?? 'محصول حذف‌شده' }}</td><td>{{ $transfer->from_location_type === 'warehouse' ? 'گدام: ' : 'شعبه: ' }}{{ $fromName }}</td><td>{{ $transfer->to_location_type === 'warehouse' ? 'گدام: ' : 'شعبه: ' }}{{ $toName }}</td><td class="quantity">{{ $transfer->quantity }}</td><td>{{ $transfer->date?->format('Y/m/d H:i') }}</td><td><span class="badge {{ $transfer->status === 'completed' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $transfer->status === 'completed' ? 'تکمیل‌شده' : 'لغوشده' }}</span></td><td class="table-clip" title="{{ $transfer->note }}">{{ $transfer->note ?: '—' }}</td></tr>
    @empty<tr><td colspan="8" class="text-center py-4">سابقهٔ انتقالی برای این شعبه ثبت نشده است.</td></tr>@endforelse
  </tbody></table></div><x-table-pagination :paginator="$transfers" /></section>
</main>

<script>
  (() => {
    const period = document.getElementById('transferPeriod');
    const dateFields = [...document.querySelectorAll('.transfer-custom-date')];
    const dateInputs = dateFields.map(field => field.querySelector('input'));
    function updateCustomDates() {
      const isCustom = period.value === 'custom';
      dateFields.forEach(field => field.classList.toggle('d-none', !isCustom));
      dateInputs.forEach(input => {
        input.required = isCustom;
        input.disabled = !isCustom;
      });
    }
    period.addEventListener('change', updateCustomDates);
    updateCustomDates();
  })();
</script>

<div class="modal fade" id="editBranchDetailModal" tabindex="-1" aria-labelledby="editBranchDetailTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('branches.update',$branch->branch_id) }}">@csrf @method('PATCH')<div class="modal-header"><h2 class="modal-title fs-5" id="editBranchDetailTitle">ویرایش شعبه</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div><div class="modal-body"><div class="mb-3"><label for="detailBranchName" class="form-label">نام شعبه</label><input id="detailBranchName" name="name" class="form-control" value="{{ $branch->name }}" maxlength="255" required></div><div class="mb-3"><label for="detailBranchLocation" class="form-label">موقعیت</label><input id="detailBranchLocation" name="location" class="form-control" value="{{ $branch->location }}" maxlength="255" required></div><div><label for="detailBranchNote" class="form-label">یادداشت</label><textarea id="detailBranchNote" name="note" class="form-control" rows="3" maxlength="5000">{{ $branch->note }}</textarea></div></div><div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">انصراف</button><button class="btn btn-gradient" type="submit">ذخیرهٔ تغییرات</button></div></form></div></div></div>
@endsection
