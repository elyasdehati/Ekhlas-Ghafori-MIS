@extends('user.dashboard')
@section('page-key', 'purchases')
@section('page-title', 'جزئیات خرید')
@section('content')
<main class="content" id="main-content">
  <div class="page-intro anim"><div><h2>جزئیات خرید #{{ $purchase->purchase_id }}</h2><p>اطلاعات تأمین‌کننده، اقلام و هزینه‌های این خرید</p></div><div class="page-actions d-flex flex-wrap gap-2"><a class="btn btn-soft" href="{{ route('all.purchases') }}"><i class="bi bi-arrow-right me-1"></i> بازگشت</a><a class="btn btn-gradient" href="{{ route('all.purchases', ['edit' => $purchase->purchase_id]) }}"><i class="bi bi-pencil-square me-1"></i> ویرایش خرید</a></div></div>
  <section class="panel anim mb-3"><div class="panel-head"><div><h3>اطلاعات کلی</h3></div></div><div class="panel-body"><div class="row g-3">
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">شناسهٔ خرید</span><div class="fw-semibold">#{{ $purchase->purchase_id }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">تأمین‌کننده</span><div class="fw-semibold">{{ $purchase->supplier?->name ?? '—' }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">گدام دریافت</span><div class="fw-semibold">{{ $purchase->warehouse?->location ?? '—' }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">کشور و اطلاعات تماس</span><div class="fw-semibold">{{ $purchase->supplier?->country ?: '—' }} · {{ $purchase->supplier?->contact_info ?: '—' }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">تاریخ خرید</span><div class="fw-semibold">{{ $purchase->date?->format('Y/m/d') }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">ارز خرید</span><div class="fw-semibold">{{ $purchase->currency ?? 'USD' }}</div>@if(($purchase->currency ?? 'USD') === 'AFN')<small class="text-muted">۱ USD = {{ $purchase->exchange_rate }} AFN</small>@endif</div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">پرداخت‌شده</span><div class="fw-semibold">{{ $purchase->amount_paid }} {{ $purchase->currency ?? 'USD' }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">باقی‌ماندهٔ پرداختنی</span><div class="fw-semibold">{{ $remainingDue }} {{ $purchase->currency ?? 'USD' }}</div></div>
    <div class="col-12 col-sm-6 col-lg-3"><span class="text-muted">وضعیت</span><div><span class="badge {{ $purchase->status === 'received' ? 'text-bg-success' : ($purchase->status === 'cancelled' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ ['pending'=>'در انتظار','received'=>'دریافت‌شده','cancelled'=>'لغوشده'][$purchase->status] ?? $purchase->status }}</span></div></div>
  </div></div></section>
  <section class="panel anim"><div class="panel-head"><div><h3>اقلام خرید</h3></div></div><x-table-toolbar :paginator="$items" :per-page="$perPage" /><div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>محصول</th><th>تعداد</th><th>قیمت واحد ({{ $purchase->currency ?? 'USD' }})</th><th>مبلغ ردیف ({{ $purchase->currency ?? 'USD' }})</th></tr></thead><tbody>
    @foreach($items as $item)<tr><td><strong>{{ $item->product?->name ?? 'محصول حذف‌شده' }}</strong></td><td>{{ $item->quantity }}</td><td>{{ $item->unit_cost }}</td><td>{{ $item->line_total }} {{ $purchase->currency ?? 'USD' }}</td></tr>@endforeach
    <tr><td colspan="3" class="text-end">مجموع محصولات</td><td>{{ $purchase->products_total }} {{ $purchase->currency ?? 'USD' }}</td></tr>
    <tr><td colspan="3" class="text-end">هزینهٔ حمل</td><td>{{ $purchase->shipping_cost }} {{ $purchase->currency ?? 'USD' }}</td></tr>
    <tr><td colspan="3" class="text-end">سایر هزینه‌ها</td><td>{{ $purchase->other_costs }} {{ $purchase->currency ?? 'USD' }}</td></tr>
    <tr class="fw-bold"><td colspan="3" class="text-end">مبلغ نهایی</td><td>{{ $purchase->total_cost }} {{ $purchase->currency ?? 'USD' }}</td></tr>
  </tbody></table></div><x-table-pagination :paginator="$items" />
  </section>
  @if((float)$remainingDue > 0 && $purchase->status !== 'cancelled')<section class="panel anim mt-3"><div class="panel-head"><div><h3>ثبت پرداخت خرید</h3><p>پرداخت از حساب نقد یا بانک فروشگاه اصلی انجام می‌شود.</p></div></div><div class="p-3"><form method="POST" action="{{ route('purchases.payments.store',$purchase->purchase_id) }}" class="row g-3 align-items-end">@csrf<div class="col-12 col-md-4"><label class="form-label">مبلغ پرداخت ({{ $purchase->currency ?? 'USD' }})</label><input name="payment_amount" type="number" min="0.01" max="{{ $remainingDue }}" step="0.01" class="form-control" required></div><div class="col-12 col-md-4"><label class="form-label">حساب پرداخت</label><select name="payment_account_id" class="form-select" required><option value="">انتخاب حساب</option>@foreach($paymentAccounts as $account)<option value="{{ $account->account_id }}">{{ $account->name }} · {{ $account->account_code }}</option>@endforeach</select></div><div class="col-12 col-md-3"><label class="form-label">تاریخ پرداخت</label><input name="payment_date" type="date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div><div class="col-12"><button class="btn btn-gradient">ثبت پرداخت</button></div></form></div></section>@endif
</main>
@endsection
