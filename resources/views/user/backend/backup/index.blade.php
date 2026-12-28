@extends('user.dashboard')
@section('page-key', 'backups')
@section('page-title', 'پشتیبان دیتابیس')
@section('content')
<style>
  .backup-page .backup-card{height:100%;padding:1.25rem;border:1px solid var(--border);border-radius:14px;background:var(--surface)}
  .backup-page .backup-icon{width:48px;height:48px;display:grid;place-items:center;border-radius:14px;background:rgba(99,102,241,.12);color:#4f46e5;font-size:1.35rem}
  .backup-page .backup-table{min-width:620px}.backup-page .backup-table th,.backup-page .backup-table td{text-align:center;vertical-align:middle}
  .backup-page .backup-toast{position:fixed;top:1rem;right:1rem;z-index:1090;width:min(420px,calc(100vw - 2rem))}
  @media(max-width:767.98px){.backup-page .page-actions,.backup-page .page-actions .btn{width:100%}}
</style>
<main class="content backup-page" id="main-content">
  <div class="page-intro"><div><h2>پشتیبان دیتابیس</h2><p>از تمام جدول‌ها و داده‌های دیتابیس یک نسخهٔ فشردهٔ SQL بسازید و آن را دانلود کنید.</p></div><div class="page-actions"><form method="POST" action="{{ route('backups.store') }}" onsubmit="return confirm('ساخت پشتیبان ممکن است کمی زمان ببرد. ادامه می‌دهید؟')">@csrf<button class="btn btn-gradient"><i class="bi bi-database-down me-1"></i> ساخت پشتیبان جدید</button></form></div></div>

  @if(session('success') || session('error'))<div class="toast-container backup-toast"><div id="backupToast" class="toast baz-toast {{ session('error')?'toast-danger':'toast-success' }}" role="status" aria-live="polite" data-bs-delay="7000"><div class="toast-body"><span class="toast-ico"><i class="bi {{ session('error')?'bi-exclamation-lg':'bi-check-lg' }}"></i></span><p>{{ session('success') ?? session('error') }}</p><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button></div></div></div>@endif

  <div class="row g-3 mb-3">
    <div class="col-12 col-lg-6"><div class="backup-card d-flex gap-3 align-items-start"><span class="backup-icon"><i class="bi bi-shield-lock"></i></span><div><h3 class="h5">نسخهٔ امن و قابل دانلود</h3><p class="mb-0 text-muted">پشتیبان‌ها به شکل فایل فشردهٔ <code>.sql.gz</code> در فضای خصوصی برنامه ذخیره می‌شوند و فقط مدیر سیستم می‌تواند آن‌ها را بسازد یا دانلود کند.</p></div></div></div>
    <div class="col-12 col-lg-6"><div class="backup-card d-flex gap-3 align-items-start"><span class="backup-icon"><i class="bi bi-arrow-repeat"></i></span><div><h3 class="h5">شامل ساختار و اطلاعات</h3><p class="mb-0 text-muted">فایل شامل ساختار جدول‌ها و رکوردهای دیتابیس است. برای بازگردانی، فایل را از حالت فشرده خارج کنید و SQL را روی دیتابیس مقصد وارد نمایید.</p></div></div></div>
  </div>

  <section class="panel"><div class="panel-head"><div><h3>نسخه‌های پشتیبان</h3><p>{{ number_format($backups->count()) }} فایل ذخیره‌شده</p></div></div>
    <div class="table-responsive"><table class="table table-modern backup-table mb-0"><thead><tr><th>نام فایل</th><th>تاریخ ساخت</th><th>حجم</th><th>عملیات</th></tr></thead><tbody>
      @forelse($backups as $backup)<tr><td dir="ltr"><code>{{ $backup['filename'] }}</code></td><td>{{ \Illuminate\Support\Carbon::createFromTimestamp($backup['created_at'])->format('Y/m/d H:i:s') }}</td><td>{{ number_format($backup['size'] / 1024, 1) }} KB</td><td class="d-flex justify-content-center gap-2"><a class="btn btn-sm btn-soft" href="{{ route('backups.download', $backup['filename']) }}"><i class="bi bi-download me-1"></i> دانلود</a><form method="POST" action="{{ route('backups.destroy', $backup['filename']) }}" onsubmit="return confirm('این فایل پشتیبان برای همیشه حذف شود؟')">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3 me-1"></i> حذف</button></form></td></tr>@empty<tr><td colspan="4" class="text-muted py-5">هنوز نسخهٔ پشتیبانی ساخته نشده است.</td></tr>@endforelse
    </tbody></table></div>
  </section>
</main>
<script>document.addEventListener('DOMContentLoaded',()=>{const toast=document.getElementById('backupToast');if(toast)bootstrap.Toast.getOrCreateInstance(toast).show()});</script>
@endsection
