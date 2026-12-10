@extends('user.dashboard')
@section('page-key', 'sales')
@section('page-title', 'ویرایش فروش')
@section('content')
<main class="content" id="main-content">
  <div class="page-intro anim">
    <div><h2>ویرایش فروش #{{ $sale->sale_id }}</h2><p>همان فرم ثبت فروش را برای اصلاح مشخصات، اقلام و مبلغ پرداخت‌شده استفاده کنید.</p></div>
    <div class="page-actions"><a href="{{ route('sales.show',$sale->sale_id) }}" class="btn btn-soft"><i class="bi bi-arrow-right me-1"></i> بازگشت به جزئیات</a></div>
  </div>
  @include('user.backend.sale._form', ['saleModal' => false, 'saleEdit' => true])
</main>
@endsection
