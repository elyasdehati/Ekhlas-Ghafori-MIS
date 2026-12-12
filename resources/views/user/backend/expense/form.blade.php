@extends('user.dashboard')
@section('page-key', 'expenses')
@section('page-title', $expense ? 'ویرایش مصرف' : 'ثبت مصرف')
@section('content')
<main class="content" id="main-content">
  <div class="page-intro anim"><div><h2>{{ $expense ? 'ویرایش مصرف' : 'ثبت مصرف' }}</h2><p>مبلغ و واحد پول را مطابق رسید مصرف ثبت کنید.</p></div><div class="page-actions"><a href="{{ $expense ? route('expenses.show',$expense->id) : route('all.expenses') }}" class="btn btn-soft"><i class="bi bi-arrow-right me-1"></i> بازگشت</a></div></div>
  @if($errors->any())<div class="alert alert-danger alert-dismissible fade show" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button></div>@endif
  <section class="panel anim"><div class="panel-head"><div><h3>مشخصات مصرف</h3><p>فیلدهای دارای ستاره الزامی هستند.</p></div></div><div class="p-3">
    <form method="POST" action="{{ $expense ? route('expenses.update',$expense->id) : route('expenses.store') }}" class="row g-3">
      @csrf @if($expense) @method('PATCH') @endif
      <div class="col-12 col-md-6"><label for="expenseTitle" class="form-label">عنوان مصرف <span class="text-danger">*</span></label><input id="expenseTitle" name="title" class="form-control" value="{{ old('title',$expense?->title) }}" maxlength="255" required></div>
      <div class="col-12 col-md-6"><label for="expenseCategory" class="form-label">دسته‌بندی</label><select id="expenseCategory" name="category" class="form-select"><option value="">انتخاب دسته‌بندی</option>@foreach($expenseCategories as $category)<option value="{{ $category }}" @selected(old('category',$expense?->category)===$category)>{{ $category }}</option>@endforeach</select></div>
      <div class="col-12 col-md-4"><label for="expenseAmount" class="form-label">مبلغ <span class="text-danger">*</span></label><input id="expenseAmount" name="amount" type="number" min="0.01" step="0.01" class="form-control" value="{{ old('amount',$expense?->amount) }}" required></div>
      <div class="col-12 col-md-4"><label for="expenseCurrency" class="form-label">واحد پول <span class="text-danger">*</span></label><select id="expenseCurrency" name="currency" class="form-select" required><option value="USD" @selected(old('currency',$expense?->currency??'USD')==='USD')>USD — دلار</option><option value="AFN" @selected(old('currency',$expense?->currency??'USD')==='AFN')>AFN — افغانی</option></select></div>
      <div class="col-12 col-md-4"><label for="expenseDate" class="form-label">تاریخ مصرف <span class="text-danger">*</span></label><input id="expenseDate" name="expense_date" type="date" class="form-control" value="{{ old('expense_date',$expense?->expense_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required></div>
      <div class="col-12 col-md-6"><label class="form-label">پرداخت از حساب نقد یا بانک فروشگاه اصلی <span class="text-danger">*</span></label><select name="account_id" class="form-select" required><option value="">انتخاب حساب پرداخت</option>@foreach($paymentAccounts as $account)<option value="{{ $account->account_id }}" @selected((string)old('account_id',$expense?->account_id)===(string)$account->account_id)>{{ $account->name }} · {{ $account->account_code }}</option>@endforeach</select></div>
      <div class="col-12"><label for="expenseNote" class="form-label">یادداشت</label><textarea id="expenseNote" name="note" rows="4" maxlength="5000" class="form-control">{{ old('note',$expense?->note) }}</textarea></div>
      <div class="col-12 d-flex justify-content-end gap-2"><a href="{{ $expense ? route('expenses.show',$expense->id) : route('all.expenses') }}" class="btn btn-soft">انصراف</a><button class="btn btn-gradient" type="submit"><i class="bi bi-check-lg me-1"></i>{{ $expense ? 'ذخیرهٔ تغییرات' : 'ثبت مصرف' }}</button></div>
    </form>
  </div></section>
</main>
@endsection
