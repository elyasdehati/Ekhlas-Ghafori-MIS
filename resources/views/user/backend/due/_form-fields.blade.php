<div class="col-12 col-md-6"><label for="dueTitle" class="form-label">عنوان قرض <span class="text-danger">*</span></label><input id="dueTitle" name="title" class="form-control" value="{{ old('title', $due?->title) }}" maxlength="255" required></div>
<div class="col-12 col-md-6"><label for="debtorName" class="form-label">نام قرض‌گیرنده <span class="text-danger">*</span></label><input id="debtorName" name="debtor_name" class="form-control" value="{{ old('debtor_name', $due?->debtor_name) }}" maxlength="255" required></div>
<div class="col-12 col-md-4"><label for="dueCurrency" class="form-label">واحد پول</label><select id="dueCurrency" name="currency" class="form-select"><option value="USD" @selected(old('currency', $due?->currency ?? 'USD') === 'USD')>USD — دلار</option><option value="AFN" @selected(old('currency', $due?->currency ?? 'USD') === 'AFN')>AFN — افغانی</option></select></div>
<div class="col-12 col-md-4"><label for="dueAmount" class="form-label">مبلغ کل <span class="text-danger">*</span></label><input id="dueAmount" name="amount" type="number" min="0.01" step="0.01" class="form-control" value="{{ old('amount', $due?->amount) }}" required></div>
<div class="col-12 col-md-6"><label for="loanAccount" class="form-label">اکانت برنچ اصلی که پول از آن قرض داده شده <span class="text-danger">*</span></label><select id="loanAccount" name="payment_account_id" class="form-select" required @disabled($due)><option value="">اکانت نقد یا بانک را انتخاب کنید</option>@foreach($paymentAccounts as $account)<option value="{{ $account->account_id }}" @selected((string) old('payment_account_id', $due?->payment_account_id) === (string) $account->account_id)>{{ $account->name }} · {{ $account->account_code }}</option>@endforeach</select>@if($due)<input type="hidden" name="payment_account_id" value="{{ $due->payment_account_id }}">@endif</div>
<div class="col-12 col-md-6"><label for="loanDate" class="form-label">تاریخ قرض‌دادن <span class="text-danger">*</span></label><input id="loanDate" name="loan_date" type="date" class="form-control" value="{{ old('loan_date', $due?->loan_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required></div>
<div class="col-12"><label for="dueNote" class="form-label">یادداشت</label><textarea id="dueNote" name="note" rows="4" maxlength="5000" class="form-control">{{ old('note', $due?->note) }}</textarea></div>
<div class="col-12 d-flex justify-content-end gap-2">
  @if($modal)
    <button type="button" class="btn btn-soft" data-bs-dismiss="modal">انصراف</button>
  @else
    <a href="{{ $due ? route('dues.show', $due->id) : route('all.dues') }}" class="btn btn-soft">انصراف</a>
  @endif
  <button class="btn btn-gradient" type="submit"><i class="bi bi-check-lg me-1"></i>{{ $due ? 'ذخیرهٔ تغییرات' : 'ثبت قرض' }}</button>
</div>
