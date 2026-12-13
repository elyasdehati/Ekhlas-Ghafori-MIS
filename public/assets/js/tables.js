/* ============================================================
   Bazario — orders & customers tables (Persian / RTL)
   ============================================================ */
(function () {
  "use strict";

  var qs = function (s, c) { return (c || document).querySelector(s); };
  var qsa = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var faNumber = function (v) { return new Intl.NumberFormat("fa-IR").format(v); };
  var money = function (v) {
    return new Intl.NumberFormat("fa-IR", { style: "currency", currency: "USD" }).format(v);
  };
  var escapeHtml = function (str) {
    return String(str).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
  };

  var dateFmt = new Intl.DateTimeFormat("fa-IR", { month: "long", day: "numeric" });
  var timeFmt = new Intl.DateTimeFormat("fa-IR", { hour: "2-digit", minute: "2-digit" });
  var fullDateFmt = new Intl.DateTimeFormat("fa-IR", { day: "numeric", month: "long", year: "numeric" });
  var yearFmt = new Intl.DateTimeFormat("fa-IR", { year: "numeric" });

  var statusLabels = {
    Paid: "پرداخت‌شده",
    Pending: "در انتظار",
    Processing: "در حال پردازش",
    Refunded: "مسترد‌شده",
    Active: "فعال",
    VIP: "ویژه",
    Inactive: "غیرفعال"
  };

  var paymentLabels = {
    "Credit Card": "کارت اعتباری",
    "Cash on Delivery": "پرداخت در محل",
    "Bank Transfer": "انتقال بانکی"
  };

  var cityLabels = {
    "Kabul": "کابل",
    "Herat": "هرات",
    "Mazar-i-Sharif": "مزار شریف",
    "Kandahar": "قندهار",
    "Kunduz": "کندز",
    "Jalalabad": "جلال‌آباد"
  };

  function statusLabel(status) {
    return statusLabels[status] || status;
  }
  function paymentLabel(payment) {
    return paymentLabels[payment] || payment || "—";
  }
  function cityLabel(city) {
    return cityLabels[city] || city;
  }
  function dateLabel(iso) {
    var date = new Date(iso);
    return dateFmt.format(date) + "، " + timeFmt.format(date);
  }
  function fullDateLabel(iso) {
    var date = new Date(iso);
    return fullDateFmt.format(date) + " · " + timeFmt.format(date);
  }
  function yearLabel(iso) {
    return yearFmt.format(new Date(iso));
  }
  function joinedLabel(value) {
    if (/^\d{4}-\d{2}-\d{2}/.test(value)) return fullDateFmt.format(new Date(value));
    return value;
  }

  var orders = [
    {
      id: "BZ-1048", customer: "مریم نوری", email: "maryam.n@gmail.com", initials: "من", avatar: "av-indigo",
      city: "Kabul", date: "2026-12-02T10:24:00", amount: 148,
      payment: "Credit Card", status: "Paid",
      items: [{ name: "هدفون بی‌سیم", qty: 1, price: 129 }, { name: "کابل شارژ USB-C", qty: 1, price: 19 }]
    },
    {
      id: "BZ-1047", customer: "احمد کریمی", email: "ahmad.k@gmail.com", initials: "اک", avatar: "av-emerald",
      city: "Herat", date: "2026-12-02T09:58:00", amount: 89.5,
      payment: "Cash on Delivery", status: "Processing",
      items: [{ name: "کوله‌پشتی چرمی", qty: 1, price: 89.5 }]
    },
    {
      id: "BZ-1046", customer: "سارا احمدی", email: "sara.ahmadi@gmail.com", initials: "سا", avatar: "av-rose",
      city: "Kabul", date: "2026-12-01T18:12:00", amount: 215,
      payment: "Credit Card", status: "Paid",
      items: [{ name: "ساعت هوشمند پرو", qty: 1, price: 199 }, { name: "پایه شارژ", qty: 1, price: 16 }]
    },
    {
      id: "BZ-1045", customer: "بلال هاشمی", email: "bilal.h@gmail.com", initials: "به", avatar: "av-amber",
      city: "Mazar-i-Sharif", date: "2026-12-01T16:40:00", amount: 52.25,
      payment: "Cash on Delivery", status: "Pending",
      items: [{ name: "ست مراقبت پوست", qty: 1, price: 52.25 }]
    },
    {
      id: "BZ-1044", customer: "زینب صافی", email: "zainab.safi@gmail.com", initials: "زص", avatar: "av-sky",
      city: "Kabul", date: "2026-12-01T11:05:00", amount: 176.8,
      payment: "Bank Transfer", status: "Refunded",
      items: [{ name: "قهوه‌ساز دلوکس", qty: 1, price: 149 }, { name: "فیلتر قهوه", qty: 2, price: 13.9 }]
    },
    {
      id: "BZ-1043", customer: "امید رحمانی", email: "omid.r@gmail.com", initials: "عر", avatar: "av-violet",
      city: "Kandahar", date: "2026-11-30T19:33:00", amount: 324,
      payment: "Credit Card", status: "Paid",
      items: [{ name: "ساعت هوشمند پرو", qty: 1, price: 199 }, { name: "هدفون بی‌سیم", qty: 1, price: 129 }]
    },
    {
      id: "BZ-1042", customer: "لیلا نظری", email: "laila.n@gmail.com", initials: "لن", avatar: "av-rose",
      city: "Kabul", date: "2026-11-30T14:21:00", amount: 79.99,
      payment: "Cash on Delivery", status: "Pending",
      items: [{ name: "اسپیکر بلوتوثی", qty: 1, price: 79.99 }]
    },
    {
      id: "BZ-1041", customer: "فرید محمدی", email: "farid.m@gmail.com", initials: "فم", avatar: "av-emerald",
      city: "Herat", date: "2026-11-29T17:48:00", amount: 268,
      payment: "Credit Card", status: "Paid",
      items: [{ name: "کفش دویدن", qty: 1, price: 119 }, { name: "بطری آب ورزشی", qty: 1, price: 29 }, { name: "کیف پول مینیمال", qty: 2, price: 39 }]
    },
    {
      id: "BZ-1040", customer: "هنا یوسفی", email: "hana.y@gmail.com", initials: "هی", avatar: "av-indigo",
      city: "Herat", date: "2026-11-29T12:02:00", amount: 119,
      payment: "Bank Transfer", status: "Processing",
      items: [{ name: "کفش دویدن", qty: 1, price: 119 }]
    },
    {
      id: "BZ-1039", customer: "کریم جعفری", email: "karim.j@gmail.com", initials: "کج", avatar: "av-amber",
      city: "Mazar-i-Sharif", date: "2026-11-28T16:15:00", amount: 432.5,
      payment: "Credit Card", status: "Paid",
      items: [{ name: "قهوه‌ساز دلوکس", qty: 2, price: 149 }, { name: "هدفون بی‌سیم", qty: 1, price: 129 }]
    },
    {
      id: "BZ-1038", customer: "نادیا عزیزی", email: "nadia.a@gmail.com", initials: "نع", avatar: "av-sky",
      city: "Kabul", date: "2026-11-28T10:44:00", amount: 39,
      payment: "Cash on Delivery", status: "Refunded",
      items: [{ name: "کیف پول مینیمال", qty: 1, price: 39 }]
    },
    {
      id: "BZ-1037", customer: "رامین سلطانی", email: "ramin.s@gmail.com", initials: "رس", avatar: "av-violet",
      city: "Kunduz", date: "2026-11-27T20:08:00", amount: 598,
      payment: "Bank Transfer", status: "Paid",
      items: [{ name: "ساعت هوشمند پرو", qty: 2, price: 199 }, { name: "هدفون بی‌سیم", qty: 1, price: 129 }, { name: "کوله‌پشتی چرمی", qty: 1, price: 89.5 }]
    }
  ];

  var customers = [
    { name: "مریم نوری", email: "maryam.n@gmail.com", initials: "من", avatar: "av-indigo", phone: "+93 70 123 4567", city: "Kabul", orders: 14, spent: 1840, status: "VIP", joined: "2026-08-12" },
    { name: "احمد کریمی", email: "ahmad.k@gmail.com", initials: "اک", avatar: "av-emerald", phone: "+93 78 902 1145", city: "Herat", orders: 8, spent: 764.5, status: "Active", joined: "2026-09-03" },
    { name: "سارا احمدی", email: "sara.ahmadi@gmail.com", initials: "سا", avatar: "av-rose", phone: "+93 79 445 0982", city: "Kabul", orders: 11, spent: 1290, status: "Active", joined: "2026-07-21" },
    { name: "بلال هاشمی", email: "bilal.h@gmail.com", initials: "به", avatar: "av-amber", phone: "+93 70 334 7781", city: "Mazar-i-Sharif", orders: 5, spent: 312.75, status: "Active", joined: "2026-10-09" },
    { name: "زینب صافی", email: "zainab.safi@gmail.com", initials: "زص", avatar: "av-sky", phone: "+93 76 221 6650", city: "Kabul", orders: 3, spent: 355.8, status: "Inactive", joined: "2026-02-17" },
    { name: "امید رحمانی", email: "omid.r@gmail.com", initials: "عر", avatar: "av-violet", phone: "+93 78 554 0193", city: "Kandahar", orders: 19, spent: 2480, status: "VIP", joined: "2026-01-04" },
    { name: "لیلا نظری", email: "laila.n@gmail.com", initials: "لن", avatar: "av-rose", phone: "+93 70 998 4470", city: "Kabul", orders: 6, spent: 469.99, status: "Active", joined: "2026-11-01" },
    { name: "فرید محمدی", email: "farid.m@gmail.com", initials: "فم", avatar: "av-emerald", phone: "+93 79 112 8834", city: "Herat", orders: 9, spent: 1042.2, status: "Active", joined: "2026-05-28" }
  ];

  /* Customers added from the forms page */
  try {
    var savedCustomers = JSON.parse(localStorage.getItem("bazario-customers-extra") || "[]");
    if (Array.isArray(savedCustomers)) {
      savedCustomers.forEach(function (customer) {
        if (customer && customer.name && customer.email) customers.unshift(customer);
      });
    }
  } catch (e) { /* storage unavailable */ }

  var statusClass = {
    Paid: "paid", Pending: "pending", Processing: "processing", Refunded: "refunded",
    Active: "active", VIP: "vip", Inactive: "inactive"
  };

  var paymentIcons = {
    "Credit Card": "bi-credit-card",
    "Cash on Delivery": "bi-cash-coin",
    "Bank Transfer": "bi-bank"
  };

  var orderState = { search: "", status: "all", sort: "newest", page: 1, perPage: 7 };
  var customerState = { search: "", status: "all", page: 1, perPage: 7 };
  var activeOrderId = null;
  var orderModalInstance = null;

  function getFilteredOrders() {
    var query = orderState.search.toLowerCase();
    var list = orders.filter(function (order) {
      var matchesSearch = !query ||
        order.id.toLowerCase().indexOf(query) > -1 ||
        order.customer.toLowerCase().indexOf(query) > -1 ||
        order.email.toLowerCase().indexOf(query) > -1 ||
        statusLabel(order.status).indexOf(query) > -1 ||
        paymentLabel(order.payment).indexOf(query) > -1;
      var matchesStatus = orderState.status === "all" || order.status === orderState.status;
      return matchesSearch && matchesStatus;
    });

    list = list.slice().sort(function (a, b) {
      if (orderState.sort === "newest") return new Date(b.date) - new Date(a.date);
      if (orderState.sort === "oldest") return new Date(a.date) - new Date(b.date);
      if (orderState.sort === "high") return b.amount - a.amount;
      return a.amount - b.amount;
    });
    return list;
  }

  function renderOrderRows() {
    var tbody = qs("[data-orders-body]");
    var summary = qs("[data-orders-summary]");
    if (!tbody) return;

    var list = getFilteredOrders();
    var totalPages = Math.max(1, Math.ceil(list.length / orderState.perPage));
    if (orderState.page > totalPages) orderState.page = totalPages;
    var start = (orderState.page - 1) * orderState.perPage;
    var pageItems = list.slice(start, start + orderState.perPage);

    if (!pageItems.length) {
      tbody.innerHTML =
        '<tr><td colspan="8"><div class="empty-state"><i class="bi bi-receipt"></i>' +
        "<strong>سفارشی یافت نشد</strong><p>جستجو یا فیلتر وضعیت دیگری را امتحان کنید.</p></div></td></tr>";
    } else {
      tbody.innerHTML = pageItems.map(function (order) {
        var itemCount = order.items.reduce(function (sum, item) { return sum + item.qty; }, 0);
        return (
          "<tr>" +
            '<td><span class="order-id" dir="ltr">#' + escapeHtml(order.id) + "</span></td>" +
            '<td><div class="cust-cell"><span class="avatar avatar-sm ' + order.avatar + '">' + escapeHtml(order.initials) + "</span>" +
              "<div><strong>" + escapeHtml(order.customer) + "</strong><small>" + escapeHtml(order.email) + "</small></div></div></td>" +
            '<td><span>' + faNumber(itemCount) + " قلم</span><span class=\"sub\">" + escapeHtml(order.items[0].name) + "</span></td>" +
            "<td>" + escapeHtml(dateLabel(order.date)) + "<span class=\"sub\">" + yearLabel(order.date) + "</span></td>" +
            "<td><strong>" + money(order.amount) + "</strong></td>" +
            '<td><span class="d-inline-flex align-items-center gap-1"><i class="bi ' + (paymentIcons[order.payment] || "bi-credit-card") + '" style="font-size:.8rem;color:var(--muted)"></i>' + escapeHtml(paymentLabel(order.payment)) + "</span></td>" +
            '<td><span class="status-badge status-' + (statusClass[order.status] || "pending") + '">' + escapeHtml(statusLabel(order.status)) + "</span></td>" +
            '<td class="text-end"><button class="icon-btn sm" type="button" data-view-order="' + order.id + '" aria-label="مشاهده سفارش ' + order.id + '"><i class="bi bi-eye"></i></button></td>' +
          "</tr>"
        );
      }).join("");
    }

    if (summary) {
      summary.textContent = list.length
        ? "نمایش " + faNumber(start + 1) + "–" + faNumber(Math.min(start + orderState.perPage, list.length)) + " از " + faNumber(list.length) + " سفارش"
        : "نمایش ۰ از " + faNumber(orders.length) + " سفارش";
    }

    renderPagination(qs("[data-orders-pagination]"), orderState.page, totalPages, function (page) {
      orderState.page = page;
      renderOrderRows();
    });
  }

  function renderCustomerRows() {
    var tbody = qs("[data-customers-body]");
    var summary = qs("[data-customers-summary]");
    if (!tbody) return;

    var query = customerState.search.toLowerCase();
    var list = customers.filter(function (customer) {
      var matchesSearch = !query ||
        customer.name.toLowerCase().indexOf(query) > -1 ||
        customer.email.toLowerCase().indexOf(query) > -1 ||
        customer.city.toLowerCase().indexOf(query) > -1 ||
        cityLabel(customer.city).indexOf(query) > -1 ||
        statusLabel(customer.status).indexOf(query) > -1;
      var matchesStatus = customerState.status === "all" || customer.status === customerState.status;
      return matchesSearch && matchesStatus;
    });

    var totalPages = Math.max(1, Math.ceil(list.length / customerState.perPage));
    if (customerState.page > totalPages) customerState.page = totalPages;
    var start = (customerState.page - 1) * customerState.perPage;
    var pageItems = list.slice(start, start + customerState.perPage);

    if (!pageItems.length) {
      tbody.innerHTML =
        '<tr><td colspan="8"><div class="empty-state"><i class="bi bi-people"></i>' +
        "<strong>مشتری‌ای یافت نشد</strong><p>جستجو یا فیلتر وضعیت دیگری را امتحان کنید.</p></div></td></tr>";
    } else {
      tbody.innerHTML = pageItems.map(function (customer) {
        return (
          "<tr>" +
            '<td><div class="cust-cell"><span class="avatar avatar-sm ' + customer.avatar + '">' + escapeHtml(customer.initials) + "</span>" +
              "<div><strong>" + escapeHtml(customer.name) + "</strong><small>" + escapeHtml(customer.email) + "</small></div></div></td>" +
            "<td><span dir=\"ltr\" style=\"unicode-bidi:isolate\">" + escapeHtml(customer.phone) + "</span></td>" +
            "<td>" + escapeHtml(cityLabel(customer.city)) + "</td>" +
            "<td><strong>" + faNumber(customer.orders) + "</strong></td>" +
            "<td><strong>" + money(customer.spent) + "</strong></td>" +
            '<td><span class="status-badge status-' + (statusClass[customer.status] || "inactive") + '">' + escapeHtml(statusLabel(customer.status)) + "</span></td>" +
            '<td><span class="text-muted">' + escapeHtml(joinedLabel(customer.joined)) + "</span></td>" +
            '<td class="text-end"><div class="d-inline-flex gap-1">' +
              '<a class="icon-btn sm" href="mailto:' + escapeHtml(customer.email) + '" aria-label="ایمیل به ' + escapeHtml(customer.name) + '"><i class="bi bi-envelope"></i></a>' +
              '<a class="icon-btn sm" href="tel:' + escapeHtml(customer.phone.replace(/\s/g, "")) + '" aria-label="تماس با ' + escapeHtml(customer.name) + '"><i class="bi bi-telephone"></i></a>' +
            "</div></td>" +
          "</tr>"
        );
      }).join("");
    }

    if (summary) {
      summary.textContent = list.length
        ? "نمایش " + faNumber(start + 1) + "–" + faNumber(Math.min(start + customerState.perPage, list.length)) + " از " + faNumber(list.length) + " مشتری"
        : "نمایش ۰ از " + faNumber(customers.length) + " مشتری";
    }

    renderPagination(qs("[data-customers-pagination]"), customerState.page, totalPages, function (page) {
      customerState.page = page;
      renderCustomerRows();
    });
  }

  function renderPagination(container, current, totalPages, onChange) {
    if (!container) return;
    container.innerHTML = "";
    if (totalPages <= 1) return;

    function addButton(label, page, opts) {
      opts = opts || {};
      var btn = document.createElement("button");
      btn.type = "button";
      btn.className = "page-btn" + (opts.active ? " active" : "");
      btn.innerHTML = label;
      btn.disabled = Boolean(opts.disabled);
      if (opts.ariaLabel) btn.setAttribute("aria-label", opts.ariaLabel);
      if (opts.active) btn.setAttribute("aria-current", "page");
      btn.addEventListener("click", function () { onChange(page); });
      container.appendChild(btn);
    }

    addButton('<i class="bi bi-chevron-right"></i>', current - 1, { disabled: current === 1, ariaLabel: "صفحه قبل" });
    for (var i = 1; i <= totalPages; i++) {
      addButton(faNumber(i), i, { active: i === current, ariaLabel: "صفحه " + faNumber(i) });
    }
    addButton('<i class="bi bi-chevron-left"></i>', current + 1, { disabled: current === totalPages, ariaLabel: "صفحه بعد" });
  }

  function openOrderModal(orderId) {
    var order = orders.find(function (item) { return item.id === orderId; });
    if (!order || !window.bootstrap) return;
    activeOrderId = orderId;

    var modalEl = qs("#orderModal");
    orderModalInstance = orderModalInstance || window.bootstrap.Modal.getOrCreateInstance(modalEl);

    qs("#orderModalTitle").innerHTML = '<bdi dir="ltr">#' + escapeHtml(order.id) + "</bdi>";
    qs("[data-modal-customer]").textContent = order.customer;
    qs("[data-modal-email]").textContent = order.email;
    qs("[data-modal-avatar]").textContent = order.initials;
    qs("[data-modal-date]").textContent = fullDateLabel(order.date);
    qs("[data-modal-payment]").textContent = paymentLabel(order.payment);
    qs("[data-modal-city]").textContent = cityLabel(order.city);
    var count = order.items.reduce(function (sum, item) { return sum + item.qty; }, 0);
    qs("[data-modal-count]").textContent = faNumber(count) + " محصول";
    qs("[data-modal-total]").textContent = money(order.amount);

    var statusEl = qs("[data-modal-status]");
    statusEl.className = "status-badge status-" + (statusClass[order.status] || "pending");
    statusEl.textContent = statusLabel(order.status);

    qs("[data-modal-items]").innerHTML = order.items.map(function (item) {
      return (
        '<div class="order-item">' +
          '<span class="product-thumb" style="--accent:#6366f1;width:34px;height:34px;border-radius:9px;font-size:.85rem"><i class="bi bi-box-seam"></i></span>' +
          '<div class="flex-grow-1"><strong style="font-size:.78rem;font-weight:600">' + escapeHtml(item.name) + "</strong>" +
          '<div class="text-muted" style="font-size:.66rem">تعداد ' + faNumber(item.qty) + "</div></div>" +
          '<span class="price">' + money(item.price) + "</span>" +
        "</div>"
      );
    }).join("");

    var markPaid = qs("[data-mark-paid]");
    if (markPaid) markPaid.style.display = (order.status === "Paid" || order.status === "Refunded") ? "none" : "inline-flex";

    orderModalInstance.show();
  }

  /* ---------- Event wiring ---------- */
  var orderSearch = qs("[data-order-search]");
  if (orderSearch) orderSearch.addEventListener("input", function () {
    orderState.search = this.value.trim();
    orderState.page = 1;
    renderOrderRows();
  });

  var orderStatus = qs("[data-order-status]");
  if (orderStatus) orderStatus.addEventListener("change", function () {
    orderState.status = this.value;
    orderState.page = 1;
    renderOrderRows();
  });

  var orderSort = qs("[data-order-sort]");
  if (orderSort) orderSort.addEventListener("change", function () {
    orderState.sort = this.value;
    renderOrderRows();
  });

  var ordersBody = qs("[data-orders-body]");
  if (ordersBody) ordersBody.addEventListener("click", function (e) {
    var btn = e.target.closest("[data-view-order]");
    if (btn) openOrderModal(btn.getAttribute("data-view-order"));
  });

  var customerSearch = qs("[data-customer-search]");
  if (customerSearch) customerSearch.addEventListener("input", function () {
    customerState.search = this.value.trim();
    customerState.page = 1;
    renderCustomerRows();
  });

  var customerStatus = qs("[data-customer-status]");
  if (customerStatus) customerStatus.addEventListener("change", function () {
    customerState.status = this.value;
    customerState.page = 1;
    renderCustomerRows();
  });

  var markPaidBtn = qs("[data-mark-paid]");
  if (markPaidBtn) markPaidBtn.addEventListener("click", function () {
    var order = orders.find(function (item) { return item.id === activeOrderId; });
    if (!order) return;
    order.status = "Paid";
    var statusEl = qs("[data-modal-status]");
    statusEl.className = "status-badge status-paid";
    statusEl.textContent = statusLabel("Paid");
    markPaidBtn.style.display = "none";
    renderOrderRows();
    if (window.Bazario) window.Bazario.toast("سفارش #" + order.id + " به‌عنوان پرداخت‌شده علامت‌گذاری شد.", "success");
  });

  var exportBtns = qsa("[data-export-orders]");
  exportBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      var list = getFilteredOrders();
      if (!list.length) {
        if (window.Bazario) window.Bazario.toast("سفارشی برای خروجی گرفتن با فیلترهای فعلی وجود ندارد.", "warning");
        return;
      }
      var header = ["شناسه سفارش", "مشتری", "ایمیل", "شهر", "تاریخ", "مبلغ (دلار)", "روش پرداخت", "وضعیت"];
      var rows = list.map(function (order) {
        return [order.id, order.customer, order.email, cityLabel(order.city), fullDateLabel(order.date), order.amount.toFixed(2), paymentLabel(order.payment), statusLabel(order.status)];
      });
      var csv = [header].concat(rows).map(function (row) {
        return row.map(function (cell) { return '"' + String(cell).replace(/"/g, '""') + '"'; }).join(",");
      }).join("\r\n");

      var blob = new Blob(["\ufeff" + csv], { type: "text/csv;charset=utf-8;" });
      var url = URL.createObjectURL(blob);
      var link = document.createElement("a");
      link.href = url;
      link.download = "bazario-orders-" + new Date().toISOString().slice(0, 10) + ".csv";
      document.body.appendChild(link);
      link.click();
      link.remove();
      URL.revokeObjectURL(url);
      if (window.Bazario) window.Bazario.toast(faNumber(list.length) + " سفارش به‌صورت فایل CSV خروجی گرفته شد.", "success", "خروجی آماده است");
    });
  });

  /* ---------- Tabs & page state ---------- */
  function setPageForTab(tabKey) {
    var isCustomers = tabKey === "customers";
    var title = isCustomers ? "مشتریان" : "سفارش‌ها";
    document.body.setAttribute("data-page", isCustomers ? "customers" : "orders");
    if (window.Bazario) window.Bazario.setActivePage(isCustomers ? "customers" : "orders");
    var pageTitle = qs("[data-page-title]");
    var breadcrumb = qs("[data-breadcrumb-current]");
    if (pageTitle) pageTitle.textContent = title;
    if (breadcrumb) breadcrumb.textContent = title;
    document.title = title + " · مدیریت اخلاص غفوری";
    var nextHash = isCustomers ? "#customers" : "";
    if (window.location.hash !== nextHash) {
      window.history.replaceState(null, "", window.location.pathname + window.location.search + nextHash);
    }
  }

  function showTab(key) {
    if (!window.bootstrap) return;
    var target = key === "customers" ? qs("#customers-tab") : qs("#orders-tab");
    if (target) window.bootstrap.Tab.getOrCreateInstance(target).show();
  }

  var tabs = qsa('#storeTabs [data-bs-toggle="tab"]');
  tabs.forEach(function (tab) {
    tab.addEventListener("shown.bs.tab", function (e) {
      setPageForTab(e.target.id === "customers-tab" ? "customers" : "orders");
    });
  });

  window.addEventListener("hashchange", function () {
    if (window.location.hash === "#customers") showTab("customers");
    else showTab("orders");
  });

  if (window.location.hash === "#customers") {
    window.setTimeout(function () { showTab("customers"); setPageForTab("customers"); }, 80);
  } else {
    setPageForTab("orders");
  }

  var orderCountEl = qs("[data-orders-count]");
  var customerCountEl = qs("[data-customers-count]");
  if (orderCountEl) orderCountEl.textContent = faNumber(orders.length);
  if (customerCountEl) customerCountEl.textContent = faNumber(customers.length);

  renderOrderRows();
  renderCustomerRows();
})();
