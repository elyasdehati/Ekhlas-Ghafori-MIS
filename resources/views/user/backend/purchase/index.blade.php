@extends('user.dashboard')
@section('page-key', 'purchases')
@section('page-title', 'خریدها')
@section('content')
<style>
  .purchase-page .table-modern th,.purchase-page .table-modern td{vertical-align:middle;white-space:nowrap}
  .purchase-page .purchase-toast{position:fixed;top:1rem;right:1rem;z-index:1090;width:min(370px,calc(100vw - 2rem))}
  #purchaseModal.modal.show{display:block}
  #purchaseModal .modal-dialog{position:fixed;top:50%;left:50%;width:calc(100% - 1rem);height:min(90vh,900px);height:min(90dvh,900px);max-height:calc(100vh - 1rem);max-height:calc(100dvh - 1rem);min-height:0;margin:0;transform:translate(-50%,-50%);opacity:0;transition:opacity .18s ease-in-out!important}
  #purchaseModal.modal.show .modal-dialog{transform:translate(-50%,-50%);opacity:1}
  #purchaseModal .modal-content{height:100%;max-height:100%;min-height:0;overflow:hidden}
  #purchaseModal #purchaseForm{display:flex;flex:1 1 auto;flex-direction:column;min-height:0;overflow:hidden}
  #purchaseModal .modal-header{position:relative;padding-left:3.25rem}
  #purchaseModal .modal-header .btn-close{position:absolute;top:1rem;left:1rem;margin:0}
  #purchaseModal .modal-dialog-scrollable .modal-body{height:0;min-height:0;flex:1 1 auto;overflow-x:hidden;overflow-y:scroll!important;overscroll-behavior:contain;scrollbar-gutter:stable;scrollbar-width:auto;scrollbar-color:#64748b #e2e8f0}
  #purchaseModal .modal-dialog-scrollable .modal-body::-webkit-scrollbar{width:12px}
  #purchaseModal .modal-dialog-scrollable .modal-body::-webkit-scrollbar-track{background:#e2e8f0;border-radius:8px}
  #purchaseModal .modal-dialog-scrollable .modal-body::-webkit-scrollbar-thumb{background:#64748b;border:2px solid #e2e8f0;border-radius:8px}
  #purchaseModal .modal-dialog-scrollable .modal-body::-webkit-scrollbar-thumb:hover{background:#475569}
  html[data-bs-theme="dark"] #purchaseModal .modal-dialog-scrollable .modal-body{scrollbar-color:#94a3b8 #334155}
  html[data-bs-theme="dark"] #purchaseModal .modal-dialog-scrollable .modal-body::-webkit-scrollbar-track{background:#334155}
  html[data-bs-theme="dark"] #purchaseModal .modal-dialog-scrollable .modal-body::-webkit-scrollbar-thumb{background:#94a3b8;border-color:#334155}
  .purchase-page .purchase-items-table input,.purchase-page .purchase-items-table select{min-width:105px}
  .purchase-page .purchase-items-table .product-select{min-width:210px}
  .purchase-page .totals-card{border:1px solid var(--border);border-radius:12px;padding:1rem;background:var(--surface-2,#f8fafc)}
  .purchase-page .action-btn{border:0;background:transparent;color:#4f46e5;padding:.35rem .5rem}
  .purchase-page .delete-btn{color:#e11d48}
  @media(max-width:575.98px){.purchase-page .page-actions{width:100%}.purchase-page .page-actions .btn{width:100%}.purchase-page .modal-footer>*{flex:1}}
</style>
<main class="content purchase-page" id="main-content">
  <div class="page-intro anim">
    <div><h2>مدیریت خریدها</h2><p>سوابق خرید و اقلام تأمین‌کنندگان را مدیریت کنید.</p></div>
    <div class="page-actions"><button type="button" class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#purchaseModal"><i class="bi bi-plus-lg me-1"></i> خرید جدید</button></div>
  </div>

  @if(session('success') || session('error'))
    <div class="toast-container purchase-toast"><div id="purchaseToast" class="toast baz-toast {{ session('error') ? 'toast-error' : 'toast-success' }}" role="status" data-bs-delay="5000"><div class="toast-body"><span class="toast-ico"><i class="bi {{ session('error') ? 'bi-exclamation-lg' : 'bi-check-lg' }}"></i></span><p>{{ session('success') ?? session('error') }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div></div></div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><strong>لطفاً خطاهای زیر را بررسی کنید:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button></div>
  @endif

  <section class="panel anim">
    <div class="panel-head flex-wrap gap-3"><div><h3>تاریخچهٔ خرید</h3><p>تعداد خریدها: {{ $purchases->total() }}</p></div>
      <form method="GET" action="{{ route('all.purchases') }}" class="d-flex gap-2" role="search"><input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="جستجو بر اساس شناسه، تأمین‌کننده یا وضعیت" aria-label="جستجوی خریدها"><button class="btn btn-soft" type="submit"><i class="bi bi-search"></i><span class="visually-hidden">جستجو</span></button>@if($search)<a class="btn btn-soft" href="{{ route('all.purchases') }}">پاک‌کردن</a>@endif</form>
    </div>
    <div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>شناسهٔ خرید</th><th>تأمین‌کننده</th><th>تاریخ خرید</th><th>ارز</th><th>مبلغ کل</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>
      @forelse($purchases as $purchase)
        <tr><td>#{{ $purchase->purchase_id }}</td><td>{{ $purchase->supplier?->name ?? '—' }}</td><td>{{ $purchase->date?->format('Y/m/d') }}</td><td>{{ $purchase->purchase_currency }}</td><td>{{ number_format((float)$purchase->total_cost, 2) }} {{ $purchase->purchase_currency }}</td>
          <td><span class="badge {{ $purchase->status === 'received' ? 'text-bg-success' : ($purchase->status === 'cancelled' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ ['pending'=>'در انتظار','received'=>'دریافت‌شده','cancelled'=>'لغوشده'][$purchase->status] ?? $purchase->status }}</span></td>
          <td><div class="d-flex align-items-center gap-1"><a class="action-btn" href="{{ route('purchases.show', $purchase->purchase_id) }}" title="مشاهده" aria-label="مشاهده"><i class="bi bi-eye"></i></a>
            <button type="button" class="action-btn" title="ویرایش" aria-label="ویرایش" data-edit-purchase data-bs-toggle="modal" data-bs-target="#purchaseModal"
              data-id="{{ $purchase->purchase_id }}" data-action="{{ route('purchases.update', $purchase->purchase_id) }}" data-supplier="{{ $purchase->supplier_id }}" data-date="{{ $purchase->date?->format('Y-m-d') }}" data-currency="{{ $purchase->purchase_currency }}" data-rate="{{ $purchase->cny_to_usd_rate }}" data-shipping="{{ $purchase->shipping_cost }}" data-other="{{ $purchase->other_costs }}" data-status="{{ $purchase->status }}" data-items="{{ $purchase->items->map(fn($item)=>['product_id'=>$item->product_id,'quantity'=>$item->quantity,'unit_cost'=>$item->unit_cost])->values()->toJson() }}"><i class="bi bi-pencil-square"></i></button>
            <form method="POST" action="{{ route('purchases.destroy', $purchase->purchase_id) }}" class="purchase-delete-form">@csrf @method('DELETE')<button type="submit" class="action-btn delete-btn" title="حذف" aria-label="حذف"><i class="bi bi-trash3"></i></button></form></div></td>
        </tr>
      @empty<tr><td colspan="7" class="text-center py-4">هنوز خریدی ثبت نشده است.</td></tr>@endforelse
    </tbody></table></div>
    @if($purchases->hasPages())<div class="p-3">{{ $purchases->links() }}</div>@endif
  </section>
</main>

<div class="modal fade" id="purchaseModal" tabindex="-1" aria-labelledby="purchaseModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
    <form id="purchaseForm" method="POST" action="{{ route('purchases.store') }}">
      @csrf <input type="hidden" name="_method" id="purchaseMethod" disabled><input type="hidden" name="edit_id" id="purchaseEditId" value="">
      <div class="modal-header"><h2 class="modal-title fs-5" id="purchaseModalTitle">ثبت خرید جدید</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div>
      <div class="modal-body">
        <div class="row g-3 mb-4">
          <div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="purchaseId">شناسهٔ خرید</label><input id="purchaseId" class="form-control" value="پس از ثبت به‌صورت خودکار ایجاد می‌شود" readonly></div>
          <div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="purchaseSupplier">تأمین‌کننده <span class="text-danger">*</span></label><select id="purchaseSupplier" name="supplier_id" class="form-select" required><option value="">انتخاب تأمین‌کننده</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->supplier_id }}">{{ $supplier->name }}</option>@endforeach</select></div>
          <div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="purchaseDate">تاریخ خرید <span class="text-danger">*</span></label><input id="purchaseDate" name="date" type="date" class="form-control" value="{{ old('date', now()->format('Y-m-d')) }}" required></div>
          <div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="purchaseStatus">وضعیت</label><select id="purchaseStatus" name="status" class="form-select" required><option value="pending">در انتظار</option><option value="received">دریافت‌شده</option><option value="cancelled">لغوشده</option></select></div>
          <div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="purchaseCurrency">ارز خرید</label><select id="purchaseCurrency" name="currency" class="form-select" required><option value="CNY">یوان چین (CNY)</option><option value="USD">دلار آمریکا (USD)</option></select></div>
          <div class="col-12 col-md-6 col-xl-3" id="rateField"><label class="form-label" for="purchaseRate">نرخ تبدیل هر یوان به دلار</label><input id="purchaseRate" name="cny_to_usd_rate" type="number" class="form-control" min="0.000001" step="0.000001" placeholder="مثلاً 0.14"><small class="form-text" id="rateHelp">برای خرید به یوان الزامی است؛ برای تبدیل مبلغ دلاری به یوان اختیاری است.</small></div>
          <div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="shippingCost">هزینهٔ حمل</label><input id="shippingCost" name="shipping_cost" type="number" class="form-control" min="0" step="0.01" value="0"></div>
          <div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="otherCosts">سایر هزینه‌ها</label><input id="otherCosts" name="other_costs" type="number" class="form-control" min="0" step="0.01" value="0"></div>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2"><h3 class="h6 mb-0">محصولات خرید</h3><button type="button" class="btn btn-soft btn-sm" id="addPurchaseItem"><i class="bi bi-plus-lg me-1"></i> افزودن محصول</button></div>
        <div class="table-responsive"><table class="table table-bordered align-middle purchase-items-table mb-3"><thead><tr><th>محصول</th><th>تعداد</th><th>قیمت واحد</th><th>مبلغ ردیف</th><th>حذف</th></tr></thead><tbody id="purchaseItems"></tbody></table></div>
        <div class="totals-card ms-auto" style="max-width:420px"><div class="d-flex justify-content-between mb-2"><span>مجموع محصولات</span><strong><span id="productsTotal">0.00</span> <span class="currencyLabel">CNY</span></strong></div><div class="d-flex justify-content-between mb-2"><span>هزینهٔ حمل و سایر هزینه‌ها</span><strong><span id="additionalTotal">0.00</span> <span class="currencyLabel">CNY</span></strong></div><hr><div class="d-flex justify-content-between"><span>مبلغ نهایی</span><strong><span id="grandTotal">0.00</span> <span class="currencyLabel">CNY</span></strong></div><div class="small text-muted mt-2" id="conversionTotal"></div></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">انصراف</button><button type="submit" class="btn btn-gradient" id="savePurchase"><i class="bi bi-check-lg me-1"></i> ثبت خرید</button></div>
    </form>
  </div></div>
</div>

<template id="purchaseItemTemplate"><tr><td><select class="form-select product-select" name="items[INDEX][product_id]" required><option value="">انتخاب محصول</option>@foreach($products as $product)<option value="{{ $product->product_id }}">{{ $product->name }}@if($product->barcode) — {{ $product->barcode }}@endif</option>@endforeach</select></td><td><input class="form-control item-quantity" name="items[INDEX][quantity]" type="number" min="0.001" step="0.001" value="1" required></td><td><input class="form-control item-cost" name="items[INDEX][unit_cost]" type="number" min="0" step="0.0001" value="0" required></td><td class="text-nowrap"><span class="line-total">0.00</span> <span class="currencyLabel">CNY</span></td><td><button type="button" class="btn btn-sm btn-outline-danger remove-purchase-item" aria-label="حذف ردیف"><i class="bi bi-trash3"></i></button></td></tr></template>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const modalEl=document.getElementById('purchaseModal'), form=document.getElementById('purchaseForm'), rows=document.getElementById('purchaseItems'), template=document.getElementById('purchaseItemTemplate');
  const currency=document.getElementById('purchaseCurrency'), rate=document.getElementById('purchaseRate'), shipping=document.getElementById('shippingCost'), other=document.getElementById('otherCosts');
  let rowIndex=0;
  const num=(value,scale)=>{const s=String(value||'0');const p=s.split('.');return BigInt((p[0]||'0')+(p[1]||'').padEnd(scale,'0').slice(0,scale));};
  const fmt=(v,scale=2)=>{const s=v.toString().padStart(scale+1,'0');return s.slice(0,-scale)+'.'+s.slice(-scale);};
  function addRow(item={}){const html=template.innerHTML.replaceAll('INDEX',rowIndex++);rows.insertAdjacentHTML('beforeend',html);const row=rows.lastElementChild;if(item.product_id)row.querySelector('.product-select').value=item.product_id;if(item.quantity)row.querySelector('.item-quantity').value=item.quantity;if(item.unit_cost!==undefined)row.querySelector('.item-cost').value=item.unit_cost;calculate();}
  function calculate(){let total=0n;rows.querySelectorAll('tr').forEach(row=>{const q=num(row.querySelector('.item-quantity').value,3),c=num(row.querySelector('.item-cost').value,4);const line=(q*c+50000n)/100000n;total+=line;row.querySelector('.line-total').textContent=fmt(line);});const extra=num(shipping.value,2)+num(other.value,2);const grand=total+extra;document.getElementById('productsTotal').textContent=fmt(total);document.getElementById('additionalTotal').textContent=fmt(extra);document.getElementById('grandTotal').textContent=fmt(grand);document.querySelectorAll('.currencyLabel').forEach(el=>el.textContent=currency.value);const rateScaled=num(rate.value,6);let converted='';if(rateScaled>0n){converted=currency.value==='CNY'?'معادل تقریبی: '+fmt((grand*rateScaled+500000n)/1000000n)+' USD':'معادل تقریبی: '+fmt((grand*1000000n+rateScaled/2n)/rateScaled)+' CNY';}document.getElementById('conversionTotal').textContent=converted;}
  function resetForm(){form.action='{{ route('purchases.store') }}';document.getElementById('purchaseMethod').disabled=true;document.getElementById('purchaseEditId').value='';document.getElementById('purchaseModalTitle').textContent='ثبت خرید جدید';document.getElementById('purchaseId').value='پس از ثبت به‌صورت خودکار ایجاد می‌شود';document.getElementById('savePurchase').innerHTML='<i class="bi bi-check-lg me-1"></i> ثبت خرید';form.reset();document.getElementById('purchaseDate').value='{{ now()->format('Y-m-d') }}';currency.value='CNY';shipping.value='0';other.value='0';rows.innerHTML='';rowIndex=0;addRow();toggleRate();}
  document.querySelector('[data-bs-target="#purchaseModal"]').addEventListener('click',resetForm);
  document.querySelectorAll('[data-edit-purchase]').forEach(button=>button.addEventListener('click',function(){resetForm();form.action=this.dataset.action;document.getElementById('purchaseMethod').value='PATCH';document.getElementById('purchaseMethod').disabled=false;document.getElementById('purchaseEditId').value=this.dataset.id;document.getElementById('purchaseModalTitle').textContent='ویرایش خرید';document.getElementById('purchaseId').value='#'+this.dataset.id;document.getElementById('savePurchase').innerHTML='<i class="bi bi-check-lg me-1"></i> ذخیرهٔ تغییرات';document.getElementById('purchaseSupplier').value=this.dataset.supplier;document.getElementById('purchaseDate').value=this.dataset.date;currency.value=this.dataset.currency;rate.value=this.dataset.rate||'';shipping.value=this.dataset.shipping;other.value=this.dataset.other;document.getElementById('purchaseStatus').value=this.dataset.status;rows.innerHTML='';rowIndex=0;JSON.parse(this.dataset.items||'[]').forEach(addRow);toggleRate();calculate();}));
  function toggleRate(){rate.required=currency.value==='CNY';}
  document.getElementById('addPurchaseItem').addEventListener('click',()=>addRow());rows.addEventListener('click',e=>{const button=e.target.closest('.remove-purchase-item');if(!button)return;if(rows.children.length===1){Swal.fire({icon:'info',text:'هر خرید باید حداقل یک محصول داشته باشد.'});return;}button.closest('tr').remove();calculate();});
  [rows,shipping,other,rate,currency].forEach(el=>el.addEventListener('input',calculate));currency.addEventListener('change',()=>{toggleRate();calculate();});
  form.addEventListener('submit',e=>{if(!form.reportValidity()){e.preventDefault();return;}const button=document.getElementById('savePurchase');if(button.disabled){e.preventDefault();return;}button.disabled=true;button.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span> در حال ثبت…';});
  document.querySelectorAll('.purchase-delete-form').forEach(f=>f.addEventListener('submit',e=>{e.preventDefault();Swal.fire({title:'حذف خرید؟',text:'خرید و ردیف‌های مربوط به آن حذف می‌شوند.',icon:'warning',showCancelButton:true,confirmButtonText:'حذف شود',cancelButtonText:'انصراف',reverseButtons:true,background:document.documentElement.dataset.bsTheme==='dark'?'#1e293b':undefined,color:document.documentElement.dataset.bsTheme==='dark'?'#f1f5f9':undefined}).then(r=>{if(r.isConfirmed)f.submit();});}));
  const toast=document.getElementById('purchaseToast');if(toast)bootstrap.Toast.getOrCreateInstance(toast).show();toggleRate();addRow();
  @if($errors->any())
    const oldEditId=@json(old('edit_id',''));if(oldEditId){const editButton=document.querySelector('[data-edit-purchase][data-id="'+CSS.escape(String(oldEditId))+'"]');if(editButton)editButton.click();}
    const oldItems=@json(old('items', []));if(oldItems.length){rows.innerHTML='';rowIndex=0;oldItems.forEach(addRow);}
    document.getElementById('purchaseSupplier').value=@json(old('supplier_id',''));document.getElementById('purchaseDate').value=@json(old('date',now()->format('Y-m-d')));currency.value=@json(old('currency','CNY'));rate.value=@json(old('cny_to_usd_rate',''));shipping.value=@json(old('shipping_cost','0'));other.value=@json(old('other_costs','0'));document.getElementById('purchaseStatus').value=@json(old('status','pending'));toggleRate();bootstrap.Modal.getOrCreateInstance(modalEl).show();calculate();
  @endif
  const editId=new URLSearchParams(window.location.search).get('edit');if(editId){const editButton=document.querySelector('[data-edit-purchase][data-id="'+CSS.escape(editId)+'"]');if(editButton)editButton.click();}
});
</script>
@endsection
