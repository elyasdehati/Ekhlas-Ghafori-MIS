/* ============================================================
   Bazario — settings interactions (Persian / RTL)
   ============================================================ */
(function () {
  "use strict";

  var qs = function (s, c) { return (c || document).querySelector(s); };
  var qsa = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  function toast(message, type, title) {
    if (window.Bazario) window.Bazario.toast(message, type, title);
  }

  function handleValidatedForm(form, onValid) {
    if (!form) return;
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      if (!form.checkValidity()) {
        form.classList.add("was-validated");
        toast("لطفاً فیلدهای الزامی را کامل کنید.", "danger", "جزئیات را بررسی کنید");
        var invalid = form.querySelector(":invalid");
        if (invalid) invalid.focus();
        return;
      }
      form.classList.add("was-validated");
      onValid(form);
    });
    form.addEventListener("reset", function () {
      window.setTimeout(function () { form.classList.remove("was-validated"); }, 0);
    });
  }

  handleValidatedForm(qs("#profileForm"), function () {
    var firstName = qs("#firstName").value.trim();
    toast("پروفایل شما به‌روز شد، " + firstName + ".", "success", "پروفایل ذخیره شد");
  });

  handleValidatedForm(qs("#storeForm"), function () {
    toast("ترجیحات فروشگاه با موفقیت ذخیره شد.", "success", "ترجیحات به‌روز شد");
  });

  handleValidatedForm(qs("#notificationsForm"), function () {
    toast("ترجیحات اعلان‌های شما به‌روز است.", "success", "اعلان‌ها به‌روز شد");
  });

  var securityForm = qs("#securityForm");
  if (securityForm) {
    var newPassword = qs("#newPassword");
    var confirmPassword = qs("#confirmPassword");

    securityForm.addEventListener("submit", function (e) {
      e.preventDefault();
      if (!securityForm.checkValidity()) {
        securityForm.classList.add("was-validated");
        toast("لطفاً همه فیلدهای رمز عبور را درست تکمیل کنید.", "danger", "رمز عبور را بررسی کنید");
        return;
      }
      if (newPassword.value !== confirmPassword.value) {
        confirmPassword.classList.add("is-invalid");
        toast("رمزهای عبور جدید یکسان نیستند.", "danger", "رمزها متفاوت‌اند");
        confirmPassword.focus();
        return;
      }
      confirmPassword.classList.remove("is-invalid");
      toast("رمز عبور شما به‌روز شد.", "success", "امنیت به‌روز شد");
      securityForm.reset();
      securityForm.classList.remove("was-validated");
    });

    [newPassword, confirmPassword].forEach(function (input) {
      if (!input) return;
      input.addEventListener("input", function () {
        confirmPassword.classList.remove("is-invalid");
      });
    });
  }

  /* Avatar preview */
  var avatarInput = qs("#avatarInput");
  var changePhotoBtn = qs("[data-change-photo]");
  var avatarUrl = null;

  if (changePhotoBtn && avatarInput) {
    changePhotoBtn.addEventListener("click", function () { avatarInput.click(); });
    avatarInput.addEventListener("change", function () {
      var file = this.files && this.files[0];
      if (!file) return;
      if (!file.type || file.type.indexOf("image/") !== 0) {
        toast("لطفاً تصویری با فرمت PNG یا JPG انتخاب کنید.", "danger", "فایل پشتیبانی نمی‌شود");
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        toast("لطفاً تصویری کمتر از ۲ مگابایت انتخاب کنید.", "warning", "فایل بیش از حد بزرگ است");
        return;
      }
      if (avatarUrl) URL.revokeObjectURL(avatarUrl);
      avatarUrl = URL.createObjectURL(file);
      qsa("[data-profile-avatar]").forEach(function (el) {
        el.style.backgroundImage = "url(" + avatarUrl + ")";
        el.style.backgroundSize = "cover";
        el.style.backgroundPosition = "center";
        el.style.color = "transparent";
      });
      toast("عالی به نظر می‌رسد! عکس پروفایل جدید شما تنظیم شد.", "success", "عکس به‌روز شد");
    });
  }

  var storefrontBtn = qs("[data-view-storefront]");
  if (storefrontBtn) {
    storefrontBtn.addEventListener("click", function () {
      toast("فروشگاه شما در bazario.af فعال است — آن را با مشتریان خود به اشتراک بگذارید.", "info", "فروشگاه");
    });
  }

  var acceptOrders = qs("#acceptOrders");
  if (acceptOrders) {
    acceptOrders.addEventListener("change", function () {
      if (this.checked) toast("فروشگاه شما اکنون سفارش‌های جدید می‌پذیرد.", "success", "وضعیت فروشگاه");
      else toast("پذیرش سفارش‌های جدید موقتاً متوقف شد.", "warning", "وضعیت فروشگاه");
    });
  }

  var vacationMode = qs("#vacationMode");
  if (vacationMode) {
    vacationMode.addEventListener("change", function () {
      if (this.checked) toast("حالت مرخصی روشن شد. خریداران یک یادداشت تأخیر در تحویل می‌بینند.", "warning", "حالت مرخصی");
      else toast("حالت مرخصی خاموش شد. تحویل سفارش‌ها به حالت عادی بازگشت.", "success", "حالت مرخصی");
    });
  }

  window.addEventListener("beforeunload", function () {
    if (avatarUrl) URL.revokeObjectURL(avatarUrl);
  });
})();
