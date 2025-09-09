<?php
session_start();
require_once __DIR__ . '/config/db.php';

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Kalau sudah login, langsung ke dashboard
if (!empty($_SESSION['user_id'])) {
  header('Location: dashboard.php'); exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  $password = (string)($_POST['password'] ?? '');

  if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Email tidak valid.';
  }
  if ($password === '') {
    $errors[] = 'Password wajib diisi.';
  }

  if (!$errors) {
    try {
      $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
      $stmt->execute([$email]);
      $user = $stmt->fetch();

      if (!$user || !password_verify($password, $user['password_hash'])) {
        $errors[] = 'Email atau password salah.';
      } else {
        // sukses → set session
        $_SESSION['user_id']   = (int)$user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];

        $_SESSION['flash_success'] = 'Selamat datang, ' . $user['name'] . '!';
        header('Location: dashboard.php'); exit;
      }
    } catch (Throwable $e) {
      $errors[] = 'DB Error: ' . $e->getMessage();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login — Perpustakaan Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous" />

    <style>
      .navbar-custom { background: #ff1a1a; }
      .navbar-custom .nav-link, .navbar-custom .navbar-brand { color:#fff; font-weight:600; }
      .auth-wrap { min-height: calc(100vh - 56px); display:grid; place-items:center; padding:2rem 1rem; }
      .auth-card { background:#eee; border-radius:10px; padding:2.25rem; max-width:640px; width:100%; }
      .auth-title { font-weight:800; letter-spacing:.5px; text-align:center; margin-bottom:1.5rem; }
      .form-label { font-weight:700; }
      .btn-pill { border-radius:9999px; padding:.9rem 1.25rem; font-weight:800; font-size:1.25rem; }
      .btn-brand { background:#1666ff; color:#fff; }
      .btn-brand:hover { background:#1459df; color:#fff; }
      .auth-hint { font-style: italic; }
    </style>
  </head>
  <body>
    <!-- NAV -->
    <nav class="navbar navbar-expand-lg navbar-custom">
      <div class="container">
        <a class="navbar-brand" href="index.php">Perpus</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon" style="filter: invert(1)"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
          <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
            <li class="nav-item"><a class="nav-link" href="perpustakaan.php">Perpustakaan</a></li>
            <li class="nav-item"><a class="nav-link" href="#kontak">kontak</a></li>
            <li class="nav-item"><a class="nav-link active" href="login.php">Login</a></li>
          </ul>
        </div>
      </div>
    </nav>

    <!-- LOGIN CARD -->
    <main class="auth-wrap">
      <div class="auth-card shadow-sm">
        <h2 class="auth-title">LOGIN</h2>

        <?php if (!empty($_SESSION['flash_success'])): ?>
          <div class="alert alert-success"><?php echo e($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form class="needs-validation" method="POST" novalidate>
          <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" class="form-control form-control-lg" placeholder="hadi@mail.com" value="<?= e($email) ?>" required />
            <div class="invalid-feedback">Masukkan email yang valid.</div>
          </div>

          <div class="mb-4">
            <label for="password" class="form-label">Password</label>
            <div class="input-group input-group-lg">
              <input type="password" id="password" name="password" class="form-control" required />
              <button class="btn btn-outline-secondary" type="button" id="togglePw" aria-label="Tampilkan password">
                <span id="eye">👁️</span>
              </button>
              <div class="invalid-feedback">Password wajib diisi.</div>
            </div>
          </div>

          <button type="submit" class="btn btn-brand btn-pill w-100">Login</button>

          <p class="text-center mt-3 mb-0 auth-hint">
            Belum punya akun?
            <a href="daftar.php" class="fw-bold text-decoration-none">Daftar</a>
          </p>
        </form>
      </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script>
      // Validasi Bootstrap
      (() => {
        const forms = document.querySelectorAll(".needs-validation");
        Array.from(forms).forEach((form) => {
          form.addEventListener("submit", (event) => {
            if (!form.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
            form.classList.add("was-validated");
          }, false);
        });
      })();

      // Enter pada password = submit
      document.getElementById("password").addEventListener("keydown", (e) => {
        if (e.key === "Enter") e.target.form.requestSubmit();
      });

      // Tampilkan/sembunyikan password
      const toggle = document.getElementById("togglePw");
      const pw = document.getElementById("password");
      toggle.addEventListener("click", () => {
        const isPwd = pw.type === "password";
        pw.type = isPwd ? "text" : "password";
        document.getElementById("eye").textContent = isPwd ? "🙈" : "👁️";
        toggle.setAttribute("aria-label", isPwd ? "Sembunyikan password" : "Tampilkan password");
      });
    </script>
  </body>
</html>
