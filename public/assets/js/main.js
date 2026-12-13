/* ============================================================
   Bazario — shared app behaviour (Persian / RTL)
   ============================================================ */
(function () {
  "use strict";

  var root = document.documentElement;
  var body = document.body;
  var qs = function (s, c) { return (c || document).querySelector(s); };
  var qsa = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  var THEME_KEY = "bazario-theme";
  var SIDEBAR_KEY = "bazario-sidebar";
  var faNumber = function (value) {
    return new Intl.NumberFormat("fa-IR").format(value);
  };
  var faRate = function (value) {
    return new Intl.NumberFormat("fa-IR", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    }).format(value);
  };

  function storeGet(key) {
    try { return window.localStorage.getItem(key); } catch (e) { return null; }
  }
  function storeSet(key, value) {
    try { window.localStorage.setItem(key, value); } catch (e) { /* private mode */ }
  }

  /* ---------------- Theme ---------------- */
  function getTheme() {
    return root.getAttribute("data-bs-theme") === "dark" ? "dark" : "light";
  }

  function syncThemeControls() {
    var theme = getTheme();
    qsa("[data-set-theme]").forEach(function (el) {
      var isActive = el.getAttribute("data-set-theme") === theme;
      el.classList.toggle("active", isActive);
      el.setAttribute("aria-checked", String(isActive));
    });
    var btn = qs("#themeToggle");
    if (btn) {
      btn.setAttribute("aria-label", theme === "dark" ? "روشن کردن حالت روز" : "روشن کردن حالت تیره");
      btn.setAttribute("title", theme === "dark" ? "روشن کردن حالت روز" : "روشن کردن حالت تیره");
    }
  }

  function setTheme(theme, animate) {
    theme = theme === "dark" ? "dark" : "light";
    root.setAttribute("data-bs-theme", theme);
    storeSet(THEME_KEY, theme);
    if (animate !== false) {
      root.classList.add("theme-anim");
      window.setTimeout(function () { root.classList.remove("theme-anim"); }, 420);
    }
    syncThemeControls();
    document.dispatchEvent(new CustomEvent("bazario:theme", { detail: { theme: theme } }));
  }

  var themeBtn = qs("#themeToggle");
  if (themeBtn) {
    themeBtn.addEventListener("click", function () {
      setTheme(getTheme() === "dark" ? "light" : "dark");
    });
  }

  document.addEventListener("click", function (e) {
    var themeChoice = e.target.closest("[data-set-theme]");
    if (themeChoice) setTheme(themeChoice.getAttribute("data-set-theme"));
  });

  syncThemeControls();

  /* ---------------- Sidebar ---------------- */
  var sidebarToggle = qs("#sidebarToggle");
  var sidebar = qs("#sidebar");
  var backdrop = qs("#sidebarBackdrop");
  var mobileQuery = window.matchMedia("(max-width: 991.98px)");

  function isMobile() { return mobileQuery.matches; }

  function syncSidebarButton() {
    if (!sidebarToggle) return;
    var expanded = isMobile()
      ? body.classList.contains("sidebar-open")
      : !body.classList.contains("sidebar-collapsed");
    sidebarToggle.setAttribute("aria-expanded", String(expanded));
  }

  function closeSidebarMobile() {
    body.classList.remove("sidebar-open");
    syncSidebarButton();
  }

  if (sidebarToggle) {
    sidebarToggle.addEventListener("click", function () {
      if (isMobile()) {
        body.classList.toggle("sidebar-open");
        syncSidebarButton();
      } else {
        var collapsed = body.classList.toggle("sidebar-collapsed");
        storeSet(SIDEBAR_KEY, collapsed ? "collapsed" : "expanded");
        syncSidebarButton();
      }
    });
  }

  qsa("[data-sidebar-close]").forEach(function (el) {
    el.addEventListener("click", closeSidebarMobile);
  });
  if (backdrop) backdrop.addEventListener("click", closeSidebarMobile);

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && body.classList.contains("sidebar-open")) closeSidebarMobile();
  });

  function handleViewportChange() {
    if (!isMobile()) {
      body.classList.remove("sidebar-open");
      var collapsed = storeGet(SIDEBAR_KEY) === "collapsed";
      body.classList.toggle("sidebar-collapsed", collapsed);
    } else {
      body.classList.remove("sidebar-collapsed");
    }
    syncSidebarButton();
  }

  if (!isMobile() && storeGet(SIDEBAR_KEY) === "collapsed") {
    body.classList.add("sidebar-collapsed");
  }
  if (mobileQuery.addEventListener) mobileQuery.addEventListener("change", handleViewportChange);
  else if (mobileQuery.addListener) mobileQuery.addListener(handleViewportChange);
  syncSidebarButton();

  function setActivePage(page) {
    if (page) body.setAttribute("data-page", page);
    qsa("[data-nav]").forEach(function (link) {
      var active = link.getAttribute("data-nav") === page;
      link.classList.toggle("active", active);
      if (active) link.setAttribute("aria-current", "page");
      else link.removeAttribute("aria-current");
    });
  }

  if (body.getAttribute("data-page")) setActivePage(body.getAttribute("data-page"));

  /* ---------------- Toasts ---------------- */
  var toastHost = qs("#toastContainer");
  if (!toastHost) {
    toastHost = document.createElement("div");
    toastHost.id = "toastContainer";
    toastHost.className = "toast-container position-fixed top-0 p-3";
    document.body.appendChild(toastHost);
  }
  toastHost.classList.remove("start-0");
  toastHost.classList.add("position-fixed", "top-0", "end-0", "p-3");
  toastHost.style.left = "auto";
  toastHost.style.right = "0";

  var toastMeta = {
    success: { icon: "bi-check-lg", title: "انجام شد" },
    danger: { icon: "bi-x-lg", title: "مشکلی پیش آمد" },
    warning: { icon: "bi-exclamation-lg", title: "توجه" },
    info: { icon: "bi-info-lg", title: "خوب است بدانید" }
  };

  function toast(message, type, title) {
    type = toastMeta[type] ? type : "success";
    var meta = toastMeta[type];
    var el = document.createElement("div");
    el.className = "toast baz-toast toast-" + type;
    el.setAttribute("role", "status");
    el.setAttribute("aria-live", "polite");
    el.setAttribute("aria-atomic", "true");
    el.innerHTML =
      '<div class="toast-body">' +
        '<span class="toast-ico"><i class="bi ' + meta.icon + '"></i></span>' +
        '<div class="flex-grow-1">' +
          "<strong></strong><p></p>" +
        "</div>" +
        '<button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="بستن"></button>' +
      "</div>";
    el.querySelector("strong").textContent = title || meta.title;
    el.querySelector("p").textContent = message;
    toastHost.appendChild(el);

    if (window.bootstrap && window.bootstrap.Toast) {
      var instance = new window.bootstrap.Toast(el, { delay: 4200 });
      el.addEventListener("hidden.bs.toast", function () { el.remove(); });
      instance.show();
    } else {
      el.classList.add("show");
      window.setTimeout(function () { el.remove(); }, 4200);
    }
  }

  /* ---------------- Currency ---------------- */
  var rateWrapper = qs(".currency-dropdown");
  var rateValueEl = qs("[data-rate-value]");
  var rateState = {
    rate: rateValueEl && Number(rateValueEl.getAttribute("data-rate-value")) > 0
      ? Number(rateValueEl.getAttribute("data-rate-value")) : null,
    direction: "usd-afn",
    source: rateWrapper ? rateWrapper.getAttribute("data-rate-source") : "unavailable"
  };

  var converterFrom = qs("[data-exchange-from]");
  var converterTo = qs("[data-exchange-to]");
  var fromCode = qs("[data-from-code]");
  var toCode = qs("[data-to-code]");
  var fromSym = qs("[data-from-sym]");
  var toSym = qs("[data-to-sym]");
  var swapBtn = qs("#exchangeSwap");
  var refreshButtons = qsa("[data-rate-refresh]");
  var updatedLabel = qs("[data-rate-updated]");

  function convertFromInput() {
    if (!converterFrom || !converterTo) return;
    var value = parseFloat(converterFrom.value);
    if (!rateState.rate || isNaN(value) || value < 0) {
      converterTo.value = "";
      return;
    }
    var result = rateState.direction === "usd-afn"
      ? value * rateState.rate
      : value / rateState.rate;
    converterTo.value = String(parseFloat(result.toFixed(2)));
  }

  function setCurrencyUI() {
    var from = rateState.direction === "usd-afn"
      ? { label: "دلار", sym: "$", cls: "cur-usd" }
      : { label: "افغانی", sym: "؋", cls: "cur-afn" };
    var to = rateState.direction === "usd-afn"
      ? { label: "افغانی", sym: "؋", cls: "cur-afn" }
      : { label: "دلار", sym: "$", cls: "cur-usd" };

    if (fromCode) fromCode.textContent = from.label;
    if (toCode) toCode.textContent = to.label;
    if (fromSym) { fromSym.textContent = from.sym; fromSym.className = "cur-sym " + from.cls; }
    if (toSym) { toSym.textContent = to.sym; toSym.className = "cur-sym " + to.cls; }
  }

  function updateRateUI() {
    var text = rateState.rate ? "۱ دلار = " + faRate(rateState.rate) + " افغانی" : "نرخ ارز در دسترس نیست";
    qsa("[data-rate-label]").forEach(function (el) { el.textContent = text; });
    qsa("[data-rate-value]").forEach(function (el) {
      el.textContent = rateState.rate ? faRate(rateState.rate) : "—";
      el.setAttribute("data-rate-value", rateState.rate || "");
    });
    qsa("[data-rate-afn]").forEach(function (el) { el.textContent = rateState.rate ? faRate(rateState.rate) : "—"; });
    if (rateWrapper) rateWrapper.setAttribute("data-rate-source", rateState.source || "unavailable");
    convertFromInput();
    document.dispatchEvent(new CustomEvent("bazario:rate", { detail: { rate: rateState.rate, source: rateState.source } }));
  }

  if (converterFrom) {
    converterFrom.addEventListener("input", convertFromInput);
    convertFromInput();
  }

  if (swapBtn) {
    swapBtn.addEventListener("click", function () {
      rateState.direction = rateState.direction === "usd-afn" ? "afn-usd" : "usd-afn";
      setCurrencyUI();
      if (converterFrom && converterTo) {
        var previous = converterTo.value;
        converterFrom.value = previous;
        convertFromInput();
      }
    });
  }

  function fetchRate(event) {
    var sourceButton = event.currentTarget;
    if (sourceButton.disabled) return;
    refreshButtons.forEach(function (button) { button.classList.add("spin"); button.disabled = true; });
    var tokenMeta = qs('meta[name="csrf-token"]');
    var endpoint = sourceButton.getAttribute("data-rate-refresh-url");
    fetch(endpoint, {
      method: "POST",
      headers: {
        "Accept": "application/json",
        "Content-Type": "application/json",
        "X-CSRF-TOKEN": tokenMeta ? tokenMeta.content : ""
      },
      body: "{}",
      credentials: "same-origin"
    })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (!res.ok) {
            var failure = new Error(data.message || "نرخ از سرویس دریافت نشد؛ آخرین نرخ معتبر حفظ شده است.");
            failure.saved = data.saved || null;
            throw failure;
          }
          return data;
        });
      })
      .then(function (data) {
        var rate = Number(data.rate);
        if (!Number.isFinite(rate) || rate <= 0 || data.source !== "frankfurter") throw new Error("پاسخ API نرخ معتبر AFN نداشت؛ نرخ قبلی حفظ شد.");
        rateState.rate = rate;
        rateState.source = data.source;
        if (updatedLabel) updatedLabel.textContent = data.source_label || "منبع: Frankfurter";
        updateRateUI();
        toast("نرخ معتبر USD/AFN از Frankfurter ذخیره و به‌روز شد.", "success", "نرخ به‌روز شد");
      })
      .catch(function (error) {
        if (error.saved && Number(error.saved.rate) > 0) {
          rateState.rate = Number(error.saved.rate);
          rateState.source = error.saved.source || rateState.source;
          updateRateUI();
        }
        if (updatedLabel) updatedLabel.textContent = (error.saved && error.saved.source_label ? error.saved.source_label : "آخرین نرخ ذخیره‌شده") + " · به‌روزرسانی ناموفق بود";
        toast(error.message || "نرخ جدید دریافت نشد؛ آخرین نرخ معتبر حفظ شده است.", "warning", "نرخ به‌روز نشد");
      })
      .then(function () {
        refreshButtons.forEach(function (button) { button.classList.remove("spin"); button.disabled = false; });
      });
  }

  refreshButtons.forEach(function (button) { button.addEventListener("click", fetchRate); });
  setCurrencyUI();
  updateRateUI();

  /* ---------------- Logout ---------------- */
  var logoutMarkup =
    '<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutTitle" aria-hidden="true">' +
      '<div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">' +
        '<div class="modal-content text-center">' +
          '<div class="modal-body p-4">' +
            '<span class="logout-ico"><i class="bi bi-box-arrow-left"></i></span>' +
            '<h5 class="modal-title" id="logoutTitle">از اخلاص غفوری خارج می‌شوید؟</h5>' +
            '<p class="text-muted small mt-2 mb-4">برای مدیریت فروشگاه، سفارش‌ها و محصولات باید دوباره وارد شوید.</p>' +
            '<div class="d-flex gap-2">' +
              '<button type="button" class="btn btn-soft flex-fill" data-bs-dismiss="modal">انصراف</button>' +
              '<button type="button" class="btn btn-danger flex-fill" data-logout-confirm>خروج</button>' +
            "</div>" +
          "</div>" +
        "</div>" +
      "</div>" +
    "</div>";

  if (!qs("#logoutModal")) {
    var holder = document.createElement("div");
    holder.innerHTML = logoutMarkup;
    document.body.appendChild(holder.firstChild);
  }

  document.addEventListener("click", function (e) {
    var trigger = e.target.closest("[data-logout]");
    if (!trigger) return;
    e.preventDefault();
    var modalEl = qs("#logoutModal");
    if (window.bootstrap && modalEl) {
      window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else if (window.confirm("از اخلاص غفوری خارج می‌شوید؟")) {
      var logoutForm = qs("#userLogoutForm");
      if (logoutForm) logoutForm.submit();
    }
  });

  var logoutConfirm = qs("[data-logout-confirm]");
  if (logoutConfirm) {
    logoutConfirm.addEventListener("click", function () {
      logoutConfirm.disabled = true;
      logoutConfirm.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>در حال خروج…';
      var logoutForm = qs("#userLogoutForm");
      if (logoutForm) logoutForm.submit();
    });
  }

  /* ---------------- Notifications ---------------- */
  var notifItems = qsa(".notif-item");
  var notifBadge = qs("[data-notif-badge]");
  var markAllBtn = qs("[data-notifs-mark-all]");

  function updateNotifBadge() {
    var count = qsa(".notif-item.unread").length;
    if (!notifBadge) return;
    notifBadge.textContent = faNumber(count);
    notifBadge.classList.toggle("d-none", count === 0);
  }

  notifItems.forEach(function (item) {
    item.addEventListener("click", function () {
      if (item.hasAttribute("data-purchase-notification")) return;
      item.classList.remove("unread");
      item.classList.add("read");
      updateNotifBadge();
    });
  });

  var purchaseNotifModal = qs("#purchaseNotificationModal");
  if (purchaseNotifModal && window.bootstrap && window.bootstrap.Modal) {
    qsa("[data-purchase-notification]").forEach(function (item) {
      item.addEventListener("click", function () {
        var statusUrl = item.getAttribute("data-status-url");
        qs("#receivePurchaseNotificationForm", purchaseNotifModal).setAttribute("action", statusUrl);
        qs("#cancelPurchaseNotificationForm", purchaseNotifModal).setAttribute("action", statusUrl);
        qs("#purchaseNotificationSummary", purchaseNotifModal).textContent =
          "خرید شمارهٔ " + item.getAttribute("data-purchase-id") + " از " +
          item.getAttribute("data-supplier") + " به مبلغ " +
          item.getAttribute("data-total") + " دالر";
        window.bootstrap.Modal.getOrCreateInstance(purchaseNotifModal).show();
      });
    });
  }

  if (markAllBtn) {
    markAllBtn.addEventListener("click", function () {
      notifItems.forEach(function (item) {
        item.classList.remove("unread");
        item.classList.add("read");
      });
      updateNotifBadge();
      toast("همه اعلان‌ها خوانده شدند.", "info", "صندوق خالی");
    });
  }
  updateNotifBadge();

  /* ---------------- Greeting, date, counters, utilities ---------------- */
  qsa("[data-greeting]").forEach(function (el) {
    var hour = new Date().getHours();
    el.textContent = hour < 12 ? "صبح بخیر" : hour < 17 ? "بعدازظهر بخیر" : "عصر بخیر";
  });

  qsa("[data-today]").forEach(function (el) {
    el.textContent = new Intl.DateTimeFormat("fa-IR", {
      weekday: "long", month: "long", day: "numeric"
    }).format(new Date());
  });

  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  qsa("[data-count]").forEach(function (el) {
    var target = parseFloat(el.getAttribute("data-count"));
    if (isNaN(target)) return;
    var decimals = parseInt(el.getAttribute("data-decimals") || "0", 10);
    var formatter = new Intl.NumberFormat("fa-IR", {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals
    });

    if (reduceMotion) {
      el.textContent = formatter.format(target);
      return;
    }

    var start = null;
    var duration = 1100;

    function step(timestamp) {
      if (!start) start = timestamp;
      var progress = Math.min((timestamp - start) / duration, 1);
      var eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = formatter.format(target * eased);
      if (progress < 1) window.requestAnimationFrame(step);
      else el.textContent = formatter.format(target);
    }
    el.textContent = formatter.format(0);
    window.requestAnimationFrame(step);
  });

  var searchForm = qs("[data-global-search]");
  if (searchForm) {
    var searchInput = qs("input", searchForm);
    searchForm.addEventListener("submit", function (e) {
      e.preventDefault();
      var query = (searchInput.value || "").trim();
      if (!query) return;
      if (body.getAttribute("data-page") === "products") {
        document.dispatchEvent(new CustomEvent("bazario:search", { detail: { query: query } }));
        searchInput.blur();
        toast('نتایج جستجو برای «' + query + '» نمایش داده می‌شود.', "info", "جستجو");
      } else {
        window.location.href = "products.html?q=" + encodeURIComponent(query);
      }
    });

    document.addEventListener("keydown", function (e) {
      var tag = (document.activeElement && document.activeElement.tagName) || "";
      var typing = /INPUT|TEXTAREA|SELECT/.test(tag) || (document.activeElement && document.activeElement.isContentEditable);
      if (e.key === "/" && !typing && !e.metaKey && !e.ctrlKey && !e.altKey && searchForm.offsetParent !== null) {
        e.preventDefault();
        searchInput.focus();
      }
    });
  }

  qsa("[data-upgrade]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      toast("اخلاص غفوری ویژه به‌زودی می‌رسد — شما اولین نفری خواهید بود که باخبر می‌شود!", "info", "ممنون از علاقه شما");
    });
  });

  var toTop = document.createElement("button");
  toTop.type = "button";
  toTop.className = "to-top";
  toTop.setAttribute("aria-label", "بازگشت به بالا");
  toTop.innerHTML = '<i class="bi bi-arrow-up"></i>';
  document.body.appendChild(toTop);
  toTop.addEventListener("click", function () { window.scrollTo({ top: 0, behavior: "smooth" }); });
  window.addEventListener("scroll", function () {
    toTop.classList.toggle("show", window.scrollY > 500);
  }, { passive: true });

  /* ---------------- Public helpers ---------------- */
  window.Bazario = {
    toast: toast,
    setTheme: setTheme,
    getTheme: getTheme,
    setActivePage: setActivePage,
    getRate: function () { return rateState.rate; },
    refreshRate: function () { fetchRate(true); },
    faNumber: faNumber,
    formatUSD: function (value) {
      return new Intl.NumberFormat("fa-IR", { style: "currency", currency: "USD" }).format(value);
    },
    formatAFN: function (value) {
      return new Intl.NumberFormat("fa-IR", { maximumFractionDigits: 0 }).format(value) + " افغانی";
    }
  };
})();
