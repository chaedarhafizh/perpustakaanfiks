<?php
session_start();
require_once __DIR__ . '/config/db.php';

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Ambil input
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $password = (string)($_POST['password'] ?? '');

  // Validasi sederhana
  if ($name === '') $errors[] = 'Nama wajib diisi.';
  if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid.';
  if ($password === '' || strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';

  // Jika valid: cek email unik, lalu insert
  if (!$errors) {
    try {
      // cek email sudah ada?
      $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
      $stmt->execute([$email]);
      if ($stmt->fetch()) {
        $errors[] = 'Email sudah terdaftar. Silakan login.';
      } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $ins = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "member")');
        $ok = $ins->execute([$name, $email, $hash]);

        if ($ok) {
          $_SESSION['flash_success'] = 'Pendaftaran berhasil. Silakan login.';
          header('Location: login.php');
          exit;
        } else {
          $errors[] = 'Gagal menyimpan ke database.';
        }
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
    <title>Daftar — Perpustakaan Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous" />

    <style>
      .navbar-custom { background: #ff1a1a; }
      .navbar-custom .navbar-brand, .navbar-custom .nav-link { color:#fff; font-weight:600; }
      .auth-wrap { min-height: calc(100vh - 56px); display:grid; place-items:center; padding:2rem 1rem; }
      .auth-card { background:#eee; border-radius:10px; padding:2.25rem; max-width:640px; width:100%; }
      .auth-title { font-weight:800; text-align:center; margin-bottom:1.5rem; }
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
            <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
          </ul>
        </div>
      </div>
    </nav>

    <!-- REGISTER CARD -->
    <main class="auth-wrap">
      <div class="auth-card shadow-sm">
        <h2 class="auth-title">Daftar</h2>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form class="needs-validation" method="POST" novalidate>
          <div class="mb-3">
            <label for="name" class="form-label">Nama</label>
            <input type="text" id="name" name="name" class="form-control form-control-lg" placeholder="Nama lengkap" value="<?= e($name) ?>" required />
            <div class="invalid-feedback">Nama wajib diisi.</div>
          </div>

          <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" class="form-control form-control-lg" placeholder="nama@contoh.com" value="<?= e($email) ?>" required />
            <div class="invalid-feedback">Masukkan email yang valid.</div>
          </div>

          <div class="mb-4">
            <label for="password" class="form-label">Password</label>
            <div class="input-group input-group-lg">
              <input type="password" id="password" name="password" class="form-control" placeholder="" required />
              <button class="btn btn-outline-secondary" type="button" id="togglePw" aria-label="Tampilkan password">
                <span id="eye">👁️</span>
              </button>
              <div class="invalid-feedback">Password wajib diisi.</div>
            </div>
            <div class="form-text">Minimal 6 karakter.</div>
          </div>

          <button type="submit" class="btn btn-brand btn-pill w-100">Daftar</button>

          <p class="text-center mt-3 mb-0 auth-hint">
            Sudah punya akun?
            <a href="login.php" class="fw-bold text-decoration-none">Login</a>
          </p>
        </form>
      </div>
    </main>

    <!-- Bootstrap JS + simple client validation -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script>
      // Validasi bawaan Bootstrap
      (() => {
        const forms = document.querySelectorAll(".needs-validation");
        Array.from(forms).forEach((form) => {
          form.addEventListener("submit", (e) => {
            if (!form.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
            form.classList.add("was-validated");
          }, false);
        });
      })();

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
