@extends('user.dashboard')
@section('page-key', 'dues')
@section('page-title', 'قرض‌ها')
@section('content')
<style>
  .dues-page .due-toast{position:fixed;top:1rem;right:1rem;z-index:1090;width:min(390px,calc(100vw - 2rem))}
  .dues-page .summary-card{height:100%;border:1px solid var(--border);border-radius:14px;background:var(--surface);padding:1rem 1.1rem;display:flex;align-items:center;gap:.85rem}
  .dues-page .summary-icon{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:rgba(99,102,241,.12);color:#4f46e5;font-size:1.2rem;flex:none}
  .dues-page .table-modern th,.dues-page .table-modern td{vertical-align:middle;white-space:nowrap}
  .dues-page .filter-form .form-control{min-width:min(230px,100%)}
  @media(max-width:575.98px){.dues-page .page-actions,.dues-page .page-actions .btn{width:100%}.dues-page .filter-form>*{width:100%}}
</style>
<main class="content dues-page" id="main-content">
  <div class="page-intro anim"><div><h2>مدیریت قرض‌ها</h2><p>قرض فروش محصولات، قرض شعبه‌ها و قرض‌های متفرقه جداگانه پیگیری می‌شوند.</p></div><div class="page-actions"><button type="button" class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#createOtherDueModal"><i class="bi bi-plus-lg me-1"></i> ثبت قرض متفرقه</button></div></div>
  @if(session('success') || session('error'))<div class="toast-container due-toast"><div id="dueToast" class="toast baz-toast {{ session('error')?'toast-error':'toast-success' }}" role="status" aria-live="polite" data-bs-delay="6000"><div class="toast-body"><span class="toast-ico"><i class="bi {{ session('error')?'bi-exclamation-lg':'bi-check-lg' }}"></i></span><p>{{ session('success') ?? session('error') }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div></div></div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

  <form class="panel p-3 mb-3 d-flex flex-wrap align-items-end gap-2" method="GET" action="{{ route('all.dues') }}" id="duesDateFilter">
    <input type="hidden" name="per_page" value="{{ $perPage }}">
    @if($search)<input type="hidden" name="search" value="{{ $search }}">@endif
    <div><label class="form-label mb-1" for="duesPeriod">بازهٔ زمانی تمام قرض‌ها</label><select class="form-select form-select-sm due-period-select" id="duesPeriod" name="period"><option value="" @selected(($period['period'] ?? '')==='')>همهٔ تاریخ‌ها</option><option value="daily" @selected(($period['period'] ?? '')==='daily')>امروز</option><option value="weekly" @selected(($period['period'] ?? '')==='weekly')>هفته‌وار</option><option value="monthly" @selected(($period['period'] ?? '')==='monthly')>ماه‌وار</option><option value="yearly" @selected(($period['period'] ?? '')==='yearly')>سالانه</option><option value="custom" @selected(($period['period'] ?? '')==='custom')>بازهٔ دلخواه</option></select></div>
    <input class="form-control form-control-sm due-custom-date {{ ($period['period'] ?? '')==='custom' ? '' : 'd-none' }}" type="date" name="from_date" value="{{ $period['from_date'] ?? '' }}" aria-label="از تاریخ">
    <input class="form-control form-control-sm due-custom-date {{ ($period['period'] ?? '')==='custom' ? '' : 'd-none' }}" type="date" name="to_date" value="{{ $period['to_date'] ?? '' }}" aria-label="تا تاریخ">
    <button class="btn btn-sm btn-soft due-custom-date {{ ($period['period'] ?? '')==='custom' ? '' : 'd-none' }}" type="submit">نمایش</button>
  </form>

  <div class="row g-3 mb-3 anim">
    <div class="col-12 col-md-6 col-xl-3"><div class="summary-card"><span class="summary-icon"><i class="bi bi-cart-dash"></i></span><div><div class="summary-label">قرض فروش محصولات · {{ $productDueCount }}</div><div class="fw-bold">{{ number_format((float)$productDueUsd,2) }} $ · {{ number_format((float)$productDueAfn,2) }} ؋</div></div></div></div>
    <div class="col-12 col-md-6 col-xl-3"><div class="summary-card"><span class="summary-icon"><i class="bi bi-shop"></i></span><div><div class="summary-label">قرض شعبه‌ها · {{ $branchDueCount }}</div><div class="fw-bold">{{ number_format((float)$branchDueUsd,2) }} $ · {{ number_format((float)$branchDueAfn,2) }} ؋</div></div></div></div>
    <div class="col-12 col-md-6 col-xl-3"><div class="summary-card"><span class="summary-icon"><i class="bi bi-truck"></i></span><div><div class="summary-label">قرض خریدها · {{ $purchaseDueCount }}</div><div class="fw-bold">{{ number_format((float)$purchaseDueUsd,2) }} $ · {{ number_format((float)$purchaseDueAfn,2) }} ؋</div></div></div></div>
    <div class="col-12 col-md-6 col-xl-3"><div class="summary-card"><span class="summary-icon"><i class="bi bi-wallet2"></i></span><div><div class="summary-label">قرض‌های متفرقه · {{ $otherDueCount }}</div><div class="fw-bold">{{ number_format((float)$otherDueUsd,2) }} $ · {{ number_format((float)$otherDueAfn,2) }} ؋</div></div></div></div>
  </div>
  <section class="panel anim mb-3"><div class="panel-head flex-wrap gap-3"><div><h3>قرض از فروش محصولات به مشتریان</h3><p>از فروش‌های ثبت‌شده به مشتری‌ها · {{ $productDues->total() }} قرض باز</p></div><form class="filter-form d-flex gap-2" method="GET" action="{{ route('all.dues') }}"><input type="hidden" name="per_page" value="{{ $perPage }}"><input type="hidden" name="period" value="{{ $period['period'] ?? '' }}"><input type="hidden" name="from_date" value="{{ $period['from_date'] ?? '' }}"><input type="hidden" name="to_date" value="{{ $period['to_date'] ?? '' }}"><input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="جستجوی شماره فروش یا مشتری"><button class="btn btn-soft" type="submit"><i class="bi bi-search"></i></button>@if($search)<a href="{{ route('all.dues', array_filter(['period'=>$period['period'] ?? null,'from_date'=>$period['from_date'] ?? null,'to_date'=>$period['to_date'] ?? null,'per_page'=>$perPage])) }}" class="btn btn-soft">پاک‌کردن</a>@endif</form></div>
    <x-table-toolbar :paginator="$productDues" :per-page="$perPage" page-name="product_dues_page" />
    <div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th scope="col">فروش</th><th scope="col">مشتری</th><th scope="col">تاریخ</th><th scope="col">مجموع فروش</th><th scope="col">پرداخت‌شده</th><th scope="col">باقی‌مانده</th><th scope="col">عملیات</th></tr></thead><tbody>
      @forelse($productDues as $sale)
        @php($symbol = $sale->currency === 'USD' ? '$' : '؋')
        <tr>
          <td>#{{ $sale->sale_id }}</td>
          <td>{{ $sale->customer?->name ?? 'مشتری حذف‌شده' }}</td>
          <td>{{ $sale->sale_date?->format('Y/m/d H:i') }}</td>
          <td dir="ltr">{{ number_format((float) $sale->display_total_amount, 2) }} {{ $symbol }}</td>
          <td dir="ltr">{{ number_format((float) $sale->display_amount_paid, 2) }} {{ $symbol }}</td>
          <td class="text-danger fw-semibold" dir="ltr">{{ number_format((float) $sale->display_due_amount, 2) }} {{ $symbol }}</td>
          <td><a class="btn btn-sm btn-soft" href="{{ route('sales.show', $sale->sale_id) }}">جزئیات / پرداخت</a></td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center py-4">قرض باز از فروش محصولات وجود ندارد.</td></tr>
      @endforelse
    </tbody><tfoot><tr class="fw-bold"><td colspan="3">مجموع ({{ number_format($productDueTotals->sum('records_count')) }} قرض)</td><td>@foreach(['USD'=>'$','AFN'=>'؋'] as $code=>$symbol)<div dir="ltr">{{ number_format((float)($productDueTotals->get($code)?->total_amount ?? 0),2) }} {{ $symbol }}</div>@endforeach</td><td>@foreach(['USD'=>'$','AFN'=>'؋'] as $code=>$symbol)<div dir="ltr">{{ number_format((float)($productDueTotals->get($code)?->amount_paid ?? 0),2) }} {{ $symbol }}</div>@endforeach</td><td>@foreach(['USD'=>'$','AFN'=>'؋'] as $code=>$symbol)<div dir="ltr">{{ number_format((float)($productDueTotals->get($code)?->due_amount ?? 0),2) }} {{ $symbol }}</div>@endforeach</td><td>—</td></tr></tfoot></table></div><x-table-pagination :paginator="$productDues" />
  </section>

  <section class="panel anim mb-3"><div class="panel-head"><div><h3>پرداختنی خریدها</h3><p>ماندهٔ بدهی به تأمین‌کننده‌ها از خریدهای ثبت‌شده · {{ $purchaseDues->total() }} خرید باز</p></div></div><x-table-toolbar :paginator="$purchaseDues" :per-page="$perPage" page-name="purchase_dues_page" />
    <div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th scope="col">خرید</th><th scope="col">تأمین‌کننده</th><th scope="col">تاریخ</th><th scope="col">مبلغ کل</th><th scope="col">پرداخت‌شده</th><th scope="col">باقی‌مانده</th><th scope="col">عملیات</th></tr></thead><tbody>
      @forelse($purchaseDues as $purchase)
        <tr>
          <td>#{{ $purchase->purchase_id }}</td>
          <td>{{ $purchase->supplier?->name ?? 'تأمین‌کننده حذف‌شده' }}</td>
          <td>{{ $purchase->date?->format('Y/m/d') }}</td>
          <td dir="ltr">{{ number_format((float) $purchase->total_cost, 2) }} {{ $purchase->currency ?? 'USD' }}</td>
          <td dir="ltr">{{ number_format((float) $purchase->amount_paid, 2) }} {{ $purchase->currency ?? 'USD' }}</td>
          <td class="text-danger fw-semibold" dir="ltr">{{ number_format(max(0, (float) $purchase->total_cost - (float) $purchase->amount_paid), 2) }} {{ $purchase->currency ?? 'USD' }}</td>
          <td><a class="btn btn-sm btn-soft" href="{{ route('purchases.show', $purchase->purchase_id) }}">جزئیات / پرداخت</a></td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center py-4">پرداختنی باز از خریدها وجود ندارد.</td></tr>
      @endforelse
    </tbody><tfoot><tr class="fw-bold"><td colspan="3">مجموع ({{ number_format((int)$purchaseDueTotals->sum('records_count')) }} خرید)</td><td>@foreach(['USD'=>'$','AFN'=>'؋'] as $code=>$symbol)<div dir="ltr">{{ number_format((float)($purchaseDueTotals->get($code)?->total_amount ?? 0),2) }} {{ $symbol }}</div>@endforeach</td><td>@foreach(['USD'=>'$','AFN'=>'؋'] as $code=>$symbol)<div dir="ltr">{{ number_format((float)($purchaseDueTotals->get($code)?->amount_paid ?? 0),2) }} {{ $symbol }}</div>@endforeach</td><td>@foreach(['USD'=>'$','AFN'=>'؋'] as $code=>$symbol)<div dir="ltr">{{ number_format((float)($purchaseDueTotals->get($code)?->due_amount ?? 0),2) }} {{ $symbol }}</div>@endforeach</td><td>—</td></tr></tfoot></table></div><x-table-pagination :paginator="$purchaseDues" />
  </section>

  <section class="panel anim mb-3"><div class="panel-head"><div><h3>قرض شعبه‌ها</h3><p>از فروش‌های شعبه‌ای ثبت‌شده در انتقال موجودی · {{ $branchDues->total() }} قرض باز</p></div></div><x-table-toolbar :paginator="$branchDues" :per-page="$perPage" page-name="branch_dues_page" />
    <div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th scope="col">فروش</th><th scope="col">شعبهٔ خریدار</th><th scope="col">تاریخ</th><th scope="col">مجموع فروش</th><th scope="col">پرداخت‌شده</th><th scope="col">باقی‌مانده</th><th scope="col">عملیات</th></tr></thead><tbody>
      @forelse($branchDues as $sale)
        @php($symbol = $sale->currency === 'USD' ? '$' : '؋')
        <tr>
          <td>#{{ $sale->sale_id }}</td>
          <td>{{ $sale->buyerBranch?->name ?? 'شعبه حذف‌شده' }}</td>
          <td>{{ $sale->sale_date?->format('Y/m/d H:i') }}</td>
          <td dir="ltr">{{ number_format((float) $sale->display_total_amount, 2) }} {{ $symbol }}</td>
          <td  dir="ltr">{{ number_format((float) $sale->display_amount_paid, 2) }} {{ $symbol }}</td>
          <td class="text-danger fw-semibold" dir="ltr">{{ number_format((float) $sale->display_due_amount, 2) }} {{ $symbol }}</td>
          <td><a class="btn btn-sm btn-soft" href="{{ route('sales.show', $sale->sale_id) }}">جزئیات / پرداخت</a></td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center py-4">قرض باز از فروش به شعبه‌ها وجود ندارد.</td></tr>
      @endforelse
    </tbody><tfoot><tr class="fw-bold"><td colspan="3">مجموع ({{ number_format($branchDueTotals->sum('records_count')) }} قرض)</td><td>@foreach(['USD'=>'$','AFN'=>'؋'] as $code=>$symbol)<div dir="ltr">{{ number_format((float)($branchDueTotals->get($code)?->total_amount ?? 0),2) }} {{ $symbol }}</div>@endforeach</td><td>@foreach(['USD'=>'$','AFN'=>'؋'] as $code=>$symbol)<div dir="ltr">{{ number_format((float)($branchDueTotals->get($code)?->amount_paid ?? 0),2) }} {{ $symbol }}</div>@endforeach</td><td>@foreach(['USD'=>'$','AFN'=>'؋'] as $code=>$symbol)<div dir="ltr">{{ number_format((float)($branchDueTotals->get($code)?->due_amount ?? 0),2) }} {{ $symbol }}</div>@endforeach</td><td>—</td></tr></tfoot></table></div><x-table-pagination :paginator="$branchDues" />
  </section>

  <section class="panel anim"><div class="panel-head"><div><h3>قرض‌های متفرقه</h3><p>قرض‌های ثبت‌شده خارج از فروش محصولات و شعبه‌ها · {{ $otherDues->total() }} قرض باز</p></div></div><x-table-toolbar :paginator="$otherDues" :per-page="$perPage" page-name="other_dues_page" />
    <div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th scope="col">عنوان</th><th scope="col">بدهکار</th><th scope="col">تاریخ قرض‌دادن</th><th scope="col">مبلغ کل</th><th scope="col">پرداخت‌شده</th><th scope="col">باقی‌مانده</th><th scope="col">عملیات</th></tr></thead><tbody>
      @forelse($otherDues as $due)
        @php($symbol = $due->currency === 'USD' ? '$' : '؋')
        <tr>
          <td>{{ $due->title }}</td>
          <td>{{ $due->debtor_name }}</td>
          <td>{{ $due->loan_date?->format('Y/m/d') ?? '—' }}</td>
          <td dir="ltr">{{ number_format((float) $due->amount, 2) }} {{ $symbol }}</td>
          <td dir="ltr">{{ number_format((float) $due->amount_paid, 2) }} {{ $symbol }}</td>
          <td class="{{ (float) $due->due_amount > 0 ? 'text-danger' : 'text-success' }}" dir="ltr">{{ number_format((float) $due->due_amount, 2) }} {{ $symbol }}</td>
          <td><a class="btn btn-sm btn-soft" href="{{ route('dues.show', $due->id) }}"><i class="bi bi-eye"></i> جزئیات</a></td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center py-4">قرض متفرقه‌ای ثبت نشده است.</td></tr>
      @endforelse
    </tbody><tfoot><tr class="fw-bold"><td colspan="3">مجموع ({{ number_format($otherDueTotals->sum('records_count')) }} قرض)</td><td>@foreach(['USD'=>'$','AFN'=>'؋'] as $code=>$symbol)<div>{{ number_format((float)($otherDueTotals->get($code)?->total_amount ?? 0),2) }} {{ $symbol }}</div>@endforeach</td><td>@foreach(['USD'=>'$','AFN'=>'؋'] as $code=>$symbol)<div>{{ number_format((float)($otherDueTotals->get($code)?->amount_paid ?? 0),2) }} {{ $symbol }}</div>@endforeach</td><td>@foreach(['USD'=>'$','AFN'=>'؋'] as $code=>$symbol)<div>{{ number_format((float)($otherDueTotals->get($code)?->due_amount ?? 0),2) }} {{ $symbol }}</div>@endforeach</td><td>—</td></tr></tfoot></table></div><x-table-pagination :paginator="$otherDues" />
  </section>
</main>
<div class="modal fade" id="createOtherDueModal" tabindex="-1" aria-labelledby="createOtherDueModalTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
  <div class="modal-header"><h2 class="modal-title fs-5" id="createOtherDueModalTitle">ثبت قرض متفرقه</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div>
  <form method="POST" action="{{ route('dues.store') }}" class="modal-body">
    @csrf
    <div class="row g-3">@include('user.backend.due._form-fields', ['due' => null, 'paymentAccounts' => $paymentAccounts, 'modal' => true])</div>
  </form>
</div></div></div>
<script>document.addEventListener('DOMContentLoaded',()=>{const toast=document.getElementById('dueToast');if(toast)bootstrap.Toast.getOrCreateInstance(toast).show();const form=document.getElementById('duesDateFilter');const period=form?.querySelector('.due-period-select');const customFields=form?.querySelectorAll('.due-custom-date');period?.addEventListener('change',()=>{const custom=period.value==='custom';customFields.forEach(input=>input.classList.toggle('d-none',!custom));if(!custom)form.submit();});@if($errors->has('title')||$errors->has('debtor_name')||$errors->has('currency')||$errors->has('amount')||$errors->has('payment_account_id')||$errors->has('loan_date')||$errors->has('note'))bootstrap.Modal.getOrCreateInstance(document.getElementById('createOtherDueModal')).show();@endif});</script>
@endsection
