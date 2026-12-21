@extends('user.dashboard')
@section('page-key', 'reports')
@section('page-title', 'گزارشات')
@section('content')
@php
  $fmt = fn ($amount) => number_format((float) ($amount ?? 0), 2);
  $qty = fn ($amount) => number_format((float) ($amount ?? 0), 3);
  $currencies = ['USD' => '$', 'AFN' => '؋'];
  $financialCards = [
    ['title'=>'مجموع خریدها','USD'=>$purchases['USD']['total']??0,'AFN'=>$purchases['AFN']['total']??0],
    ['title'=>'مجموعه پرداخت شده خرید ها','USD'=>$purchases['USD']['paid']??0,'AFN'=>$purchases['AFN']['paid']??0],
    ['title'=>'مجموعه قرض خرید ها (جاری)','USD'=>$purchasePayables['USD']['due']??0,'AFN'=>$purchasePayables['AFN']['due']??0],
    ['title'=>'مجموع فروش مشتریان','USD'=>$customerSales['USD']['total']??0,'AFN'=>$customerSales['AFN']['total']??0],
    ['title'=>'پول خالص دریافت‌شده از فروش‌ها','USD'=>$customerReceipts['USD']??0,'AFN'=>$customerReceipts['AFN']??0],
    ['title'=>'قرض های مشتری‌ها · جاری','USD'=>$customerDue['USD']['due']??0,'AFN'=>$customerDue['AFN']['due']??0],
    ['title'=>'فروش به شعبه‌ها از شعبهٔ اصلی یا گدام','USD'=>$branchPurchaseTotals['USD']['total']??0,'AFN'=>$branchPurchaseTotals['AFN']['total']??0],
    ['title'=>'پول دریافت‌شده از خرید شعبه‌ها','USD'=>$branchReceipts['USD']??0,'AFN'=>$branchReceipts['AFN']??0],
    ['title'=>'قرض شعبه‌های خریدار · جاری','USD'=>$branchDue['USD']['due']??0,'AFN'=>$branchDue['AFN']['due']??0],
    ['title'=>'مصارف پرداخت‌شده','USD'=>$expensesPaid['USD']['amount']??0,'AFN'=>$expensesPaid['AFN']['amount']??0],
    ['title'=>'معاش پرداخت‌شده','USD'=>$salaryPaid['USD']['amount']??0,'AFN'=>$salaryPaid['AFN']['amount']??0],
    ['title'=>'مجموعه قیمت خرید اقلام فروخته شده','USD'=>$soldProductCost['USD']['amount']??0,'AFN'=>$soldProductCost['AFN']['amount']??0],
    ['title'=>'مجموعه قیمت خرید اقلام برگشت شده','USD'=>$returnedProductCost['USD']['amount']??0,'AFN'=>$returnedProductCost['AFN']['amount']??0],
    ['title'=>'پرداخت قرض خرید به تأمین‌کننده‌ها','USD'=>$purchaseDebtPaid['USD']['amount']??0,'AFN'=>$purchaseDebtPaid['AFN']['amount']??0],
    ['title'=>'خالص قرض متفرقه · پرداخت منفی، برگشت مثبت','USD'=>$otherLoanFlow['USD']['amount']??0,'AFN'=>$otherLoanFlow['AFN']['amount']??0],
    ['title'=>'سررسیدهای پرداخت‌نشدهٔ معاش · جاری','USD'=>$salaryPending['USD']['amount']??0,'AFN'=>$salaryPending['AFN']['amount']??0],
    ['title'=>'سود ناخالص فروش مشتریان','USD'=>(float)($customerSales['USD']['total']??0)-(float)($customerSales['USD']['cost']??0),'AFN'=>(float)($customerSales['AFN']['total']??0)-(float)($customerSales['AFN']['cost']??0)],
    ['title'=>'مفاد خالص','USD'=>$netProfit['USD']??0,'AFN'=>$netProfit['AFN']??0,'positive'=>true],
  ];
@endphp
<style>
  .report-page .report-card{height:100%;padding:1rem 1.1rem;border:1px solid var(--border);border-radius:14px;background:var(--surface);color:var(--text,#172033)}
  .report-page .report-card small{display:block;color:var(--muted,#64748b);margin-bottom:.45rem}.report-page .report-card strong{display:block;font-size:1.1rem;color:var(--text,#172033)}
  .report-page .metric-card{height:100%;padding:1rem;border:1px solid var(--border);border-radius:14px;background:var(--surface);color:var(--text,#172033)}.report-page .metric-card h4{font-size:.95rem;line-height:1.45;margin:0 0 .8rem}.report-page .metric-value{display:flex;justify-content:space-between;gap:.5rem;padding:.3rem 0;border-top:1px solid var(--border);font-weight:700}.report-page .metric-value span:last-child{direction:ltr;unicode-bidi:isolate}
  .report-page .report-section-title{margin:0 0 .8rem}.report-page .account-card small{display:block;color:var(--muted,#64748b)}
  .report-page .report-section{margin-top:1rem}.report-page .report-period{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap}.report-page .report-period .form-control,.report-page .report-period .form-select{width:auto;min-width:130px;height:36px;font-size:.85rem}
  @media print{
    @page{size:A4 landscape;margin:12mm}
    body{background:#fff!important;color:#111!important;font-size:10pt!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    .sidebar,.sidebar-backdrop,.topbar,.sidebar-toggle,.skip-link,.report-actions,.report-filter,.table-toolbar,.pagination,.footer,.app-footer{display:none!important}
    .app-wrapper{margin:0!important;padding:0!important;width:100%!important;max-width:none!important}
    .content,.report-page{margin:0!important;padding:0!important;width:100%!important;max-width:none!important}
    .report-page,.report-page *{color:#111!important}
    .report-page .panel,.report-page .report-card,.report-page .metric-card{box-shadow:none!important;background:#fff!important;border:1px solid #999!important}
    .report-page .report-card,.report-page .metric-card{break-inside:avoid}
    .report-page .page-intro{margin-bottom:8px!important}.report-page .page-intro p{margin:0!important}
    .report-page .badge{border:1px solid #aaa!important;color:#111!important;background:#fff!important}
  }
</style>
<main class="content report-page" id="main-content">
  <div class="page-intro"><div><h2>گزارشات مالی و عملیاتی</h2><p>خلاصهٔ خرید، فروش، قرض‌ها، مصارف، معاش‌ها و ماندهٔ حساب‌های فروشگاه و شعبه‌ها</p></div><div class="report-actions d-flex gap-2"><button type="button" class="btn btn-gradient" onclick="window.print()"><i class="bi bi-printer me-1"></i> چاپ گزارش</button></div></div>
  <section class="panel report-filter"><div class="panel-head flex-wrap gap-3"><div><h3>بازهٔ گزارش</h3><p>فعالیت‌ها از {{ $fromDate }} تا {{ $toDate }} · مانده‌ها و قرض‌های جاری تا همین لحظه</p></div>
    <form class="report-period" method="GET" action="{{ route('reports.index') }}">
      <select class="form-select" name="period" id="reportPeriod" aria-label="بازهٔ گزارش"><option value="today" @selected($period==='today')>امروز</option><option value="weekly" @selected($period==='weekly')>هفته‌ای</option><option value="monthly" @selected($period==='monthly')>ماهوار</option><option value="yearly" @selected($period==='yearly')>سالانه</option><option value="custom" @selected($period==='custom')>بازهٔ دلخواه</option></select>
      <input class="form-control report-date {{ $period==='custom'?'':'d-none' }}" type="date" name="from_date" value="{{ request('from_date') }}" aria-label="از تاریخ">
      <input class="form-control report-date {{ $period==='custom'?'':'d-none' }}" type="date" name="to_date" value="{{ request('to_date') }}" aria-label="تا تاریخ">
      <button class="btn btn-soft" type="submit"><i class="bi bi-filter"></i> نمایش</button>
    </form>
  </div></section>

  <div class="row g-3 report-section">
    <div class="col-12 col-sm-6 col-xl-3"><div class="report-card"><small>مجموع سرمایهٔ دوکان · شعبهٔ اصلی و همهٔ شعبه‌ها</small><strong dir="ltr">{{ $fmt($totalCapital['USD']) }} $</strong><strong dir="ltr">{{ $fmt($totalCapital['AFN']) }} ؋</strong></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="report-card"><small>سرمایهٔ شعبهٔ اصلی · حساب عمومی بدون سرمایهٔ شعبه‌های دیگر</small><strong dir="ltr">{{ $fmt($mainCapital['USD']) }} $</strong><strong dir="ltr">{{ $fmt($mainCapital['AFN']) }} ؋</strong></div></div>
    @foreach($otherBranchBalances as $balance)<div class="col-12 col-sm-6 col-xl-3"><div class="report-card"><small>حساب عمومی · {{ $balance['branch']->name }}</small><strong dir="ltr">{{ $fmt($balance['USD']) }} $</strong><strong dir="ltr">{{ $fmt($balance['AFN']) }} ؋</strong></div></div>@endforeach
  </div>

  <section class="panel report-section"><div class="panel-head"><div><h3>خلاصهٔ مالی</h3><p>مبالغ USD و AFN جدا هستند. مفاد خالص = دریافت فروش مشتریان و شعبه‌ها − مصارف پرداخت‌شده − معاش پرداخت‌شده − بهای اقلام فروخته‌شده + بهای اقلام برگشت‌شده − پرداخت قرض خرید + خالص قرض متفرقه. دریافت قرض فروش مشتری و شعبه در دریافت فروش حساب شده و دوباره جمع نمی‌شود.</p></div></div>
    <div class="row g-3 p-3 pt-0">@foreach($financialCards as $metric)<div class="col-12 col-sm-6 col-xl-3"><div class="metric-card"><h4>{{ $metric['title'] }}</h4><div class="metric-value"><span>USD</span><span class="{{ !empty($metric['positive'])?'text-success':'' }}">{{ $fmt($metric['USD']) }} $</span></div><div class="metric-value"><span>AFN</span><span class="{{ !empty($metric['positive'])?'text-success':'' }}">{{ $fmt($metric['AFN']) }} ؋</span></div></div></div>@endforeach</div>
  </section>

  <section class="panel report-section"><div class="panel-head"><div><h3>تعداد اقلام و برگشت فروش</h3><p>مقدارها بر اساس ارز اسناد مربوطه جدا شده‌اند.</p></div></div>
    <div class="row g-3 p-3 pt-0">
      @foreach([['تعداد اقلام خریداری‌شده',$purchaseItems],['تعداد اقلام فروخته‌شده به مشتریان',$customerSaleItems],['تعداد اقلام برگشت‌شده از مشتریان',$returnItems]] as [$title,$source])<div class="col-12 col-sm-6 col-xl-4"><div class="metric-card"><h4>{{ $title }}</h4>@foreach(['USD','AFN'] as $currency)<div class="metric-value"><span>{{ $currency }}</span><span>{{ $qty($source[$currency]['quantity']??0) }}</span></div>@endforeach</div></div>@endforeach
      @foreach(['USD','AFN'] as $currency)<div class="col-12 col-sm-6 col-xl-4"><div class="metric-card"><h4>مبلغ برگشت فروش</h4><div class="metric-value"><span>{{ $currency }}</span><span>{{ $fmt($salesReturns[$currency]['amount']??0) }} {{ $currency }}</span></div></div></div>@endforeach
      @foreach(['USD','AFN'] as $currency)<div class="col-12 col-sm-6 col-xl-4"><div class="metric-card"><h4>اقلام خریداری‌شدهٔ شعبه‌ها از شعبهٔ اصلی یا گدام</h4><div class="metric-value"><span>{{ $currency }}</span><span>{{ $qty($branchPurchaseTotals[$currency]['quantity']??0) }}</span></div></div></div>@endforeach
    </div>
  </section>

  <section class="panel report-section"><div class="panel-head"><div><h3>خرید شعبه‌ها از شعبهٔ اصلی یا گدام</h3><p>برای هر شعبه و هر ارز، مقادیر جداگانه در باکس‌ها آمده است.</p></div></div>
    <div class="row g-3 p-3 pt-0">@forelse($branchPurchaseDetails as $detail)@foreach(['USD','AFN'] as $currency)@php($row=$detail[$currency])<div class="col-12 col-sm-6 col-xl-4"><div class="metric-card"><h4>{{ $detail['branch']?->name ?? 'شعبهٔ حذف‌شده' }} · {{ $currency }}</h4><div class="metric-value"><span>تعداد اسناد</span><span>{{ number_format($row['count']) }}</span></div><div class="metric-value"><span>تعداد اقلام</span><span>{{ $qty($row['quantity']) }}</span></div><div class="metric-value"><span>مجموع خرید</span><span>{{ $fmt($row['total']) }} {{ $currency }}</span></div><div class="metric-value"><span>پرداخت‌شده</span><span>{{ $fmt($row['paid']) }} {{ $currency }}</span></div><div class="metric-value"><span>باقی‌مانده</span><span>{{ $fmt($row['due']) }} {{ $currency }}</span></div></div></div>@endforeach @empty<div class="col-12"><div class="metric-card">در این بازه خریدی برای شعبه‌ها ثبت نشده است.</div></div>@endforelse</div>
  </section>

  <section class="panel report-section"><div class="panel-head"><div><h3>ماندهٔ حساب‌ها</h3><p>ماندهٔ فعلی هر حساب، مستقل از بازهٔ فعالیت انتخاب‌شده</p></div></div>
    <div class="row g-3 p-3 pt-0">@forelse($accounts as $row)@php($account=$row['account'])<div class="col-12 col-sm-6 col-xl-4"><div class="metric-card account-card"><h4>{{ $account->name }}</h4><small>{{ ['cash'=>'نقد','bank'=>'بانک','receivables'=>'دریافتنی‌ها','payables'=>'پرداختنی‌ها','general'=>'عمومی','income'=>'درآمد','expense'=>'مصارف'][$account->account_type]??$account->account_type }} · {{ $account->branch?->name ?? 'فروشگاه اصلی' }}</small><div class="metric-value"><span>USD</span><span>{{ $fmt($row['balances']['USD']) }} $</span></div><div class="metric-value"><span>AFN</span><span>{{ $fmt($row['balances']['AFN']) }} ؋</span></div></div></div>@empty<div class="col-12"><div class="metric-card">حساب فعالی پیدا نشد.</div></div>@endforelse</div>
  </section>
  <p class="small text-muted text-end mt-3">زمان تهیهٔ گزارش: {{ now()->format('Y-m-d H:i') }}</p>
</main>
<script>
document.addEventListener('DOMContentLoaded',()=>{const period=document.getElementById('reportPeriod');const dates=[...document.querySelectorAll('.report-date')];function update(){const custom=period.value==='custom';dates.forEach(date=>{date.classList.toggle('d-none',!custom);date.disabled=!custom;date.required=custom})}period.addEventListener('change',update);update()});
</script>
@endsection
