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
      <div class="col-12 col-md-6"><label for="dueTitle" class="form-label">عنوان قرض <span class="text-danger">*</span></label><input id="dueTitle" name="title" class="form-control" value="{{ old('title',$due?->title) }}" maxlength="255" required></div>
      <div class="col-12 col-md-6"><label for="debtorName" class="form-label">نام قرض‌گیرنده <span class="text-danger">*</span></label><input id="debtorName" name="debtor_name" class="form-control" value="{{ old('debtor_name',$due?->debtor_name) }}" maxlength="255" required></div>
      <div class="col-12 col-md-4"><label for="dueCurrency" class="form-label">واحد پول</label><select id="dueCurrency" name="currency" class="form-select"><option value="USD" @selected(old('currency',$due?->currency??'USD')==='USD')>USD — دلار</option><option value="AFN" @selected(old('currency',$due?->currency??'USD')==='AFN')>AFN — افغانی</option></select></div>
      <div class="col-12 col-md-4"><label for="dueAmount" class="form-label">مبلغ کل <span class="text-danger">*</span></label><input id="dueAmount" name="amount" type="number" min="0.01" step="0.01" class="form-control" value="{{ old('amount',$due?->amount) }}" required></div>
      <div class="col-12 col-md-4"><label for="duePaid" class="form-label">مبلغ پرداخت‌شده</label><input id="duePaid" name="amount_paid" type="number" min="0" step="0.01" class="form-control" value="{{ old('amount_paid',$due?->amount_paid??'0.00') }}" @disabled($due)><small class="form-text">برای پرداخت‌های بعدی، از صفحهٔ جزئیات قرض استفاده کنید.</small></div>
      @if(!$due)<div class="col-12 col-md-6"><label class="form-label">دریافت اولیه به حساب</label><select name="payment_account_id" class="form-select"><option value="">انتخاب حساب، اگر پرداخت اولیه ثبت می‌کنید</option>@foreach($paymentAccounts as $account)<option value="{{ $account->account_id }}" @selected((string)old('payment_account_id')===(string)$account->account_id)>{{ $account->name }} · {{ $account->account_code }}</option>@endforeach</select></div>@endif
      <div class="col-12 col-md-6"><label for="dueDate" class="form-label">تاریخ مورد انتظار پرداخت</label><input id="dueDate" name="due_date" type="date" class="form-control" value="{{ old('due_date',$due?->due_date?->format('Y-m-d')) }}"></div>
      <div class="col-12"><label for="dueNote" class="form-label">یادداشت</label><textarea id="dueNote" name="note" rows="4" maxlength="5000" class="form-control">{{ old('note',$due?->note) }}</textarea></div>
      <div class="col-12 d-flex justify-content-end gap-2"><a href="{{ $due ? route('dues.show',$due->id) : route('all.dues') }}" class="btn btn-soft">انصراف</a><button class="btn btn-gradient" type="submit"><i class="bi bi-check-lg me-1"></i>{{ $due ? 'ذخیرهٔ تغییرات' : 'ثبت قرض' }}</button></div>
    </form>
  </div></section>
</main>
@endsection
