@props(['paginator', 'perPage' => 25, 'pageName' => 'page'])
@php($query = request()->query())
<div class="table-toolbar table-toolbar-modern">
  <form method="GET" action="{{ url()->current() }}" class="table-page-size">
    @foreach($query as $key => $value)
      @if($key !== 'per_page' && $key !== 'page' && !str_ends_with($key, '_page') && !is_array($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
    @endforeach
    <label for="tablePageSize-{{ $pageName }}">ردیف در هر صفحه</label>
    <select id="tablePageSize-{{ $pageName }}" name="per_page" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="تعداد ردیف در هر صفحه">
      @foreach([25,50,100] as $size)<option value="{{ $size }}" @selected((int)$perPage === $size)>{{ $size }}</option>@endforeach
    </select>
  </form>
  <span class="table-record-range" dir="auto">{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} از {{ $paginator->total() }} ردیف</span>
</div>
