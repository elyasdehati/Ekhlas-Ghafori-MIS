@extends('user.dashboard')
@section('page-key', 'warehouses')
@section('page-title', 'گدام ها')
@section('content')
<style>
  .warehouse-page .table-modern th,.warehouse-page .table-modern td{vertical-align:middle}
  .warehouse-page .warehouse-toast{position:fixed;top:1rem;right:1rem;z-index:1090;width:min(360px,calc(100vw - 2rem))}
  .warehouse-page .warehouse-action{border:0;background:transparent;padding:.35rem .5rem;color:#4f46e5}
  .warehouse-page .warehouse-action.delete{color:#e11d48}
  .warehouse-page .warehouse-note{max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  #addWarehouseModal .modal-header,#editWarehouseModal .modal-header,#viewWarehouseModal .modal-header{position:relative;padding-left:3rem}
  #addWarehouseModal .modal-header .btn-close,#editWarehouseModal .modal-header .btn-close,#viewWarehouseModal .modal-header .btn-close{position:absolute;top:1.25rem;left:1.25rem;margin:0}
  html[data-bs-theme="dark"] .warehouse-delete-alert{background:var(--surface)!important;color:var(--text)!important;border:1px solid var(--border)}
  html[data-bs-theme="dark"] .warehouse-delete-alert .swal2-title,html[data-bs-theme="dark"] .warehouse-delete-alert .swal2-html-container{color:var(--text)!important}
</style>
<main class="content warehouse-page" id="main-content">
  <div class="page-intro anim">
    <div><h2>گدام ها</h2><p>فهرست و اطلاعات گدام های فروشگاه</p></div>
    <div class="page-actions"><button type="button" class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addWarehouseModal"><i class="bi bi-plus-lg me-1"></i> افزودن گدام</button></div>
  </div>

  @if(session('success') || session('error'))
    <div class="toast-container warehouse-toast"><div id="warehouseSuccessToast" class="toast baz-toast {{ session('error') ? 'toast-error' : 'toast-success' }}" role="status" aria-live="polite" aria-atomic="true" data-bs-delay="5000"><div class="toast-body"><span class="toast-ico"><i class="bi {{ session('error') ? 'bi-exclamation-lg' : 'bi-check-lg' }}"></i></span><p>{{ session('success') ?? session('error') }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div></div></div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><strong>لطفاً اطلاعات را بررسی کنید:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button></div>
  @endif

  <section class="panel anim">
    <div class="panel-head"><div><h3>فهرست گدام ها</h3><p>تعداد گدام ها: {{ $warehouses->total() }}</p></div></div>
    <x-table-toolbar :paginator="$warehouses" :per-page="$perPage" />
    <div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>شماره</th><th>شناسهٔ گدام</th><th>موقعیت</th><th>یادداشت</th><th>عملیات</th></tr></thead><tbody>
      @forelse($warehouses as $warehouse)
        <tr><td>{{ $warehouses->firstItem() + $loop->index }}</td><td>{{ $warehouse->warehouse_id }}</td><td><strong>{{ $warehouse->location }}</strong></td><td class="warehouse-note">{{ $warehouse->note ?: '—' }}</td><td><div class="d-flex align-items-center gap-1">
          <button type="button" class="warehouse-action" title="مشاهده" aria-label="مشاهدهٔ گدام" data-bs-toggle="modal" data-bs-target="#viewWarehouseModal" data-id="{{ $warehouse->warehouse_id }}" data-location="{{ $warehouse->location }}" data-note="{{ $warehouse->note }}"><i class="bi bi-eye"></i></button>
          <button type="button" class="warehouse-action" title="ویرایش" aria-label="ویرایش گدام" data-warehouse-edit data-bs-toggle="modal" data-bs-target="#editWarehouseModal" data-id="{{ $warehouse->warehouse_id }}" data-action="{{ route('warehouses.update', $warehouse->warehouse_id) }}" data-location="{{ $warehouse->location }}" data-note="{{ $warehouse->note }}"><i class="bi bi-pencil-square"></i></button>
          <form method="POST" action="{{ route('warehouses.destroy', $warehouse->warehouse_id) }}" class="warehouse-delete-form">@csrf @method('DELETE')<button type="submit" class="warehouse-action delete" title="حذف" aria-label="حذف گدام"><i class="bi bi-trash3"></i></button></form>
        </div></td></tr>
      @empty
        <tr><td colspan="5" class="text-center py-4">هنوز گدامی ثبت نشده است.</td></tr>
      @endforelse
    </tbody></table></div><x-table-pagination :paginator="$warehouses" />
  </section>
</main>

<div class="modal fade" id="addWarehouseModal" tabindex="-1" aria-labelledby="addWarehouseModalLabel" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><form method="POST" action="{{ route('warehouses.store') }}">@csrf
  <div class="modal-header"><h2 class="modal-title fs-5" id="addWarehouseModalLabel">افزودن گدام</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div>
  <div class="modal-body"><div class="mb-3"><label for="warehouseLocation" class="form-label">موقعیت گدام <span class="text-danger">*</span></label><input id="warehouseLocation" name="location" type="text" class="form-control" value="{{ old('location') }}" required maxlength="255" autocomplete="address-level2"></div><div><label for="warehouseNote" class="form-label">یادداشت</label><textarea id="warehouseNote" name="note" class="form-control" rows="4">{{ old('note') }}</textarea></div></div>
  <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">انصراف</button><button type="submit" class="btn btn-gradient">ذخیرهٔ گدام</button></div>
</form></div></div></div>

<div class="modal fade" id="editWarehouseModal" tabindex="-1" aria-labelledby="editWarehouseModalLabel" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><form id="editWarehouseForm" method="POST">@csrf @method('PATCH')<input type="hidden" name="warehouse_id" id="editWarehouseId">
  <div class="modal-header"><h2 class="modal-title fs-5" id="editWarehouseModalLabel">ویرایش گدام</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div>
  <div class="modal-body"><div class="mb-3"><label for="editWarehouseLocation" class="form-label">موقعیت گدام <span class="text-danger">*</span></label><input id="editWarehouseLocation" name="location" type="text" class="form-control" required maxlength="255"></div><div><label for="editWarehouseNote" class="form-label">یادداشت</label><textarea id="editWarehouseNote" name="note" class="form-control" rows="4"></textarea></div></div>
  <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">انصراف</button><button type="submit" class="btn btn-gradient">ذخیرهٔ تغییرات</button></div>
</form></div></div></div>

<div class="modal fade" id="viewWarehouseModal" tabindex="-1" aria-labelledby="viewWarehouseModalLabel" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
  <div class="modal-header"><h2 class="modal-title fs-5" id="viewWarehouseModalLabel">جزئیات گدام</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div>
  <div class="modal-body"><dl class="row mb-0"><dt class="col-4 mb-3">شناسهٔ گدام</dt><dd class="col-8" id="viewWarehouseId"></dd><dt class="col-4 mb-3">موقعیت</dt><dd class="col-8" id="viewWarehouseLocation"></dd><dt class="col-4">یادداشت</dt><dd class="col-8 warehouse-note" id="viewWarehouseNote"></dd></dl></div>
  <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">بستن</button></div>
</div></div></div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const toast=document.getElementById('warehouseSuccessToast');if(toast)bootstrap.Toast.getOrCreateInstance(toast).show();
  document.querySelectorAll('[data-warehouse-edit]').forEach(button=>button.addEventListener('click',function(){document.getElementById('editWarehouseForm').action=this.dataset.action;document.getElementById('editWarehouseId').value=this.dataset.id;document.getElementById('editWarehouseLocation').value=this.dataset.location||'';document.getElementById('editWarehouseNote').value=this.dataset.note||'';}));
  document.querySelectorAll('[data-bs-target="#viewWarehouseModal"]').forEach(button=>button.addEventListener('click',function(){document.getElementById('viewWarehouseId').textContent=this.dataset.id;document.getElementById('viewWarehouseLocation').textContent=this.dataset.location||'—';document.getElementById('viewWarehouseNote').textContent=this.dataset.note||'—';}));
  document.querySelectorAll('.warehouse-delete-form').forEach(form=>form.addEventListener('submit',function(event){event.preventDefault();Swal.fire({title:'حذف گدام؟',text:'این گدام برای همیشه حذف خواهد شد.',icon:'warning',customClass:{popup:'warehouse-delete-alert'},background:document.documentElement.dataset.bsTheme==='dark'?'#1e293b':undefined,color:document.documentElement.dataset.bsTheme==='dark'?'#f1f5f9':undefined,showCancelButton:true,confirmButtonText:'بله، حذف شود',cancelButtonText:'انصراف',reverseButtons:true}).then(result=>{if(result.isConfirmed)form.submit();});}));
  @if($errors->any())
    const oldWarehouseId=@json(old('warehouse_id',''));
    if(oldWarehouseId){const editButton=document.querySelector('[data-warehouse-edit][data-id="'+CSS.escape(String(oldWarehouseId))+'"]');if(editButton){editButton.click();document.getElementById('editWarehouseLocation').value=@json(old('location',''));document.getElementById('editWarehouseNote').value=@json(old('note',''));bootstrap.Modal.getOrCreateInstance(document.getElementById('editWarehouseModal')).show();}}
    else bootstrap.Modal.getOrCreateInstance(document.getElementById('addWarehouseModal')).show();
  @endif
});
</script>
@endsection
