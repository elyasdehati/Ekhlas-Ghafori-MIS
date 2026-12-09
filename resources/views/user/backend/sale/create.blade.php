@extends('user.dashboard')
@section('page-key', 'sales')
@section('page-title', 'ثبت فروش')
@section('content')
<main class="content sale-create" id="main-content">
  <div class="page-intro anim"><div><h2>ثبت فروش جدید</h2><p>فروش به مشتری را همراه با اقلام، پرداخت و موجودی ثبت کنید.</p></div><div class="page-actions"><a href="{{ route('all.sales') }}" class="btn btn-soft"><i class="bi bi-arrow-right me-1"></i> بازگشت</a></div></div>
  @include('user.backend.sale._form', ['saleModal' => false])
</main>
@endsection
