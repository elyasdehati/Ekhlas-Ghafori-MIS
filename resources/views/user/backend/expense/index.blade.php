@extends('user.dashboard')
@section('page-key', 'expenses')
@section('page-title', 'مصارف')
@section('content')
<style>
  .expense-page .expense-toast{position:fixed;top:1rem;right:1rem;z-index:1090;width:min(390px,calc(100vw - 2rem))}
  .expense-page .summary-card{height:100%;border:1px solid var(--border);border-radius:14px;background:var(--surface);padding:1rem 1.1rem;display:flex;align-items:center;gap:.85rem}
  .expense-page .summary-icon{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:rgba(99,102,241,.12);color:#4f46e5;font-size:1.2rem;flex:none}
  .expense-page .summary-label{font-size:.85rem;color:var(--muted,#64748b)}.expense-page .summary-value{font-size:1.1rem;font-weight:700;direction:ltr;text-align:right}
  .expense-page .expenses-table{width:100%;min-width:850px;table-layout:fixed}.expense-page .expenses-table th,.expense-page .expenses-table td{vertical-align:middle;overflow:hidden;text-overflow:ellipsis}.expense-page .expenses-table td.money{direction:ltr;text-align:right;white-space:nowrap;unicode-bidi:isolate}
  @media(max-width:575.98px){.expense-page .page-actions,.expense-page .page-actions .btn{width:100%}.expense-page .filter-form>*{width:100%}}
</style>
<main class="content expense-page" id="main-content">
  <div class="page-intro anim"><div><h2>مدیریت مصارف</h2><p>مصارف ثبت‌شده را همراه با مبلغ، واحد پول و تاریخ دنبال کنید.</p></div><div class="page-actions"><a href="{{ route('expenses.create') }}" class="btn btn-gradient"><i class="bi bi-plus-lg me-1"></i> ثبت مصرف</a></div></div>

  @if(session('success') || session('error'))
    <div class="toast-container expense-toast"><div id="expenseToast" class="toast baz-toast {{ session('error') ? 'toast-error' : 'toast-success' }}" role="status" aria-live="polite" data-bs-delay="6000"><div class="toast-body"><span class="toast-ico"><i class="bi {{ session('error') ? 'bi-exclamation-lg' : 'bi-check-lg' }}"></i></span><p>{{ session('success') ?? session('error') }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div></div></div>
  @endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

  <div class="row g-3 mb-3 anim">
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon"><i class="bi bi-receipt"></i></span><div><div class="summary-label">تعداد مصارف</div><div class="summary-value">{{ number_format($expenseCount) }}</div></div></div></div>
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon"><i class="bi bi-currency-dollar"></i></span><div><div class="summary-label">مجموع USD</div><div class="summary-value">{{ number_format((float)$totalUsd,2) }} $</div></div></div></div>
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon"><i class="bi bi-currency-exchange"></i></span><div><div class="summary-label">مجموع AFN</div><div class="summary-value">{{ number_format((float)$totalAfn,2) }} ؋</div></div></div></div>
  </div>

  <section class="panel anim"><div class="panel-head flex-wrap gap-3"><div><h3>فهرست مصارف</h3><p>نتایج: {{ $expenses->total() }}</p></div>
    <form class="filter-form d-flex flex-wrap gap-2" method="GET" action="{{ route('all.expenses') }}" role="search"><input type="hidden" name="per_page" value="{{ $perPage }}">
      <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="عنوان، دسته یا یادداشت" aria-label="جستجوی مصارف">
      <select class="form-select" name="currency" aria-label="واحد پول"><option value="">همهٔ ارزها</option><option value="USD" @selected(($filters['currency'] ?? '')==='USD')>USD</option><option value="AFN" @selected(($filters['currency'] ?? '')==='AFN')>AFN</option></select>
      <button class="btn btn-soft" type="submit"><i class="bi bi-search"></i> جستجو</button>
    </form>
  </div>
  <x-table-toolbar :paginator="$expenses" :per-page="$perPage" />
  <div class="table-responsive"><table class="table table-modern expenses-table mb-0"><colgroup><col style="width:7%"><col style="width:23%"><col style="width:17%"><col style="width:15%"><col style="width:12%"><col style="width:9%"><col style="width:17%"></colgroup><thead><tr><th>شماره</th><th>عنوان</th><th>دسته</th><th>مبلغ</th><th>تاریخ</th><th>ارز</th><th>عملیات</th></tr></thead><tbody>
    @forelse($expenses as $expense)
      <tr><td>#{{ $expense->id }}</td><td><strong>{{ $expense->title ?: '—' }}</strong></td><td>{{ $expense->category ?: '—' }}</td><td class="money">{{ $expense->amount === null ? '—' : number_format((float)$expense->amount,2).' '.($expense->currency === 'USD' ? '$' : '؋') }}</td><td>{{ $expense->expense_date?->format('Y/m/d') ?? '—' }}</td><td>{{ $expense->currency }}</td><td><div class="d-flex gap-1"><a class="btn btn-sm btn-soft" href="{{ route('expenses.show',$expense->id) }}" aria-label="جزئیات"><i class="bi bi-eye"></i></a><a class="btn btn-sm btn-soft" href="{{ route('expenses.edit',$expense->id) }}" aria-label="ویرایش"><i class="bi bi-pencil-square"></i></a><form method="POST" action="{{ route('expenses.destroy',$expense->id) }}" class="expense-delete-form">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger" aria-label="حذف"><i class="bi bi-trash3"></i></button></form></div></td></tr>
    @empty
      <tr><td colspan="7" class="text-center py-5"><div class="empty-state"><i class="bi bi-receipt"></i><strong>{{ $search ? 'مصرفی پیدا نشد' : 'هنوز مصرفی ثبت نشده است' }}</strong><p>برای شروع، یک مصرف ثبت کنید.</p></div></td></tr>
    @endforelse
  </tbody></table></div>
  <x-table-pagination :paginator="$expenses" />
  </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const toast = document.getElementById('expenseToast');
  if (toast) bootstrap.Toast.getOrCreateInstance(toast).show();
  document.querySelectorAll('.expense-delete-form').forEach((form) => form.addEventListener('submit', (event) => {
    event.preventDefault();
    Swal.fire({title:'حذف مصرف؟',text:'این مصرف برای همیشه حذف می‌شود.',icon:'warning',showCancelButton:true,confirmButtonText:'حذف مصرف',cancelButtonText:'انصراف',reverseButtons:true}).then((result) => { if (result.isConfirmed) form.submit(); });
  }));
});
</script>
@endsection
