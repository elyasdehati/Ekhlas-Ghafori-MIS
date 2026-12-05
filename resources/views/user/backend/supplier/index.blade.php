@extends('user.dashboard')
@section('page-key', 'suppliers')
@section('page-title', 'تأمین‌کنندگان')
@section('content')
<main class="content" id="main-content">
  <div class="page-intro anim">
    <div>
      <h2>تأمین‌کنندگان</h2>
      <p>فهرست تأمین‌کنندگان فروشگاه</p>
    </div>
    <div class="page-actions">
      <a href="#" class="btn btn-gradient"><i class="bi bi-plus-lg me-1"></i> افزودن تأمین‌کننده</a>
    </div>
  </div>

  <section class="panel anim">
    <div class="panel-head">
      <div><h3>فهرست تأمین‌کنندگان</h3></div>
    </div>
    <div class="table-responsive">
      <table class="table table-modern mb-0">
        <thead>
          <tr>
            <th>شماره</th>
            <th>شناسهٔ تأمین‌کننده</th>
            <th>نام</th>
            <th>کشور</th>
            <th>اطلاعات تماس</th>
            <th>عملیات</th>
          </tr>
        </thead>
        <tbody>
          @forelse(($suppliers ?? collect()) as $supplier)
            <tr>
              <td>{{ $loop->iteration }}</td>
              <td>{{ $supplier->supplier_id }}</td>
              <td><strong>{{ $supplier->name }}</strong></td>
              <td>{{ $supplier->country ?: '—' }}</td>
              <td>{{ $supplier->contact_info ?: '—' }}</td>
              <td>
                <div class="d-flex gap-2">
                  <a href="#" class="icon-btn sm" aria-label="ویرایش تأمین‌کننده"><i class="bi bi-pencil"></i></a>
                  <button type="button" class="icon-btn sm" aria-label="حذف تأمین‌کننده"><i class="bi bi-trash"></i></button>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center py-4">تأمین‌کننده‌ای ثبت نشده است.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
</main>
@endsection
