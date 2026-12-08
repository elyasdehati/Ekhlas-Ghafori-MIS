@extends('user.dashboard')
@section('page-key', 'accounts')
@section('page-title', 'جزئیات حساب')
@section('content')
@php($balances = $account->balances())
<main class="content" id="main-content">
  <div class="page-intro"><div><h2>{{ $account->name }}</h2><p>{{ ['cash'=>'نقد','bank'=>'بانک','receivables'=>'دریافتنی‌ها','payables'=>'پرداختنی‌ها','general'=>'عمومی','income'=>'درآمد','expense'=>'مصارف'][$account->account_type] ?? $account->account_type }} · {{ $account->branch?->name ?? 'فروشگاه اصلی' }} · {{ $account->account_code }}</p></div><div class="d-flex gap-2"><a class="btn btn-gradient" href="#exchangeForm"><i class="bi bi-arrow-left-right"></i> تبدیل ارز</a><a class="btn btn-soft" href="{{ route('accounts.index') }}">بازگشت به حساب‌ها</a></div></div>
  @if(session('success') || session('error'))<div class="alert {{ session('error') ? 'alert-danger' : 'alert-success' }}">{{ session('success') ?? session('error') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  <div class="row g-3 mb-3">
    @foreach(['USD'=>'دالر آمریکا','AFN'=>'افغانی'] as $currency=>$label)
      <div class="col-12 col-md-6"><section class="panel p-3"><small class="text-muted">ماندهٔ افتتاحیهٔ {{ $currency }} · {{ $label }}</small><h3 dir="ltr">{{ \App\Support\MoneyFormatter::format($currency === 'USD' ? $account->opening_balance_usd : $account->opening_balance_afn) }} {{ $currency }}</h3><small class="text-muted">ماندهٔ فعلی</small><h3 dir="ltr">{{ \App\Support\MoneyFormatter::format($balances[$currency]) }} {{ $currency }}</h3><div class="small">درآمد ثبت‌شده: {{ \App\Support\MoneyFormatter::format($totals->get($currency)?->income_total ?? '0.00') }} · مصارف ثبت‌شده: {{ \App\Support\MoneyFormatter::format($totals->get($currency)?->expense_total ?? '0.00') }} {{ $currency }}</div></section></div>
    @endforeach
  </div>
  <section class="panel mb-3" id="exchangeForm"><div class="panel-head"><div><h3>تبدیل ارز در همین حساب</h3><p>نرخ فعلی: ۱ USD = {{ $rate }} AFN · مبلغ نهایی پیش از ثبت محاسبه می‌شود.</p></div></div>
    <form method="POST" action="{{ route('accounts.exchange', $account->account_id) }}" class="row g-3 p-3" data-exchange-preview data-rate="{{ $rate }}">@csrf
      <input type="hidden" name="request_token" value="{{ \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="exchange_rate" value="{{ $rate }}">
      <div class="col-12 col-md-3"><label class="form-label">تبدیل از</label><select class="form-select" name="source_currency" data-exchange-source><option value="USD">USD</option><option value="AFN">AFN</option></select></div>
      <div class="col-12 col-md-3"><label class="form-label">مبلغ مبدا</label><input class="form-control" type="number" name="source_amount" min="0.01" max="9999999999.99" step="0.01" required data-exchange-amount></div>
      <div class="col-12 col-md-3"><label class="form-label">مبلغ دریافتی (محاسبه‌شده)</label><output class="form-control" data-exchange-result>—</output></div>
      <div class="col-12 col-md-3"><label class="form-label">تاریخ تبدیل</label><input class="form-control" type="datetime-local" name="exchange_date" value="{{ now()->format('Y-m-d\\TH:i') }}" required></div>
      <div class="col-12"><label class="form-label">توضیحات</label><input class="form-control" name="description" maxlength="255" placeholder="یادداشت اختیاری"></div>
      <div class="col-12"><button class="btn btn-gradient" type="submit">تأیید و ثبت تبدیل</button></div>
    </form>
  </section>
  <section class="panel"><div class="panel-head flex-wrap gap-2"><div><h3>تراکنش‌های مالی</h3><p>ماندهٔ افتتاحیه جداست؛ هر تبدیل دو تراکنش هم‌پیوند دارد.</p></div>
    <form class="d-flex flex-wrap gap-2" method="GET" action="{{ route('accounts.show', $account->account_id) }}"><select class="form-select" name="currency"><option value="">همهٔ ارزها</option><option value="USD" @selected(($filters['currency'] ?? '')==='USD')>USD</option><option value="AFN" @selected(($filters['currency'] ?? '')==='AFN')>AFN</option></select><input class="form-control" type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" aria-label="از تاریخ"><input class="form-control" type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" aria-label="تا تاریخ"><button class="btn btn-soft">پالایش</button></form>
  </div><div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>تاریخ</th><th>جهت</th><th>مبلغ</th><th>نرخ تبدیل</th><th>توضیحات</th><th>شناسهٔ تبدیل</th></tr></thead><tbody>
    @forelse($transactions as $transaction)<tr><td>{{ $transaction->transaction_date->format('Y-m-d H:i') }}</td><td>{{ $transaction->direction === 'in' ? 'ورودی' : 'خروجی' }}</td><td dir="ltr">{{ \App\Support\MoneyFormatter::format($transaction->amount) }} {{ $transaction->currency }}</td><td dir="ltr">{{ $transaction->exchange?->exchange_rate ? $transaction->exchange->exchange_rate.' AFN/USD' : '—' }}</td><td>{{ $transaction->description ?: '—' }}</td><td>{{ $transaction->exchange_id ? substr($transaction->exchange_id,0,8) : '—' }}</td></tr>
    @empty<tr><td colspan="6" class="text-center text-muted py-5">تراکنشی مطابق این پالایه پیدا نشد.</td></tr>@endforelse
  </tbody></table></div><div class="p-3">{{ $transactions->links() }}</div></section>
</main>
<script>
(()=>{const f=document.querySelector('[data-exchange-preview]');if(!f)return;const [whole,fraction='']=String(f.dataset.rate).split('.'),rate=BigInt(whole+fraction.padEnd(6,'0')),amount=f.querySelector('[data-exchange-amount]'),currency=f.querySelector('[data-exchange-source]'),out=f.querySelector('[data-exchange-result]');const cents=v=>{const [a,b='']=String(v).split('.');return BigInt(a||'0')*100n+BigInt((b+'00').slice(0,2))};const fmt=n=>{const s=n.toString().padStart(3,'0');return s.slice(0,-2)+'.'+s.slice(-2)};function update(){if(!amount.value||!rate){out.textContent='—';return}const source=cents(amount.value),den=currency.value==='USD'?1000000n:rate,num=currency.value==='USD'?source*rate:source*1000000n;const result=(num+den/2n)/den;out.textContent=fmt(result)+' '+(currency.value==='USD'?'AFN':'USD')}amount.addEventListener('input',update);currency.addEventListener('change',update);update()})();
</script>
@endsection
