@extends('user.dashboard')
@section('page-key', 'branches')
@section('page-title', 'مدیریت شعبه‌ها')
@section('content')
<style>
  .branch-page{--branch-line:rgba(99,102,241,.34)}
  .branch-page .branch-toast{position:fixed;top:1rem;right:1rem;z-index:1090;width:min(390px,calc(100vw - 2rem))}
  #branchFormModal .modal-header{position:relative;padding-left:3.25rem}
  #branchFormModal .modal-header .btn-close{position:absolute;left:1rem;right:auto;top:50%;margin:0;transform:translateY(-50%)}
  .branch-page .summary-card{height:100%;border:1px solid var(--border);border-radius:14px;background:var(--surface);padding:1rem 1.1rem;display:flex;align-items:center;gap:.85rem}
  .branch-page .summary-icon{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:rgba(99,102,241,.12);color:#4f46e5;font-size:1.25rem;flex:none}
  .branch-page .summary-label{font-size:.85rem;color:var(--muted,#64748b)}.branch-page .summary-value{font-size:1.2rem;font-weight:700}
  .branch-page .pipeline{position:relative;display:grid;gap:0;padding:1rem;overflow:hidden;border:1px solid var(--border);border-radius:16px;background:radial-gradient(ellipse at center,rgba(99,102,241,.09),transparent 68%),var(--surface)}
  .branch-page .warehouse-branch-group{position:relative;z-index:2;display:grid;grid-template-columns:1fr;gap:1rem;justify-items:center;padding:1.25rem .25rem 1.5rem}
  .branch-page .warehouse-branch-group+.warehouse-branch-group{border-top:1px solid var(--border)}
  .branch-page .group-branches{position:relative;display:grid;width:100%;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:.75rem;min-width:0}
  .branch-page .warehouse-group-node{width:min(100%,340px)}
  .branch-page .unconnected-group{justify-items:stretch}
  .branch-page .pipeline-node{display:flex;align-items:center;gap:.7rem;min-width:0;padding:.75rem .85rem;border:1px solid var(--border);border-radius:12px;background:var(--surface);color:var(--text);text-decoration:none;box-shadow:0 6px 18px rgba(15,23,42,.05);transition:transform .2s,border-color .2s}
  .branch-page .pipeline-node:hover{transform:translateY(-2px);border-color:#818cf8;color:var(--text)}
  .branch-page .pipeline-node .node-icon{width:36px;height:36px;flex:none;display:grid;place-items:center;border-radius:10px;color:#4f46e5;background:rgba(99,102,241,.12)}
  .branch-page .pipeline-node.branch-node .node-icon{color:#0891b2;background:rgba(6,182,212,.12)}
  .branch-page .pipeline-node strong,.branch-page .pipeline-node small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.branch-page .pipeline-node small{color:var(--muted,#64748b);font-size:.78rem}
  .branch-page .warehouse-node{min-height:68px;border-color:rgba(99,102,241,.32);background:rgba(99,102,241,.045)}
  .branch-page .warehouse-group-title{font-size:.76rem;color:var(--muted,#64748b);margin:0 0 .45rem .25rem}
  .branch-page .pipeline-svg{position:absolute;inset:0;width:100%;height:100%;z-index:1;pointer-events:none;overflow:visible}
  .branch-page .pipeline-path{fill:none;stroke:rgba(99,102,241,.32);stroke-width:2;stroke-dasharray:6 7}
  .branch-page .pipeline-particle{fill:#22d3ee;filter:drop-shadow(0 0 4px rgba(34,211,238,.8))}
  .branch-page .branch-table td,.branch-page .branch-table th{vertical-align:middle;white-space:nowrap}
  .branch-page .branch-note{max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .branch-page .branch-actions{display:flex;align-items:center;gap:.35rem}
  .branch-page .action-icon{border:0;background:transparent;padding:.35rem .5rem;color:#4f46e5}.branch-page .action-icon.delete{color:#e11d48}
  .branch-page .filter-form .form-control,.branch-page .filter-form .form-select{min-width:min(120px,100%)}
  html[data-bs-theme="dark"] .branch-page .pipeline{--branch-line:rgba(129,140,248,.44);background:radial-gradient(ellipse at center,rgba(99,102,241,.15),transparent 68%),var(--surface)}
  @media(max-width:767.98px){.branch-page .warehouse-branch-group{gap:.75rem;padding:.9rem .15rem 1.1rem}.branch-page .pipeline-svg{display:none}.branch-page .page-actions,.branch-page .page-actions .btn{width:100%}.branch-page .filter-form>*{width:100%}}
</style>
<main class="content branch-page" id="main-content">
  <div class="page-intro anim"><div><h2>مدیریت شعبه‌ها</h2><p>شعبهٔ اصلی مالک موجودی فروشگاه است و فروش مشتریان از آن ثبت می‌شود.</p></div><div class="page-actions"><button type="button" class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#branchFormModal" data-branch-create><i class="bi bi-plus-lg me-1"></i> افزودن شعبه</button></div></div>

  @if(session('success') || session('error'))
    <div class="toast-container branch-toast"><div id="branchToast" class="toast baz-toast {{ session('error') ? 'toast-error' : 'toast-success' }}" role="status" aria-live="polite" data-bs-delay="6000"><div class="toast-body"><span class="toast-ico"><i class="bi {{ session('error') ? 'bi-exclamation-lg' : 'bi-check-lg' }}"></i></span><p>{{ session('success') ?? session('error') }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div></div></div>
  @endif
  @if($errors->any())<div class="alert alert-danger alert-dismissible fade show" role="alert"><strong>لطفاً اطلاعات را بررسی کنید:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button></div>@endif

  <div class="row g-3 mb-3 anim">
    <div class="col-12 col-sm-6 col-xl-4"><div class="summary-card"><span class="summary-icon"><i class="bi bi-shop"></i></span><div><div class="summary-label">همهٔ شعبه‌ها</div><div class="summary-value">{{ $branchCount }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-4"><div class="summary-card"><span class="summary-icon"><i class="bi bi-box-seam"></i></span><div><div class="summary-label">شعبه‌های دارای موجودی</div><div class="summary-value">{{ $stockedBranchCount }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-4"><div class="summary-card"><span class="summary-icon"><i class="bi bi-bezier2"></i></span><div><div class="summary-label">ارتباط واقعی گدام و شعبه</div><div class="summary-value">{{ $connectionCount }}</div></div></div></div>
  </div>

  <section class="panel anim mb-3">
    <div class="panel-head flex-wrap gap-2"><div><h3>نقشهٔ جریان گدام و شعبه</h3><p>خط‌ها فقط انتقال‌های تکمیل‌شدهٔ ثبت‌شده در سیستم را نشان می‌دهند.</p></div></div>
    @if($warehouses->isEmpty() && $branches->isEmpty())
      <div class="empty-state py-5"><i class="bi bi-diagram-3"></i><strong>گدام یا شعبه‌ای برای نمایش نیست</strong><p>پس از ثبت موقعیت‌ها و انتقال واقعی، نقشه در این بخش نمایش داده می‌شود.</p></div>
    @else
      @php
        $pageBranches = $branches->getCollection()->keyBy('branch_id');
        $pipelineGroups = [];
        foreach ($warehouses as $pipelineWarehouse) {
          $pipelineGroups[$pipelineWarehouse->warehouse_id] = ['warehouse' => $pipelineWarehouse, 'branches' => []];
        }
        $connectedBranchIds = [];
        foreach ($connections as $connection) {
          $warehouseId = $connection['warehouse_id'];
          $branchId = $connection['branch_id'];
          if (isset($pipelineGroups[$warehouseId]) && $pageBranches->has($branchId)) {
            $pipelineGroups[$warehouseId]['branches'][$branchId] = $pageBranches->get($branchId);
            $connectedBranchIds[$branchId] = true;
          }
        }
        $unconnectedBranches = $pageBranches->reject(fn ($branch) => isset($connectedBranchIds[$branch->branch_id]));
      @endphp
      <div class="pipeline" data-pipeline aria-label="نمای ارتباط گدام‌ها و شعبه‌ها">
        <svg class="pipeline-svg" data-pipeline-svg aria-hidden="true"></svg>
        @forelse($pipelineGroups as $warehouseId => $group)
          <section class="warehouse-branch-group">
            <div class="text-center"><p class="warehouse-group-title">گدام {{ $loop->iteration }}</p><div class="pipeline-node warehouse-node warehouse-group-node" data-warehouse-node="{{ $warehouseId }}"><span class="node-icon"><i class="bi bi-building-fill"></i></span><span class="min-w-0"><strong>{{ $group['warehouse']->location }}</strong><small>شناسهٔ گدام {{ $warehouseId }}</small></span></div></div>
            <div class="group-branches">
              @forelse($group['branches'] as $branch)
                <a class="pipeline-node branch-node" data-branch-node="{{ $branch->branch_id }}" data-warehouse-group="{{ $warehouseId }}" href="{{ route('branches.show',$branch->branch_id) }}"><span class="node-icon"><i class="bi bi-geo-alt-fill"></i></span><span class="min-w-0"><strong>{{ $branch->name }}</strong><small>{{ $branch->location }}</small></span></a>
              @empty
                <div class="small text-muted py-2">انتقال تکمیل‌شده‌ای از این گدام به شعبه‌های این صفحه ثبت نشده است.</div>
              @endforelse
            </div>
          </section>
        @empty
          <div class="empty-state py-3"><strong>گدامی ثبت نشده است.</strong></div>
        @endforelse
        @if($unconnectedBranches->isNotEmpty())
          <section class="warehouse-branch-group unconnected-group"><div><p class="warehouse-group-title">بدون انتقال مستقیم ثبت‌شده از گدام</p><div class="small text-muted">این شعبه‌ها موجودند، اما انتقال تکمیل‌شده‌ای از گدام برایشان ثبت نشده است.</div></div><div class="group-branches">
            @foreach($unconnectedBranches as $branch)
              <a class="pipeline-node branch-node" data-branch-node="{{ $branch->branch_id }}" data-warehouse-group="none" href="{{ route('branches.show',$branch->branch_id) }}"><span class="node-icon"><i class="bi bi-geo-alt-fill"></i></span><span class="min-w-0"><strong>{{ $branch->name }}</strong><small>{{ $branch->location }}</small></span></a>
            @endforeach
          </div></section>
        @endif
      </div>
    @endif
  </section>

  <section class="panel anim">
    <div class="panel-head flex-wrap gap-3"><div><h3>فهرست شعبه‌ها</h3><p>تعداد نتایج: {{ $branches->total() }}</p></div>
      <form class="filter-form d-flex flex-wrap gap-2" method="GET" action="{{ route('all.branches') }}" role="search"><input type="hidden" name="per_page" value="{{ $perPage }}">
        <input type="search" name="search" class="form-control" value="{{ $search }}" placeholder="جستجوی نام، موقعیت یا یادداشت" aria-label="جستجوی شعبه‌ها">
        <select name="warehouse_id" class="form-select" aria-label="فیلتر ارتباط گدام"><option value="">همهٔ ارتباط‌ها</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->warehouse_id }}" @selected((string)$selectedWarehouse === (string)$warehouse->warehouse_id)>{{ $warehouse->location }}</option>@endforeach</select>
        <button type="submit" class="btn btn-soft"><i class="bi bi-search"></i> جستجو</button>
      </form>
    </div>
    <x-table-toolbar :paginator="$branches" :per-page="$perPage" />
    <div class="table-responsive"><table class="table table-modern branch-table mb-0"><thead><tr><th>شماره</th><th>شناسه</th><th class="text-center">نام شعبه</th><th>موقعیت</th><th>محصول موجود</th><th>مجموع موجودی</th><th>یادداشت</th><th>عملیات</th></tr></thead><tbody>
      @forelse($branches as $branch)
        <tr><td>{{ $branches->firstItem() + $loop->index }}</td><td>{{ $branch->branch_id }}</td><td class="text-center"><strong>{{ $branch->name }}</strong> @if($branch->is_main)<span class="badge text-bg-primary">شعبهٔ اصلی</span>@endif</td><td>{{ $branch->location }}</td><td>{{ $branch->product_count }}</td><td dir="ltr" class="text-end">{{ number_format((float)($branch->total_quantity ?? 0),3) }}</td><td class="branch-note" title="{{ $branch->note }}">{{ $branch->note ?: '—' }}</td><td><div class="branch-actions">
          <a class="action-icon" href="{{ route('branches.show',$branch->branch_id) }}" title="جزئیات" aria-label="جزئیات شعبه"><i class="bi bi-eye"></i></a>
          @unless($branch->is_main)<form method="POST" action="{{ route('branches.set-main',$branch->branch_id) }}">@csrf @method('PATCH')<button type="submit" class="action-icon" title="تعیین به‌عنوان شعبهٔ اصلی" aria-label="تعیین به‌عنوان شعبهٔ اصلی"><i class="bi bi-star"></i></button></form>@endunless
          <button type="button" class="action-icon" data-branch-edit data-bs-toggle="modal" data-bs-target="#branchFormModal" data-id="{{ $branch->branch_id }}" data-name="{{ $branch->name }}" data-location="{{ $branch->location }}" data-note="{{ $branch->note }}" data-action="{{ route('branches.update',$branch->branch_id) }}" title="ویرایش" aria-label="ویرایش شعبه"><i class="bi bi-pencil-square"></i></button>
          <form method="POST" action="{{ route('branches.destroy',$branch->branch_id) }}" class="branch-delete-form">@csrf @method('DELETE')<button type="submit" class="action-icon delete" title="حذف" aria-label="حذف شعبه"><i class="bi bi-trash3"></i></button></form>
        </div></td></tr>
      @empty<tr><td colspan="8" class="text-center py-5"><div class="empty-state"><i class="bi bi-shop"></i><strong>{{ $search || $selectedWarehouse ? 'نتیجه‌ای پیدا نشد' : 'هنوز شعبه‌ای ثبت نشده است' }}</strong><p>{{ $search || $selectedWarehouse ? 'عبارت جستجو یا فیلتر دیگری را امتحان کنید.' : 'برای شروع، اولین شعبه را ثبت کنید.' }}</p></div></td></tr>@endforelse
    </tbody></table></div>
    <x-table-pagination :paginator="$branches" />
  </section>
</main>

<div class="modal fade" id="branchFormModal" tabindex="-1" aria-labelledby="branchFormTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="branchForm" method="POST" action="{{ route('branches.store') }}">@csrf @method('POST')<input type="hidden" name="branch_id" value="{{ old('branch_id') }}">
  <div class="modal-header"><h2 class="modal-title fs-5" id="branchFormTitle">افزودن شعبه</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div>
  <div class="modal-body"><div class="mb-3"><label for="branchName" class="form-label">نام شعبه <span class="text-danger">*</span></label><input id="branchName" name="name" class="form-control" value="{{ old('name') }}" maxlength="255" required></div><div class="mb-3"><label for="branchLocation" class="form-label">موقعیت <span class="text-danger">*</span></label><input id="branchLocation" name="location" class="form-control" value="{{ old('location') }}" maxlength="255" required></div><div><label for="branchNote" class="form-label">یادداشت</label><textarea id="branchNote" name="note" class="form-control" rows="3" maxlength="5000">{{ old('note') }}</textarea></div></div>
  <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">انصراف</button><button type="submit" class="btn btn-gradient" id="saveBranchButton">ذخیره</button></div>
</form></div></div></div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded',function(){
  const toast=document.getElementById('branchToast');if(toast)bootstrap.Toast.getOrCreateInstance(toast).show();
  const modal=document.getElementById('branchFormModal'),form=document.getElementById('branchForm'),title=document.getElementById('branchFormTitle');
  document.querySelector('[data-branch-create]')?.addEventListener('click',()=>{form.action=@json(route('branches.store'));form.querySelector('input[name="_method"]').value='POST';form.reset();title.textContent='افزودن شعبه';});
  document.querySelectorAll('[data-branch-edit]').forEach(button=>button.addEventListener('click',function(){form.action=this.dataset.action;form.querySelector('input[name="_method"]').value='PATCH';form.querySelector('input[name="branch_id"]').value=this.dataset.id;document.getElementById('branchName').value=this.dataset.name||'';document.getElementById('branchLocation').value=this.dataset.location||'';document.getElementById('branchNote').value=this.dataset.note||'';title.textContent='ویرایش شعبه';}));
  document.querySelectorAll('.branch-delete-form').forEach(deleteForm=>deleteForm.addEventListener('submit',event=>{event.preventDefault();Swal.fire({title:'حذف شعبه؟',text:'حذف فقط وقتی ممکن است که شعبه موجودی یا سابقهٔ انتقال نداشته باشد.',icon:'warning',showCancelButton:true,confirmButtonText:'حذف شعبه',cancelButtonText:'انصراف',reverseButtons:true,background:document.documentElement.dataset.bsTheme==='dark'?'#1e293b':undefined,color:document.documentElement.dataset.bsTheme==='dark'?'#f1f5f9':undefined}).then(result=>{if(result.isConfirmed)deleteForm.submit();});}));
  form.addEventListener('submit',()=>{const button=document.getElementById('saveBranchButton');button.disabled=true;button.innerHTML='<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> در حال ذخیره…';});
  @if($errors->any())
    @if(old('_method')==='PATCH')
      const oldBranch=@json(old('branch_id',''));
      const editBranchButton=oldBranch?document.querySelector('[data-branch-edit][data-id="'+CSS.escape(String(oldBranch))+'"]'):null;
      if(editBranchButton)editBranchButton.click();else{form.action=@json(route('branches.store'));form.querySelector('input[name="_method"]').value='POST';title.textContent='افزودن شعبه';}
    @else
      form.action=@json(route('branches.store'));form.querySelector('input[name="_method"]').value='POST';title.textContent='افزودن شعبه';
    @endif
    document.getElementById('branchName').value=@json(old('name',''));document.getElementById('branchLocation').value=@json(old('location',''));document.getElementById('branchNote').value=@json(old('note',''));bootstrap.Modal.getOrCreateInstance(modal).show();
  @endif

  const edgeData=@json($connections),svg=document.querySelector('[data-pipeline-svg]'),pipeline=document.querySelector('[data-pipeline]');
  function drawPipeline(){if(!svg||!pipeline||window.matchMedia('(max-width: 767.98px)').matches)return;svg.replaceChildren();const box=pipeline.getBoundingClientRect();svg.setAttribute('viewBox',`0 0 ${box.width} ${box.height}`);svg.setAttribute('preserveAspectRatio','none');
    edgeData.forEach((edge,index)=>{const from=pipeline.querySelector(`[data-warehouse-node="${edge.warehouse_id}"]`),to=pipeline.querySelector(`[data-branch-node="${edge.branch_id}"][data-warehouse-group="${edge.warehouse_id}"]`);if(!from||!to)return;const a=from.getBoundingClientRect(),b=to.getBoundingClientRect();const start={x:a.left+a.width/2-box.left,y:a.bottom-box.top},end={x:b.left+b.width/2-box.left,y:b.top-box.top};const curve=(start.y+end.y)/2;const d=`M ${start.x} ${start.y} C ${start.x} ${curve}, ${end.x} ${curve}, ${end.x} ${end.y}`;const path=document.createElementNS('http://www.w3.org/2000/svg','path');path.setAttribute('d',d);path.setAttribute('class','pipeline-path');path.setAttribute('data-edge',String(index));path.setAttribute('aria-label',`${edge.transfers} انتقال، مجموع ${Number(edge.quantity).toFixed(3)}`);svg.appendChild(path);const particle=document.createElementNS('http://www.w3.org/2000/svg','circle');particle.setAttribute('r','3.5');particle.setAttribute('class','pipeline-particle');const motion=document.createElementNS('http://www.w3.org/2000/svg','animateMotion');motion.setAttribute('dur',`${Math.max(3,8-edge.transfers*.25)}s`);motion.setAttribute('repeatCount','indefinite');motion.setAttribute('begin',`${(index%7)*-.8}s`);const mpath=document.createElementNS('http://www.w3.org/2000/svg','mpath');mpath.setAttribute('href',`#edge-${index}`);particle.appendChild(motion);motion.appendChild(mpath);path.setAttribute('id',`edge-${index}`);svg.appendChild(particle);});
  }
  drawPipeline();window.addEventListener('resize',drawPipeline);window.addEventListener('load',drawPipeline);setTimeout(drawPipeline,250);
});
</script>
@endsection
