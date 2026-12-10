@extends('user.dashboard')
@section('page-key', 'dues')
@section('page-title', $due ? 'ویرایش قرض متفرقه' : 'ثبت قرض متفرقه')
@section('content')
<main class="content">
  <div class="page-intro anim"><div><h2>{{ $due ? 'ویرایش قرض متفرقه' : 'ثبت قرض متفرقه' }}</h2><p>برای قرض‌های خارج از فروش محصولات و فروش شعبه‌ای.</p></div><div class="page-actions"><a href="{{ $due ? route('dues.show',$due->id) : route('all.dues') }}" class="btn btn-soft"><i class="bi bi-arrow-right me-1"></i> بازگشت</a></div></div>
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  <section class="panel anim"><div class="panel-head"><div><h3>مشخصات قرض</h3><p>مبلغ باقی‌مانده از مبلغ کل و پرداخت‌شده محاسبه می‌شود.</p></div></div><div class="p-3">
    <form method="POST" action="{{ $due ? route('dues.update',$due->id) : route('dues.store') }}" class="row g-3">
      @csrf @if($due) @method('PATCH') @endif
      @include('user.backend.due._form-fields', ['due' => $due, 'paymentAccounts' => $paymentAccounts, 'modal' => false])
    </form>
  </div></section>
</main>
@endsection
