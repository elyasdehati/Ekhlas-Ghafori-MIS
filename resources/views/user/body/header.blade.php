<header class="topbar">
    <div class="topbar-left">
    <button class="icon-btn" type="button" id="sidebarToggle" aria-label="باز و بسته کردن نوار کناری" aria-expanded="true">
        <i class="bi bi-layout-sidebar-inset-reverse"></i>
    </button>
    <div class="page-heading">
        <h1 data-page-title>@yield('page-title', 'داشبورد')</h1>
        <nav class="breadcrumb-trail" aria-label="مسیر صفحه">
        <a href="{{ route('dashboard') }}">خانه</a>
        <i class="bi bi-chevron-left"></i>
        <span data-breadcrumb-current>@yield('page-title', 'داشبورد')</span>
        </nav>
    </div>
    </div>

    <div class="topbar-right">
    <form class="topbar-search" data-global-search role="search">
        <i class="bi bi-search"></i>
        <input type="search" placeholder="جستجوی محصولات…" aria-label="جستجوی محصولات">
        <kbd class="search-kbd">/</kbd>
    </form>

    <div class="dropdown currency-dropdown" data-rate-source="{{ $converterRate['source'] ?? 'unavailable' }}">
        <button class="currency-pill" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="باز کردن تبدیل ارز">
        <span class="live-dot"></span>
        <span class="currency-pair">
            <span class="cur-sym cur-usd">$</span>
            <i class="bi bi-arrow-left-right"></i>
            <span class="cur-sym cur-afn">؋</span>
        </span>
        <span class="rate-text" data-rate-label>۱ دلار = {{ isset($converterRate['rate']) ? \App\Support\MoneyFormatter::format($converterRate['rate']) : '—' }} افغانی</span>
        <i class="bi bi-chevron-down"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end exchange-menu">
        <div class="exchange-head">
            <div>
            <strong>تبدیل ارز</strong>
            <small data-rate-updated>{{ $converterRate['source_label'] ?? 'نرخ در دسترس نیست' }}</small>
            </div>
            @if(auth()->user()?->is_admin)
            <button class="icon-btn sm" type="button" data-rate-refresh data-rate-refresh-url="{{ route('accounts.exchange-rate.refresh') }}" aria-label="دریافت نرخ جدید از Frankfurter">
            <i class="bi bi-arrow-clockwise"></i>
            </button>
            @endif
        </div>
        <div class="exchange-row">
            <span class="exchange-currency">
            <span class="cur-sym cur-usd" data-from-sym>$</span>
            <span data-from-code>دلار</span>
            </span>
            <input type="number" data-exchange-from value="100" min="0" step="any" aria-label="مبلغ برای تبدیل">
        </div>
        <div class="exchange-swap">
            <button type="button" id="exchangeSwap" aria-label="جابه‌جایی ارزها"><i class="bi bi-arrow-down-up"></i></button>
        </div>
        <div class="exchange-row">
            <span class="exchange-currency">
            <span class="cur-sym cur-afn" data-to-sym>؋</span>
            <span data-to-code>افغانی</span>
            </span>
            <input type="number" data-exchange-to value="" readonly aria-label="مبلغ تبدیل‌شده">
        </div>
        <div class="exchange-foot">
            <span>۱ دلار = <strong data-rate-value="{{ $converterRate['rate'] ?? '' }}">{{ isset($converterRate['rate']) ? \App\Support\MoneyFormatter::format($converterRate['rate']) : '—' }}</strong> افغانی</span>
            <span class="live-dot"></span>
        </div>
        </div>
    </div>

    <button class="icon-btn theme-btn" type="button" id="themeToggle" aria-label="تغییر حالت تیره" title="تغییر پوسته">
        <i class="bi bi-sun-fill sun-icon"></i>
        <i class="bi bi-moon-stars-fill moon-icon"></i>
    </button>

    <div class="dropdown notification-dropdown">
        <button class="icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="اعلان‌ها">
        <i class="bi bi-bell"></i>
        <span class="notif-badge" data-notif-badge>۳</span>
        </button>
        <div class="dropdown-menu dropdown-menu-end notif-menu">
        <div class="notif-head">
            <strong>اعلان‌ها</strong>
            <button type="button" data-notifs-mark-all>خواندن همه</button>
        </div>
        <div class="notif-list">
            @php
                $pendingPurchaseNotifications = \App\Models\Purchase::with('supplier')
                    ->where('status', 'pending')
                    ->orderByDesc('purchase_id')
                    ->limit(20)
                    ->get();
            @endphp
            @foreach($pendingPurchaseNotifications as $pendingPurchase)
                <button type="button" class="notif-item unread" data-purchase-notification
                    data-status-url="{{ route('purchases.notification-status', $pendingPurchase->purchase_id) }}"
                    data-purchase-id="{{ $pendingPurchase->purchase_id }}"
                    data-supplier="{{ $pendingPurchase->supplier?->name ?? '—' }}"
                    data-total="{{ number_format((float) $pendingPurchase->total_cost, 2) }}">
                    <span class="notif-ico av-amber"><i class="bi bi-bag-plus"></i></span>
                    <span>
                        <strong>خرید در انتظار</strong>
                        <p>خرید #{{ $pendingPurchase->purchase_id }} از {{ $pendingPurchase->supplier?->name ?? 'تأمین‌کننده' }} — {{ number_format((float) $pendingPurchase->total_cost, 2) }} USD</p>
                        <time>برای تعیین وضعیت کلیک کنید</time>
                    </span>
                </button>
            @endforeach
            <button type="button" class="notif-item unread">
            <span class="notif-ico av-emerald"><i class="bi bi-bag-check"></i></span>
            <span>
                <strong>سفارش جدید دریافت شد</strong>
                <p>سفارش #BZ-1048 از مریم نوری — $۱۴۸٫۰۰</p>
                <time>۲ دقیقه پیش</time>
            </span>
            </button>
            <button type="button" class="notif-item unread">
            <span class="notif-ico av-amber"><i class="bi bi-exclamation-triangle"></i></span>
            <span>
                <strong>هشدار کمبود موجودی</strong>
                <p>از کوله‌پشتی چرمی فقط ۸ عدد باقی مانده است.</p>
                <time>۴۲ دقیقه پیش</time>
            </span>
            </button>
            <button type="button" class="notif-item unread">
            <span class="notif-ico av-indigo"><i class="bi bi-person-plus"></i></span>
            <span>
                <strong>مشتری جدید ثبت‌نام کرد</strong>
                <p>هنا یوسفی از هرات عضو شد.</p>
                <time>۲ ساعت پیش</time>
            </span>
            </button>
        </div>
        <a href="tables.html" class="notif-foot">مشاهده همه سفارش‌ها <i class="bi bi-arrow-left"></i></a>
        </div>
    </div>

    @php
        $headerUser = auth()->user();
        $headerInitials = mb_substr($headerUser->name ?? '', 0, 1).mb_substr($headerUser->lastname ?? '', 0, 1);
        $headerPhotoUrl = $headerUser->photo ? (str_starts_with($headerUser->photo, 'assets/img/profile/') ? asset($headerUser->photo) : \Illuminate\Support\Facades\Storage::disk('public')->url($headerUser->photo)) : null;
        $headerPhotoStyle = $headerPhotoUrl ? "background-image:url('".$headerPhotoUrl."');background-size:cover;background-position:center;color:transparent;" : '';
    @endphp
    <div class="dropdown profile-dropdown">
        <button class="profile-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="منوی حساب">
        <span class="avatar avatar-gradient" style="{{ $headerPhotoStyle }}">{{ $headerInitials }}</span>
        <span class="profile-meta"><strong>{{ trim(($headerUser->name ?? '').' '.($headerUser->lastname ?? '')) }}</strong><small>{{ $headerUser->email }}</small></span>
        <i class="bi bi-chevron-down"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end profile-menu">
        <div class="profile-menu-head">
            <span class="avatar avatar-gradient avatar-lg" style="{{ $headerPhotoStyle }}">{{ $headerInitials }}</span>
            <div><strong>{{ trim(($headerUser->name ?? '').' '.($headerUser->lastname ?? '')) }}</strong><small>{{ $headerUser->email }}</small></div>
        </div>
        <a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person"></i> پروفایل من</a>
        <a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-gear"></i> تنظیمات</a>
        <a class="dropdown-item" href="tables.html"><i class="bi bi-receipt"></i> سفارش‌های من</a>
        <div class="dropdown-divider"></div>
        <button class="dropdown-item text-danger" type="button" data-logout><i class="bi bi-box-arrow-right"></i> خروج</button>
        </div>
    </div>
    <form id="userLogoutForm" method="POST" action="{{ route('user.logout') }}" class="d-none">@csrf</form>
    </div>
</header>

<div class="modal fade" id="purchaseNotificationModal" tabindex="-1" aria-labelledby="purchaseNotificationTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="purchaseNotificationTitle">تعیین وضعیت خرید</h2><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="بستن"></button></div>
        <div class="modal-body"><p id="purchaseNotificationSummary" class="mb-0"></p></div>
        <div class="modal-footer">
            <form id="receivePurchaseNotificationForm" method="POST">@csrf @method('PATCH')<input type="hidden" name="status" value="received"><button type="submit" class="btn btn-gradient"><i class="bi bi-check-lg me-1"></i> دریافت شد</button></form>
            <form id="cancelPurchaseNotificationForm" method="POST">@csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-lg me-1"></i> لغو شد</button></form>
        </div>
    </div></div>
</div>
