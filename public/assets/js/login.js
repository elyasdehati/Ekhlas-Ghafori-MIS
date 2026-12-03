/* ============================================================
   Bazario — sign in (Persian / RTL)
   ============================================================ */
(function () {
  "use strict";

  var root = document.documentElement;
  var qs = function (s) { return document.querySelector(s); };
  var themeToggle = qs("#themeToggle");
  var form = qs("#loginForm");
  var email = qs("#loginEmail");
  var password = qs("#loginPassword");
  var hint = qs("#loginHint");
  var loginBtn = qs("#loginBtn");

  function showHint(message) {
    if (!hint) return;
    hint.innerHTML = '<i class="bi bi-info-circle me-1"></i>' + message;
    hint.classList.remove("d-none");
  }

  if (themeToggle) {
    themeToggle.addEventListener("click", function () {
      var next = root.getAttribute("data-bs-theme") === "dark" ? "light" : "dark";
      root.setAttribute("data-bs-theme", next);
      try { localStorage.setItem("bazario-theme", next); } catch (e) { /* noop */ }
      themeToggle.setAttribute("aria-label", next === "dark" ? "روشن کردن حالت روز" : "روشن کردن حالت تیره");
      themeToggle.setAttribute("title", next === "dark" ? "روشن کردن حالت روز" : "روشن کردن حالت تیره");
      root.classList.add("theme-anim");
      window.setTimeout(function () { root.classList.remove("theme-anim"); }, 420);
    });
  }

  var eyeBtn = qs("[data-toggle-password]");
  if (eyeBtn) {
    eyeBtn.addEventListener("click", function () {
      var isPassword = password.type === "password";
      password.type = isPassword ? "text" : "password";
      eyeBtn.innerHTML = '<i class="bi ' + (isPassword ? "bi-eye-slash" : "bi-eye") + '"></i>';
      eyeBtn.setAttribute("aria-label", isPassword ? "پنهان کردن رمز عبور" : "نمایش رمز عبور");
      password.focus();
    });
  }

  var forgotBtn = qs("[data-forgot]");
  if (forgotBtn) {
    forgotBtn.addEventListener("click", function () {
      showHint("بازنشانی رمز عبور در این نسخه نمایشی فعال نیست — از حساب نمایشی زیر استفاده کنید.");
    });
  }

  var demoBtn = qs("[data-demo-fill]");
  if (demoBtn) {
    demoBtn.addEventListener("click", function () {
      email.value = "admin@bazario.af";
      password.value = "bazario2026";
      form.classList.remove("was-validated");
      showHint("اطلاعات نمایشی پر شد — برای ورود روی <strong>ورود به داشبورد</strong> بزنید.");
      demoBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> اطلاعات پر شد';
      password.focus();
    });
  }

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    if (!form.checkValidity()) {
      form.classList.add("was-validated");
      showHint("لطفاً یک ایمیل معتبر و رمز عبوری با حداقل ۶ کاراکتر وارد کنید.");
      return;
    }

    loginBtn.disabled = true;
    loginBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>در حال ورود…';
    showHint("خوش آمدید! در حال انتقال به داشبورد شما…");

    window.setTimeout(function () {
      window.location.href = "index.html";
    }, 1000);
  });

  [email, password].forEach(function (input) {
    input.addEventListener("input", function () {
      form.classList.remove("was-validated");
      if (hint) hint.classList.add("d-none");
    });
  });
})();
