<?php

// --- START ADVANCED DEBUGGING ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/my_debug_error.log');
error_reporting(E_ALL);
// --- END ADVANCED DEBUGGING ---

// dashboard.php
// Simple Sales Dashboard (Chart.js + Bootstrap) using mysqli (no PDO)
// ตั้งค่าการเชื่อมต่อฐานข้อมูล
// **หมายเหตุ: ไฟล์ config_mysqli.php ต้องตั้งค่า $DB_HOST, $DB_USER, $DB_PASS, $DB_NAME ให้ถูกต้อง**
require __DIR__ . '/config_mysqli.php';


$user_id_from_session = $_SESSION['user_id'] ?? null;

// --- !! START AUTHENTICATION CHECK !! ---
//  เพิ่มส่วนนี้เข้ามา
if (!$user_id_from_session) {
    // ถ้าไม่มี session (ยังไม่ล็อกอิน)
    // สั่งให้ browser วาร์ปไปหน้า login.php ทันที
    $_SESSION['flash'] = 'Error: Hey! bro. why you do that just login first????? Pls DO IT!';
    header('Location: login.php'); // [!] แก้ชื่อไฟล์ 'login.php' ถ้าจำเป็น
    
    // หยุดการทำงานของสคริปต์ที่เหลือทั้งหมดทันที
    // สำคัญมาก! ไม่งั้นโค้ดข้างล่างจะยังทำงานอยู่ดี
    exit; 
}
// ตรวจสอบการเชื่อมต่อ
if ($mysqli->connect_errno) {
    // ในกรณีที่เชื่อมต่อฐานข้อมูลไม่ได้
    die("
        <!doctype html><html lang='th'><head>
        <meta charset='utf-8'><meta name='viewport' content='width=device-width, initial-scale=1'>
        <title>Database Error</title>
        <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
        <style>body{background: #f7f7f7; color: #333333;}</style>
        </head>
        <body class='p-5'>
            <div class='alert alert-danger'>
                <h4>⛔️ Connection Error</h4>
                <p><strong>Failed to connect to MySQL:</strong> " . $mysqli->connect_error . "</p>
                <p>โปรดตรวจสอบค่า <strong>DB_HOST, DB_USER, DB_PASS, และ DB_NAME</strong> ในไฟล์ <strong>config_mysqli.php</strong> อีกครั้ง</p>
                <p>หรืออาจเป็นปัญหาเรื่อง <strong>Access Denied</strong> (สิทธิ์การเข้าถึงฐานข้อมูล)</p>
            </div>
        </body>
        </html>
    ");
}

function fetch_all($mysqli, $sql) {
  $res = $mysqli->query($sql);
  if (!$res) { 
      error_log("MySQL Query Error: " . $mysqli->error . "\nSQL: " . $sql);
      return []; 
  }
  $rows = [];
  while ($row = $res->fetch_assoc()) { $rows[] = $row; }
  $res->free();
  return $rows;
}

// เตรียมข้อมูลสำหรับกราฟต่าง ๆ
$monthly = fetch_all($mysqli, "SELECT ym, net_sales FROM v_monthly_sales");
$category = fetch_all($mysqli, "SELECT category, net_sales FROM v_sales_by_category");
$region = fetch_all($mysqli, "SELECT region, net_sales FROM v_sales_by_region");
$topProducts = fetch_all($mysqli, "SELECT product_name, qty_sold, net_sales FROM v_top_products LIMIT 10"); 
$payment = fetch_all($mysqli, "SELECT payment_method, net_sales FROM v_payment_share");
$hourly = fetch_all($mysqli, "SELECT hour_of_day, net_sales FROM v_hourly_sales");
$newReturning = fetch_all($mysqli, "SELECT date_key, new_customer_sales, returning_sales FROM v_new_vs_returning ORDER BY date_key");
$kpis = fetch_all($mysqli, "
  SELECT
    (SELECT COALESCE(SUM(net_amount), 0) FROM fact_sales WHERE date_key >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)) AS sales_30d,
    (SELECT COALESCE(SUM(quantity), 0)   FROM fact_sales WHERE date_key >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)) AS qty_30d,
    (SELECT COALESCE(COUNT(DISTINCT customer_id), 0) FROM fact_sales WHERE date_key >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)) AS buyers_30d
");
$kpi = $kpis ? $kpis[0] : ['sales_30d'=>0,'qty_30d'=>0,'buyers_30d'=>0];

// Helper for number format
function nf($n) { return number_format((float)$n, 2); }
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Retail DW Dashboard (Pastel Pink)</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <style>
    /* CSS Variables for Light Mode (Pastel Pink) */
    :root {
      --body-bg: #f7f7f7;
      --body-text: #333333;
      --card-bg: #ffffff;
      --card-border: #ffdae9;
      --header-color: #d74c76; /* Rose Pink */
      --kpi-color: #e57373; /* Medium Pink */
      --sub-color: #d74c76;
      --chart-tick-color: #333333;
      --chart-grid-color: rgba(0,0,0,0.1);
      --toggle-bg: #efefef;
      --toggle-switch: #d74c76;
    }

    /* CSS Variables for Dark Mode */
    body.dark-mode {
      --body-bg: #1e293b; /* Slate Blue */
      --body-text: #f8fafc; /* Very Light Gray/Near White for Max Readability (UPDATED) */
      --card-bg: #334155; /* Slate Gray */
      --card-border: #475569;
      --header-color: #f472b6; /* Brighter Pink */
      --kpi-color: #fecaca; /* Light Red/Pink */
      --sub-color: #f472b6;
      --chart-tick-color: #f1f5f9; /* Brighter Ticks for charts (UPDATED) */
      --chart-grid-color: rgba(255,255,255,0.1);
      --toggle-bg: #475569;
      --toggle-switch: #f472b6;
    }

    /* General Styling using Variables */
    body { 
      background: var(--body-bg); 
      color: var(--body-text);
      font-family: 'Tahoma', 'Arial', sans-serif;
      transition: background 0.3s, color 0.3s;
    }
    .card { 
      background: var(--card-bg); 
      border: 1px solid var(--card-border);
      border-radius: 1rem; 
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
      transition: background 0.3s, border-color 0.3s;
    }
    .card h5, .container-fluid h2 { 
      color: var(--header-color); 
      font-weight: 700; 
    }
    .kpi { 
      font-size: 1.6rem; 
      font-weight: 800; 
      color: var(--kpi-color);
    }
    .sub { 
      color: var(--sub-color);
      font-size: .9rem; 
      font-weight: 600;
    }
    .grid { display: grid; gap: 1rem; grid-template-columns: repeat(12, 1fr); }
    .col-12 { grid-column: span 12; }
    .col-6 { grid-column: span 6; }
    .col-4 { grid-column: span 4; }
    .col-8 { grid-column: span 8; }
    @media (max-width: 991px) {
      .col-6, .col-4, .col-8 { grid-column: span 12; }
    }
    canvas { max-height: 360px; }

    /* Custom Toggle Switch Styling */
    .theme-switch {
      display: flex;
      align-items: center;
    }
    .theme-switch input[type="checkbox"] {
      height: 0;
      width: 0;
      visibility: hidden;
    }
    .theme-switch label {
      cursor: pointer;
      width: 48px;
      height: 24px;
      background: var(--toggle-bg);
      display: block;
      border-radius: 12px;
      position: relative;
      margin-left: 10px;
    }
    .theme-switch label:after {
      content: '';
      position: absolute;
      top: 2px;
      left: 2px;
      width: 20px;
      height: 20px;
      background: var(--toggle-switch);
      border-radius: 10px;
      transition: 0.3s;
    }
    .theme-switch input:checked + label {
      background: var(--toggle-bg);
    }
    .theme-switch input:checked + label:after {
      left: calc(100% - 2px);
      transform: translateX(-100%);
    }
    .theme-switch span {
      margin-right: 10px;
      font-size: 0.9rem;
      font-weight: 500;
    }
  </style>
</head>
<body class="p-3 p-md-4">
  <div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between mb-4">
      <h2 class="mb-0">ยอดขาย (Retail DW) — Dashboard</h2>
      
      <div class="d-flex align-items-center">
        <!-- Theme Toggle -->
        <div class="theme-switch me-4">
            <span class="text-uppercase" id="theme-status">LIGHT MODE</span>
            <input type="checkbox" id="theme-toggle" />
            <label for="theme-toggle"></label>
        </div>
        
        <!-- Logout Link (Placeholder) -->
        <a href="logout.php" class="btn btn-sm" style="background-color: var(--header-color); color: white; font-weight: 600;">
            ออกจากระบบ
        </a>
      </div>
    </div>

    <!-- KPI -->
    <div class="grid mb-4">
      <div class="card p-3 col-4">
        <h5>ยอดขาย 30 วัน</h5>
        <div class="kpi">฿<?= nf($kpi['sales_30d']) ?></div>
      </div>
      <div class="card p-3 col-4">
        <h5>จำนวนชิ้นขาย 30 วัน</h5>
        <div class="kpi"><?= number_format((int)$kpi['qty_30d']) ?> ชิ้น</div>
      </div>
      <div class="card p-3 col-4">
        <h5>จำนวนผู้ซื้อ 30 วัน</h5>
        <div class="kpi"><?= number_format((int)$kpi['buyers_30d']) ?> คน</div>
      </div>
    </div>

    <!-- Charts grid -->
    <div class="grid">

      <div class="card p-3 col-8">
        <h5 class="mb-2">ยอดขายรายเดือน (2 ปี)</h5>
        <canvas id="chartMonthly"></canvas>
      </div>

      <div class="card p-3 col-4">
        <h5 class="mb-2">สัดส่วนยอดขายตามหมวด</h5>
        <canvas id="chartCategory"></canvas>
      </div>

      <div class="card p-3 col-6">
        <h5 class="mb-2">Top 10 สินค้าขายดี</h5>
        <canvas id="chartTopProducts"></canvas>
      </div>

      <div class="card p-3 col-6">
        <h5 class="mb-2">ยอดขายตามภูมิภาค</h5>
        <canvas id="chartRegion"></canvas>
      </div>

      <div class="card p-3 col-6">
        <h5 class="mb-2">วิธีการชำระเงิน</h5>
        <canvas id="chartPayment"></canvas>
      </div>

      <div class="card p-3 col-6">
        <h5 class="mb-2">ยอดขายรายชั่วโมง</h5>
        <canvas id="chartHourly"></canvas>
      </div>

      <div class="card p-3 col-12">
        <h5 class="mb-2">ลูกค้าใหม่ vs ลูกค้าเดิม (รายวัน)</h5>
        <canvas id="chartNewReturning"></canvas>
      </div>

    </div>
  </div>

<script>
// Global array to hold Chart instances for destruction/recreation
const activeCharts = {};

// --- Chart.js Theme and Palette Setup ---
const getThemeColors = () => {
    const isDark = document.body.classList.contains('dark-mode');
    
    // Base colors (independent of theme, but defined by current accent)
    const baseRose = isDark ? 'rgb(244, 114, 182)' : 'rgb(215, 76, 118)'; // Brighter pink in dark mode
    const basePurple = isDark ? 'rgb(167, 139, 250)' : 'rgb(109, 40, 217)'; // Stronger purple contrast in light mode
    
    // Theme-dependent colors for scales/text
    const tickColor = getComputedStyle(document.documentElement).getPropertyValue('--chart-tick-color').trim();
    const gridColor = getComputedStyle(document.documentElement).getPropertyValue('--chart-grid-color').trim();

    const CHART_COLORS = {
        rose: baseRose,
        pinkMedium: isDark ? 'rgb(251, 207, 232)' : 'rgb(244, 162, 185)', 
        pinkLight: isDark ? 'rgb(51, 65, 85)' : 'rgb(255, 230, 240)', // Fill background
        purpleAccent: basePurple,
        gray: 'rgb(150, 150, 150)',
        tick: tickColor,
        grid: gridColor
    };

    const CHART_PALETTE = [
        CHART_COLORS.rose,
        CHART_COLORS.pinkMedium,
        CHART_COLORS.purpleAccent,
        'rgb(255, 179, 198)',
        'rgb(198, 110, 140)',
        CHART_COLORS.gray
    ];

    return { CHART_COLORS, CHART_PALETTE };
};

// Helper function to update scales based on theme
const getThemeScales = (CHART_COLORS) => ({
    x: { ticks: { color: CHART_COLORS.tick, maxTicksLimit: 12 }, grid: { color: CHART_COLORS.grid } },
    y: { ticks: { color: CHART_COLORS.tick }, grid: { color: CHART_COLORS.grid } }
});
// --- End Chart.js Setup ---


// เตรียมข้อมูลจาก PHP -> JS
const monthlyData = <?= json_encode($monthly, JSON_UNESCAPED_UNICODE) ?>;
const categoryData = <?= json_encode($category, JSON_UNESCAPED_UNICODE) ?>;
const regionData = <?= json_encode($region, JSON_UNESCAPED_UNICODE) ?>;
const topProductsData = <?= json_encode($topProducts, JSON_UNESCAPED_UNICODE) ?>;
const paymentData = <?= json_encode($payment, JSON_UNESCAPED_UNICODE) ?>;
const hourlyData = <?= json_encode($hourly, JSON_UNESCAPED_UNICODE) ?>;
const newReturningData = <?= json_encode($newReturning, JSON_UNESCAPED_UNICODE) ?>;

// Utility: pick labels & values
const toXY = (arr, x, y) => ({ labels: arr.map(o => o[x]), values: arr.map(o => parseFloat(o[y])) });

// Function to draw all charts
function drawCharts() {
    // 1. Destroy existing charts
    Object.values(activeCharts).forEach(chart => chart.destroy());

    // 2. Get current theme colors
    const { CHART_COLORS, CHART_PALETTE } = getThemeColors();
    const themeScales = getThemeScales(CHART_COLORS);

    // Global Chart Defaults for current theme
    Chart.defaults.color = CHART_COLORS.tick;
    Chart.defaults.font.family = "'Tahoma', 'Arial', sans-serif";
    
    // --- Chart Implementations ---

    // Monthly (Line)
    (() => {
        const {labels, values} = toXY(monthlyData, 'ym', 'net_sales');
        activeCharts.monthly = new Chart(document.getElementById('chartMonthly'), {
            type: 'line',
            data: { 
                labels, 
                datasets: [{ 
                    label: 'ยอดขาย (฿)', 
                    data: values, 
                    tension: .4, 
                    fill: true,
                    borderColor: CHART_COLORS.rose,
                    backgroundColor: CHART_COLORS.pinkLight,
                    pointBackgroundColor: CHART_COLORS.rose
                }] 
            },
            options: { 
                plugins: { legend: { labels: { color: CHART_COLORS.tick } } }, 
                scales: themeScales 
            }
        });
    })();

    // Category (Doughnut)
    (() => {
        const {labels, values} = toXY(categoryData, 'category', 'net_sales');
        activeCharts.category = new Chart(document.getElementById('chartCategory'), {
            type: 'doughnut',
            data: { 
                labels, 
                datasets: [{ 
                    data: values,
                    backgroundColor: CHART_PALETTE,
                    borderColor: getComputedStyle(document.documentElement).getPropertyValue('--card-bg').trim(), // Use card background color
                    borderWidth: 2
                }] 
            },
            options: { 
                plugins: { 
                    legend: { 
                        position: 'bottom', 
                        labels: { color: CHART_COLORS.tick } 
                    } 
                } 
            }
        });
    })();

    // Top products (Bar - Horizontal)
    (() => {
        const labels = topProductsData.map(o => o.product_name);
        const qty = topProductsData.map(o => parseInt(o.qty_sold));
        activeCharts.topProducts = new Chart(document.getElementById('chartTopProducts'), {
            type: 'bar',
            data: { 
                labels, 
                datasets: [{ 
                    label: 'ชิ้นที่ขาย', 
                    data: qty,
                    backgroundColor: CHART_COLORS.pinkMedium
                }] 
            },
            options: {
                indexAxis: 'y',
                plugins: { legend: { labels: { color: CHART_COLORS.tick } } },
                scales: themeScales
            }
        });
    })();

    // Region (Bar)
    (() => {
        const {labels, values} = toXY(regionData, 'region', 'net_sales');
        activeCharts.region = new Chart(document.getElementById('chartRegion'), {
            type: 'bar',
            data: { 
                labels, 
                datasets: [{ 
                    label: 'ยอดขาย (฿)', 
                    data: values,
                    backgroundColor: CHART_COLORS.rose
                }] 
            },
            options: { 
                plugins: { legend: { labels: { color: CHART_COLORS.tick } } }, 
                scales: themeScales
            }
        });
    })();

    // Payment (Pie)
    (() => {
        const {labels, values} = toXY(paymentData, 'payment_method', 'net_sales');
        activeCharts.payment = new Chart(document.getElementById('chartPayment'), {
            type: 'pie',
            data: { 
                labels, 
                datasets: [{ 
                    data: values,
                    backgroundColor: CHART_PALETTE,
                    borderColor: getComputedStyle(document.documentElement).getPropertyValue('--card-bg').trim(),
                    borderWidth: 2
                }] 
            },
            options: { 
                plugins: { 
                    legend: { 
                        position: 'bottom', 
                        labels: { color: CHART_COLORS.tick } 
                    } 
                } 
            }
        });
    })();

    // Hourly (Bar)
    (() => {
        const {labels, values} = toXY(hourlyData, 'hour_of-day', 'net_sales');
        activeCharts.hourly = new Chart(document.getElementById('chartHourly'), {
            type: 'bar',
            data: { 
                labels, 
                datasets: [{ 
                    label: 'ยอดขาย (฿)', 
                    data: values,
                    backgroundColor: CHART_COLORS.purpleAccent
                }] 
            },
            options: { 
                plugins: { legend: { labels: { color: CHART_COLORS.tick } } }, 
                scales: themeScales
            }
        });
    })();

    // New vs Returning (Line)
    (() => {
        const labels = newReturningData.map(o => o.date_key);
        const newC = newReturningData.map(o => parseFloat(o.new_customer_sales));
        const retC = newReturningData.map(o => parseFloat(o.returning_sales));
        activeCharts.newReturning = new Chart(document.getElementById('chartNewReturning'), {
            type: 'line',
            data: { labels,
                datasets: [
                    { 
                        label: 'ลูกค้าใหม่ (฿)', 
                        data: newC, 
                        tension: .4, 
                        fill: false,
                        borderColor: CHART_COLORS.rose,
                        pointBackgroundColor: CHART_COLORS.rose
                    },
                    { 
                        label: 'ลูกค้าเดิม (฿)', 
                        data: retC, 
                        tension: .4, 
                        fill: false,
                        borderColor: CHART_COLORS.purpleAccent,
                        pointBackgroundColor: CHART_COLORS.purpleAccent
                    }
                ]
            },
            options: { 
                plugins: { legend: { labels: { color: CHART_COLORS.tick } } }, 
                scales: themeScales
            }
        });
    })();
}

// --- Theme Toggling Logic ---

const themeToggle = document.getElementById('theme-toggle');
const themeStatus = document.getElementById('theme-status');

function setTheme(isDark) {
    if (isDark) {
        document.body.classList.add('dark-mode');
        themeToggle.checked = true;
        themeStatus.textContent = 'DARK MODE';
        localStorage.setItem('theme', 'dark');
    } else {
        document.body.classList.remove('dark-mode');
        themeToggle.checked = false;
        themeStatus.textContent = 'LIGHT MODE';
        localStorage.setItem('theme', 'light');
    }
    drawCharts(); // Redraw charts after setting theme
}

function loadTheme() {
    const savedTheme = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

    if (savedTheme === 'dark') {
        setTheme(true);
    } else if (savedTheme === 'light') {
        setTheme(false);
    } else if (prefersDark) {
        setTheme(true);
    } else {
        setTheme(false);
    }
}

themeToggle.addEventListener('change', (e) => {
    setTheme(e.target.checked);
});

// Load theme on page load
window.onload = loadTheme;
</script>

</body>
</html>