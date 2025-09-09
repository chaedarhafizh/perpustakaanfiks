<?php
session_start();
if (empty($_SESSION['user_id'])) {
  $_SESSION['flash_error'] = 'Silakan login terlebih dahulu.';
  header('Location: login.php'); exit;
}

require_once __DIR__ . '/config/db.php';

// Helper kecil
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Konfigurasi upload sederhana
$UPLOAD_DIR_REL = 'assets/uploads';
$UPLOAD_DIR_ABS = __DIR__ . '/' . $UPLOAD_DIR_REL;
if (!is_dir($UPLOAD_DIR_ABS)) { @mkdir($UPLOAD_DIR_ABS, 0775, true); }

// Ambil ID buku
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
  $_SESSION['flash_error'] = 'Parameter ID tidak valid.';
  header('Location: dashboard.php'); exit;
}

// Ambil data awal buku (join untuk nama penerbit/kategori)
$sql = "SELECT b.*, 
               COALESCE(u.name, b.donor_name) AS donor,
               p.name AS publisher_name,
               c.name AS category_name
        FROM books b
        LEFT JOIN publishers p ON p.id = b.publisher_id
        LEFT JOIN categories c ON c.id = b.category_id
        LEFT JOIN users u ON u.id = b.contributed_by
        WHERE b.id = ? LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
  $_SESSION['flash_error'] = "Data buku #$id tidak ditemukan.";
  header('Location: dashboard.php'); exit;
}

// Inisialisasi nilai form
$penyumbang = $book['donor_name'] ?? '';
$penerbit   = $book['publisher_name'] ?? '';
$tahun      = $book['publish_year'] ?? '';
$judul      = $book['title'] ?? '';
$kategori   = $book['category_name'] ?? '';
$penulis    = $book['author'] ?? '';
$old_cover  = $book['cover_url'] ?? '';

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

  // Upload foto (OPSIONAL): kalau tidak diisi, pakai foto lama
  $cover_url = $old_cover;
  if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
    $namaAsli = $_FILES['foto']['name'];
    $tmp      = $_FILES['foto']['tmp_name'];
    $ext      = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
    $allowed  = ['jpg','jpeg','png','gif','webp'];

    if (!in_array($ext, $allowed, true)) {
      $errors[] = 'Format file tidak didukung (jpg, jpeg, png, gif, webp).';
    } else {
      if (!is_writable($UPLOAD_DIR_ABS)) {
        $errors[] = 'Folder upload tidak bisa ditulis: ' . $UPLOAD_DIR_ABS;
      } else {
        $namaBaru = 'book_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        $tujuan   = $UPLOAD_DIR_ABS . '/' . $namaBaru;

        if (!is_uploaded_file($tmp) || !move_uploaded_file($tmp, $tujuan)) {
          $errors[] = 'Gagal menyimpan file upload.';
        } else {
          // sukses upload → set cover_url baru
          $cover_url = $UPLOAD_DIR_REL . '/' . $namaBaru;

          // hapus file lama jika lokal di assets/uploads
          $rel = ltrim((string)$old_cover, '/');
          $abs = __DIR__ . '/' . $rel;
          if ($old_cover && strpos($rel, 'assets/uploads/') === 0 && is_file($abs)) {
            @unlink($abs);
          }
        }
      }
    }
  }

  // Jika valid → simpan
  if (!$errors) {
    // get-or-create publisher
    $stmt = $pdo->prepare("SELECT id FROM publishers WHERE name=? LIMIT 1");
    $stmt->execute([$penerbit]);
    $publisher_id = $stmt->fetchColumn();
    if (!$publisher_id) {
      $stmt = $pdo->prepare("INSERT INTO publishers (name) VALUES (?)");
      $stmt->execute([$penerbit]);
      $publisher_id = $pdo->lastInsertId();
    }

    // get-or-create category (slug sederhana)
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name=? LIMIT 1");
    $stmt->execute([$kategori]);
    $category_id = $stmt->fetchColumn();
    if (!$category_id) {
      $slug = strtolower(trim(preg_replace('/\s+/', '-', $kategori)));
      $stmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
      $stmt->execute([$kategori, $slug]);
      $category_id = $pdo->lastInsertId();
    }

    // UPDATE buku
    $stmt = $pdo->prepare("UPDATE books
                           SET title=?, author=?, publisher_id=?, category_id=?,
                               publish_year=?, cover_url=?, donor_name=?
                           WHERE id=?");
    $ok = $stmt->execute([
      $judul, $penulis, $publisher_id, $category_id,
      $tahun, $cover_url, $penyumbang,
      $id
    ]);

    if ($ok) {
      $_SESSION['flash_success'] = "Buku #$id berhasil diperbarui.";
      header('Location: dashboard.php'); exit;
    } else {
      $errors[] = 'Gagal menyimpan perubahan ke database.';
    }
  }
}

// Helper cover untuk preview (URL eksternal atau path lokal)
function image_src(?string $val, string $placeholder): string {
  $val = trim((string)$val);
  if ($val === '') return $placeholder;
  if (filter_var($val, FILTER_VALIDATE_URL)) return $val;
  $rel = ltrim($val, '/'); $abs = __DIR__ . '/' . $rel;
  return is_file($abs) ? $rel : $placeholder;
}

$preview = image_src($old_cover, 'https://placehold.co/600x400?text=Cover+Buku');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Edit Data Buku — Dashboard Admin</title>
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
    .img-preview { max-width: 100%; height: auto; border-radius: .5rem; border: 1px solid #dee2e6; }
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

  <main class="container">
    <h1 class="page-title">Edit Data Buku</h1>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <section class="form-panel p-4 p-lg-5 mb-5">
      <form class="row g-4 needs-validation" method="POST" enctype="multipart/form-data" novalidate>
        <!-- Preview cover saat ini -->
        <div class="col-12">
          <label class="form-label d-block">Cover saat ini</label>
          <img src="<?= e($preview) ?>" alt="Cover saat ini" class="img-preview mb-3">
        </div>

        <div class="col-md-6">
          <label class="form-label" for="penyumbang">Nama penyumbang</label>
          <input type="text" name="penyumbang" id="penyumbang" class="form-control form-control-lg"
                 value="<?= e($penyumbang) ?>" required />
          <div class="invalid-feedback">Nama penyumbang wajib diisi.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label" for="penerbit">Penerbit</label>
          <input type="text" name="penerbit" id="penerbit" class="form-control form-control-lg"
                 value="<?= e($penerbit) ?>" required />
          <div class="invalid-feedback">Penerbit wajib diisi.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label" for="foto">Ganti Foto (opsional)</label>
          <input type="file" name="foto" id="foto" class="form-control form-control-lg" accept="image/*" />
          <div class="form-text">Biarkan kosong jika tidak ingin mengganti.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label" for="tahun">Tahun terbit</label>
          <input type="number" name="tahun" id="tahun" class="form-control form-control-lg"
                 value="<?= e($tahun) ?>" min="1000" max="9999" required />
          <div class="invalid-feedback">Masukkan tahun terbit yang valid.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label" for="judul">Judul Buku</label>
          <input type="text" name="judul" id="judul" class="form-control form-control-lg"
                 value="<?= e($judul) ?>" required />
          <div class="invalid-feedback">Judul buku wajib diisi.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label" for="kategori">Kategori</label>
          <input type="text" name="kategori" id="kategori" class="form-control form-control-lg"
                 value="<?= e($kategori) ?>" required />
          <div class="invalid-feedback">Kategori wajib diisi.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label" for="penulis">Penulis</label>
          <input type="text" name="penulis" id="penulis" class="form-control form-control-lg"
                 value="<?= e($penulis) ?>" required />
          <div class="invalid-feedback">Penulis wajib diisi.</div>
        </div>

        <div class="col-12 d-flex justify-content-end mt-2">
          <button type="submit" class="btn me-3 fw-bold px-4 btn-danger"><a style="text-decoration: none; color: white;" href="/fullstack-nsp/dashboard.php">Batal</a></button>
          <button type="submit" class="btn btn-brand">Simpan</button>
        </div>
      </form>
    </section>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    (() => {
      const forms = document.querySelectorAll(".needs-validation");
      Array.from(forms).forEach((form) => {
        form.addEventListener("submit", (e) => {
          if (!form.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
          form.classList.add("was-validated");
        }, false);
      });
    })();
  </script>
</body>
</html>
