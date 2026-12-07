@extends('user.dashboard')
@section('page-key', 'sales')
@section('page-title', 'جزئیات فروش')
@section('content')
<style>
  .sale-detail .summary-card{height:100%;border:1px solid var(--border);border-radius:14px;background:var(--surface);padding:1rem 1.1rem}
  .sale-detail .summary-label{font-size:.85rem;color:var(--muted,#64748b)}.sale-detail .summary-value{font-size:1.15rem;font-weight:700;direction:ltr;text-align:right;unicode-bidi:isolate}
  .sale-detail .table-modern th,.sale-detail .table-modern td{vertical-align:middle}.sale-detail .items-table{min-width:900px}.sale-detail .items-table td:first-child{white-space:normal;min-width:190px}.sale-detail .items-table th{background:rgba(99,102,241,.06)}.sale-detail .detail-actions{display:flex;gap:.5rem;flex-wrap:wrap}.sale-detail .money{direction:ltr;text-align:right;unicode-bidi:isolate}
</style>
<main class="content sale-detail" id="main-content">
  <div class="page-intro anim"><div><h2>جزئیات فروش #{{ $sale->sale_id }}</h2><p>{{ $sale->sale_date?->format('Y/m/d H:i') }} · {{ $sale->sale_type==='BRANCH' ? 'فروش به شعبه' : 'فروش به مشتری' }}</p></div><div class="page-actions detail-actions">
    @if($sale->sale_type==='CUSTOMER' && !$sale->stock_transfer_id)<a href="{{ route('sales.edit',$sale->sale_id) }}" class="btn btn-gradient"><i class="bi bi-pencil-square me-1"></i> ویرایش فروش</a><form method="POST" action="{{ route('sales.destroy',$sale->sale_id) }}" onsubmit="return confirm('فروش حذف شود و موجودی به فروشنده بازگردد؟')">@csrf @method('DELETE')<button type="submit" class="btn btn-danger"><i class="bi bi-trash3 me-1"></i> حذف فروش</button></form>@endif
    <a href="{{ $sale->customer_id ? route('customers.show',$sale->customer_id) : route('all.sales') }}" class="btn btn-soft"><i class="bi bi-arrow-right me-1"></i>{{ $sale->customer_id ? 'سابقهٔ مشتری' : 'بازگشت به فروش‌ها' }}</a></div></div>
  @if(session('success') || session('error'))<div class="alert {{ session('error') ? 'alert-danger' : 'alert-success' }}" role="status">{{ session('success') ?? session('error') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

  @php($symbol=$sale->currency==='USD'?'$':'؋')
  <div class="row g-3 mb-3 anim">
    <div class="col-6 col-xl-3"><div class="summary-card"><div class="summary-label">مجموع فروش</div><div class="summary-value">{{ number_format((float)$sale->display_total_amount,2) }} {{ $symbol }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="summary-card"><div class="summary-label">پرداخت‌شده</div><div class="summary-value text-success">{{ number_format((float)$sale->display_amount_paid,2) }} {{ $symbol }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="summary-card"><div class="summary-label">باقی‌مانده</div><div class="summary-value {{ (float)$sale->display_due_amount>0?'text-danger':'text-success' }}">{{ number_format((float)$sale->display_due_amount,2) }} {{ $symbol }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="summary-card"><div class="summary-label">سود / زیان</div><div class="summary-value {{ (float)$sale->display_profit_loss<0?'text-danger':'text-success' }}">{{ number_format((float)$sale->display_profit_loss,2) }} {{ $symbol }}</div></div></div>
  </div>

  <section class="panel anim mb-3"><div class="panel-head"><div><h3>اطلاعات فروش</h3></div></div><div class="p-3"><dl class="row mb-0"><dt class="col-sm-3 mb-2">نوع فروش</dt><dd class="col-sm-9">{{ $sale->sale_type==='BRANCH' ? 'فروش به شعبه' : 'فروش به مشتری' }}</dd>
    @if($sale->sale_type==='BRANCH')<dt class="col-sm-3 mb-2">شعبهٔ خریدار</dt><dd class="col-sm-9">{{ $sale->buyerBranch?->name ?? 'شعبه حذف‌شده' }}</dd>@else<dt class="col-sm-3 mb-2">مشتری</dt><dd class="col-sm-9">@if($sale->customer)<a href="{{ route('customers.show',$sale->customer_id) }}">{{ $sale->customer->name }}</a> · {{ $sale->customer->phone ?: 'بدون شماره تماس' }}@else مشتری حذف‌شده @endif</dd>@endif
    <dt class="col-sm-3 mb-2">موقعیت فروشنده</dt><dd class="col-sm-9">{{ $sale->sellerBranch?->name ?? ($sale->sellerWarehouse?->location ?? 'موقعیت حذف‌شده') }}</dd>
    <dt class="col-sm-3 mb-2">واحد پول</dt><dd class="col-sm-9">{{ $sale->currency }} @if($sale->currency==='AFN') · نرخ تبدیل: {{ $sale->exchange_rate }} AFN/USD @endif</dd>
    <dt class="col-sm-3">هزینهٔ ثبت‌شده</dt><dd class="col-sm-9">{{ number_format((float)$sale->display_total_cost,2) }} {{ $symbol }} <small class="text-muted">(هزینه بر اساس میانگین خریدهای دریافت‌شده هنگام فروش)</small></dd>
  </dl></div></section>

  <section class="panel anim mb-3"><div class="panel-head"><div><h3>اقلام فروش و محاسبهٔ سود</h3><p>سود/زیان هر ردیف از مبلغ فروش و هزینهٔ واحد خرید ذخیره‌شده برای همان محصول محاسبه می‌شود.</p></div></div><div class="table-responsive"><table class="table table-modern items-table mb-0"><thead><tr><th>محصول</th><th>تعداد</th><th>قیمت واحد فروش</th><th>مبلغ فروش</th><th>قیمت واحد خرید (USD)</th><th>هزینهٔ خرید</th><th>سود / زیان</th></tr></thead><tbody>
    @foreach($sale->items as $item)
      @php($lineProfit=(float)$item->display_profit_loss)
      <tr><td><strong>{{ $item->product?->name ?? 'محصول حذف‌شده' }}</strong><small class="d-block text-muted">شناسه: {{ $item->product_id }}</small></td><td dir="ltr">{{ $item->quantity }}</td><td class="money">{{ number_format((float)$item->unit_price,4) }} {{ $symbol }}</td><td class="money">{{ number_format((float)$item->display_total_price,2) }} {{ $symbol }}</td><td class="money">{{ number_format((float)$item->unit_cost_usd,4) }} $</td><td class="money">{{ number_format((float)$item->display_cost_amount,2) }} {{ $symbol }}</td><td class="money fw-semibold {{ $lineProfit<0?'text-danger':'text-success' }}">{{ number_format($lineProfit,2) }} {{ $symbol }}</td></tr>
    @endforeach
  </tbody><tfoot><tr class="fw-bold"><td colspan="3">مجموع</td><td class="money">{{ number_format((float)$sale->display_total_amount,2) }} {{ $symbol }}</td><td></td><td class="money">{{ number_format((float)$sale->display_total_cost,2) }} {{ $symbol }}</td><td class="money {{ (float)$sale->display_profit_loss<0?'text-danger':'text-success' }}">{{ number_format((float)$sale->display_profit_loss,2) }} {{ $symbol }}</td></tr></tfoot></table></div></section>

  @if((float)$sale->display_due_amount>0)
    <section class="panel anim"><div class="panel-head"><div><h3>ثبت پرداخت</h3><p>پرداخت جدید به مبلغ پرداخت‌شده افزوده و قرض کاهش می‌یابد.</p></div></div><div class="p-3"><form method="POST" action="{{ route('sales.payments.store',$sale->sale_id) }}" class="row g-3 align-items-end">@csrf<div class="col-12 col-md-5"><label for="paymentAmount" class="form-label">مبلغ پرداخت ({{ $sale->currency }})</label><input id="paymentAmount" name="payment_amount" type="number" min="0.01" step="0.01" max="{{ $sale->display_due_amount }}" class="form-control" required></div><div class="col-12 col-md-auto"><button type="submit" class="btn btn-gradient"><i class="bi bi-cash-coin me-1"></i> ثبت پرداخت</button></div></form></div></section>
  @endif
</main>
@endsection
