/* ============================================================
   Bazario — product & customer forms (Persian / RTL)
   ============================================================ */
(function () {
  "use strict";

  var productForm = document.getElementById("productForm");
  if (!productForm) return;

  var productName = document.getElementById("productName");
  var productSku = document.getElementById("productSku");
  var productCategory = document.getElementById("productCategory");
  var productBrand = document.getElementById("productBrand");
  var productPrice = document.getElementById("productPrice");
  var productPriceAfn = document.getElementById("productPriceAfn");
  var productCompare = document.getElementById("productCompare");
  var productStock = document.getElementById("productStock");
  var productDescription = document.getElementById("productDescription");
  var productPublish = document.getElementById("productPublish");
  var productImage = document.getElementById("productImage");
  var uploadZone = document.querySelector("[data-upload-zone]");
  var uploadPreview = document.querySelector("[data-upload-preview]");
  var submitBtn = document.querySelector("[data-submit-product]");

  var previewIcon = document.querySelector("[data-preview-icon]");
  var previewImage = document.querySelector("[data-preview-image]");
  var previewName = document.querySelector("[data-preview-name]");
  var previewCategory = document.querySelector("[data-preview-category]");
  var previewDesc = document.querySelector("[data-preview-desc]");
  var previewPrice = document.querySelector("[data-preview-price]");
  var previewAfn = document.querySelector("[data-preview-afn]");
  var previewStock = document.querySelector("[data-preview-stock]");
  var previewStatus = document.querySelector("[data-preview-status]");
  var previewMedia = document.querySelector("[data-preview-media]");

  var categoryMeta = {
    "Electronics": { label: "الکترونیک", icon: "bi-headphones", accent: "#6366f1" },
    "Accessories": { label: "لوازم جانبی", icon: "bi-backpack", accent: "#f59e0b" },
    "Home & Kitchen": { label: "خانه و آشپزخانه", icon: "bi-cup-hot", accent: "#10b981" },
    "Beauty": { label: "زیبایی", icon: "bi-droplet", accent: "#ec4899" },
    "Sport": { label: "ورزش", icon: "bi-lightning-charge", accent: "#f97316" }
  };

  var editingId = null;
  var currentImageUrl = null;
  var faNumber = function (value) { return new Intl.NumberFormat("fa-IR").format(value); };
  var faDecimal = function (value, digits) {
    return new Intl.NumberFormat("fa-IR", {
      minimumFractionDigits: digits,
      maximumFractionDigits: digits
    }).format(value);
  };

  function toast(message, type, title) {
    if (window.Bazario) window.Bazario.toast(message, type, title);
  }

  function rate() {
    return window.Bazario ? window.Bazario.getRate() : 69.5;
  }

  function updatePrices() {
    var usd = parseFloat(productPrice.value);
    if (isNaN(usd) || usd <= 0) {
      productPriceAfn.value = "";
      if (previewPrice) previewPrice.textContent = faDecimal(0, 2);
      if (previewAfn) previewAfn.textContent = "۰ افغانی";
      return;
    }
    var afn = Math.round(usd * rate());
    productPriceAfn.value = String(afn);
    if (previewPrice) previewPrice.textContent = faDecimal(usd, 2);
    if (previewAfn) previewAfn.textContent = faNumber(afn) + " افغانی";
  }

  function updatePreview() {
    var meta = categoryMeta[productCategory.value] || categoryMeta.Electronics;
    var name = productName.value.trim();
    var description = productDescription.value.trim();

    if (previewName) previewName.textContent = name || "نام محصول شما";
    if (previewCategory) previewCategory.textContent = meta.label;
    if (previewDesc) {
      previewDesc.textContent = description || "توضیح کوتاه به مشتریان کمک می‌کند بدانند این محصول چه ویژگی خاصی دارد.";
    }
    if (previewIcon) previewIcon.className = "bi " + meta.icon;
    if (previewMedia) previewMedia.style.setProperty("--accent", meta.accent);

    var stock = parseInt(productStock.value, 10);
    if (previewStock) {
      if (isNaN(stock)) previewStock.textContent = "تعداد موجودی را وارد کنید";
      else if (stock <= 0) previewStock.textContent = "ناموجود";
      else previewStock.textContent = faNumber(stock) + " عدد موجود";
    }

    if (previewStatus) {
      var active = productPublish.checked;
      previewStatus.textContent = active ? "فعال" : "پیش‌نویس";
      previewStatus.className = "status-badge " + (active ? "status-active" : "status-inactive");
    }

    updatePrices();
  }

  function handleImage(file) {
    if (!file) return;
    if (!file.type || file.type.indexOf("image/") !== 0) {
      toast("لطفاً تصویری با فرمت PNG، JPG یا WEBP انتخاب کنید.", "danger", "فرمت پشتیبانی نمی‌شود");
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      toast("تصویر بیش از حد بزرگ است. فایلی کمتر از ۵ مگابایت انتخاب کنید.", "warning", "فایل بیش از حد بزرگ است");
      return;
    }
    if (currentImageUrl) URL.revokeObjectURL(currentImageUrl);
    currentImageUrl = URL.createObjectURL(file);

    if (uploadPreview) uploadPreview.src = currentImageUrl;
    if (uploadZone) uploadZone.classList.add("has-image");
    if (previewImage) {
      previewImage.src = currentImageUrl;
      previewImage.classList.remove("d-none");
    }
    if (previewIcon) previewIcon.classList.add("d-none");
  }

  [productName, productDescription, productPrice, productStock, productCategory, productPublish].forEach(function (el) {
    if (!el) return;
    el.addEventListener("input", updatePreview);
    el.addEventListener("change", updatePreview);
  });

  if (productImage) {
    productImage.addEventListener("change", function () {
      handleImage(this.files && this.files[0]);
    });
  }

  if (uploadZone) {
    ["dragenter", "dragover"].forEach(function (eventName) {
      uploadZone.addEventListener(eventName, function (e) {
        e.preventDefault();
        uploadZone.classList.add("dragover");
      });
    });
    ["dragleave", "dragend", "drop"].forEach(function (eventName) {
      uploadZone.addEventListener(eventName, function (e) {
        e.preventDefault();
        uploadZone.classList.remove("dragover");
      });
    });
    uploadZone.addEventListener("drop", function (e) {
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
        handleImage(e.dataTransfer.files[0]);
      }
    });
  }

  /* ---------- Edit mode ---------- */
  var params = new URLSearchParams(window.location.search);
  if (params.get("edit") === "1") {
    var stored = null;
    try {
      stored = JSON.parse(sessionStorage.getItem("bazario-edit-product") || "null");
      sessionStorage.removeItem("bazario-edit-product");
    } catch (e) { stored = null; }

    if (stored) {
      editingId = stored.id || null;
      productName.value = stored.name || "";
      productSku.value = "BZ-" + String(stored.id || "").replace(/[^a-z0-9]/gi, "").slice(-4).toUpperCase();
      if (stored.category && categoryMeta[stored.category]) productCategory.value = stored.category;
      productPrice.value = stored.price != null ? stored.price : "";
      productStock.value = stored.stock != null ? stored.stock : "";
      if (submitBtn) submitBtn.innerHTML = '<i class="bi bi-check2 me-1"></i> ذخیره تغییرات';

      var introTitle = document.querySelector("[data-forms-title]");
      var introSubtitle = document.querySelector("[data-forms-subtitle]");
      if (introTitle) introTitle.textContent = "ویرایش محصول";
      if (introSubtitle) introSubtitle.textContent = "جزئیات زیر را به‌روز کنید و تغییرات را ذخیره کنید.";
      document.title = "ویرایش محصول · مدیریت اخلاص غفوری";
      document.querySelectorAll("[data-page-title]").forEach(function (el) { el.textContent = "ویرایش محصول"; });
      document.querySelectorAll("[data-breadcrumb-current]").forEach(function (el) { el.textContent = "ویرایش محصول"; });
    }
  }

  productForm.addEventListener("submit", function (e) {
    e.preventDefault();
    if (!productForm.checkValidity()) {
      productForm.classList.add("was-validated");
      toast("لطفاً فیلدهای مشخص‌شده را پیش از انتشار بررسی کنید.", "danger", "جزئیات ناقص است");
      var firstInvalid = productForm.querySelector(":invalid");
      if (firstInvalid) firstInvalid.focus();
      return;
    }

    var price = parseFloat(productPrice.value);
    var stock = parseInt(productStock.value, 10);
    if (isNaN(price) || price <= 0) {
      productPrice.classList.add("is-invalid");
      toast("لطفاً یک قیمت معتبر وارد کنید.", "danger");
      return;
    }

    var meta = categoryMeta[productCategory.value] || categoryMeta.Electronics;
    var product = {
      id: editingId || "p-custom-" + Date.now(),
      name: productName.value.trim(),
      category: productCategory.value,
      price: price,
      stock: isNaN(stock) ? 0 : stock,
      icon: meta.icon,
      accent: meta.accent,
      rating: 5,
      sold: 0
    };

    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + (editingId ? "در حال ذخیره…" : "در حال انتشار…");
    }

    if (editingId) {
      try {
        var overrides = JSON.parse(localStorage.getItem("bazario-product-overrides") || "{}");
        overrides[editingId] = product;
        localStorage.setItem("bazario-product-overrides", JSON.stringify(overrides));
      } catch (err) { /* storage may be unavailable */ }
      try {
        sessionStorage.setItem("bazario-flash", JSON.stringify({
          message: "«" + product.name + "» در کاتالوگ شما به‌روز شد.",
          type: "success",
          title: "تغییرات ذخیره شد"
        }));
      } catch (err) { /* noop */ }
    } else {
      try {
        var extras = JSON.parse(localStorage.getItem("bazario-products-extra") || "[]");
        if (!Array.isArray(extras)) extras = [];
        extras.unshift(product);
        localStorage.setItem("bazario-products-extra", JSON.stringify(extras));
      } catch (err) { /* storage may be unavailable */ }
      try {
        sessionStorage.setItem("bazario-flash", JSON.stringify({
          message: "«" + product.name + "» اکنون در کاتالوگ شما منتشر شد.",
          type: "success",
          title: "محصول منتشر شد"
        }));
      } catch (err) { /* noop */ }
    }

    toast(editingId ? "در حال ذخیره تغییرات…" : "در حال انتشار محصول…", "info", "یک لحظه");
    window.setTimeout(function () { window.location.href = "products.html"; }, 900);
  });

  var draftBtn = document.querySelector("[data-save-draft]");
  if (draftBtn) {
    draftBtn.addEventListener("click", function () {
      toast("پیش‌نویس برای این نشست نگه داشته شد. هر زمان آماده بودید منتشر کنید.", "info", "پیش‌نویس ذخیره شد");
    });
  }

  /* ---------- Customer form ---------- */
  var customerForm = document.getElementById("customerAddForm");
  if (customerForm) {
    var customerName = document.getElementById("customerName");
    var customerEmail = document.getElementById("customerEmail");
    var customerPhone = document.getElementById("customerPhone");
    var customerCity = document.getElementById("customerCity");
    var customerNotes = document.getElementById("customerNotes");
    var avatarClasses = ["av-indigo", "av-emerald", "av-rose", "av-amber", "av-sky", "av-violet"];
    var joinedFmt = new Intl.DateTimeFormat("fa-IR", { month: "long", day: "numeric", year: "numeric" });

    customerForm.addEventListener("submit", function (e) {
      e.preventDefault();
      if (!customerForm.checkValidity()) {
        customerForm.classList.add("was-validated");
        toast("لطفاً جزئیات الزامی مشتری را کامل کنید.", "danger", "جزئیات ناقص است");
        return;
      }

      var name = customerName.value.trim();
      var parts = name.split(/\s+/).filter(Boolean);
      var initials = (parts[0] ? parts[0].charAt(0) : "") + (parts.length > 1 ? parts[parts.length - 1].charAt(0) : "");
      var customer = {
        name: name,
        email: customerEmail.value.trim(),
        initials: initials.toUpperCase(),
        avatar: avatarClasses[Math.floor(Math.random() * avatarClasses.length)],
        phone: customerPhone.value.trim() || "—",
        city: customerCity.value,
        orders: 0,
        spent: 0,
        status: "Active",
        joined: joinedFmt.format(new Date()),
        notes: customerNotes ? customerNotes.value.trim() : ""
      };

      try {
        var existing = JSON.parse(localStorage.getItem("bazario-customers-extra") || "[]");
        if (!Array.isArray(existing)) existing = [];
        existing.unshift(customer);
        localStorage.setItem("bazario-customers-extra", JSON.stringify(existing));
      } catch (err) { /* storage may be unavailable */ }

      toast("«" + customer.name + "» به فهرست مشتریان شما اضافه شد.", "success", "مشتری اضافه شد");
      customerForm.reset();
      customerForm.classList.remove("was-validated");
    });

    customerForm.addEventListener("reset", function () {
      window.setTimeout(function () { customerForm.classList.remove("was-validated"); }, 0);
    });
  }

  document.addEventListener("bazario:rate", updatePreview);
  window.addEventListener("beforeunload", function () {
    if (currentImageUrl) URL.revokeObjectURL(currentImageUrl);
  });

  updatePreview();
})();
