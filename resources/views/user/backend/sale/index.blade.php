@extends('user.dashboard')
@section('page-key', 'sales')
@section('page-title', 'فروش‌ها')
@section('content')
<style>
  .sales-page .sales-toast{position:fixed;top:1rem;right:1rem;z-index:1090;width:min(380px,calc(100vw - 2rem))}
  .sales-page .summary-card{height:100%;border:1px solid var(--border);border-radius:14px;background:var(--surface);padding:1rem 1.1rem;display:flex;align-items:center;gap:.85rem}
  .sales-page .summary-icon{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:rgba(99,102,241,.12);color:#4f46e5;font-size:1.25rem;flex:none}
  .sales-page .summary-label{font-size:.85rem;color:var(--muted,#64748b)}.sales-page .summary-value{font-size:1.15rem;font-weight:700;direction:ltr;text-align:right}
  .sales-page .table-modern th,.sales-page .table-modern td{vertical-align:middle}.sales-page .sales-table{width:100%;min-width:1180px;table-layout:fixed}.sales-page .sales-table td,.sales-page .sales-table th{overflow:hidden;text-overflow:ellipsis}.sales-page .sales-table td.money,.sales-page .sales-table td:last-child{white-space:nowrap}.sales-page .money{direction:ltr;text-align:right;unicode-bidi:isolate}
  .sales-page .filter-form .form-control,.sales-page .filter-form .form-select{min-width:min(170px,100%)}
  @media(max-width:575.98px){.sales-page .page-actions,.sales-page .page-actions .btn{width:100%}.sales-page .filter-form>*{width:100%}}
</style>
<main class="content sales-page" id="main-content">
  <div class="page-intro anim"><div><h2>مدیریت فروش‌ها</h2><p>فروش به مشتریان، موجودی و قرض‌ها را پیگیری کنید.</p></div><div class="page-actions"><a href="{{ route('sales.create') }}" class="btn btn-gradient"><i class="bi bi-plus-lg me-1"></i> ثبت فروش</a></div></div>

  @if(session('success') || session('error'))<div class="toast-container sales-toast"><div id="salesToast" class="toast baz-toast {{ session('error') ? 'toast-error' : 'toast-success' }}" role="status" aria-live="polite" data-bs-delay="6000"><div class="toast-body"><span class="toast-ico"><i class="bi {{ session('error') ? 'bi-exclamation-lg' : 'bi-check-lg' }}"></i></span><p>{{ session('success') ?? session('error') }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div></div></div>@endif
  @if($errors->any())<div class="alert alert-danger alert-dismissible fade show" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button></div>@endif

  <div class="row g-3 mb-3 anim">
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon"><i class="bi bi-receipt"></i></span><div><div class="summary-label">همهٔ فروش‌ها</div><div class="summary-value">{{ number_format($saleCount) }}</div></div></div></div>
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon"><i class="bi bi-cash-coin"></i></span><div><div class="summary-label">قرض باز (USD)</div><div class="summary-value">{{ number_format((float)$dueTotalUsd,2) }} $</div></div></div></div>
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon"><i class="bi bi-currency-exchange"></i></span><div><div class="summary-label">قرض باز (AFN)</div><div class="summary-value">{{ number_format((float)$dueTotalAfn,2) }} ؋</div></div></div></div>
  </div>

  <section class="panel anim"><div class="panel-head flex-wrap gap-3"><div><h3>فهرست فروش‌ها</h3><p>نتایج: {{ $sales->total() }}</p></div>
    <form class="filter-form d-flex flex-wrap gap-2" method="GET" action="{{ route('all.sales') }}" role="search"><input type="hidden" name="per_page" value="{{ $perPage }}">
      <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="شماره، مشتری یا شعبه" aria-label="جستجوی فروش">
      <select class="form-select" name="currency" aria-label="واحد پول"><option value="">همهٔ ارزها</option><option value="USD" @selected(($filters['currency'] ?? '')==='USD')>USD</option><option value="AFN" @selected(($filters['currency'] ?? '')==='AFN')>AFN</option></select>
      <select class="form-select" name="payment" aria-label="وضعیت پرداخت"><option value="">همهٔ پرداخت‌ها</option><option value="due" @selected(($filters['payment'] ?? '')==='due')>دارای قرض</option><option value="paid" @selected(($filters['payment'] ?? '')==='paid')>تسویه‌شده</option></select>
      <button class="btn btn-soft" type="submit"><i class="bi bi-search"></i> جستجو</button>
    </form>
  </div>
  <x-table-toolbar :paginator="$sales" :per-page="$perPage" />
  <div class="table-responsive"><table class="table table-modern sales-table mb-0"><colgroup><col style="width:6%"><col style="width:12%"><col style="width:12%"><col style="width:14%"><col style="width:5%"><col style="width:10%"><col style="width:10%"><col style="width:10%"><col style="width:12%"><col style="width:9%"></colgroup><thead><tr><th scope="col">شماره</th><th scope="col">مشتری</th><th scope="col">فروشنده</th><th scope="col">تاریخ</th><th scope="col">اقلام</th><th scope="col">مجموع</th><th scope="col">پرداخت</th><th scope="col">باقی‌مانده</th><th scope="col">سود/زیان</th><th scope="col" aria-label="عملیات"></th></tr></thead><tbody>
    @forelse($sales as $sale)
      @php($currencyLabel = $sale->currency === 'USD' ? '$' : '؋')
      <tr><td>#{{ $sale->sale_id }}</td><td>{{ $sale->customer?->name ?? 'مشتری حذف‌شده' }}</td><td>{{ $sale->sellerBranch?->name ?? ($sale->sellerWarehouse?->location ?? '—') }}</td><td>{{ $sale->sale_date?->format('Y/m/d H:i') ?? '—' }}</td><td>{{ $sale->items_count }}</td><td class="money">{{ number_format((float)$sale->display_total_amount,2) }} {{ $currencyLabel }}</td><td class="money">{{ number_format((float)$sale->display_amount_paid,2) }} {{ $currencyLabel }}</td><td class="money {{ (float)$sale->display_due_amount > 0 ? 'text-danger' : 'text-success' }}">{{ number_format((float)$sale->display_due_amount,2) }} {{ $currencyLabel }}</td><td class="money {{ (float)$sale->display_profit_loss < 0 ? 'text-danger' : 'text-success' }}">{{ number_format((float)$sale->display_profit_loss,2) }} {{ $currencyLabel }}</td><td><a class="btn btn-sm btn-soft" href="{{ route('sales.show',$sale->sale_id) }}"><i class="bi bi-eye"></i> جزئیات</a></td></tr>
    @empty<tr><td colspan="10" class="text-center py-5"><div class="empty-state"><i class="bi bi-receipt"></i><strong>فروشی ثبت نشده است</strong><p>برای ثبت فروش، از دکمهٔ بالای صفحه استفاده کنید.</p></div></td></tr>@endforelse
  </tbody></table></div>
  <x-table-pagination :paginator="$sales" />
  </section>
</main>
<script>document.addEventListener('DOMContentLoaded',()=>{const toast=document.getElementById('salesToast');if(toast)bootstrap.Toast.getOrCreateInstance(toast).show();});</script>
@endsection
