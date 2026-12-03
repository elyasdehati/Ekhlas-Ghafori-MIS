<!DOCTYPE html>
<html lang="fa" dir="rtl" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#6366f1">
  <meta name="description" content="بازاریو — داشبورد مدیریت فروشگاه برای فروش، سود، سفارش‌ها و محصولات.">
  <title>داشبورد · مدیریت بازاریو</title>
  <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
  <script>
    (function () {
      try {
        var saved = localStorage.getItem("bazario-theme");
        var theme = saved || (window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light");
        document.documentElement.setAttribute("data-bs-theme", theme);
      } catch (e) { /* noop */ }
    })();
  </script>
</head>
<body data-page="dashboard">
  <a class="skip-link" href="#main-content">پرش به محتوا</a>

  <!-- ================= Sidebar ================= -->
  @include('user.body.sidebar')
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <!-- ================= App ================= -->
  <div class="app-wrapper">
  <!-- ================= Header ================= -->
  @include('user.body.header')


    <main class="content" id="main-content">
      <div class="page-intro anim">
        <div>
          <h2><span data-greeting>خوش آمدید</span>، احمد <span class="wave">👋</span></h2>
          <p>اینجا خبرهای امروز بازاریو است — فروشگاه شما وضعیت خوبی دارد.</p>
        </div>
        <div class="page-actions">
          <span class="date-chip"><i class="bi bi-calendar3"></i><span data-today>امروز</span></span>
          <a href="forms.html" class="btn btn-gradient"><i class="bi bi-plus-lg me-1"></i> افزودن محصول</a>
        </div>
      </div>

      <!-- KPI cards -->
      <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3 anim" style="--delay: .05s">
          <div class="kpi-card" style="--accent:#6366f1">
            <div class="kpi-head">
              <span class="kpi-icon"><i class="bi bi-wallet2"></i></span>
              <span class="trend up"><i class="bi bi-arrow-up-right"></i> ۱۲٫۴٪</span>
            </div>
            <h3 class="kpi-value money">$<span data-count="128430">۱۲۸٬۴۳۰</span></h3>
            <p class="kpi-label">درآمد کل</p>
            <div class="kpi-foot">
              <div class="mini-bars" aria-hidden="true">
                <span style="--h: 38%; --d: .05s"></span><span style="--h: 55%; --d: .1s"></span><span style="--h: 42%; --d: .15s"></span><span style="--h: 70%; --d: .2s"></span><span style="--h: 58%; --d: .25s"></span><span style="--h: 88%; --d: .3s"></span><span style="--h: 100%; --d: .35s"></span>
              </div>
              <small>نسبت به ماه گذشته</small>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-xl-3 anim" style="--delay: .1s">
          <div class="kpi-card" style="--accent:#10b981">
            <div class="kpi-head">
              <span class="kpi-icon"><i class="bi bi-graph-up-arrow"></i></span>
              <span class="trend up"><i class="bi bi-arrow-up-right"></i> ۸٫۲٪</span>
            </div>
            <h3 class="kpi-value money">$<span data-count="42780">۴۲٬۷۸۰</span></h3>
            <p class="kpi-label">سود خالص</p>
            <div class="kpi-foot">
              <div class="mini-bars" aria-hidden="true">
                <span style="--h: 45%; --d: .1s"></span><span style="--h: 38%; --d: .15s"></span><span style="--h: 65%; --d: .2s"></span><span style="--h: 52%; --d: .25s"></span><span style="--h: 75%; --d: .3s"></span><span style="--h: 68%; --d: .35s"></span><span style="--h: 92%; --d: .4s"></span>
              </div>
              <small>نسبت به ماه گذشته</small>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-xl-3 anim" style="--delay: .15s">
          <div class="kpi-card" style="--accent:#f59e0b">
            <div class="kpi-head">
              <span class="kpi-icon"><i class="bi bi-bag-check"></i></span>
              <span class="trend up"><i class="bi bi-arrow-up-right"></i> ۳٫۱٪</span>
            </div>
            <h3 class="kpi-value"><span data-count="1284">۱٬۲۸۴</span></h3>
            <p class="kpi-label">کل سفارش‌ها</p>
            <div class="kpi-foot">
              <div class="mini-bars" aria-hidden="true">
                <span style="--h: 60%; --d: .15s"></span><span style="--h: 44%; --d: .2s"></span><span style="--h: 72%; --d: .25s"></span><span style="--h: 54%; --d: .3s"></span><span style="--h: 84%; --d: .35s"></span><span style="--h: 66%; --d: .4s"></span><span style="--h: 96%; --d: .45s"></span>
              </div>
              <small>نسبت به ماه گذشته</small>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-xl-3 anim" style="--delay: .2s">
          <div class="kpi-card" style="--accent:#0ea5e9">
            <div class="kpi-head">
              <span class="kpi-icon"><i class="bi bi-people"></i></span>
              <span class="trend up"><i class="bi bi-arrow-up-right"></i> ۶٫۷٪</span>
            </div>
            <h3 class="kpi-value"><span data-count="356">۳۵۶</span></h3>
            <p class="kpi-label">مشتریان جدید</p>
            <div class="kpi-foot">
              <div class="mini-bars" aria-hidden="true">
                <span style="--h: 30%; --d: .2s"></span><span style="--h: 52%; --d: .25s"></span><span style="--h: 46%; --d: .3s"></span><span style="--h: 64%; --d: .35s"></span><span style="--h: 58%; --d: .4s"></span><span style="--h: 78%; --d: .45s"></span><span style="--h: 100%; --d: .5s"></span>
              </div>
              <small>نسبت به ماه گذشته</small>
            </div>
          </div>
        </div>
      </div>

      <!-- Charts -->
      <div class="row g-3 mb-3">
        <div class="col-xl-8 anim" style="--delay: .25s">
          <section class="panel">
            <div class="panel-head">
              <div>
                <h3>نمای کلی درآمد</h3>
                <div class="chart-head-info">
                  <span class="legend-chip" style="--c:#6366f1"><span class="dot"></span> درآمد</span>
                  <span class="legend-chip" style="--c:#10b981"><span class="dot"></span> سود</span>
                </div>
              </div>
              <div class="segmented" role="group" aria-label="بازه نمودار">
                <button type="button" data-period="week">هفته</button>
                <button type="button" data-period="month" class="active">ماه</button>
                <button type="button" data-period="year">سال</button>
              </div>
            </div>
            <div class="panel-body">
              <div class="chart-wrap">
                <canvas id="revenueChart" aria-label="نمودار درآمد و سود" role="img"></canvas>
                <div class="chart-fallback"><span>برای بارگذاری نمودارها به اتصال اینترنت نیاز است.</span></div>
              </div>
            </div>
          </section>
        </div>

        <div class="col-xl-4 anim" style="--delay: .3s">
          <section class="panel">
            <div class="panel-head">
              <div>
                <h3>فروش بر اساس دسته‌بندی</h3>
                <p>منبع درآمد شما</p>
              </div>
              <span class="status-badge status-paid">سالم</span>
            </div>
            <div class="panel-body pt-1">
              <div class="donut-wrap">
                <canvas id="categoryChart" aria-label="نمودار فروش بر اساس دسته‌بندی" role="img"></canvas>
                <div class="donut-center"><strong>۱٬۲۸۴</strong><span>سفارش</span></div>
              </div>
              <ul class="donut-legend">
                <li><span class="dot" style="background:#6366f1"></span><span class="name">الکترونیک</span><span class="val">۳۸٪</span></li>
                <li><span class="dot" style="background:#a855f7"></span><span class="name">مد و پوشاک</span><span class="val">۲۶٪</span></li>
                <li><span class="dot" style="background:#10b981"></span><span class="name">خانه و آشپزخانه</span><span class="val">۱۸٪</span></li>
                <li><span class="dot" style="background:#f43f5e"></span><span class="name">زیبایی</span><span class="val">۱۲٪</span></li>
                <li><span class="dot" style="background:#f59e0b"></span><span class="name">سایر</span><span class="val">۶٪</span></li>
              </ul>
            </div>
          </section>
        </div>
      </div>

      <!-- Recent orders + top products -->
      <div class="row g-3">
        <div class="col-xl-8 anim" style="--delay: .35s">
          <section class="panel">
            <div class="panel-head">
              <div>
                <h3>سفارش‌های اخیر</h3>
                <p>آخرین تراکنش‌های فروشگاه شما</p>
              </div>
              <a href="tables.html" class="panel-link">مشاهده همه <i class="bi bi-arrow-left"></i></a>
            </div>
            <div class="table-responsive">
              <table class="table table-modern">
                <thead>
                  <tr>
                    <th>سفارش</th>
                    <th>مشتری</th>
                    <th>تاریخ</th>
                    <th>مبلغ</th>
                    <th>وضعیت</th>
                    <th class="text-end">عملیات</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td><span class="order-id" dir="ltr">#BZ-1048</span></td>
                    <td>
                      <div class="cust-cell">
                        <span class="avatar av-indigo">من</span>
                        <div><strong>مریم نوری</strong><small>maryam.n@gmail.com</small></div>
                      </div>
                    </td>
                    <td>۱۱ آذر، ۱۰:۲۴</td>
                    <td><strong class="money">$۱۴۸٫۰۰</strong></td>
                    <td><span class="status-badge status-paid">پرداخت‌شده</span></td>
                    <td class="text-end"><a class="icon-btn sm" href="tables.html" aria-label="مشاهده سفارش BZ-1048"><i class="bi bi-arrow-up-left"></i></a></td>
                  </tr>
                  <tr>
                    <td><span class="order-id" dir="ltr">#BZ-1047</span></td>
                    <td>
                      <div class="cust-cell">
                        <span class="avatar av-emerald">اک</span>
                        <div><strong>احمد کریمی</strong><small>ahmad.k@gmail.com</small></div>
                      </div>
                    </td>
                    <td>۱۱ آذر، ۰۹:۵۸</td>
                    <td><strong class="money">$۸۹٫۵۰</strong></td>
                    <td><span class="status-badge status-processing">در حال پردازش</span></td>
                    <td class="text-end"><a class="icon-btn sm" href="tables.html" aria-label="مشاهده سفارش BZ-1047"><i class="bi bi-arrow-up-left"></i></a></td>
                  </tr>
                  <tr>
                    <td><span class="order-id" dir="ltr">#BZ-1046</span></td>
                    <td>
                      <div class="cust-cell">
                        <span class="avatar av-rose">سا</span>
                        <div><strong>سارا احمدی</strong><small>sara.ahmadi@gmail.com</small></div>
                      </div>
                    </td>
                    <td>۱۰ آذر، ۱۸:۱۲</td>
                    <td><strong class="money">$۲۱۵٫۰۰</strong></td>
                    <td><span class="status-badge status-paid">پرداخت‌شده</span></td>
                    <td class="text-end"><a class="icon-btn sm" href="tables.html" aria-label="مشاهده سفارش BZ-1046"><i class="bi bi-arrow-up-left"></i></a></td>
                  </tr>
                  <tr>
                    <td><span class="order-id" dir="ltr">#BZ-1045</span></td>
                    <td>
                      <div class="cust-cell">
                        <span class="avatar av-amber">به</span>
                        <div><strong>بلال هاشمی</strong><small>bilal.h@gmail.com</small></div>
                      </div>
                    </td>
                    <td>۱۰ آذر، ۱۶:۴۰</td>
                    <td><strong class="money">$۵۲٫۲۵</strong></td>
                    <td><span class="status-badge status-pending">در انتظار</span></td>
                    <td class="text-end"><a class="icon-btn sm" href="tables.html" aria-label="مشاهده سفارش BZ-1045"><i class="bi bi-arrow-up-left"></i></a></td>
                  </tr>
                  <tr>
                    <td><span class="order-id" dir="ltr">#BZ-1044</span></td>
                    <td>
                      <div class="cust-cell">
                        <span class="avatar av-sky">زص</span>
                        <div><strong>زینب صافی</strong><small>zainab.safi@gmail.com</small></div>
                      </div>
                    </td>
                    <td>۱۰ آذر، ۱۱:۰۵</td>
                    <td><strong class="money">$۱۷۶٫۸۰</strong></td>
                    <td><span class="status-badge status-refunded">مسترد‌شده</span></td>
                    <td class="text-end"><a class="icon-btn sm" href="tables.html" aria-label="مشاهده سفارش BZ-1044"><i class="bi bi-arrow-up-left"></i></a></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>
        </div>

        <div class="col-xl-4 anim" style="--delay: .4s">
          <section class="panel">
            <div class="panel-head">
              <div>
                <h3>محصولات برتر</h3>
                <p>پرفروش‌ترین‌های این ماه</p>
              </div>
              <a href="products.html" class="panel-link">مشاهده همه <i class="bi bi-arrow-left"></i></a>
            </div>
            <ul class="product-list">
              <li class="product-item">
                <span class="product-thumb" style="--accent:#6366f1"><i class="bi bi-headphones"></i></span>
                <div class="product-info">
                  <strong>هدفون بی‌سیم</strong>
                  <small>الکترونیک · ۲۴۸ فروش</small>
                  <div class="product-bar" style="--accent:#6366f1"><span style="--w: 82%"></span></div>
                </div>
                <div class="product-amount"><strong class="money">$۱۲٬۴۸۰</strong><small>۸۲٪</small></div>
              </li>
              <li class="product-item">
                <span class="product-thumb" style="--accent:#8b5cf6"><i class="bi bi-smartwatch"></i></span>
                <div class="product-info">
                  <strong>ساعت هوشمند پرو</strong>
                  <small>پوشیدنی هوشمند · ۱۸۶ فروش</small>
                  <div class="product-bar" style="--accent:#8b5cf6"><span style="--w: 68%"></span></div>
                </div>
                <div class="product-amount"><strong class="money">$۹٬۸۵۰</strong><small>۶۸٪</small></div>
              </li>
              <li class="product-item">
                <span class="product-thumb" style="--accent:#f59e0b"><i class="bi bi-backpack"></i></span>
                <div class="product-info">
                  <strong>کوله‌پشتی چرمی</strong>
                  <small>لوازم جانبی · ۱۳۲ فروش</small>
                  <div class="product-bar" style="--accent:#f59e0b"><span style="--w: 54%"></span></div>
                </div>
                <div class="product-amount"><strong class="money">$۷٬۴۲۰</strong><small>۵۴٪</small></div>
              </li>
              <li class="product-item">
                <span class="product-thumb" style="--accent:#10b981"><i class="bi bi-cup-hot"></i></span>
                <div class="product-info">
                  <strong>قهوه‌ساز دلوکس</strong>
                  <small>خانه و آشپزخانه · ۹۸ فروش</small>
                  <div class="product-bar" style="--accent:#10b981"><span style="--w: 41%"></span></div>
                </div>
                <div class="product-amount"><strong class="money">$۵٬۱۸۰</strong><small>۴۱٪</small></div>
              </li>
              <li class="product-item">
                <span class="product-thumb" style="--accent:#f43f5e"><i class="bi bi-wallet2"></i></span>
                <div class="product-info">
                  <strong>کیف پول مینیمال</strong>
                  <small>لوازم جانبی · ۷۶ فروش</small>
                  <div class="product-bar" style="--accent:#f43f5e"><span style="--w: 28%"></span></div>
                </div>
                <div class="product-amount"><strong class="money">$۳٬۹۰۰</strong><small>۲۸٪</small></div>
              </li>
            </ul>
          </section>
        </div>
      </div>
    <!-- ================= Footer ================= -->
    @include('user.body.footer')
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <script src="{{ asset('assets/js/main.js') }}"></script>
  <script src="{{ asset('assets/js/dashboard.js') }}"></script>
</body>
</html>
