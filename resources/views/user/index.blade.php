@extends('user.dashboard')
@section('page-key', 'dashboard')
@section('page-title', 'داشبورد')
@section('content')
@php
  $money = fn ($value) => number_format((float) ($value ?? 0), 2);
  $quantity = fn ($value) => number_format((float) ($value ?? 0), 3);
  $categoryTotal = (float) $categories->sum('quantity');
  $chartCategories = $categories->map(fn ($category) => ['name' => $category->category, 'quantity' => (float) $category->quantity])->values();
@endphp
<main class="content dashboard-home" id="main-content">
  <div class="page-intro anim">
    <div><h2><span data-greeting>خوش آمدید</span>، {{ auth()->user()->name }} <span class="wave">👋</span></h2><p>خلاصهٔ واقعی فروش، سود، باقی‌داری مشتریان و فعالیت‌های این ماه.</p></div>
    <div class="page-actions"><span class="date-chip"><i class="bi bi-calendar3"></i><span>{{ now()->format('Y/m/d') }}</span></span><a href="{{ route('all.product') }}" class="btn btn-gradient"><i class="bi bi-box-seam me-1"></i> محصولات</a></div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3 anim" style="--delay:.05s"><div class="kpi-card" style="--accent:#6366f1"><div class="kpi-head"><span class="kpi-icon"><i class="bi bi-wallet2"></i></span></div><h3 class="kpi-value">{{ number_format($monthlySalesCount) }}</h3><p class="kpi-label">فروش مشتریان در این ماه</p><div class="kpi-foot d-block"><small>{{ $money($monthlyRevenue['USD']) }} USD · {{ $money($monthlyRevenue['AFN']) }} AFN</small><small class="d-block">مجموع فروش ثبت‌شده</small></div></div></div>
    <div class="col-sm-6 col-xl-3 anim" style="--delay:.1s"><div class="kpi-card" style="--accent:#10b981"><div class="kpi-head"><span class="kpi-icon"><i class="bi bi-graph-up-arrow"></i></span></div><h3 class="kpi-value">{{ $money($monthlyProfit['USD']) }} USD</h3><p class="kpi-label">سود ناخالص این ماه</p><div class="kpi-foot d-block"><small>{{ $money($monthlyProfit['AFN']) }} AFN</small><small class="d-block">مجموع فروش منهای بهای جنس</small></div></div></div>
    <div class="col-sm-6 col-xl-3 anim" style="--delay:.15s"><div class="kpi-card" style="--accent:#f59e0b"><div class="kpi-head"><span class="kpi-icon"><i class="bi bi-hourglass-split"></i></span></div><h3 class="kpi-value">{{ $money($customerDue['USD']) }} USD</h3><p class="kpi-label">باقی‌داری مشتریان</p><div class="kpi-foot d-block"><small>{{ $money($customerDue['AFN']) }} AFN</small><small class="d-block">ماندهٔ فعلی تمام فروش‌های مشتریان</small></div></div></div>
    <div class="col-sm-6 col-xl-3 anim" style="--delay:.2s"><div class="kpi-card" style="--accent:#0ea5e9"><div class="kpi-head"><span class="kpi-icon"><i class="bi bi-box-seam"></i></span></div><h3 class="kpi-value">{{ $quantity($monthlyItemQuantity) }}</h3><p class="kpi-label">اقلام فروخته‌شده در این ماه</p><div class="kpi-foot d-block"><small>{{ number_format($newCustomers) }} مشتری جدید</small><small class="d-block">ثبت‌شده در این ماه</small></div></div></div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-xl-8 anim" style="--delay:.25s"><section class="panel"><div class="panel-head flex-wrap gap-2"><div><h3>فروش و سود ناخالص</h3><div class="chart-head-info"><span class="legend-chip" style="--c:#6366f1"><span class="dot"></span> فروش ثبت‌شده</span><span class="legend-chip" style="--c:#10b981"><span class="dot"></span> سود ناخالص</span></div></div><div class="d-flex align-items-center gap-2"><select class="form-select form-select-sm" id="dashboardCurrency" aria-label="واحد پول نمودار"><option value="USD">USD</option><option value="AFN">AFN</option></select><div class="segmented" role="group" aria-label="بازهٔ نمودار"><button type="button" data-period="week">هفته</button><button type="button" data-period="month" class="active">ماه</button><button type="button" data-period="year">سال</button></div></div></div><div class="panel-body"><div class="chart-wrap"><canvas id="revenueChart" aria-label="نمودار فروش و سود ناخالص" role="img"></canvas><div class="chart-fallback"><span>در بازهٔ انتخاب‌شده فروشی برای نمایش وجود ندارد.</span></div></div></div></section></div>
    <div class="col-xl-4 anim" style="--delay:.3s"><section class="panel"><div class="panel-head"><div><h3>اقلام فروخته‌شده بر اساس دسته</h3><p>فروش مشتریان در این ماه</p></div><span class="status-badge status-paid">{{ $quantity($categoryTotal) }} قلم</span></div><div class="panel-body pt-1"><div class="donut-wrap"><canvas id="categoryChart" aria-label="فروش به تفکیک دسته‌بندی»" role="img"></canvas><div class="donut-center"><strong>{{ $quantity($categoryTotal) }}</strong><span>قلم</span></div></div><ul class="donut-legend">@forelse($categories as $category)<li><span class="dot" style="background:{{ ['#6366f1','#a855f7','#10b981','#f43f5e','#f59e0b'][$loop->index] }}"></span><span class="name">{{ $category->category }}</span><span class="val">{{ $quantity($category->quantity) }}</span></li>@empty<li class="text-muted">هنوز فروشی ثبت نشده است.</li>@endforelse</ul></div></section></div>
  </div>

  <div class="row g-3">
    <div class="col-xl-8 anim" style="--delay:.35s"><section class="panel"><div class="panel-head"><div><h3>فروش‌های اخیر</h3><p>آخرین فروش‌های ثبت‌شده به مشتریان</p></div><a href="{{ route('all.sales') }}" class="panel-link">همهٔ فروش‌ها <i class="bi bi-arrow-left"></i></a></div><div class="table-responsive"><table class="table table-modern"><thead><tr><th>شماره</th><th>مشتری</th><th>تاریخ</th><th>اقلام</th><th>مبلغ</th><th>وضعیت</th><th>جزئیات</th></tr></thead><tbody>
      @forelse($recentSales as $sale)@php($isPaid=(float)$sale->due_amount<=0)@php($isPartial=(float)$sale->amount_paid>0)<tr><td><span class="order-id" dir="ltr">#{{ $sale->sale_id }}</span></td><td>{{ $sale->customer?->name ?? 'مشتری حذف‌شده' }}</td><td>{{ $sale->sale_date?->format('Y/m/d H:i') }}</td><td>{{ number_format($sale->items_count) }}</td><td><strong dir="ltr">{{ $money($sale->total_amount) }} {{ $sale->currency }}</strong></td><td>@if($isPaid)<span class="status-badge status-paid">پرداخت‌شده</span>@elseif($isPartial)<span class="status-badge status-processing">قسطی</span>@else<span class="status-badge status-pending">پرداخت‌نشده</span>@endif</td><td><a class="icon-btn sm" href="{{ route('sales.show',$sale->sale_id) }}" aria-label="جزئیات فروش {{ $sale->sale_id }}"><i class="bi bi-eye"></i></a></td></tr>@empty<tr><td colspan="7" class="text-center text-muted py-4">هنوز فروشی ثبت نشده است.</td></tr>@endforelse
      </tbody></table></div></section></div>
    <div class="col-xl-4 anim" style="--delay:.4s"><section class="panel"><div class="panel-head"><div><h3>محصولات پرفروش</h3><p>بر اساس تعداد فروش خالص این ماه</p></div><a href="{{ route('all.product') }}" class="panel-link">محصولات <i class="bi bi-arrow-left"></i></a></div><ul class="product-list">
      @forelse($topProducts as $product)<li class="product-item"><span class="product-thumb" style="--accent:{{ ['#6366f1','#8b5cf6','#f59e0b','#10b981','#f43f5e'][$loop->index] }}"><i class="bi bi-box-seam"></i></span><div class="product-info"><strong>{{ $product->name }}</strong><small>{{ $product->category ?: 'سایر' }} · {{ $quantity($product->quantity) }} فروخته‌شده</small></div><div class="product-amount"><strong>{{ $money($product->sales_usd) }} USD</strong><small>{{ $money($product->sales_afn) }} AFN</small></div></li>@empty<li class="text-muted text-center py-4">در این ماه محصولی فروخته نشده است.</li>@endforelse
    </ul></section></div>
  </div>
  <script type="application/json" id="dashboardChartData">@json(['periods'=>$chartPeriods,'categories'=>$chartCategories])</script>
</main>
@endsection
