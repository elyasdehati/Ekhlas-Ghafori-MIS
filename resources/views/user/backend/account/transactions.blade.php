@extends('user.dashboard')
@section('page-key', 'accounts')
@section('page-title', 'تراکنش‌های حساب')
@section('content')
<main class="content" id="main-content">
  <div class="page-intro"><div><h2>تاریخچهٔ تراکنش‌های حساب</h2><p>ورودی‌ها، خروجی‌ها و تبدیل‌های ارزی ثبت‌شده.</p></div><a class="btn btn-soft" href="{{ route('accounts.index') }}">بازگشت به حساب‌ها</a></div>
  <section class="panel"><div class="panel-head flex-wrap gap-2"><div><h3>همهٔ تراکنش‌ها</h3><p>{{ $transactions->total() }} تراکنش</p></div>
    <form class="d-flex flex-wrap gap-2" method="GET" action="{{ route('accounts.transactions') }}">
      <select class="form-select" name="currency"><option value="">همهٔ ارزها</option><option value="USD" @selected(($filters['currency'] ?? '')==='USD')>USD</option><option value="AFN" @selected(($filters['currency'] ?? '')==='AFN')>AFN</option></select>
      <select class="form-select" name="account_id"><option value="">همهٔ حساب‌ها</option>@foreach($accounts as $account)<option value="{{ $account->account_id }}" @selected((string)($filters['account_id'] ?? '')===(string)$account->account_id)>{{ $account->name }} · {{ $account->branch?->name ?? 'فروشگاه اصلی' }}</option>@endforeach</select>
      <input class="form-control" type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" aria-label="از تاریخ"><input class="form-control" type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" aria-label="تا تاریخ"><button class="btn btn-soft">پالایش</button>
    </form>
  </div><div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>تاریخ</th><th>حساب</th><th>جهت</th><th>مبلغ</th><th>نرخ تبدیل</th><th>توضیحات</th><th>تبدیل مرتبط</th></tr></thead><tbody>
    @forelse($transactions as $transaction)<tr><td>{{ $transaction->transaction_date->format('Y-m-d H:i') }}</td><td><a href="{{ route('accounts.show',$transaction->account_id) }}">{{ $transaction->account->name }}</a><small class="d-block text-muted">{{ $transaction->account->branch?->name ?? 'فروشگاه اصلی' }}</small></td><td>{{ $transaction->direction === 'in' ? 'ورودی' : 'خروجی' }}</td><td dir="ltr">{{ \App\Support\MoneyFormatter::format($transaction->amount) }} {{ $transaction->currency }}</td><td dir="ltr">{{ $transaction->exchange?->exchange_rate ? $transaction->exchange->exchange_rate.' AFN/USD' : '—' }}</td><td>{{ $transaction->description ?: '—' }}</td><td>{{ $transaction->exchange_id ? substr($transaction->exchange_id,0,8) : '—' }}</td></tr>@empty<tr><td colspan="7" class="text-center text-muted py-5">تراکنشی ثبت نشده است.</td></tr>@endforelse
  </tbody></table></div><div class="p-3">{{ $transactions->links() }}</div></section>
</main>
@endsection
