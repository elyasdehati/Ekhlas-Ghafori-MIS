@extends('user.dashboard')
@section('page-key', 'dues')
@section('page-title', 'قرض‌ها')
@section('content')
<style>
  .dues-page .due-toast{position:fixed;top:1rem;right:1rem;z-index:1090;width:min(390px,calc(100vw - 2rem))}
  .dues-page .summary-card{height:100%;border:1px solid var(--border);border-radius:14px;background:var(--surface);padding:1rem 1.1rem;display:flex;align-items:center;gap:.85rem}
  .dues-page .summary-icon{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:rgba(99,102,241,.12);color:#4f46e5;font-size:1.2rem;flex:none}
  .dues-page .table-modern th,.dues-page .table-modern td{vertical-align:middle}.dues-page .dues-table{width:100%;min-width:900px;table-layout:fixed}.dues-page .dues-table th,.dues-page .dues-table td{overflow:hidden;text-overflow:ellipsis}.dues-page .dues-table td.money,.dues-page .dues-table td:last-child{white-space:nowrap}.dues-page .money{direction:ltr;text-align:right;unicode-bidi:isolate}
  .dues-page .filter-form .form-control{min-width:min(230px,100%)}
  @media(max-width:575.98px){.dues-page .page-actions,.dues-page .page-actions .btn{width:100%}.dues-page .filter-form>*{width:100%}}
</style>
<main class="content dues-page" id="main-content">
  <div class="page-intro anim"><div><h2>مدیریت قرض‌ها</h2><p>قرض فروش محصولات، قرض شعبه‌ها و قرض‌های متفرقه جداگانه پیگیری می‌شوند.</p></div><div class="page-actions"><a href="{{ route('dues.create') }}" class="btn btn-gradient"><i class="bi bi-plus-lg me-1"></i> ثبت قرض متفرقه</a></div></div>
  @if(session('success') || session('error'))<div class="toast-container due-toast"><div id="dueToast" class="toast baz-toast {{ session('error')?'toast-error':'toast-success' }}" role="status" aria-live="polite" data-bs-delay="6000"><div class="toast-body"><span class="toast-ico"><i class="bi {{ session('error')?'bi-exclamation-lg':'bi-check-lg' }}"></i></span><p>{{ session('success') ?? session('error') }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div></div></div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

  <div class="row g-3 mb-3 anim">
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon"><i class="bi bi-cart-dash"></i></span><div><div class="summary-label">قرض فروش محصولات · {{ $productDueCount }}</div><div class="fw-bold">{{ number_format((float)$productDueUsd,2) }} $ · {{ number_format((float)$productDueAfn,2) }} ؋</div></div></div></div>
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon"><i class="bi bi-shop"></i></span><div><div class="summary-label">قرض شعبه‌ها · {{ $branchDueCount }}</div><div class="fw-bold">{{ number_format((float)$branchDueUsd,2) }} $ · {{ number_format((float)$branchDueAfn,2) }} ؋</div></div></div></div>
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon"><i class="bi bi-wallet2"></i></span><div><div class="summary-label">قرض‌های متفرقه · {{ $otherDueCount }}</div><div class="fw-bold">{{ number_format((float)$otherDueUsd,2) }} $ · {{ number_format((float)$otherDueAfn,2) }} ؋</div></div></div></div>
  </div>
  <section class="panel anim mb-3"><div class="panel-head flex-wrap gap-3"><div><h3>قرض از فروش محصولات به مشتریان</h3><p>از فروش‌های ثبت‌شده به مشتری‌ها · {{ $productDues->total() }} قرض باز</p></div><form class="filter-form d-flex gap-2" method="GET" action="{{ route('all.dues') }}"><input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="جستجوی شماره فروش یا مشتری"><button class="btn btn-soft" type="submit"><i class="bi bi-search"></i></button>@if($search)<a href="{{ route('all.dues') }}" class="btn btn-soft">پاک‌کردن</a>@endif</form></div>
    <div class="table-responsive"><table class="table table-modern dues-table mb-0"><colgroup><col style="width:10%"><col style="width:20%"><col style="width:17%"><col style="width:14%"><col style="width:14%"><col style="width:14%"><col style="width:11%"></colgroup><thead><tr><th>فروش</th><th>مشتری</th><th>تاریخ</th><th>مجموع فروش</th><th>پرداخت‌شده</th><th>باقی‌مانده</th><th></th></tr></thead><tbody>
      @forelse($productDues as $sale)@php($symbol=$sale->currency==='USD'?'$':'؋')<tr><td>#{{ $sale->sale_id }}</td><td>{{ $sale->customer?->name ?? 'مشتری حذف‌شده' }}</td><td>{{ $sale->sale_date?->format('Y/m/d H:i') }}</td><td class="money">{{ number_format((float)$sale->display_total_amount,2) }} {{ $symbol }}</td><td class="money">{{ number_format((float)$sale->display_amount_paid,2) }} {{ $symbol }}</td><td class="money text-danger fw-semibold">{{ number_format((float)$sale->display_due_amount,2) }} {{ $symbol }}</td><td><a class="btn btn-sm btn-soft" href="{{ route('sales.show',$sale->sale_id) }}">جزئیات / پرداخت</a></td></tr>@empty<tr><td colspan="7" class="text-center py-4">قرض باز از فروش محصولات وجود ندارد.</td></tr>@endforelse
    </tbody></table></div>@if($productDues->hasPages())<div class="p-3">{{ $productDues->links() }}</div>@endif
  </section>

  <section class="panel anim mb-3"><div class="panel-head"><div><h3>قرض شعبه‌ها</h3><p>از فروش‌های شعبه‌ای ثبت‌شده در انتقال موجودی · {{ $branchDues->total() }} قرض باز</p></div></div>
    <div class="table-responsive"><table class="table table-modern dues-table mb-0"><colgroup><col style="width:10%"><col style="width:20%"><col style="width:17%"><col style="width:14%"><col style="width:14%"><col style="width:14%"><col style="width:11%"></colgroup><thead><tr><th>فروش</th><th>شعبهٔ خریدار</th><th>تاریخ</th><th>مجموع فروش</th><th>پرداخت‌شده</th><th>باقی‌مانده</th><th></th></tr></thead><tbody>
      @forelse($branchDues as $sale)@php($symbol=$sale->currency==='USD'?'$':'؋')<tr><td>#{{ $sale->sale_id }}</td><td>{{ $sale->buyerBranch?->name ?? 'شعبه حذف‌شده' }}</td><td>{{ $sale->sale_date?->format('Y/m/d H:i') }}</td><td class="money">{{ number_format((float)$sale->display_total_amount,2) }} {{ $symbol }}</td><td class="money">{{ number_format((float)$sale->display_amount_paid,2) }} {{ $symbol }}</td><td class="money text-danger fw-semibold">{{ number_format((float)$sale->display_due_amount,2) }} {{ $symbol }}</td><td><a class="btn btn-sm btn-soft" href="{{ route('sales.show',$sale->sale_id) }}">جزئیات / پرداخت</a></td></tr>@empty<tr><td colspan="7" class="text-center py-4">قرض باز از فروش به شعبه‌ها وجود ندارد.</td></tr>@endforelse
    </tbody></table></div>@if($branchDues->hasPages())<div class="p-3">{{ $branchDues->links() }}</div>@endif
  </section>

  <section class="panel anim"><div class="panel-head"><div><h3>قرض‌های متفرقه</h3><p>قرض‌های ثبت‌شده خارج از فروش محصولات و شعبه‌ها · {{ $otherDues->total() }} قرض باز</p></div></div>
    <div class="table-responsive"><table class="table table-modern dues-table mb-0"><colgroup><col style="width:15%"><col style="width:17%"><col style="width:20%"><col style="width:13%"><col style="width:13%"><col style="width:13%"><col style="width:9%"></colgroup><thead><tr><th>عنوان</th><th>بدهکار</th><th>تاریخ مورد انتظار پرداخت</th><th>مبلغ کل</th><th>پرداخت‌شده</th><th>باقی‌مانده</th><th></th></tr></thead><tbody>
      @forelse($otherDues as $due)@php($symbol=$due->currency==='USD'?'$':'؋')<tr><td>{{ $due->title }}</td><td>{{ $due->debtor_name }}</td><td>{{ $due->due_date?->format('Y/m/d') ?? '—' }}</td><td class="money">{{ number_format((float)$due->amount,2) }} {{ $symbol }}</td><td class="money">{{ number_format((float)$due->amount_paid,2) }} {{ $symbol }}</td><td class="money {{ (float)$due->due_amount>0?'text-danger':'text-success' }}">{{ number_format((float)$due->due_amount,2) }} {{ $symbol }}</td><td><a class="btn btn-sm btn-soft" href="{{ route('dues.show',$due->id) }}"><i class="bi bi-eye"></i> جزئیات</a></td></tr>@empty<tr><td colspan="7" class="text-center py-4">قرض متفرقه‌ای ثبت نشده است.</td></tr>@endforelse
    </tbody></table></div>@if($otherDues->hasPages())<div class="p-3">{{ $otherDues->links() }}</div>@endif
  </section>
</main>
<script>document.addEventListener('DOMContentLoaded',()=>{const toast=document.getElementById('dueToast');if(toast)bootstrap.Toast.getOrCreateInstance(toast).show();});</script>
@endsection
