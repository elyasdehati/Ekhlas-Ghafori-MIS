@extends('user.dashboard')
@section('page-key', 'suppliers')
@section('page-title', 'تأمین‌کنندگان')
@section('content')
<style>
  .supplier-page .page-intro p { font-size: .95rem; }
  .supplier-page .panel-head h3 { font-size: 1.1rem; }
  .supplier-page .supplier-edit { color: #4f46e5; background: rgba(99, 102, 241, .1); border-color: rgba(99, 102, 241, .2); }
  .supplier-page .supplier-edit:hover { color: #4338ca; background: rgba(99, 102, 241, .18); }
  .supplier-page .supplier-delete { color: #e11d48; background: rgba(244, 63, 94, .1); border-color: rgba(244, 63, 94, .2); }
  .supplier-page .supplier-delete:hover { color: #be123c; background: rgba(244, 63, 94, .18); }
  .supplier-toast { position: fixed; top: 1rem; right: 1rem; z-index: 1090; width: min(360px, calc(100vw - 2rem)); }
  #addSupplierModal .modal-header, #editSupplierModal .modal-header { position: relative; }
  #addSupplierModal .modal-header .btn-close, #editSupplierModal .modal-header .btn-close { position: absolute; top: 1.25rem; left: 1.25rem; margin: 0; }
  #addSupplierModal .modal-title, #editSupplierModal .modal-title { padding-left: 2rem; }
  html[data-bs-theme="dark"] .supplier-delete-alert { background: var(--surface) !important; color: var(--text) !important; border: 1px solid var(--border); }
  html[data-bs-theme="dark"] .supplier-delete-alert .swal2-title,
  html[data-bs-theme="dark"] .supplier-delete-alert .swal2-html-container { color: var(--text) !important; }
</style>
<main class="content supplier-page" id="main-content">
  <div class="page-intro anim">
    <div>
      <h2>تأمین‌کنندگان</h2>
      <p>فهرست تأمین‌کنندگان فروشگاه</p>
    </div>
    <div class="page-actions">
      <button type="button" class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addSupplierModal"><i class="bi bi-plus-lg me-1"></i> افزودن تأمین‌کننده</button>
    </div>
  </div>

  @if(session('success'))
    <div class="toast-container supplier-toast">
      <div id="supplierSuccessToast" class="toast baz-toast toast-success" role="status" aria-live="polite" aria-atomic="true" data-bs-delay="5000">
        <div class="toast-body"><span class="toast-ico"><i class="bi bi-check-lg"></i></span><p>{{ session('success') }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div>
      </div>
    </div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button>
    </div>
  @endif

  <section class="panel anim">
    <div class="panel-head">
      <div><h3>فهرست تأمین‌کنندگان</h3></div>
    </div>
    <x-table-toolbar :paginator="$suppliers" :per-page="$perPage" />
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
              <td>{{ $suppliers->firstItem() + $loop->index }}</td>
              <td>{{ $supplier->supplier_id }}</td>
              <td><strong>{{ $supplier->name }}</strong></td>
              <td>{{ $supplier->country ?: '—' }}</td>
              <td>{{ $supplier->contact_info ?: '—' }}</td>
              <td>
                <div class="d-flex gap-2">
                  <button type="button" class="icon-btn sm supplier-edit" aria-label="ویرایش تأمین‌کننده"
                    data-bs-toggle="modal" data-bs-target="#editSupplierModal"
                    data-action="{{ route('suppliers.update', $supplier->supplier_id) }}"
                    data-name="{{ $supplier->name }}" data-country="{{ $supplier->country }}" data-contact="{{ $supplier->contact_info }}">
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <form method="POST" action="{{ route('suppliers.destroy', $supplier->supplier_id) }}" class="supplier-delete-form">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="icon-btn sm supplier-delete" aria-label="حذف تأمین‌کننده"><i class="bi bi-trash3-fill"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center py-4">تأمین‌کننده‌ای ثبت نشده است.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <x-table-pagination :paginator="$suppliers" />
  </section>
</main>

<div class="modal fade" id="addSupplierModal" tabindex="-1" aria-labelledby="addSupplierModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="{{ route('suppliers.store') }}">
        @csrf
        <div class="modal-header">
          <h2 class="modal-title fs-5" id="addSupplierModalLabel">افزودن تأمین‌کننده</h2>
          <button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="supplierName" class="form-label">نام</label>
            <input id="supplierName" name="name" type="text" class="form-control" value="{{ old('name') }}" required maxlength="255" autocomplete="organization">
          </div>
          <div class="mb-3">
            <label for="supplierCountry" class="form-label">کشور</label>
            <input id="supplierCountry" name="country" type="text" class="form-control" value="{{ old('country') }}" maxlength="255" autocomplete="country-name">
          </div>
          <div>
            <label for="supplierContactInfo" class="form-label">اطلاعات تماس</label>
            <textarea id="supplierContactInfo" name="contact_info" class="form-control" rows="4">{{ old('contact_info') }}</textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">انصراف</button>
          <button type="submit" class="btn btn-gradient">ذخیره</button>
        </div>
      </form>
    </div>
  </div>
</div>
<div class="modal fade" id="editSupplierModal" tabindex="-1" aria-labelledby="editSupplierModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="editSupplierForm" method="POST">
        @csrf
        @method('PATCH')
        <div class="modal-header">
          <h2 class="modal-title fs-5" id="editSupplierModalLabel">ویرایش تأمین‌کننده</h2>
          <button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3"><label for="editSupplierName" class="form-label">نام</label><input id="editSupplierName" name="name" type="text" class="form-control" required maxlength="255"></div>
          <div class="mb-3"><label for="editSupplierCountry" class="form-label">کشور</label><input id="editSupplierCountry" name="country" type="text" class="form-control" maxlength="255"></div>
          <div><label for="editSupplierContactInfo" class="form-label">اطلاعات تماس</label><textarea id="editSupplierContactInfo" name="contact_info" class="form-control" rows="4"></textarea></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">انصراف</button>
          <button type="submit" class="btn btn-gradient">ذخیرهٔ تغییرات</button>
        </div>
      </form>
    </div>
  </div>
</div>
@if($errors->any())
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      bootstrap.Modal.getOrCreateInstance(document.getElementById('addSupplierModal')).show();
    });
  </script>
@endif
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const successToast = document.getElementById('supplierSuccessToast');
    if (successToast) bootstrap.Toast.getOrCreateInstance(successToast).show();

    const editModal = document.getElementById('editSupplierModal');
    editModal.addEventListener('show.bs.modal', function (event) {
      const trigger = event.relatedTarget;
      document.getElementById('editSupplierForm').action = trigger.dataset.action;
      document.getElementById('editSupplierName').value = trigger.dataset.name || '';
      document.getElementById('editSupplierCountry').value = trigger.dataset.country || '';
      document.getElementById('editSupplierContactInfo').value = trigger.dataset.contact || '';
    });

    document.querySelectorAll('.supplier-delete-form').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        Swal.fire({
          title: 'حذف تأمین‌کننده؟',
          text: 'این مورد برای همیشه حذف خواهد شد.',
          icon: 'warning',
          customClass: { popup: 'supplier-delete-alert' },
          background: document.documentElement.dataset.bsTheme === 'dark' ? '#1e293b' : undefined,
          color: document.documentElement.dataset.bsTheme === 'dark' ? '#f1f5f9' : undefined,
          showCancelButton: true,
          confirmButtonText: 'بله، حذف شود',
          cancelButtonText: 'انصراف',
          reverseButtons: true
        }).then(function (result) {
          if (result.isConfirmed) form.submit();
        });
      });
    });
  });
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endsection
