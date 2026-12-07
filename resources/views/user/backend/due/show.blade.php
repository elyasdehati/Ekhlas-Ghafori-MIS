@extends('user.dashboard')
@section('page-key', 'dues')
@section('page-title', 'جزئیات قرض متفرقه')
@section('content')
<main class="content">
  <div class="page-intro anim"><div><h2>{{ $due->title }}</h2><p>شناسهٔ قرض #{{ $due->id }} · {{ $due->debtor_name }}</p></div><div class="page-actions d-flex flex-wrap gap-2"><a href="{{ route('dues.edit',$due->id) }}" class="btn btn-gradient"><i class="bi bi-pencil-square me-1"></i> ویرایش</a><form method="POST" action="{{ route('dues.destroy',$due->id) }}" onsubmit="return confirm('این قرض حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-danger" type="submit"><i class="bi bi-trash3 me-1"></i> حذف</button></form><a href="{{ route('all.dues') }}" class="btn btn-soft"><i class="bi bi-arrow-right me-1"></i> بازگشت به قرض‌ها</a></div></div>
  @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
  <div class="row g-3 mb-3 anim">
    @php($symbol=$due->currency==='USD'?'$':'؋')
    <div class="col-12 col-sm-4"><div class="panel p-3"><div class="text-muted">مبلغ کل</div><strong>{{ number_format((float)$due->amount,2) }} {{ $symbol }}</strong></div></div>
    <div class="col-12 col-sm-4"><div class="panel p-3"><div class="text-muted">پرداخت‌شده</div><strong class="text-success">{{ number_format((float)$due->amount_paid,2) }} {{ $symbol }}</strong></div></div>
    <div class="col-12 col-sm-4"><div class="panel p-3"><div class="text-muted">باقی‌مانده</div><strong class="{{ (float)$due->due_amount>0?'text-danger':'text-success' }}">{{ number_format((float)$due->due_amount,2) }} {{ $symbol }}</strong></div></div>
  </div>
  <section class="panel anim"><div class="panel-head"><div><h3>اطلاعات قرض</h3></div></div><div class="p-3"><dl class="row mb-0"><dt class="col-sm-3 mb-2">عنوان</dt><dd class="col-sm-9">{{ $due->title }}</dd><dt class="col-sm-3 mb-2">قرض‌گیرنده</dt><dd class="col-sm-9">{{ $due->debtor_name }}</dd><dt class="col-sm-3 mb-2">واحد پول</dt><dd class="col-sm-9">{{ $due->currency }}</dd><dt class="col-sm-3 mb-2">تاریخ مورد انتظار پرداخت</dt><dd class="col-sm-9">{{ $due->due_date?->format('Y/m/d') ?? '—' }}</dd><dt class="col-sm-3">یادداشت</dt><dd class="col-sm-9" style="white-space:pre-wrap">{{ $due->note ?: '—' }}</dd></dl></div></section>
</main>
@endsection
