<aside class="sidebar" id="sidebar" aria-label="ناوبری اصلی">
    <div class="sidebar-brand">
      <a href="{{ route('dashboard') }}" class="brand">
        <span class="brand-logo"><i class="bi bi-bag-heart-fill"></i></span>
        <span class="brand-text"><strong>اخلاص غفوری</strong><span>مدیریت فروشگاه</span></span>
      </a>
      <button class="icon-btn sidebar-close d-lg-none" type="button" data-sidebar-close aria-label="بستن نوار کناری">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-section"><span>نمای کلی</span></div>
      <a class="nav-link" href="{{ route('dashboard') }}" data-nav="dashboard">
        <span class="nav-icon"><i class="bi bi-grid-1x2-fill"></i></span>
        <span class="nav-label">داشبورد</span>
      </a>

      <div class="nav-section"><span>فروشگاه</span></div>

      <a class="nav-link" href="{{ route('all.suppliers') }}" data-nav="suppliers">
        <span class="nav-icon"><i class="bi bi-truck"></i></span>
        <span class="nav-label">تامین کننده ها</span>
      </a>

      <a class="nav-link" href="{{ route('all.product') }}" data-nav="products">
        <span class="nav-icon"><i class="bi bi-box-seam"></i></span>
        <span class="nav-label">محصولات</span>
      </a>

      <a class="nav-link" href="{{ route('all.purchases') }}" data-nav="purchases">
          <span class="nav-icon"><i class="bi bi-cart-check"></i></span>
          <span class="nav-label">خریدها</span>
      </a>

      <a class="nav-link" href="{{ route('all.sales') }}" data-nav="sales">
        <span class="nav-icon"><i class="bi bi-receipt-cutoff"></i></span>
        <span class="nav-label">فروش‌ها</span>
      </a>

      <a class="nav-link" href="{{ route('all.customers') }}" data-nav="customers">
        <span class="nav-icon"><i class="bi bi-people"></i></span>
        <span class="nav-label">مشتریان</span>
      </a>

      <a class="nav-link" href="{{ route('all.dues') }}" data-nav="dues">
        <span class="nav-icon"><i class="bi bi-wallet2"></i></span>
        <span class="nav-label">قرضی‌ها</span>
      </a>

      <a class="nav-link" href="{{ route('all.expenses') }}" data-nav="expenses">
        <span class="nav-icon"><i class="bi bi-cash-stack"></i></span>
        <span class="nav-label">مصارف</span>
      </a>

      <a class="nav-link" href="{{ route('employees.index') }}" data-nav="employees">
        <span class="nav-icon"><i class="bi bi-person-badge"></i></span>
        <span class="nav-label">کارمندان</span>
      </a>
      <a class="nav-link" href="{{ route('salaries.index') }}" data-nav="salaries">
        <span class="nav-icon"><i class="bi bi-cash-coin"></i></span>
        <span class="nav-label">معاش‌ها</span>
      </a>

      <a class="nav-link" href="{{ route('accounts.index') }}" data-nav="accounts">
        <span class="nav-icon"><i class="bi bi-wallet2"></i></span>
        <span class="nav-label">حساب‌ها</span>
      </a>
      <a class="nav-link" href="{{ route('accounts.transactions') }}" data-nav="accounts">
        <span class="nav-icon"><i class="bi bi-arrow-left-right"></i></span>
        <span class="nav-label">تراکنش‌های حساب</span>
      </a>
      <a class="nav-link" href="{{ route('reports.index') }}" data-nav="reports">
        <span class="nav-icon"><i class="bi bi-bar-chart-line"></i></span>
        <span class="nav-label">گزارشات</span>
      </a>

      <a class="nav-link" href="{{ route('all.warehouses') }}" data-nav="warehouses">
        <span class="nav-icon"><i class="bi bi-building"></i></span>
        <span class="nav-label">گدام ها</span>
      </a>

      <a class="nav-link" href="{{ route('all.stocks') }}" data-nav="stocks">
        <span class="nav-icon"><i class="bi bi-box"></i></span>
        <span class="nav-label">موجودی</span>
      </a>

      <a class="nav-link" href="{{ route('all.branches') }}" data-nav="branches">
        <span class="nav-icon"><i class="bi bi-geo-alt"></i></span>
        <span class="nav-label">شاخه ها</span>
      </a>

      <div class="nav-section"><span>مدیریت</span></div>
      <a class="nav-link" href="forms.html" data-nav="forms">
        <span class="nav-icon"><i class="bi bi-plus-square-dotted"></i></span>
        <span class="nav-label">افزودن محصول</span>
      </a>
      <a class="nav-link" href="{{ route('profile.edit') }}" data-nav="settings">
        <span class="nav-icon"><i class="bi bi-sliders2"></i></span>
        <span class="nav-label">تنظیمات</span>
      </a>
    </nav>

    <div class="sidebar-foot">
      <span class="sys-dot"></span>
      <span class="foot-text">همه سیستم‌ها فعال</span>
      <span class="ms-auto foot-text">نسخه ۲٫۴</span>
    </div>
</aside>
