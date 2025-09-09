<?php
session_start();
if (empty($_SESSION['user_id'])) {
  $_SESSION['flash_error'] = 'Silakan login terlebih dahulu.';
  header('Location: login.php'); exit;
}

require_once __DIR__ . '/config/db.php';

// ====== PENGATURAN UPLOAD (sederhana) ======
$UPLOAD_DIR_REL = 'assets/uploads';                   // path relatif untuk disimpan di DB & <img src="...">
$UPLOAD_DIR_ABS = __DIR__ . '/' . $UPLOAD_DIR_REL;    // path absolut di server

// Buat folder upload bila belum ada
if (!is_dir($UPLOAD_DIR_ABS)) {
  @mkdir($UPLOAD_DIR_ABS, 0775, true);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Ambil input
  $penyumbang = trim($_POST['penyumbang'] ?? '');
  $penerbit   = trim($_POST['penerbit'] ?? '');
  $tahun      = trim($_POST['tahun'] ?? '');
  $judul      = trim($_POST['judul'] ?? '');
  $kategori   = trim($_POST['kategori'] ?? '');
  $penulis    = trim($_POST['penulis'] ?? '');

  // Validasi dasar
  if ($penyumbang === '') $errors[] = 'Nama penyumbang wajib diisi.';
  if ($penerbit   === '') $errors[] = 'Penerbit wajib diisi.';
  if ($judul      === '') $errors[] = 'Judul wajib diisi.';
  if ($kategori   === '') $errors[] = 'Kategori wajib diisi.';
  if ($penulis    === '') $errors[] = 'Penulis wajib diisi.';
  if ($tahun === '' || !ctype_digit($tahun)) $errors[] = 'Tahun terbit tidak valid.';

  // ===== Upload sederhana =====
  $cover_url = null;

  if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
    $errors[] = 'Wajib upload file foto buku.';
  } else {
    $namaAsli = $_FILES['foto']['name'];
    $tmp      = $_FILES['foto']['tmp_name'];
    $ext      = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
    $allowed  = ['jpg','jpeg','png','gif','webp'];

    if (!in_array($ext, $allowed, true)) {
      $errors[] = 'Format file tidak didukung (jpg, jpeg, png, gif, webp).';
    } else {
      if (!is_dir($UPLOAD_DIR_ABS)) {
        $errors[] = 'Folder belum ada: ' . $UPLOAD_DIR_ABS;
      } elseif (!is_writable($UPLOAD_DIR_ABS)) {
        $errors[] = 'Folder tidak bisa ditulis: ' . $UPLOAD_DIR_ABS;
      } else {
        $namaBaru = 'book_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        $tujuan   = $UPLOAD_DIR_ABS . '/' . $namaBaru;

        if (!is_uploaded_file($tmp)) {
          $errors[] = 'File bukan hasil upload HTTP yang valid.';
        } elseif (!move_uploaded_file($tmp, $tujuan)) {
          $errors[] = 'Gagal menyimpan ke: ' . $tujuan;
        } else {
          // Sukses upload
          $cover_url = $UPLOAD_DIR_REL . '/' . $namaBaru;
        }
      }
    }
  }

  // Jika tidak ada error, simpan ke DB
  if (!$errors) {
    try {
      // 1) Publisher: ambil id atau buat baru
      $stmt = $pdo->prepare("SELECT id FROM publishers WHERE name=? LIMIT 1");
      $stmt->execute([$penerbit]);
      $publisher_id = $stmt->fetchColumn();
      if (!$publisher_id) {
        $stmt = $pdo->prepare("INSERT INTO publishers (name) VALUES (?)");
        $stmt->execute([$penerbit]);
        $publisher_id = $pdo->lastInsertId();
      }

      // 2) Category: ambil id atau buat baru (slug sederhana)
      $stmt = $pdo->prepare("SELECT id FROM categories WHERE name=? LIMIT 1");
      $stmt->execute([$kategori]);
      $category_id = $stmt->fetchColumn();
      if (!$category_id) {
        $slug = strtolower(trim(preg_replace('/\s+/', '-', $kategori)));
        $stmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
        $stmt->execute([$kategori, $slug]);
        $category_id = $pdo->lastInsertId();
      }

      // 3) Insert buku + contributed_by (user yang login)
      $stmt = $pdo->prepare("INSERT INTO books
        (title, author, publisher_id, category_id, publish_year, cover_url, donor_name, stock, contributed_by)
        VALUES (?,?,?,?,?,?,?,1,?)");

      $ok = $stmt->execute([
        $judul, $penulis, $publisher_id, $category_id,
        $tahun, $cover_url, $penyumbang,
        $_SESSION['user_id']   // <— simpan pemilik data
      ]);

      if ($ok) {
        $_SESSION['flash_success'] = "Buku berhasil ditambahkan.";
        header("Location: dashboard.php"); // kembali ke dashboard (hanya data user ini)
        exit;
      } else {
        $errors[] = "Gagal menyimpan ke database.";
      }
    } catch (Throwable $e) {
      $errors[] = "DB Error: " . $e->getMessage();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Tambah Data Buku — Dashboard Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
      .navbar-admin { background: #ff1a1a; }
      .navbar-admin .navbar-brand { color:#fff;font-weight:700; }
      .navbar-admin .btn-logout { color:#fff;font-weight:700; }
      .page-title { font-weight:800;text-align:center;margin:2rem 0 1.25rem; }
      .form-panel { background:#eee;border-radius:10px; }
      .form-label { font-weight:700; }
      .btn-brand { background:#1766ff;color:#fff;border-radius:9999px;font-weight:800;padding:.9rem 1.5rem; }
      .btn-brand:hover { background:#1459df;color:#fff; }
    </style>
  </head>
  <body>
    <!-- NAV -->
    <nav class="navbar navbar-expand navbar-admin">
      <div class="container position-relative">
        <a class="navbar-brand mx-auto" href="/dashboard.php">Dashboard admin</a>
        <a class="btn btn-logout position-absolute end-0" href="index.php">Logout</a>
      </div>
    </nav>

    <!-- CONTENT -->
    <main class="container">
      <h1 class="page-title">Tambah Data Buku</h1>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <?php foreach ($errors as $er): ?>
            <div><?= htmlspecialchars($er) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <section class="form-panel p-4 p-lg-5 mb-5">
        <!-- Form FRONTEND kamu tetap sama -->
        <form class="row g-4 needs-validation" method="POST" enctype="multipart/form-data" novalidate>
          <div class="col-md-6">
            <label class="form-label" for="penyumbang">Nama penyumbang</label>
            <input type="text" name="penyumbang" id="penyumbang" class="form-control form-control-lg" placeholder="Nama penyumbang" required />
            <div class="invalid-feedback">Nama penyumbang wajib diisi.</div>
          </div>

          <div class="col-md-6">
            <label class="form-label" for="penerbit">Penerbit</label>
            <input type="text" name="penerbit" id="penerbit" class="form-control form-control-lg" placeholder="Nama penerbit" required />
            <div class="invalid-feedback">Penerbit wajib diisi.</div>
          </div>

          <div class="col-md-6">
            <label class="form-label" for="foto">Foto Buku</label>
            <input type="file" name="foto" id="foto" class="form-control form-control-lg" accept="image/*" required />
            <div class="invalid-feedback">Upload file gambar.</div>
          </div>

          <div class="col-md-6">
            <label class="form-label" for="tahun">Tahun terbit</label>
            <input type="number" name="tahun" id="tahun" class="form-control form-control-lg" placeholder="2020" min="1000" max="9999" required />
            <div class="invalid-feedback">Masukkan tahun terbit yang valid.</div>
          </div>

          <div class="col-md-6">
            <label class="form-label" for="judul">Judul Buku</label>
            <input type="text" name="judul" id="judul" class="form-control form-control-lg" placeholder="Judul buku" required />
            <div class="invalid-feedback">Judul buku wajib diisi.</div>
          </div>

          <div class="col-md-6">
            <label class="form-label" for="kategori">Kategori</label>
            <input type="text" name="kategori" id="kategori" class="form-control form-control-lg" placeholder="Misal: Programming" required />
            <div class="invalid-feedback">Kategori wajib diisi.</div>
          </div>

          <div class="col-md-6">
            <label class="form-label" for="penulis">Penulis</label>
            <input type="text" name="penulis" id="penulis" class="form-control form-control-lg" placeholder="Nama penulis" required />
            <div class="invalid-feedback">Penulis wajib diisi.</div>
          </div>

          <div class="col-12 d-flex justify-content-end mt-2">
            <button type="submit" class="btn btn-brand">Tambah</button>
          </div>
        </form>
      </section>
    </main>

    <!-- Bootstrap JS + validasi Bootstrap (frontend) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      (() => {
        const forms = document.querySelectorAll(".needs-validation");
        Array.from(forms).forEach((form) => {
          form.addEventListener("submit", (e) => {
            if (!form.checkValidity()) {
              e.preventDefault(); e.stopPropagation();
            }
            form.classList.add("was-validated");
          }, false);
        });
      })();
    </script>
  </body>
</html>
