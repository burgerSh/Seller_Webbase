<?php require __DIR__ . '/config_mysqli.php'; require __DIR__ . '/csrf.php'; ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    /* CSS Variables for Light Mode (Sakura Theme) */
    :root {
      --body-bg: #fdf6f8; /* Very light pink/cream base */
      --body-text: #333333;
      --card-bg: #ffffff;
      --card-border: #f9d8e5; /* Soft Sakura Border */
      --text-accent: #e91e63; /* Deep Sakura Pink for Header */
      --primary-color: #ff80ab; /* Medium Sakura Pink for Button */
      --primary-hover: #e91e63; /* Deep Pink on hover */
      --alert-bg: #f8d7da;
      --alert-text: #721c24;
    }

    /* CSS Variables for Dark Mode (Midnight Sakura Theme) */
    body.dark-mode {
      --body-bg: #1a1a2e; /* Deep Charcoal/Midnight */
      --body-text: #fcfcfc; /* Near White */
      --card-bg: #2c2c44; /* Darker Card Background */
      --card-border: #4e4e6d;
      --text-accent: #f48fb1; /* Bright Sakura Accent */
      --primary-color: #f48fb1; /* Bright Sakura Accent for Button */
      --primary-hover: #ffcdd2;
      --alert-bg: #5a3c48;
      --alert-text: #ffebf0;
    }
    
    /* General Styling */
    body { 
        min-height: 100vh; 
        display:flex; 
        align-items:center;
        background: var(--body-bg);
        color: var(--body-text);
        transition: background 0.3s, color 0.3s;
    }
    .login-card { 
        max-width: 420px; 
        width: 100%; 
    }
    .card {
        background: var(--card-bg);
        border: 1px solid var(--card-border);
        border-radius: 1rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        transition: background 0.3s, border-color 0.3s;
    }
    
    /* Accent and Button Styling */
    .h4 {
        color: var(--text-accent);
        font-weight: 700;
    }
    .text-muted, .form-label, .small {
        color: var(--body-text) !important;
        opacity: 0.8;
    }
    .text-decoration-none {
        color: var(--text-accent) !important;
    }

    /* Custom Button Style */
    .btn-primary {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
        font-weight: 600;
        transition: background-color 0.2s, border-color 0.2s, color 0.2s;
    }
    .btn-primary:hover, .btn-primary:focus, .btn-primary:active {
        background-color: var(--primary-hover);
        border-color: var(--primary-hover);
        color: var(--body-text); /* Ensure readable text on light hover in dark mode */
        box-shadow: none;
    }
    
    /* Alert Styling for both themes */
    .alert-danger {
        background-color: var(--alert-bg);
        color: var(--alert-text);
        border-color: var(--alert-text);
    }
  </style>
</head>
<body>
  <main class="container d-flex justify-content-center">
    <div class="card shadow-sm login-card p-3 p-md-4">
      <div class="card-body">
        <h1 class="h4 mb-3 text-center">ยินดีตอนรับ 👋</h1>

        <?php if (!empty($_SESSION['flash'])): ?>
          <div class="alert alert-danger py-2"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>

        <form method="post" action="login_process.php" novalidate>
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email" placeholder="you@example.com" required>
          </div>
          <div class="mb-2">
            <label class="form-label d-flex justify-content-between" for="password">
              <span>Password</span>
              <a href="#" class="small text-decoration-none" onclick="alert('Ask admin to reset 🙂');return false;">Forgot?</a>
            </label>
            <input class="form-control" type="password" id="password" name="password" placeholder="••••••••" required>
          </div>
          <div class="d-grid mt-3">
            <button class="btn btn-primary" type="submit">Sign in</button>
          </div>
        </form>

        <p class="text-center text-muted mt-3 mb-0 small">Demo only — do not use weak passwords.</p>
      </div>
    </div>
  </main>
  
  <script>
    // Load theme setting from localStorage to ensure consistency
    function loadTheme() {
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            document.body.classList.add('dark-mode');
        } else {
            document.body.classList.remove('dark-mode');
        }
    }

    // Load theme on page load
    window.onload = loadTheme;
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>