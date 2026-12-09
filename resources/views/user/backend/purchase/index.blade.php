@extends('user.dashboard')
@section('page-key', 'purchases')
@section('page-title', 'خریدها')
@section('content')
<style>
  .purchase-currency-values{display:inline-flex;align-items:center;gap:.55rem;white-space:nowrap;direction:ltr}.purchase-currency-values .currency-divider{height:1.1em;border-left:1px solid var(--border);opacity:.85}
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
      <form method="GET" action="{{ route('all.purchases') }}" class="d-flex gap-2" role="search"><input type="hidden" name="per_page" value="{{ $perPage }}"><input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="جستجو بر اساس شناسه، تأمین‌کننده یا وضعیت" aria-label="جستجوی خریدها"><button class="btn btn-soft" type="submit"><i class="bi bi-search"></i><span class="visually-hidden">جستجو</span></button>@if($search)<a class="btn btn-soft" href="{{ route('all.purchases') }}">پاک‌کردن</a>@endif</form>
    </div>
    <x-table-toolbar :paginator="$purchases" :per-page="$perPage" />
    <div class="table-responsive"><table class="table table-modern mb-0"><thead><tr><th>شناسهٔ خرید</th><th>تأمین‌کننده</th><th>گدام دریافت</th><th>تاریخ خرید</th><th>ارز</th><th>مبلغ کل</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>
      @forelse($purchases as $purchase)
        <tr><td>#{{ $purchase->purchase_id }}</td><td>{{ $purchase->supplier?->name ?? '—' }}</td><td>{{ $purchase->warehouse?->location ?? '—' }}</td><td>{{ $purchase->date?->format('Y/m/d') }}</td><td>USD</td><td>{{ number_format((float)$purchase->total_cost, 2) }} USD<small class="d-block text-muted">پرداخت: {{ number_format((float)$purchase->amount_paid,2) }} · باقی: {{ number_format(max(0,(float)$purchase->total_cost-(float)$purchase->amount_paid),2) }} USD</small></td>
          <td><span class="badge {{ $purchase->status === 'received' ? 'text-bg-success' : ($purchase->status === 'cancelled' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ ['pending'=>'در انتظار','received'=>'دریافت‌شده','cancelled'=>'لغوشده'][$purchase->status] ?? $purchase->status }}</span></td>
          <td><div class="d-flex align-items-center gap-1"><a class="action-btn" href="{{ route('purchases.show', $purchase->purchase_id) }}" title="مشاهده" aria-label="مشاهده"><i class="bi bi-eye"></i></a>
            <button type="button" class="action-btn" title="ویرایش" aria-label="ویرایش" data-edit-purchase data-bs-toggle="modal" data-bs-target="#purchaseModal"
              data-id="{{ $purchase->purchase_id }}" data-action="{{ route('purchases.update', $purchase->purchase_id) }}" data-supplier="{{ $purchase->supplier_id }}" data-warehouse="{{ $purchase->warehouse_id }}" data-date="{{ $purchase->date?->format('Y-m-d') }}" data-shipping="{{ $purchase->shipping_cost }}" data-other="{{ $purchase->other_costs }}" data-status="{{ $purchase->status }}" data-stock-updated="{{ $purchase->stock_updated_at ? '1' : '0' }}" data-items="{{ $purchase->items->map(fn($item)=>['product_id'=>$item->product_id,'quantity'=>$item->quantity,'unit_cost'=>$item->unit_cost])->values()->toJson() }}"><i class="bi bi-pencil-square"></i></button>
            <form method="POST" action="{{ route('purchases.destroy', $purchase->purchase_id) }}" class="purchase-delete-form">@csrf @method('DELETE')<button type="submit" class="action-btn delete-btn" title="حذف" aria-label="حذف"><i class="bi bi-trash3"></i></button></form></div></td>
        </tr>
      @empty<tr><td colspan="8" class="text-center py-4">هنوز خریدی ثبت نشده است.</td></tr>@endforelse
    </tbody></table></div>
    <x-table-pagination :paginator="$purchases" />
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
          <div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="purchaseWarehouse">گدام دریافت <span class="text-danger">*</span></label><select id="purchaseWarehouse" name="warehouse_id" class="form-select" required><option value="">انتخاب گدام</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->warehouse_id }}">{{ $warehouse->location }}</option>@endforeach</select><small class="form-text">هنگام دریافت، موجودی به این گدام افزوده می‌شود.</small></div>
          <div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="purchaseDate">تاریخ خرید <span class="text-danger">*</span></label><input id="purchaseDate" name="date" type="date" class="form-control" value="{{ old('date', now()->format('Y-m-d')) }}" required></div>
          <div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="purchaseStatus">وضعیت</label><select id="purchaseStatus" name="status" class="form-select" required><option value="pending">در انتظار</option><option value="received">دریافت‌شده</option><option value="cancelled">لغوشده</option></select></div>
          <div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="shippingCost">هزینهٔ حمل (USD)</label><input id="shippingCost" name="shipping_cost" type="number" class="form-control" min="0" step="0.01" value="0"></div>
          <div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="otherCosts">سایر هزینه‌ها (USD)</label><input id="otherCosts" name="other_costs" type="number" class="form-control" min="0" step="0.01" value="0"></div>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2"><h3 class="h6 mb-0">محصولات خرید</h3><button type="button" class="btn btn-soft btn-sm" id="addPurchaseItem"><i class="bi bi-plus-lg me-1"></i> افزودن محصول</button></div>
        <div class="table-responsive"><table class="table table-bordered align-middle purchase-items-table mb-3"><thead><tr><th>محصول</th><th>تعداد</th><th>قیمت واحد (USD)</th><th>مبلغ ردیف</th><th>حذف</th></tr></thead><tbody id="purchaseItems"></tbody></table></div>
        <div class="totals-card ms-auto mb-4" style="max-width:520px"><div class="d-flex justify-content-between align-items-center gap-2 mb-2"><span>مجموع محصولات</span><strong class="purchase-currency-values"><span><span id="productsTotal">0.00</span> USD</span><i class="currency-divider"></i><span><span id="productsTotalAfn">—</span> AFN</span></strong></div><div class="d-flex justify-content-between align-items-center gap-2 mb-2"><span>هزینهٔ حمل و سایر هزینه‌ها</span><strong class="purchase-currency-values"><span><span id="additionalTotal">0.00</span> USD</span><i class="currency-divider"></i><span><span id="additionalTotalAfn">—</span> AFN</span></strong></div><hr><div class="d-flex justify-content-between align-items-center gap-2"><span>مبلغ نهایی</span><strong class="purchase-currency-values"><span><span id="grandTotal">0.00</span> USD</span><i class="currency-divider"></i><span><span id="grandTotalAfn">—</span> AFN</span></strong></div>@if($usdToAfnRate)<small class="form-text d-block mt-2">نرخ ذخیره‌شده: ۱ USD = {{ $usdToAfnRate }} AFN</small>@else<small class="form-text d-block mt-2">نرخ USD/AFN ذخیره‌شده در دسترس نیست؛ مبالغ AFN نمایش داده نمی‌شود.</small>@endif</div>
        <div class="row g-3 mb-0 border rounded-3 p-3 mx-0" id="purchasePaymentFields"><div class="col-12"><h3 class="h6 mb-0">پرداخت خرید</h3><small class="form-text">مبلغ پرداخت‌شده از حساب نقد یا بانک فروشگاه اصلی کم می‌شود؛ باقی‌مانده در پرداختنی‌ها ثبت می‌شود.</small></div><div class="col-12 col-md-6"><label class="form-label" for="purchasePaid">پرداخت هنگام ثبت (USD)</label><input id="purchasePaid" name="amount_paid" class="form-control" type="number" min="0" step="0.01" value="0.00"></div><div class="col-12 col-md-6"><label class="form-label" for="purchasePaymentAccount">پرداخت از حساب</label><select id="purchasePaymentAccount" name="payment_account_id" class="form-select"><option value="">انتخاب حساب نقد یا بانک</option>@foreach($paymentAccounts as $account)<option value="{{ $account->account_id }}">{{ $account->name }} · {{ $account->account_code }}</option>@endforeach</select></div></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">انصراف</button><button type="submit" class="btn btn-gradient" id="savePurchase"><i class="bi bi-check-lg me-1"></i> ثبت خرید</button></div>
    </form>
  </div></div>
</div>

<template id="purchaseItemTemplate"><tr><td><input class="form-control product-search mb-1" type="search" placeholder="جستجوی نام یا بارکد…" aria-label="جستجوی محصول"><select class="form-select product-select" name="items[INDEX][product_id]" required><option value="">انتخاب محصول</option>@foreach($products as $product)<option value="{{ $product->product_id }}" data-unit-cost="{{ $purchaseUnitCostsUsd[$product->product_id] ?? '' }}">{{ $product->name }}@if($product->barcode) — {{ $product->barcode }}@endif</option>@endforeach</select></td><td><input class="form-control item-quantity" name="items[INDEX][quantity]" type="number" min="0.001" step="0.001" value="1" required></td><td><input class="form-control item-cost" name="items[INDEX][unit_cost]" type="number" min="0" step="0.0001" value="0" required><small class="form-text previous-purchase-cost"></small></td><td class="text-nowrap"><span class="line-total">0.00</span> USD<br><small class="text-muted"><span class="line-total-afn">—</span> AFN</small></td><td><button type="button" class="btn btn-sm btn-outline-danger remove-purchase-item" aria-label="حذف ردیف"><i class="bi bi-trash3"></i></button></td></tr></template>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const modalEl=document.getElementById('purchaseModal'), form=document.getElementById('purchaseForm'), rows=document.getElementById('purchaseItems'), template=document.getElementById('purchaseItemTemplate');
  const shipping=document.getElementById('shippingCost'), other=document.getElementById('otherCosts'), paid=document.getElementById('purchasePaid'), paymentAccount=document.getElementById('purchasePaymentAccount'), paymentFields=document.getElementById('purchasePaymentFields');
  const purchaseWarehouse=document.getElementById('purchaseWarehouse'), purchaseStatus=document.getElementById('purchaseStatus'), purchaseEditId=document.getElementById('purchaseEditId');
  let rowIndex=0;
  const num=(value,scale)=>{const s=String(value||'0');const p=s.split('.');return BigInt((p[0]||'0')+(p[1]||'').padEnd(scale,'0').slice(0,scale));};
  const fmt=(v,scale=2)=>{const s=v.toString().padStart(scale+1,'0');return s.slice(0,-scale)+'.'+s.slice(-scale);};
  const rateText=@json((string)($usdToAfnRate ?? '')), rateParts=rateText.split('.'); let rateMicros=rateText&&/^\d+$/.test(rateParts.join(''))?BigInt(rateParts[0]+(rateParts[1]||'').padEnd(6,'0').slice(0,6)):0n;
  const toAfn=usdCents=>rateMicros?(usdCents*rateMicros+500000n)/1000000n:null;
  function addRow(item={}){const html=template.innerHTML.replaceAll('INDEX',rowIndex++);rows.insertAdjacentHTML('beforeend',html);const row=rows.lastElementChild,productSelect=row.querySelector('.product-select'),search=row.querySelector('.product-search'),costInput=row.querySelector('.item-cost'),allOptions=[...productSelect.options].map(o=>o.cloneNode(true));if(item.product_id)productSelect.value=item.product_id;if(item.quantity)row.querySelector('.item-quantity').value=item.quantity;if(item.unit_cost!==undefined)costInput.value=item.unit_cost;function filterOptions(){const selected=productSelect.value,term=search.value.trim().toLocaleLowerCase();productSelect.replaceChildren(...allOptions.filter((o,i)=>i===0||o.value===selected||!term||o.textContent.toLocaleLowerCase().includes(term)).map(o=>o.cloneNode(true)));productSelect.value=selected;}search.addEventListener('input',filterOptions);function showPreviousCost(fill=false){const option=allOptions.find(o=>o.value===productSelect.value),cost=option?.dataset.unitCost||'';row.querySelector('.previous-purchase-cost').textContent=cost?'قیمت واحد خرید قبلی: '+Number(cost).toFixed(4)+' USD':'سابقهٔ خرید دریافت‌شده ندارد';if(fill&&cost)costInput.value=Number(cost).toFixed(4);}productSelect.addEventListener('change',()=>{search.value='';filterOptions();showPreviousCost(true)});showPreviousCost(item.unit_cost===undefined);calculate();}
  function calculate(){let total=0n;rows.querySelectorAll('tr').forEach(row=>{const q=num(row.querySelector('.item-quantity').value,3),c=num(row.querySelector('.item-cost').value,4);const line=(q*c+50000n)/100000n;total+=line;row.querySelector('.line-total').textContent=fmt(line);const afn=toAfn(line);row.querySelector('.line-total-afn').textContent=afn===null?'—':fmt(afn);});const extra=num(shipping.value,2)+num(other.value,2),grand=total+extra;document.getElementById('productsTotal').textContent=fmt(total);document.getElementById('additionalTotal').textContent=fmt(extra);document.getElementById('grandTotal').textContent=fmt(grand);[['productsTotalAfn',total],['additionalTotalAfn',extra],['grandTotalAfn',grand]].forEach(([id,value])=>document.getElementById(id).textContent=toAfn(value)===null?'—':fmt(toAfn(value)));}
  document.addEventListener('bazario:rate',event=>{const rate=Number(event.detail?.rate);if(!Number.isFinite(rate)||rate<=0)return;const micros=Math.round(rate*1000000);rateMicros=BigInt(micros);const label=document.querySelector('.totals-card .form-text');if(label)label.textContent='نرخ جاری: ۱ USD = '+rate.toFixed(6)+' AFN';calculate();});
  function updateWarehouseRequired(){purchaseWarehouse.required=!(purchaseEditId.value&&purchaseStatus.value==='cancelled');}
  function resetForm(){form.action='{{ route('purchases.store') }}';document.getElementById('purchaseMethod').disabled=true;purchaseEditId.value='';paymentFields.classList.remove('d-none');paid.disabled=false;paymentAccount.disabled=false;document.getElementById('purchaseModalTitle').textContent='ثبت خرید جدید';document.getElementById('purchaseId').value='پس از ثبت به‌صورت خودکار ایجاد می‌شود';document.getElementById('savePurchase').innerHTML='<i class="bi bi-check-lg me-1"></i> ثبت خرید';form.reset();document.getElementById('purchaseDate').value='{{ now()->format('Y-m-d') }}';purchaseWarehouse.value='';shipping.value='0';other.value='0';paid.value='0.00';paymentAccount.value='';rows.innerHTML='';rowIndex=0;addRow();updateWarehouseRequired();}
  document.querySelector('[data-bs-target="#purchaseModal"]').addEventListener('click',resetForm);
  document.querySelectorAll('[data-edit-purchase]').forEach(button=>button.addEventListener('click',function(){resetForm();form.action=this.dataset.action;document.getElementById('purchaseMethod').value='PATCH';document.getElementById('purchaseMethod').disabled=false;purchaseEditId.value=this.dataset.id;paymentFields.classList.add('d-none');paid.disabled=true;paymentAccount.disabled=true;document.getElementById('purchaseModalTitle').textContent='ویرایش خرید';document.getElementById('purchaseId').value='#'+this.dataset.id;document.getElementById('savePurchase').innerHTML='<i class="bi bi-check-lg me-1"></i> ذخیرهٔ تغییرات';document.getElementById('purchaseSupplier').value=this.dataset.supplier;purchaseWarehouse.value=this.dataset.warehouse||'';document.getElementById('purchaseDate').value=this.dataset.date;shipping.value=this.dataset.shipping;other.value=this.dataset.other;purchaseStatus.value=this.dataset.status;updateWarehouseRequired();rows.innerHTML='';rowIndex=0;JSON.parse(this.dataset.items||'[]').forEach(addRow);calculate();}));
  paid.addEventListener('input',()=>{paymentAccount.required=Number(paid.value||0)>0;});
  purchaseStatus.addEventListener('change',updateWarehouseRequired);
  document.getElementById('addPurchaseItem').addEventListener('click',()=>addRow());rows.addEventListener('click',e=>{const button=e.target.closest('.remove-purchase-item');if(!button)return;if(rows.children.length===1){Swal.fire({icon:'info',text:'هر خرید باید حداقل یک محصول داشته باشد.'});return;}button.closest('tr').remove();calculate();});
  [rows,shipping,other].forEach(el=>el.addEventListener('input',calculate));
  form.addEventListener('submit',e=>{if(!form.reportValidity()){e.preventDefault();return;}const button=document.getElementById('savePurchase');if(button.disabled){e.preventDefault();return;}button.disabled=true;button.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span> در حال ثبت…';});
  document.querySelectorAll('.purchase-delete-form').forEach(f=>f.addEventListener('submit',e=>{e.preventDefault();Swal.fire({title:'حذف خرید؟',text:'خرید و ردیف‌های مربوط به آن حذف می‌شوند.',icon:'warning',showCancelButton:true,confirmButtonText:'حذف شود',cancelButtonText:'انصراف',reverseButtons:true,background:document.documentElement.dataset.bsTheme==='dark'?'#1e293b':undefined,color:document.documentElement.dataset.bsTheme==='dark'?'#f1f5f9':undefined}).then(r=>{if(r.isConfirmed)f.submit();});}));
  const toast=document.getElementById('purchaseToast');if(toast)bootstrap.Toast.getOrCreateInstance(toast).show();addRow();
  @if($errors->any())
    const oldEditId=@json(old('edit_id',''));if(oldEditId){const editButton=document.querySelector('[data-edit-purchase][data-id="'+CSS.escape(String(oldEditId))+'"]');if(editButton)editButton.click();}
    const oldItems=@json(old('items', []));if(oldItems.length){rows.innerHTML='';rowIndex=0;oldItems.forEach(addRow);}
    document.getElementById('purchaseSupplier').value=@json(old('supplier_id',''));purchaseWarehouse.value=@json(old('warehouse_id',''));document.getElementById('purchaseDate').value=@json(old('date',now()->format('Y-m-d')));shipping.value=@json(old('shipping_cost','0'));other.value=@json(old('other_costs','0'));purchaseStatus.value=@json(old('status','pending'));updateWarehouseRequired();bootstrap.Modal.getOrCreateInstance(modalEl).show();calculate();
  @endif
  const editId=new URLSearchParams(window.location.search).get('edit');if(editId){const editButton=document.querySelector('[data-edit-purchase][data-id="'+CSS.escape(editId)+'"]');if(editButton)editButton.click();}
});
</script>
@endsection
