@extends('user.dashboard')
@section('page-key', 'sales')
@section('page-title', 'جزئیات فروش')
@section('content')
<style>
  .sale-detail .summary-card{height:100%;border:1px solid var(--border);border-radius:14px;background:var(--surface);padding:1rem 1.1rem}
  .sale-detail .summary-label{font-size:.85rem;color:var(--muted,#64748b)}.sale-detail .summary-value{font-size:1.15rem;font-weight:700;direction:ltr;text-align:right;unicode-bidi:isolate}
  .sale-detail .sale-toast{position:fixed;top:1rem;right:1rem;z-index:1090;width:min(390px,calc(100vw - 2rem))}
  .sale-detail .detail-actions{display:flex;gap:.5rem;flex-wrap:wrap}.sale-detail .money{direction:ltr;text-align:right;unicode-bidi:isolate;white-space:nowrap}
  .sale-detail .sale-info-list,.sale-detail .sale-total-list{display:grid;grid-template-columns:1fr;gap:.5rem;max-width:none}
  .sale-detail .sale-info-row,.sale-detail .sale-total-row{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,.9fr);align-items:center;gap:.5rem;width:100%;min-width:0;padding:.15rem .30rem;border:0;border-radius:9px;background:transparent}
  .sale-detail .sale-info-row span,.sale-detail .sale-total-row span{color:var(--muted,#64748b);font-size:.82rem}.sale-detail .sale-info-row strong,.sale-detail .sale-total-row strong{text-align:left;overflow-wrap:anywhere}
  .sale-detail .sale-product-scroll{overflow-x:auto;padding:0 .7rem .7rem}
  .sale-detail .sale-product-header,.sale-detail .sale-product-row{display:grid;grid-template-columns:minmax(190px,1.7fr) repeat(7,minmax(125px,1fr));min-width:1190px;align-items:center}
  .sale-detail .sale-product-header{border:1px solid var(--border);border-radius:10px 10px 0 0;background:rgba(99,102,241,.07);font-weight:700}
  .sale-detail .sale-product-row{border:0;border-radius:8px;margin-top:.3rem;background:color-mix(in srgb,var(--surface) 92%,var(--text) 8%)}
  .sale-detail .sale-product-header>div,.sale-detail .sale-product-row>div{padding:.6rem .55rem;text-align:center;overflow-wrap:anywhere}
  .sale-detail .sale-product-row>div:first-child{text-align:right;font-weight:600}
  .sale-detail .sale-total-list{margin:0 .7rem .7rem}
  .sale-detail .items-empty{padding:2rem;text-align:center;color:var(--muted,#64748b)}
  @media(min-width:768px){.sale-detail .sale-info-row,.sale-detail .sale-total-row{width:50%}}
  @media(min-width:992px){.sale-detail .sale-info-row,.sale-detail .sale-total-row{width:25%}}
</style>
<main class="content sale-detail" id="main-content">
  <div class="page-intro anim"><div><h2>جزئیات فروش #{{ $sale->sale_id }}</h2><p>{{ $sale->sale_date?->format('Y/m/d H:i') }} · {{ $sale->sale_type==='BRANCH' ? 'فروش به شعبه' : 'فروش به مشتری' }}</p></div><div class="page-actions detail-actions">
    @if((float)$sale->display_total_quantity > 0)<button type="button" class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#saleReturnModal"><i class="bi bi-arrow-return-left me-1"></i> برگشت فروش</button>@endif
    @if($sale->sale_type==='CUSTOMER' && !$sale->stock_transfer_id && $sale->saleReturns->isEmpty())<button type="button" class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#saleEditModal"><i class="bi bi-pencil-square me-1"></i> ویرایش فروش</button><form method="POST" action="{{ route('sales.destroy',$sale->sale_id) }}" class="sale-delete-form">@csrf @method('DELETE')<button type="submit" class="btn btn-danger"><i class="bi bi-trash3 me-1"></i> حذف فروش</button></form>@endif
    <a href="{{ $sale->customer_id ? route('customers.show',$sale->customer_id) : route('all.sales') }}" class="btn btn-soft"><i class="bi bi-arrow-right me-1"></i>{{ $sale->customer_id ? 'سابقهٔ مشتری' : 'بازگشت به فروش‌ها' }}</a></div></div>
  @if(session('success') || session('error') || $errors->any())<div class="toast-container sale-toast"><div id="saleToast" class="toast baz-toast {{ session('error') || $errors->any() ? 'toast-error' : 'toast-success' }}" role="status" aria-live="polite" data-bs-delay="7000"><div class="toast-body"><span class="toast-ico"><i class="bi {{ session('error') || $errors->any() ? 'bi-exclamation-lg' : 'bi-check-lg' }}"></i></span><p>{{ session('success') ?? session('error') ?? $errors->first() }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div></div></div>@endif

  @php($symbol=$sale->currency==='USD'?'$':'؋')
  <section class="panel anim mb-3"><div class="panel-head"><div><h3>مشخصات فروش</h3></div></div><div class="p-3 sale-info-list">
    <div class="sale-info-row"><span>نام مشتری</span><strong>@if($sale->customer)<a href="{{ route('customers.show',$sale->customer_id) }}">{{ $sale->customer->name }}</a>@elseif($sale->sale_type==='BRANCH'){{ $sale->buyerBranch?->name ?? 'شعبه حذف‌شده' }}@else مشتری حذف‌شده @endif</strong></div>
    <div class="sale-info-row"><span>شماره تماس</span><strong>{{ $sale->customer?->phone ?: '—' }}</strong></div>
    <div class="sale-info-row"><span>ایمیل</span><strong>{{ $sale->customer?->email ?: '—' }}</strong></div>
    <div class="sale-info-row"><span>موقعیت فروشنده</span><strong>{{ $sale->sellerBranch?->name ?? ($sale->sellerWarehouse?->location ?? 'موقعیت حذف‌شده') }}</strong></div>
  </div></section>

  <section class="panel anim mb-3"><div class="panel-head"><div><h3>اقلام فروش</h3></div></div><x-table-toolbar :paginator="$items" :per-page="$perPage" />
    <div class="sale-product-scroll"><div class="sale-product-header"><div>اسم محصول</div><div>تعداد</div><div>برگشت‌شده</div><div>قابل برگشت</div><div>قیمت واحد خرید</div><div>قیمت واحد فروش</div><div>مبلغ پرداخت‌شده</div><div>باقی</div></div>
      @forelse($items as $item)
        <div class="sale-product-row"><div class="text-center">{{ $item->product?->name ?? 'محصول حذف‌شده' }}</div><div dir="ltr">{{ $item->quantity }}</div><div dir="ltr">{{ $item->display_returned_quantity }}</div><div dir="ltr">{{ $item->display_returnable_quantity }}</div><div dir="ltr">{{ number_format((float)$item->display_unit_cost,4) }} {{ $symbol }}</div><div dir="ltr">{{ number_format((float)$item->unit_price,4) }} {{ $symbol }}</div><div dir="ltr" class="text-success">{{ number_format((float)$item->display_allocated_paid,2) }} {{ $symbol }}</div><div dir="ltr" class="text-danger">{{ number_format((float)$item->display_allocated_due,2) }} {{ $symbol }}</div></div>
      @empty<div class="items-empty">برای این فروش قلمی ثبت نشده است.</div>@endforelse
    </div>
    <x-table-pagination :paginator="$items" />
    <hr>
    <div class="sale-total-list">
      <div class="sale-total-row"><span>مجموعه اقلام</span><strong >{{ number_format((float)$sale->display_total_quantity,3) }}</strong></div>
      <div class="sale-total-row"><span>مجموع قیمت خرید</span><strong >{{ number_format((float)$sale->display_total_cost,2) }} {{ $symbol }}</strong></div>
      <div class="sale-total-row"><span>مجموع قیمت فروش</span><strong >{{ number_format((float)$sale->display_total_amount,2) }} {{ $symbol }}</strong></div>
      <div class="sale-total-row"><span>مجموع باقی</span><strong  class="{{ (float)$sale->display_due_amount>0?'text-danger':'text-success' }}">{{ number_format((float)$sale->display_due_amount,2) }} {{ $symbol }}</strong></div>
      <div class="sale-total-row"><span>مجموع پرداخت‌شده</span><strong  class="text-success">{{ number_format((float)$sale->display_amount_paid,2) }} {{ $symbol }}</strong></div>
      <div class="sale-total-row"><span>مجموع سود / زیان</span><strong  class="{{ (float)$sale->display_paid_profit_loss<0?'text-danger':'text-success' }}">{{ number_format((float)$sale->display_paid_profit_loss,2) }} {{ $symbol }}</strong></div>
    </div>
  </section>

  @if($sale->saleReturns->isNotEmpty())
    <section class="panel anim mb-3"><div class="panel-head"><div><h3>تاریخچهٔ برگشت‌ها</h3></div></div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>شماره</th><th>تاریخ</th><th>مبلغ</th><th>کاهش قرض</th><th>بازپرداخت</th><th>اعتبار مشتری</th><th>یادداشت</th></tr></thead><tbody>
      @foreach($sale->saleReturns as $saleReturn)<tr><td>#{{ $saleReturn->return_id }}</td><td>{{ $saleReturn->return_date?->format('Y/m/d') }}</td><td>{{ number_format((float)$saleReturn->return_amount,2) }} {{ $symbol }}</td><td>{{ number_format((float)$saleReturn->due_reduction,2) }} {{ $symbol }}</td><td>{{ number_format((float)$saleReturn->refund_amount,2) }} {{ $symbol }}</td><td>{{ number_format((float)$saleReturn->credit_amount,2) }} {{ $symbol }}</td><td>{{ $saleReturn->note ?: '—' }}</td></tr>@endforeach
    </tbody></table></div></section>
  @endif

  @if((float)$sale->display_due_amount>0)
    <section class="panel anim"><div class="panel-head"><div><h3>ثبت پرداخت</h3><p>دریافت وجه به حساب نقد یا بانک فروشگاه اصلی ثبت می‌شود.</p></div></div><div class="p-3"><form method="POST" action="{{ route('sales.payments.store',$sale->sale_id) }}" class="row g-3 align-items-end">@csrf<div class="col-12 col-md-4"><label for="paymentAmount" class="form-label">مبلغ پرداخت ({{ $sale->currency }})</label><input id="paymentAmount" name="payment_amount" type="number" min="0.01" step="0.01" class="form-control" required></div><div class="col-12 col-md-4"><label class="form-label">واریز به حساب</label><select name="payment_account_id" class="form-select" required><option value="">انتخاب حساب نقد یا بانک</option>@foreach($paymentAccounts as $account)<option value="{{ $account->account_id }}">{{ $account->name }} · {{ $account->account_code }}</option>@endforeach</select></div><div class="col-12 col-md-3"><label class="form-label">تاریخ دریافت</label><input name="payment_date" type="date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div><div class="col-12"><button type="submit" class="btn btn-gradient"><i class="bi bi-cash-coin me-1"></i> ثبت پرداخت</button></div></form></div></section>
  @endif
</main>
@if($sale->sale_type==='CUSTOMER' && !$sale->stock_transfer_id)
<div class="modal fade" id="saleEditModal" tabindex="-1" aria-labelledby="saleEditModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><button type="button" class="btn-close me-0 ms-auto" data-bs-dismiss="modal" aria-label="بستن"></button><h2 class="modal-title fs-5" id="saleEditModalTitle">ویرایش فروش #{{ $sale->sale_id }}</h2></div>
    <div class="modal-body"><div class="sale-modal-form">@include('user.backend.sale._form', ['saleModal' => true, 'saleEdit' => true])</div></div>
  </div></div>
</div>
@endif
<div class="modal fade" id="saleReturnModal" tabindex="-1" aria-labelledby="saleReturnModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><button type="button" class="btn-close me-0 ms-auto" data-bs-dismiss="modal" aria-label="بستن"></button><h2 class="modal-title fs-5" id="saleReturnModalTitle">برگشت فروش #{{ $sale->sale_id }}</h2></div>
    <form method="POST" action="{{ route('sales.returns.store',$sale->sale_id) }}" id="saleReturnForm" data-sale-due="{{ $sale->display_due_amount }}" data-sale-paid="{{ $sale->display_amount_paid }}">@csrf<input type="hidden" name="request_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
      <div class="modal-body"><div class="row g-3"><div class="col-12 col-md-6"><label class="form-label">تاریخ برگشت</label><input type="date" name="return_date" class="form-control" value="{{ old('return_date',now()->format('Y-m-d')) }}" required></div><div class="col-12 col-md-6"><label class="form-label">مبلغ بازپرداخت نقدی ({{ $sale->currency }})</label><input type="number" name="refund_amount" id="saleRefundAmount" class="form-control" min="0" step="0.01" value="{{ old('refund_amount','0.00') }}" required><small class="form-text">مبلغ باقی‌مانده پس از کاهش قرض به اعتبار مشتری اضافه می‌شود.</small></div><div class="col-12"><label class="form-label">حساب بازپرداخت</label><select name="payment_account_id" class="form-select"><option value="">انتخاب حساب نقد یا بانک</option>@foreach($paymentAccounts as $account)<option value="{{ $account->account_id }}" @selected((string)old('payment_account_id')===(string)$account->account_id)>{{ $account->name }} · {{ $account->account_code }}</option>@endforeach</select></div>
      @foreach($sale->items as $saleItem)@php($returned=(float)($saleItem->display_returned_quantity ?? 0))@php($available=max(0,(float)$saleItem->quantity-$returned))<div class="col-12"><label class="form-label">{{ $saleItem->product?->name ?? 'محصول حذف‌شده' }} · قابل برگشت: {{ number_format($available,3) }}</label><input type="hidden" name="items[{{ $loop->index }}][sale_item_id]" value="{{ $saleItem->sale_item_id }}"><input type="number" name="items[{{ $loop->index }}][quantity]" class="form-control sale-return-quantity" data-unit-price="{{ $saleItem->unit_price }}" min="0" max="{{ number_format($available,3,'.','') }}" step="0.001" value="{{ old('items.'.$loop->index.'.quantity','0') }}" @disabled($available <= 0)></div>@endforeach
      <div class="col-12"><label class="form-label">یادداشت</label><textarea name="note" class="form-control" rows="2" maxlength="5000">{{ old('note') }}</textarea></div></div></div>
      <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">انصراف</button><button type="submit" class="btn btn-gradient">ثبت برگشت</button></div>
    </form>
  </div></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const toast = document.getElementById('saleToast');
  if (toast) bootstrap.Toast.getOrCreateInstance(toast).show();
  const returnForm=document.getElementById('saleReturnForm');const refundInput=document.getElementById('saleRefundAmount');let refundEdited={{ old('refund_amount')!==null?'true':'false' }};
  function updateRefundAmount(){if(!returnForm||!refundInput)return;let value=0;returnForm.querySelectorAll('.sale-return-quantity').forEach(input=>{const q=parseFloat(input.value)||0;const price=parseFloat(input.dataset.unitPrice)||0;value+=Math.round(q*price*100)/100});const due=parseFloat(returnForm.dataset.saleDue)||0;const paid=parseFloat(returnForm.dataset.salePaid)||0;const maximum=Math.min(value,paid);refundInput.max=maximum.toFixed(2);if(!refundEdited){refundInput.value=Math.min(Math.max(value-due,0),maximum).toFixed(2)}}
  returnForm?.querySelectorAll('.sale-return-quantity').forEach(input=>input.addEventListener('input',updateRefundAmount));refundInput?.addEventListener('input',()=>{refundEdited=true});updateRefundAmount();
  @if($errors->has('items') || $errors->has('payment_account_id') || $errors->has('return_date') || $errors->has('request_token') || $errors->has('refund_amount')) bootstrap.Modal.getOrCreateInstance(document.getElementById('saleReturnModal')).show(); @elseif($errors->any() && $sale->sale_type==='CUSTOMER' && !$sale->stock_transfer_id && $sale->saleReturns->isEmpty()) bootstrap.Modal.getOrCreateInstance(document.getElementById('saleEditModal')).show(); @endif
});
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.sale-delete-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      Swal.fire({
        title: 'حذف فروش؟',
        text: 'فروش حذف شود و موجودی به فروشنده بازگردد؟',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'حذف فروش',
        cancelButtonText: 'انصراف',
        reverseButtons: true,
        background: 'var(--surface, #fff)',
        color: 'var(--text, #111827)',
      }).then((result) => { if (result.isConfirmed) form.submit(); });
    });
  });
});
</script>
@endsection
