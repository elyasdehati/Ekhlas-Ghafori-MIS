@extends('user.dashboard')
@section('page-key', 'customers')
@section('page-title', 'مشتریان')
@section('content')
<style>
  .customers-page .customer-toast{position:fixed;top:1rem;right:1rem;z-index:1090;width:min(380px,calc(100vw - 2rem))}
  .customers-page .table-modern th,.customers-page .table-modern td{vertical-align:middle;white-space:nowrap}
  .customers-page .customer-action{border:0;background:transparent;padding:.35rem .5rem;color:#4f46e5}.customers-page .customer-action.delete{color:#e11d48}
  @media(max-width:575.98px){.customers-page .page-actions,.customers-page .page-actions .btn{width:100%}}
</style>
<main class="content customers-page" id="main-content">
  <div class="page-intro anim"><div><h2>مدیریت مشتریان</h2><p>اطلاعات مشتری و سابقهٔ فروش و قرض هر مشتری را دنبال کنید.</p></div><div class="page-actions"><button type="button" class="btn btn-gradient" data-customer-create data-bs-toggle="modal" data-bs-target="#customerFormModal"><i class="bi bi-person-plus me-1"></i> افزودن مشتری</button></div></div>
  @if(session('success') || session('error'))<div class="toast-container customer-toast"><div id="customerToast" class="toast baz-toast {{ session('error')?'toast-error':'toast-success' }}" role="status" data-bs-delay="6000"><div class="toast-body"><span class="toast-ico"><i class="bi {{ session('error')?'bi-exclamation-lg':'bi-check-lg' }}"></i></span><p>{{ session('success')??session('error') }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div></div></div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  <section class="panel anim"><div class="panel-head flex-wrap gap-3"><div><h3>فهرست مشتریان</h3><p>نتایج: {{ $customers->total() }}</p></div><form class="d-flex gap-2" method="GET" action="{{ route('all.customers') }}"><input type="hidden" name="per_page" value="{{ $perPage }}"><input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="نام، شماره یا ایمیل"><button class="btn btn-soft" type="submit"><i class="bi bi-search"></i></button></form></div>
    <x-table-toolbar :paginator="$customers" :per-page="$perPage" />
    <div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>شماره</th><th>نام</th><th>شماره تماس</th><th>ایمیل</th><th>تعداد فروش</th><th>قرض USD</th><th>قرض AFN</th><th>عملیات</th></tr></thead><tbody>
      @forelse($customers as $customer)
        <tr><td>{{ $customers->firstItem()+$loop->index }}</td><td><a href="{{ route('customers.show',$customer->customer_id) }}"><strong>{{ $customer->name }}</strong></a></td><td>{{ $customer->phone ?: '—' }}</td><td>{{ $customer->email ?: '—' }}</td><td>{{ $customer->sales_count }}</td><td dir="ltr" class="text-end">{{ number_format((float)$customer->outstanding_due_usd,2) }} $</td><td dir="ltr" class="text-end">{{ number_format((float)$customer->outstanding_due_afn,2) }} ؋</td><td><div class="d-flex gap-1">
          <a class="customer-action" href="{{ route('customers.show',$customer->customer_id) }}" title="سابقهٔ فروش"><i class="bi bi-eye"></i></a>
          <button type="button" class="customer-action" data-customer-edit data-bs-toggle="modal" data-bs-target="#customerFormModal" data-id="{{ $customer->customer_id }}" data-name="{{ $customer->name }}" data-phone="{{ $customer->phone }}" data-email="{{ $customer->email }}" data-address="{{ $customer->address }}" data-note="{{ $customer->note }}" data-action="{{ route('customers.update',$customer->customer_id) }}" title="ویرایش"><i class="bi bi-pencil-square"></i></button>
          <form method="POST" action="{{ route('customers.destroy',$customer->customer_id) }}" class="customer-delete-form">@csrf @method('DELETE')<button type="submit" class="customer-action delete" title="حذف"><i class="bi bi-trash3"></i></button></form>
        </div></td></tr>
      @empty<tr><td colspan="8" class="text-center py-5"><div class="empty-state"><i class="bi bi-people"></i><strong>{{ $search?'مشتری پیدا نشد':'هنوز مشتری ثبت نشده است' }}</strong><p>{{ $search?'جستجوی دیگری را امتحان کنید.':'مشتری از همین صفحه یا هنگام ثبت فروش قابل افزودن است.' }}</p></div></td></tr>@endforelse
    </tbody></table></div>
    <x-table-pagination :paginator="$customers" />
  </section>
</main>

<div class="modal fade" id="customerFormModal" tabindex="-1" aria-labelledby="customerFormTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><form id="customerForm" method="POST" action="{{ route('customers.store') }}">@csrf @method('POST')<input type="hidden" name="customer_id" value="{{ old('customer_id') }}"><div class="modal-header"><h2 class="modal-title fs-5" id="customerFormTitle">افزودن مشتری</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div><div class="modal-body">
  <div class="mb-3"><label for="customerName" class="form-label">نام <span class="text-danger">*</span></label><input id="customerName" name="name" class="form-control" value="{{ old('name') }}" required maxlength="255"></div><div class="mb-3"><label for="customerPhone" class="form-label">شماره تماس</label><input id="customerPhone" name="phone" class="form-control" value="{{ old('phone') }}" maxlength="50"></div><div class="mb-3"><label for="customerEmail" class="form-label">ایمیل</label><input id="customerEmail" name="email" type="email" class="form-control" value="{{ old('email') }}"></div><div class="mb-3"><label for="customerAddress" class="form-label">نشانی</label><input id="customerAddress" name="address" class="form-control" value="{{ old('address') }}"></div><div><label for="customerNote" class="form-label">یادداشت</label><textarea id="customerNote" name="note" class="form-control" rows="3">{{ old('note') }}</textarea></div>
  </div><div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">انصراف</button><button type="submit" class="btn btn-gradient">ذخیره</button></div></form></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script><script>
document.addEventListener('DOMContentLoaded',function(){const toast=document.getElementById('customerToast');if(toast)bootstrap.Toast.getOrCreateInstance(toast).show();const form=document.getElementById('customerForm'),title=document.getElementById('customerFormTitle');
  document.querySelector('[data-customer-create]').addEventListener('click',()=>{form.action=@json(route('customers.store'));form.querySelector('input[name="_method"]').value='POST';form.reset();form.querySelector('input[name="customer_id"]').value='';title.textContent='افزودن مشتری';});
  document.querySelectorAll('[data-customer-edit]').forEach(button=>button.addEventListener('click',function(){form.action=this.dataset.action;form.querySelector('input[name="_method"]').value='PATCH';form.querySelector('input[name="customer_id"]').value=this.dataset.id;document.getElementById('customerName').value=this.dataset.name||'';document.getElementById('customerPhone').value=this.dataset.phone||'';document.getElementById('customerEmail').value=this.dataset.email||'';document.getElementById('customerAddress').value=this.dataset.address||'';document.getElementById('customerNote').value=this.dataset.note||'';title.textContent='ویرایش مشتری';}));
  document.querySelectorAll('.customer-delete-form').forEach(deleteForm=>deleteForm.addEventListener('submit',event=>{event.preventDefault();Swal.fire({title:'حذف مشتری؟',text:'مشتری دارای سابقهٔ فروش قابل حذف نیست.',icon:'warning',showCancelButton:true,confirmButtonText:'حذف مشتری',cancelButtonText:'انصراف',reverseButtons:true}).then(result=>{if(result.isConfirmed)deleteForm.submit();});}));
  @if($errors->any())
    @if(old('_method')==='PATCH')
      const editButton=document.querySelector('[data-customer-edit][data-id="'+CSS.escape(String(@json(old('customer_id',''))))+'"]');if(editButton)editButton.click();
    @else
      form.action=@json(route('customers.store'));form.querySelector('input[name="_method"]').value='POST';
    @endif
    const oldValues=@json(old());['name','phone','email','address','note'].forEach(field=>{const input=form.querySelector('[name="'+field+'"]');if(input)input.value=oldValues[field]||'';});bootstrap.Modal.getOrCreateInstance(document.getElementById('customerFormModal')).show();
  @endif
});
</script>
@endsection
