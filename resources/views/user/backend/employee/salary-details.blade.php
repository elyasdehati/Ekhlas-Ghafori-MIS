@extends('user.dashboard')
@section('page-key', 'salaries')
@section('page-title', 'جزئیات معاش کارمند')
@section('content')
<style>
  .salary-detail-page .salary-detail-card{height:100%;padding:1rem;border:1px solid var(--border);border-radius:14px;background:var(--surface)}
  .salary-detail-page .salary-detail-card small{display:block;color:var(--muted);margin-bottom:.25rem}.salary-detail-page .salary-detail-card strong{overflow-wrap:anywhere}
  .salary-detail-page .salary-history{min-width:820px}.salary-detail-page .salary-history th,.salary-detail-page .salary-history td{text-align:center;vertical-align:middle}
</style>
<main class="content salary-detail-page" id="main-content">
  <div class="page-intro"><div><h2>تاریخچهٔ معاش · {{ $employee->name }} {{ $employee->last_name }}</h2><p>معاش هر ماه بر اساس نوع و تاریخ برنامهٔ کارمند محاسبه شده است.</p></div><div class="page-actions d-flex flex-wrap gap-2"><a class="btn btn-soft" href="{{ route('employees.index') }}">بازگشت به کارمندان</a><a class="btn btn-soft" href="{{ route('salaries.index') }}">فهرست همهٔ معاش‌ها</a></div></div>
  <div class="row g-3 mb-3"><div class="col-12 col-md-6 col-xl-3"><div class="salary-detail-card"><small>کارمند</small><strong>{{ $employee->name }} {{ $employee->last_name }}</strong></div></div><div class="col-12 col-md-6 col-xl-3"><div class="salary-detail-card"><small>شعبه</small><strong>{{ $employee->branch?->name ?? '—' }}</strong></div></div><div class="col-12 col-md-6 col-xl-3"><div class="salary-detail-card"><small>مبلغ معاش</small><strong dir="ltr">{{ number_format((float)$employee->salary_amount,2) }} {{ $employee->salary_currency }}</strong></div></div><div class="col-12 col-md-6 col-xl-3"><div class="salary-detail-card"><small>برنامه</small><strong>{{ ['monthly'=>'ماهوار','weekly'=>'هفته‌وار','daily'=>'روزانه'][$employee->salary_type]??'—' }} · {{ $employee->salary_schedule_date?->format('Y/m/d') ?? '—' }}</strong></div></div></div>
  <section class="panel"><div class="panel-head"><div><h3>خلاصهٔ ماهانه</h3><p>معاش‌های موعدشده، پرداخت‌شده و پرداخت‌نشده به تفکیک ماه</p></div></div><x-table-toolbar :paginator="$months" :per-page="$perPage" />
    <div class="table-responsive"><table class="table table-modern salary-history mb-0"><thead><tr><th>ماه</th><th>تعداد سررسید</th><th>کامل پرداخت‌شده</th><th>قسطی / ناقص</th><th>پرداخت‌نشده</th><th>آینده</th><th>مجموع پرداخت</th><th>باقی‌ماندهٔ پرداخت</th><th>وضعیت ماه</th></tr></thead><tbody>
      @forelse($months as $month)<tr><td>{{ $month->month->format('Y/m') }}</td><td>{{ number_format($month->due_count) }}</td><td class="text-success">{{ number_format($month->paid_count) }}</td><td>{{ number_format($month->partial_count) }}</td><td class="{{ $month->unpaid_count?'text-danger':'text-muted' }}">{{ number_format($month->unpaid_count) }}</td><td>{{ number_format($month->upcoming_count) }}</td><td dir="ltr">{{ number_format((float)$month->paid_amount,2) }} {{ $employee->salary_currency }}</td><td dir="ltr" class="{{ $month->unpaid_amount>0?'text-danger':'' }}">{{ number_format((float)$month->unpaid_amount,2) }} {{ $employee->salary_currency }}</td><td>@if($month->unpaid_count)<span class="badge text-bg-danger">باقی‌دار</span>@elseif($month->partial_count)<span class="badge text-bg-warning">قسطی</span>@elseif($month->upcoming_count)<span class="badge text-bg-secondary">در انتظار</span>@else<span class="badge text-bg-success">تکمیل</span>@endif</td></tr>@empty<tr><td colspan="9" class="text-center py-5">برای این کارمند هنوز دورهٔ معاشی در برنامه نیست.</td></tr>@endforelse
    </tbody></table></div><x-table-pagination :paginator="$months" />
  </section>
</main>
@endsection
