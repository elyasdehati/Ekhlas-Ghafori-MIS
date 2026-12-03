/* ============================================================
   Bazario — product catalog (Persian / RTL)
   ============================================================ */
(function () {
  "use strict";

  var grid = document.querySelector("[data-products-grid]");
  if (!grid) return;

  var emptyState = document.querySelector("[data-products-empty]");
  var countEl = document.querySelector("[data-products-count]");
  var searchInput = document.querySelector("[data-product-search]");
  var filterWrap = document.querySelector("[data-product-filters]");

  var products = [
    { id: "p-headphones", name: "هدفون بی‌سیم", category: "Electronics", price: 129, icon: "bi-headphones", accent: "#6366f1", rating: 4.8, sold: 248, stock: 42 },
    { id: "p-watch", name: "ساعت هوشمند پرو", category: "Electronics", price: 199, icon: "bi-smartwatch", accent: "#8b5cf6", rating: 4.6, sold: 186, stock: 24 },
    { id: "p-backpack", name: "کوله‌پشتی چرمی", category: "Accessories", price: 89.5, icon: "bi-backpack", accent: "#f59e0b", rating: 4.7, sold: 132, stock: 8 },
    { id: "p-coffee", name: "قهوه‌ساز دلوکس", category: "Home & Kitchen", price: 149, icon: "bi-cup-hot", accent: "#10b981", rating: 4.5, sold: 98, stock: 17 },
    { id: "p-speaker", name: "اسپیکر بلوتوثی", category: "Electronics", price: 79.99, icon: "bi-speaker", accent: "#0ea5e9", rating: 4.4, sold: 154, stock: 61 },
    { id: "p-wallet", name: "کیف پول مینیمال", category: "Accessories", price: 39, icon: "bi-wallet2", accent: "#f43f5e", rating: 4.3, sold: 76, stock: 0 },
    { id: "p-skincare", name: "ست مراقبت پوست", category: "Beauty", price: 59, icon: "bi-droplet", accent: "#ec4899", rating: 4.9, sold: 112, stock: 35 },
    { id: "p-shoes", name: "کفش دویدن", category: "Sport", price: 119, icon: "bi-lightning-charge", accent: "#f97316", rating: 4.6, sold: 203, stock: 28 }
  ];

  /* Merge products saved from the Add Product form. */
  try {
    var savedExtras = JSON.parse(localStorage.getItem("bazario-products-extra") || "[]");
    if (Array.isArray(savedExtras)) {
      savedExtras.slice().reverse().forEach(function (item) {
        if (item && item.id && item.name) products.unshift(item);
      });
    }
  } catch (e) { /* storage unavailable */ }

  try {
    var overrides = JSON.parse(localStorage.getItem("bazario-product-overrides") || "{}");
    Object.keys(overrides).forEach(function (id) {
      var target = products.find(function (item) { return item.id === id; });
      if (target) {
        var saved = overrides[id];
        if (saved.name) target.name = saved.name;
        if (saved.category) target.category = saved.category;
        if (typeof saved.price === "number") target.price = saved.price;
        if (typeof saved.stock === "number") target.stock = saved.stock;
        if (saved.icon) target.icon = saved.icon;
        if (saved.accent) target.accent = saved.accent;
      }
    });
  } catch (e) { /* storage unavailable */ }

  var state = { category: "all", query: "" };
  var pendingDeleteId = null;

  var categoryLabels = {
    "Electronics": "الکترونیک",
    "Accessories": "لوازم جانبی",
    "Home & Kitchen": "خانه و آشپزخانه",
    "Beauty": "زیبایی",
    "Sport": "ورزش"
  };

  var usdFormatter = new Intl.NumberFormat("fa-IR", { style: "currency", currency: "USD" });
  var faNumber = function (value) {
    return new Intl.NumberFormat("fa-IR").format(value);
  };
  var faDecimal = function (value, digits) {
    return new Intl.NumberFormat("fa-IR", {
      minimumFractionDigits: digits,
      maximumFractionDigits: digits
    }).format(value);
  };
  var escapeHtml = function (str) {
    return String(str).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
  };

  function categoryLabel(key) {
    return categoryLabels[key] || key;
  }

  function afnText(usd) {
    var rate = window.Bazario ? window.Bazario.getRate() : 69.5;
    return faNumber(Math.round(usd * rate)) + " افغانی";
  }

  function stockInfo(product) {
    if (product.stock <= 0) return { label: "ناموجود", cls: "stock-out", note: "تمام شد" };
    if (product.stock <= 10) return { label: "موجودی کم", cls: "stock-low", note: faNumber(product.stock) + " عدد باقی مانده" };
    return { label: "موجود", cls: "stock-in", note: faNumber(product.stock) + " عدد موجود" };
  }

  function getFiltered() {
    var query = state.query.toLowerCase();
    return products.filter(function (product) {
      var matchesCategory = state.category === "all" || product.category === state.category;
      var label = categoryLabel(product.category);
      var matchesSearch = !query ||
        product.name.toLowerCase().indexOf(query) > -1 ||
        product.category.toLowerCase().indexOf(query) > -1 ||
        label.toLowerCase().indexOf(query) > -1;
      return matchesCategory && matchesSearch;
    });
  }

  function render() {
    var list = getFiltered();

    grid.innerHTML = list.map(function (product, index) {
      var stock = stockInfo(product);
      return (
        '<div class="col-sm-6 col-lg-4 col-xl-3 anim" style="--delay:' + (index * 0.05).toFixed(2) + 's">' +
          '<article class="product-card" style="--accent:' + product.accent + '">' +
            '<div class="product-media">' +
              '<span class="stock-badge ' + stock.cls + '">' + stock.label + "</span>" +
              '<i class="bi ' + product.icon + '"></i>' +
            "</div>" +
            '<div class="product-card-body">' +
              '<span class="product-category">' + escapeHtml(categoryLabel(product.category)) + "</span>" +
              '<h3 class="product-title">' + escapeHtml(product.name) + "</h3>" +
              '<div class="product-rating"><i class="bi bi-star-fill"></i><span>' + faDecimal(Number(product.rating || 0), 1) + "</span>" +
                '<span class="text-muted">· ' + faNumber(Number(product.sold || 0)) + " فروش</span></div>" +
              '<div class="product-price-row">' +
                '<div class="product-price"><strong>' + usdFormatter.format(product.price) + "</strong>" +
                  '<small data-usd="' + product.price + '">' + afnText(product.price) + "</small></div>" +
                '<span class="product-sold">' + stock.note + "</span>" +
              "</div>" +
            "</div>" +
            '<div class="product-actions">' +
              '<button class="btn btn-soft" type="button" data-edit-product="' + product.id + '"><i class="bi bi-pencil me-1"></i> ویرایش</button>' +
              '<button class="action-del" type="button" data-delete-product="' + product.id + '" aria-label="حذف ' + escapeHtml(product.name) + '"><i class="bi bi-trash3"></i></button>' +
            "</div>" +
          "</article>" +
        "</div>"
      );
    }).join("");

    if (emptyState) emptyState.classList.toggle("d-none", list.length > 0);
    grid.classList.toggle("d-none", list.length === 0);

    if (countEl) {
      var isFiltered = state.category !== "all" || state.query;
      countEl.textContent = isFiltered
        ? faNumber(list.length) + " از " + faNumber(products.length) + " محصول"
        : faNumber(products.length) + " محصول";
    }
  }

  function updateAfnPrices() {
    Array.prototype.forEach.call(document.querySelectorAll("[data-usd]"), function (el) {
      el.textContent = afnText(parseFloat(el.getAttribute("data-usd")) || 0);
    });
  }

  grid.addEventListener("click", function (e) {
    var editBtn = e.target.closest("[data-edit-product]");
    if (editBtn) {
      var product = products.find(function (item) { return item.id === editBtn.getAttribute("data-edit-product"); });
      if (!product) return;
      try {
        sessionStorage.setItem("bazario-edit-product", JSON.stringify(product));
      } catch (err) { /* noop */ }
      window.location.href = "forms.html?edit=1";
      return;
    }

    var deleteBtn = e.target.closest("[data-delete-product]");
    if (deleteBtn) {
      var target = products.find(function (item) { return item.id === deleteBtn.getAttribute("data-delete-product"); });
      if (!target) return;
      pendingDeleteId = target.id;
      var nameEl = document.querySelector("[data-delete-name]");
      if (nameEl) nameEl.textContent = target.name;
      var modalEl = document.getElementById("deleteProductModal");
      if (window.bootstrap && modalEl) window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
  });

  document.querySelector("[data-confirm-delete]").addEventListener("click", function () {
    if (!pendingDeleteId) return;
    var index = products.findIndex(function (item) { return item.id === pendingDeleteId; });
    if (index > -1) {
      var removed = products.splice(index, 1)[0];
      try {
        var extras = JSON.parse(localStorage.getItem("bazario-products-extra") || "[]");
        if (Array.isArray(extras)) {
          localStorage.setItem("bazario-products-extra", JSON.stringify(extras.filter(function (item) { return item.id !== removed.id; })));
        }
        var storedOverrides = JSON.parse(localStorage.getItem("bazario-product-overrides") || "{}");
        if (storedOverrides[removed.id]) {
          delete storedOverrides[removed.id];
          localStorage.setItem("bazario-product-overrides", JSON.stringify(storedOverrides));
        }
      } catch (err) { /* noop */ }
      if (window.Bazario) window.Bazario.toast("«" + removed.name + "» از کاتالوگ شما حذف شد.", "success", "محصول حذف شد");
      pendingDeleteId = null;
      render();
      updateAfnPrices();
    }
    var modalEl = document.getElementById("deleteProductModal");
    if (window.bootstrap && modalEl) window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
  });

  if (filterWrap) {
    filterWrap.addEventListener("click", function (e) {
      var pill = e.target.closest("[data-category]");
      if (!pill) return;
      state.category = pill.getAttribute("data-category");
      Array.prototype.forEach.call(filterWrap.querySelectorAll("[data-category]"), function (el) {
        el.classList.toggle("active", el === pill);
      });
      render();
      updateAfnPrices();
    });
  }

  if (searchInput) {
    var params = new URLSearchParams(window.location.search);
    var initialQuery = params.get("q");
    if (initialQuery) {
      state.query = initialQuery;
      searchInput.value = initialQuery;
    }

    searchInput.addEventListener("input", function () {
      state.query = this.value.trim();
      render();
      updateAfnPrices();
    });
  }

  document.addEventListener("bazario:search", function (e) {
    if (!searchInput || !e.detail) return;
    state.query = (e.detail.query || "").trim();
    searchInput.value = state.query;
    render();
    updateAfnPrices();
  });

  document.addEventListener("bazario:rate", updateAfnPrices);

  render();
  updateAfnPrices();

  try {
    var flash = JSON.parse(sessionStorage.getItem("bazario-flash") || "null");
    if (flash && flash.message) {
      sessionStorage.removeItem("bazario-flash");
      if (window.Bazario) window.Bazario.toast(flash.message, flash.type || "success", flash.title);
    }
  } catch (e) { /* noop */ }
})();
