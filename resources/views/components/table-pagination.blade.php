@props(['paginator'])
@if($paginator->hasPages())<div class="table-pagination">{{ $paginator->onEachSide(1)->links() }}</div>@endif
