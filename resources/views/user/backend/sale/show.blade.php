@extends('user.dashboard')
@section('page-key', 'sales')
@section('page-title', 'جزئیات فروش')
@section('content')
<style>
  .sale-detail .summary-card{height:100%;border:1px solid var(--border);border-radius:14px;background:var(--surface);padding:1rem 1.1rem}
  .sale-detail .summary-label{font-size:.85rem;color:var(--muted,#64748b)}.sale-detail .summary-value{font-size:1.15rem;font-weight:700;direction:ltr;text-align:right;unicode-bidi:isolate}
  .sale-detail .sale-toast{position:fixed;top:1rem;right:1rem;z-index:1090;width:min(390px,calc(100vw - 2rem))}
  .sale-detail .table-modern th,.sale-detail .table-modern td{vertical-align:middle}.sale-detail .items-table{width:100%;min-width:1000px;table-layout:fixed}.sale-detail .items-table td:first-child{white-space:normal;overflow-wrap:anywhere}.sale-detail .items-table th{background:rgba(99,102,241,.06)}.sale-detail .detail-actions{display:flex;gap:.5rem;flex-wrap:wrap}.sale-detail .money{direction:ltr;text-align:right;unicode-bidi:isolate;white-space:nowrap}
</style>
<main class="content sale-detail" id="main-content">
  <div class="page-intro anim"><div><h2>جزئیات فروش #{{ $sale->sale_id }}</h2><p>{{ $sale->sale_date?->format('Y/m/d H:i') }} · {{ $sale->sale_type==='BRANCH' ? 'فروش به شعبه' : 'فروش به مشتری' }}</p></div><div class="page-actions detail-actions">
    @if($sale->sale_type==='CUSTOMER' && !$sale->stock_transfer_id)<a href="{{ route('sales.edit',$sale->sale_id) }}" class="btn btn-gradient"><i class="bi bi-pencil-square me-1"></i> ویرایش فروش</a><form method="POST" action="{{ route('sales.destroy',$sale->sale_id) }}" class="sale-delete-form">@csrf @method('DELETE')<button type="submit" class="btn btn-danger"><i class="bi bi-trash3 me-1"></i> حذف فروش</button></form>@endif
    <a href="{{ $sale->customer_id ? route('customers.show',$sale->customer_id) : route('all.sales') }}" class="btn btn-soft"><i class="bi bi-arrow-right me-1"></i>{{ $sale->customer_id ? 'سابقهٔ مشتری' : 'بازگشت به فروش‌ها' }}</a></div></div>
  @if(session('success') || session('error') || $errors->any())<div class="toast-container sale-toast"><div id="saleToast" class="toast baz-toast {{ session('error') || $errors->any() ? 'toast-error' : 'toast-success' }}" role="status" aria-live="polite" data-bs-delay="7000"><div class="toast-body"><span class="toast-ico"><i class="bi {{ session('error') || $errors->any() ? 'bi-exclamation-lg' : 'bi-check-lg' }}"></i></span><p>{{ session('success') ?? session('error') ?? $errors->first() }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div></div></div>@endif

  @php($symbol=$sale->currency==='USD'?'$':'؋')
  <div class="row g-3 mb-3 anim">
    <div class="col-6 col-xl-3"><div class="summary-card"><div class="summary-label">مجموع فروش</div><div class="summary-value">{{ number_format((float)$sale->display_total_amount,2) }} {{ $symbol }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="summary-card"><div class="summary-label">پرداخت‌شده</div><div class="summary-value text-success">{{ number_format((float)$sale->display_amount_paid,2) }} {{ $symbol }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="summary-card"><div class="summary-label">باقی‌مانده</div><div class="summary-value {{ (float)$sale->display_due_amount>0?'text-danger':'text-success' }}">{{ number_format((float)$sale->display_due_amount,2) }} {{ $symbol }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="summary-card"><div class="summary-label">سود / زیان فروش</div><div class="summary-value {{ (float)$sale->display_profit_loss < 0 ? 'text-danger' : 'text-success' }}">{{ number_format((float)$sale->display_profit_loss,2) }} {{ $symbol }}</div><small class="text-muted">مجموع فروش منهای هزینهٔ خرید؛ مستقل از پرداخت</small></div></div>
  </div>

  <section class="panel anim mb-3"><div class="panel-head"><div><h3>اطلاعات فروش</h3></div></div><div class="p-3"><dl class="row mb-0"><dt class="col-sm-3 mb-2">نوع فروش</dt><dd class="col-sm-9">{{ $sale->sale_type==='BRANCH' ? 'فروش به شعبه' : 'فروش به مشتری' }}</dd>
    @if($sale->sale_type==='BRANCH')<dt class="col-sm-3 mb-2">شعبهٔ خریدار</dt><dd class="col-sm-9">{{ $sale->buyerBranch?->name ?? 'شعبه حذف‌شده' }}</dd>@else<dt class="col-sm-3 mb-2">مشتری</dt><dd class="col-sm-9">@if($sale->customer)<a href="{{ route('customers.show',$sale->customer_id) }}">{{ $sale->customer->name }}</a> · {{ $sale->customer->phone ?: 'بدون شماره تماس' }}@else مشتری حذف‌شده @endif</dd>@endif
    <dt class="col-sm-3 mb-2">موقعیت فروشنده</dt><dd class="col-sm-9">{{ $sale->sellerBranch?->name ?? ($sale->sellerWarehouse?->location ?? 'موقعیت حذف‌شده') }}</dd>
    <dt class="col-sm-3 mb-2">واحد پول</dt><dd class="col-sm-9">{{ $sale->currency }} @if($sale->currency==='AFN') · نرخ تبدیل: {{ $sale->exchange_rate }} AFN/USD @endif</dd>
    <dt class="col-sm-3">هزینهٔ ثبت‌شده</dt><dd class="col-sm-9">{{ number_format((float)$sale->display_total_cost,2) }} {{ $symbol }} <small class="text-muted">(هزینه بر اساس میانگین خریدهای دریافت‌شده هنگام فروش)</small></dd>
  </dl></div></section>

  <section class="panel anim mb-3"><div class="panel-head"><div><h3>اقلام فروش و محاسبهٔ سود / زیان</h3><p>سود/زیان هر ردیف از مبلغ فروش منهای هزینهٔ خرید همان محصول محاسبه می‌شود؛ مبلغ پرداخت مشتری در محاسبه دخالت ندارد.</p></div></div><x-table-toolbar :paginator="$items" :per-page="$perPage" /><div class="table-responsive"><table class="table table-modern items-table mb-0"><colgroup><col style="width:24%"><col style="width:8%"><col style="width:14%"><col style="width:14%"><col style="width:14%"><col style="width:14%"><col style="width:12%"></colgroup><thead><tr><th>محصول</th><th>تعداد</th><th>قیمت واحد فروش</th><th>مبلغ فروش</th><th>قیمت واحد خرید (USD)</th><th>هزینهٔ خرید</th><th>سود / زیان</th></tr></thead><tbody>
    @foreach($items as $item)
      @php($lineProfit=(float)$item->display_profit_loss)
      <tr><td><strong>{{ $item->product?->name ?? 'محصول حذف‌شده' }}</strong><small class="d-block text-muted">شناسه: {{ $item->product_id }}</small></td><td dir="ltr">{{ $item->quantity }}</td><td class="money">{{ number_format((float)$item->unit_price,4) }} {{ $symbol }}</td><td class="money">{{ number_format((float)$item->display_total_price,2) }} {{ $symbol }}</td><td class="money">{{ number_format((float)$item->unit_cost_usd,4) }} $</td><td class="money">{{ number_format((float)$item->display_cost_amount,2) }} {{ $symbol }}</td><td class="money fw-semibold {{ $lineProfit < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($lineProfit,2) }} {{ $symbol }}</td></tr>
    @endforeach
  </tbody><tfoot><tr class="fw-bold"><td colspan="3">مجموع</td><td class="money">{{ number_format((float)$sale->display_total_amount,2) }} {{ $symbol }}</td><td></td><td class="money">{{ number_format((float)$sale->display_total_cost,2) }} {{ $symbol }}</td><td class="money {{ (float)$sale->display_profit_loss < 0 ? 'text-danger' : 'text-success' }}">{{ number_format((float)$sale->display_profit_loss,2) }} {{ $symbol }}</td></tr></tfoot></table></div><x-table-pagination :paginator="$items" /></section>

  @if((float)$sale->display_due_amount>0)
    <section class="panel anim"><div class="panel-head"><div><h3>ثبت پرداخت</h3><p>دریافت وجه به حساب نقد یا بانک فروشگاه اصلی ثبت می‌شود.</p></div></div><div class="p-3"><form method="POST" action="{{ route('sales.payments.store',$sale->sale_id) }}" class="row g-3 align-items-end">@csrf<div class="col-12 col-md-4"><label for="paymentAmount" class="form-label">مبلغ پرداخت ({{ $sale->currency }})</label><input id="paymentAmount" name="payment_amount" type="number" min="0.01" step="0.01" class="form-control" required></div><div class="col-12 col-md-4"><label class="form-label">واریز به حساب</label><select name="payment_account_id" class="form-select" required><option value="">انتخاب حساب نقد یا بانک</option>@foreach($paymentAccounts as $account)<option value="{{ $account->account_id }}">{{ $account->name }} · {{ $account->account_code }}</option>@endforeach</select></div><div class="col-12 col-md-3"><label class="form-label">تاریخ دریافت</label><input name="payment_date" type="date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div><div class="col-12"><button type="submit" class="btn btn-gradient"><i class="bi bi-cash-coin me-1"></i> ثبت پرداخت</button></div></form></div></section>
  @endif
</main>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const toast = document.getElementById('saleToast');
  if (toast) bootstrap.Toast.getOrCreateInstance(toast).show();
});
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.sale-delete-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      Swal.fire({
        title: 'حذف فروش؟',
        text: 'فروش حذف شود و موجودی به فروشنده بازگردد؟',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'حذف فروش',
        cancelButtonText: 'انصراف',
        reverseButtons: true,
        background: 'var(--surface, #fff)',
        color: 'var(--text, #111827)',
      }).then((result) => { if (result.isConfirmed) form.submit(); });
    });
  });
});
</script>
@endsection
