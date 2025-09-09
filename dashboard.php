<?php
session_start();
if (empty($_SESSION['user_id'])) {
  header('Location: login.php'); exit;
}

require_once __DIR__ . '/config/db.php';

// Helper
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function image_src(?string $val, string $placeholder): string {
  $val = trim((string)$val);
  if ($val === '') return $placeholder;
  if (filter_var($val, FILTER_VALIDATE_URL)) return $val; // URL eksternal
  $rel = ltrim($val, '/');
  $abs = __DIR__ . '/' . $rel;
  return is_file($abs) ? $rel : $placeholder;            // path lokal relatif
}

// Hapus sederhana: dashboard.php?delete=ID
if (isset($_GET['delete'])) {
  $id = (int) $_GET['delete'];
  if ($id > 0) {
    try {
      // ambil cover untuk menghapus file lokal (kalau ada)
      $stmt = $pdo->prepare("SELECT cover_url FROM books WHERE id=? LIMIT 1");
      $stmt->execute([$id]);
      $row = $stmt->fetch();

      // hapus row
      $del = $pdo->prepare("DELETE FROM books WHERE id=?");
      $ok = $del->execute([$id]);

      // hapus file lokal jika path-nya di assets/uploads
      if ($ok && $row && !empty($row['cover_url'])) {
        $rel = ltrim($row['cover_url'], '/');
        $abs = __DIR__ . '/' . $rel;
        if (strpos($rel, 'assets/uploads/') === 0 && is_file($abs)) {
          @unlink($abs);
        }
      }
      $_SESSION['flash_success'] = $ok ? "Data buku #$id berhasil dihapus." : "Gagal menghapus data.";
      header('Location: dashboard.php');
      exit;
    } catch (Throwable $e) {
      $_SESSION['flash_error'] = 'Error hapus: ' . $e->getMessage();
      header('Location: dashboard.php');
      exit;
    }
  }
}

// Ambil daftar buku milik user yg login
$sql = "SELECT
          b.id, b.title, b.author, b.publish_year, b.cover_url,
          COALESCE(u.name, b.donor_name) AS donor,
          p.name AS publisher,
          c.name AS category
        FROM books b
        LEFT JOIN publishers p ON p.id = b.publisher_id
        LEFT JOIN categories c ON c.id = b.category_id
        LEFT JOIN users u ON u.id = b.contributed_by
        WHERE b.contributed_by = ?
        ORDER BY b.created_at DESC";

$books = [];
try {
  $stmt = $pdo->prepare($sql);
  $stmt->execute([$_SESSION['user_id']]);
  $books = $stmt->fetchAll();
} catch (Throwable $e) {
  $db_error = $e->getMessage();
}

// placeholder gambar kecil
$placeholder = 'https://placehold.co/116x88?text=No+Img'; // 58x44 x2 retina-ish
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard Admin — Perpustakaan Online</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />

    <style>
      .navbar-admin { background: #ff1a1a; }
      .navbar-admin .navbar-brand { color:#fff; font-weight:700; }
      .navbar-admin .btn-logout { color:#fff; font-weight:700; }
      .page-title { font-weight:800; margin:2rem 0 1.25rem; }
      .btn-add { background:#1766ff; color:#fff; border-radius:9999px; font-weight:700; padding:.8rem 1.25rem; }
      .btn-add:hover { background:#1459df; color:#fff; }
      .table thead th { background:#ff1a1a; color:#fff; border-color:#ff1a1a; vertical-align:middle; }
      .table tbody td { vertical-align:middle; }
      .btn-pill { border-radius:9999px; font-weight:700; padding:.3rem .8rem; }
      .thumb { width:58px; height:44px; border-radius:.25rem; background:#e9ecef; display:flex; align-items:center; justify-content:center; border:1px solid #dee2e6; overflow:hidden; }
      .thumb img { width:100%; height:100%; object-fit:cover; display:block; }
    </style>
  </head>
  <body>
    <!-- NAV -->
    <nav class="navbar navbar-expand navbar-admin">
      <div class="container position-relative">
        <a class="navbar-brand active mx-auto" href="/dashboard.php">Dashboard admin</a>
        <a class="btn btn-logout position-absolute end-0" href="logout.php">Logout</a>
      </div>
    </nav>

    <!-- CONTENT -->
    <main class="container">
      <!-- <h1 class="page-title">Selamat Datang, Hadi</h1> -->
      <?php if (!empty($_SESSION['flash_success'])): ?>
        <h1 class="page-title"><?php echo e($_SESSION['flash_success']); ?></h1>
      <?php endif; ?>
      <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger"><?php echo e($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
      <?php endif; ?>
      <?php if (isset($db_error)): ?>
        <div class="alert alert-danger">Gagal memuat data: <?php echo e($db_error); ?></div>
      <?php endif; ?>

      <div class="d-flex justify-content-end mb-3">
        <!-- arahkan ke tambahBuku.php -->
        <a href="tambahBuku.php" class="btn btn-add">+ Tambah Data</a>
      </div>

      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <thead>
            <tr>
              <th style="width: 60px">No.</th>
              <th style="width: 110px">Foto Buku</th>
              <th>Nama Penyumbang</th>
              <th>Judul Buku</th>
              <th>Penulis</th>
              <th>Penerbit</th>
              <th style="width: 120px">Tahun Terbit</th>
              <th>Kategori</th>
              <th style="width: 150px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($books)): ?>
              <tr>
                <td colspan="9" class="text-center text-muted py-4">Belum ada data buku.</td>
              </tr>
            <?php else: ?>
              <?php $no = 1; foreach ($books as $b): ?>
                <?php
                  $src = image_src($b['cover_url'] ?? '', $placeholder);
                  $id  = (int) $b['id'];
                ?>
                <tr>
                  <td><?php echo $no++; ?></td>
                  <td>
                    <div class="thumb">
                      <img src="<?php echo e($src); ?>" alt="cover <?php echo e($b['title'] ?? ''); ?>">
                    </div>
                  </td>
                  <td><?php echo e($b['donor'] ?? '-'); ?></td>
                  <td><?php echo e($b['title'] ?? '-'); ?></td>
                  <td><?php echo e($b['author'] ?? '-'); ?></td>
                  <td><?php echo e($b['publisher'] ?? '-'); ?></td>
                  <td><?php echo e($b['publish_year'] ?? '-'); ?></td>
                  <td><?php echo e($b['category'] ?? '-'); ?></td>
                  <td class="text-nowrap">
                    <a class="btn btn-warning btn-sm btn-pill me-2"
                      href="editBuku.php?id=<?php echo $id; ?>" title="Edit">Edit</a>
                    <a class="btn btn-danger btn-sm btn-pill" href="dashboard.php?delete=<?php echo $id; ?>" onclick="return confirm('Hapus buku ini?')">Hapus</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>
