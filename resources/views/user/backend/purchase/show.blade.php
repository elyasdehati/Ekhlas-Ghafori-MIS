@extends('user.dashboard')
@section('page-key', 'purchases')
@section('page-title', 'جزئیات خرید')
@section('content')
<main class="content" id="main-content">
  <div class="page-intro anim"><div><h2>جزئیات خرید #{{ $purchase->purchase_id }}</h2><p>اطلاعات تأمین‌کننده، اقلام و هزینه‌های این خرید</p></div><div class="page-actions d-flex flex-wrap gap-2"><a class="btn btn-soft" href="{{ route('all.purchases') }}"><i class="bi bi-arrow-right me-1"></i> بازگشت</a><a class="btn btn-gradient" href="{{ route('all.purchases', ['edit' => $purchase->purchase_id]) }}"><i class="bi bi-pencil-square me-1"></i> ویرایش خرید</a></div></div>
  <section class="panel anim mb-3"><div class="panel-head"><div><h3>اطلاعات کلی</h3></div></div><div class="panel-body"><div class="row g-3">
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">شناسهٔ خرید</span><div class="fw-semibold">#{{ $purchase->purchase_id }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">تأمین‌کننده</span><div class="fw-semibold">{{ $purchase->supplier?->name ?? '—' }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">کشور و اطلاعات تماس</span><div class="fw-semibold">{{ $purchase->supplier?->country ?: '—' }} · {{ $purchase->supplier?->contact_info ?: '—' }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">تاریخ خرید</span><div class="fw-semibold">{{ $purchase->date?->format('Y/m/d') }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">ارز خرید</span><div class="fw-semibold">{{ $purchase->purchase_currency }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">نرخ تبدیل CNY به USD</span><div class="fw-semibold">{{ $purchase->cny_to_usd_rate ?: '—' }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">وضعیت</span><div><span class="badge {{ $purchase->status === 'received' ? 'text-bg-success' : ($purchase->status === 'cancelled' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ ['pending'=>'در انتظار','received'=>'دریافت‌شده','cancelled'=>'لغوشده'][$purchase->status] ?? $purchase->status }}</span></div></div>
  </div></div></section>
  <section class="panel anim"><div class="panel-head"><div><h3>اقلام خرید</h3></div></div><div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>محصول</th><th>تعداد</th><th>قیمت واحد</th><th>ارز</th><th>مبلغ ردیف</th></tr></thead><tbody>
    @foreach($purchase->items as $item)<tr><td><strong>{{ $item->product?->name ?? 'محصول حذف‌شده' }}</strong></td><td>{{ $item->quantity }}</td><td>{{ $item->unit_cost }}</td><td>{{ $item->cost_currency }}</td><td>{{ $item->line_total }} {{ $item->cost_currency }}</td></tr>@endforeach
    <tr><td colspan="4" class="text-end">مجموع محصولات</td><td>{{ $purchase->products_total }} {{ $purchase->purchase_currency }}</td></tr>
    <tr><td colspan="4" class="text-end">هزینهٔ حمل</td><td>{{ $purchase->shipping_cost }} {{ $purchase->purchase_currency }}</td></tr>
    <tr><td colspan="4" class="text-end">سایر هزینه‌ها</td><td>{{ $purchase->other_costs }} {{ $purchase->purchase_currency }}</td></tr>
    <tr class="fw-bold"><td colspan="4" class="text-end">مبلغ نهایی</td><td>{{ $purchase->total_cost }} {{ $purchase->purchase_currency }}</td></tr>
  </tbody></table></div>
  @if($purchase->cny_to_usd_rate)<div class="p-3 text-muted">مبلغ معادل تقریبی: {{ $purchase->purchase_currency === 'CNY' ? $purchase->amount_usd : $purchase->amount_cny }} {{ $purchase->purchase_currency === 'CNY' ? 'USD' : 'CNY' }}</div>@endif
  </section>
</main>
@endsection
