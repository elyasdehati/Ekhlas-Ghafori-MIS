/* ============================================================
   Bazario — dashboard charts (Persian / RTL)
   ============================================================ */
(function () {
  "use strict";

  var revenueCanvas = document.getElementById("revenueChart");
  var categoryCanvas = document.getElementById("categoryChart");
  if (!revenueCanvas && !categoryCanvas) return;

  var revenueChart = null;
  var categoryChart = null;
  var activePeriod = "month";
  var chartPayload = {};
  var chartDataElement = document.getElementById("dashboardChartData");
  try { chartPayload = JSON.parse(chartDataElement ? chartDataElement.textContent : "{}"); } catch (e) { chartPayload = {}; }
  var periods = chartPayload.periods || {};
  var categoryData = chartPayload.categories || [];
  var currencySelect = document.getElementById("dashboardCurrency");
  var categoryColors = ["#6366f1", "#a855f7", "#10b981", "#f43f5e", "#f59e0b"];
  var faNumber = function (value) {
    return new Intl.NumberFormat("fa-IR").format(value);
  };
  var money = function (value, currency) {
    return new Intl.NumberFormat("fa-IR", {
      style: "currency", currency: currency || "USD", maximumFractionDigits: 0
    }).format(value);
  };

  function themeColors() {
    var css = getComputedStyle(document.documentElement);
    return {
      surface: css.getPropertyValue("--surface").trim() || "#ffffff",
      muted: css.getPropertyValue("--muted").trim() || "#64748b",
      border: css.getPropertyValue("--border").trim() || "#e6ebf4",
      text: css.getPropertyValue("--text").trim() || "#0f172a",
      dark: document.documentElement.getAttribute("data-bs-theme") === "dark"
    };
  }

  function showFallback() {
    var fallback = document.querySelector(".chart-wrap .chart-fallback");
    if (fallback) fallback.style.display = "flex";
    if (revenueCanvas) revenueCanvas.style.display = "none";
    if (categoryCanvas) categoryCanvas.style.display = "none";
    var wrap = document.querySelector(".donut-wrap");
    if (wrap) wrap.style.display = "none";
  }

  function buildRevenueChart() {
    if (!revenueCanvas || !window.Chart) return;
    var colors = themeColors();
    var ctx = revenueCanvas.getContext("2d");
    var height = revenueCanvas.parentElement.clientHeight || 300;

    var revenueFill = ctx.createLinearGradient(0, 0, 0, height);
    revenueFill.addColorStop(0, "rgba(99, 102, 241, 0.26)");
    revenueFill.addColorStop(1, "rgba(99, 102, 241, 0)");

    var profitFill = ctx.createLinearGradient(0, 0, 0, height);
    profitFill.addColorStop(0, "rgba(16, 185, 129, 0.18)");
    profitFill.addColorStop(1, "rgba(16, 185, 129, 0)");

    var data = periods[activePeriod];
    if (!data) return;
    var currency = currencySelect ? currencySelect.value : "USD";
    var values = data.values[currency] || { revenue: [], profit: [] };

    revenueChart = new Chart(ctx, {
      type: "line",
      data: {
        labels: data.labels,
        datasets: [
          {
            label: "فروش " + currency,
            data: values.revenue,
            borderColor: "#6366f1",
            backgroundColor: revenueFill,
            fill: true,
            tension: 0.42,
            borderWidth: 3,
            pointRadius: 0,
            pointHoverRadius: 5,
            pointHoverBackgroundColor: "#ffffff",
            pointHoverBorderColor: "#6366f1",
            pointHoverBorderWidth: 3
          },
          {
            label: "سود ناخالص " + currency,
            data: values.profit,
            borderColor: "#10b981",
            backgroundColor: profitFill,
            fill: true,
            tension: 0.42,
            borderWidth: 2.5,
            pointRadius: 0,
            pointHoverRadius: 5,
            pointHoverBackgroundColor: "#ffffff",
            pointHoverBorderColor: "#10b981",
            pointHoverBorderWidth: 3
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: "index", intersect: false },
        animation: { duration: 900, easing: "easeOutQuart" },
        locale: "fa-IR",
        plugins: {
          legend: { display: false, rtl: true },
          tooltip: {
            rtl: true,
            textDirection: "rtl",
            backgroundColor: colors.dark ? "#1a2740" : "#0f172a",
            titleColor: "#f8fafc",
            bodyColor: "#cbd5e1",
            borderColor: colors.dark ? "#2b3a55" : "transparent",
            borderWidth: colors.dark ? 1 : 0,
            padding: 12,
            cornerRadius: 10,
            displayColors: true,
            usePointStyle: true,
            boxWidth: 8,
            boxHeight: 8,
            titleFont: { family: "Vazirmatn", size: 12, weight: "700" },
            bodyFont: { family: "Vazirmatn", size: 11, weight: "500" },
            callbacks: {
              label: function (context) {
                return "  " + context.dataset.label + ": " + money(context.parsed.y, currency);
              }
            }
          }
        },
        scales: {
          x: {
            reverse: true,
            grid: { display: false },
            border: { display: false },
            ticks: {
              color: colors.muted,
              font: { family: "Vazirmatn", size: 11, weight: "500" },
              maxRotation: 0,
              autoSkip: true,
              maxTicksLimit: 8
            }
          },
          y: {
            position: "right",
            beginAtZero: true,
            border: { display: false },
            grid: { color: colors.border, drawTicks: false },
            ticks: {
              color: colors.muted,
              padding: 10,
              font: { family: "Vazirmatn", size: 11, weight: "500" },
              maxTicksLimit: 5,
              callback: function (value) {
                if (value >= 1000) return faNumber(value / 1000) + " هزار " + currency;
                return faNumber(value) + " " + currency;
              }
            }
          }
        }
      }
    });
  }

  function buildCategoryChart() {
    if (!categoryCanvas || !window.Chart) return;
    var colors = themeColors();
    var ctx = categoryCanvas.getContext("2d");

    categoryChart = new Chart(ctx, {
      type: "doughnut",
      data: {
        labels: categoryData.map(function (category) { return category.name; }),
        datasets: [{
          data: categoryData.map(function (category) { return category.quantity; }),
          backgroundColor: categoryData.map(function (_, index) { return categoryColors[index % categoryColors.length]; }),
          borderColor: colors.surface,
          borderWidth: 4,
          hoverOffset: 6,
          hoverBorderColor: colors.surface
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: "71%",
        animation: { duration: 1000, easing: "easeOutQuart", animateRotate: true, animateScale: false },
        locale: "fa-IR",
        plugins: {
          legend: { display: false, rtl: true },
          tooltip: {
            rtl: true,
            textDirection: "rtl",
            backgroundColor: colors.dark ? "#1a2740" : "#0f172a",
            titleColor: "#f8fafc",
            bodyColor: "#cbd5e1",
            padding: 10,
            cornerRadius: 9,
            usePointStyle: true,
            boxWidth: 7,
            boxHeight: 7,
            titleFont: { family: "Vazirmatn", size: 11, weight: "700" },
            bodyFont: { family: "Vazirmatn", size: 11, weight: "500" },
            callbacks: {
              label: function (context) {
                return "  " + context.label + ": " + faNumber(context.parsed) + " قلم";
              }
            }
          }
        }
      }
    });
  }

  function renderCharts() {
    if (!window.Chart) { showFallback(); return; }
    if (revenueChart) { revenueChart.destroy(); revenueChart = null; }
    if (categoryChart) { categoryChart.destroy(); categoryChart = null; }
    buildRevenueChart();
    buildCategoryChart();
  }

  var periodButtons = document.querySelectorAll("[data-period]");
  periodButtons.forEach(function (btn) {
    btn.addEventListener("click", function () {
      var period = btn.getAttribute("data-period");
      if (!periods[period] || period === activePeriod) return;
      activePeriod = period;
      periodButtons.forEach(function (b) { b.classList.toggle("active", b === btn); });
      if (revenueChart) {
        var data = periods[period];
        var currency = currencySelect ? currencySelect.value : "USD";
        var values = data.values[currency] || { revenue: [], profit: [] };
        revenueChart.data.labels = data.labels;
        revenueChart.data.datasets[0].label = "فروش " + currency;
        revenueChart.data.datasets[1].label = "سود ناخالص " + currency;
        revenueChart.data.datasets[0].data = values.revenue;
        revenueChart.data.datasets[1].data = values.profit;
        revenueChart.update();
      }
    });
  });

  if (currencySelect) currencySelect.addEventListener("change", function () {
    if (!revenueChart) return;
    var data = periods[activePeriod];
    var currency = currencySelect.value;
    var values = data.values[currency] || { revenue: [], profit: [] };
    revenueChart.data.datasets[0].label = "فروش " + currency;
    revenueChart.data.datasets[1].label = "سود ناخالص " + currency;
    revenueChart.data.datasets[0].data = values.revenue;
    revenueChart.data.datasets[1].data = values.profit;
    revenueChart.update();
  });

  document.addEventListener("bazario:theme", renderCharts);

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", renderCharts);
  } else {
    renderCharts();
  }
})();
