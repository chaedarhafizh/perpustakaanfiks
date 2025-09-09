<?php
// perpustakaan.php (dinamis)
session_start();
require_once __DIR__ . '/config/db.php';

// Helper kecil
function e($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }

// Terima URL eksternal ATAU path lokal (assets/uploads/...)
function image_src(?string $value, string $placeholder) : string {
  $value = trim((string)$value);
  if ($value === '') return $placeholder;

  // Jika valid URL http/https -> pakai langsung
  if (filter_var($value, FILTER_VALIDATE_URL)) return $value;

  // Jika path relatif lokal -> cek file fisik
  $rel = ltrim($value, '/');                       // buang leading slash
  $abs = __DIR__ . '/' . $rel;                     // path absolut di server
  if (is_file($abs)) return $rel;                  // kembalikan path relatif untuk <img src="">
  return $placeholder;                             // fallback
}

// Query buku
$sql = "SELECT
          b.id, b.title, b.author, b.publish_year, b.cover_url,
          COALESCE(u.name, b.donor_name) AS donor,
          p.name AS publisher,
          c.name AS category
        FROM books b
        LEFT JOIN publishers p ON p.id = b.publisher_id
        LEFT JOIN categories c ON c.id = b.category_id
        LEFT JOIN users u ON u.id = b.contributed_by
        ORDER BY b.created_at DESC";
$books = [];
try {
  $books = $pdo->query($sql)->fetchAll();
} catch (Throwable $e) {
  $db_error = $e->getMessage();
}

// Placeholder cover (kalau tidak ada gambar)
$placeholder_cover = 'https://placehold.co/720x540/svg?text=Cover+Buku';
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Daftar Buku — Perpustakaan Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous" />

    <style>
      .navbar-custom { background-color: #ff1a1a; }
      .navbar-custom .navbar-brand, .navbar-custom .nav-link { color: #fff; font-weight: 600; }
      .book-card { border: 0; box-shadow: 0 10px 18px rgba(0,0,0,.08); }
      .book-card .card-title { font-weight: 800; font-size: 1.6rem; line-height: 1.2; }
      .book-meta { color: #333; opacity: .9; }
      .book-footer { font-size: .9rem; color: #333; opacity: .9; }
      .page-title { margin-top: 2rem; margin-bottom: 2rem; font-weight: 800; }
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
            <li class="nav-item"><a class="nav-link active" href="perpustakaan.php">Perpustakaan</a></li>
            <li class="nav-item"><a class="nav-link" href="#kontak">kontak</a></li>
            <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
          </ul>
        </div>
      </div>
    </nav>

    <!-- CONTENT -->
    <main class="py-3">
      <div class="container">
        <h1 class="text-center page-title">Daftar Buku</h1>

        <?php if (isset($db_error)): ?>
          <div class="alert alert-danger">Terjadi kesalahan mengambil data: <?php echo e($db_error); ?></div>
        <?php endif; ?>

        <?php if (empty($books)): ?>
          <div class="text-center text-muted py-5">
            <div class="mb-2">Belum ada buku di perpustakaan.</div>
            <a class="btn btn-danger" href="tambahBuku.php">+ Tambah Buku</a>
          </div>
        <?php else: ?>
          <div class="row g-4">
            <?php foreach ($books as $b): ?>
              <?php
                $cover     = image_src($b['cover_url'] ?? '', $placeholder_cover);
                $title     = $b['title'] ?? '';
                $author    = $b['author'] ?? '';
                $year      = $b['publish_year'] ?? '';
                $publisher = $b['publisher'] ?? '-';
                $donor     = $b['donor'] ?? '-';
              ?>
              <!-- Card Perpustakaan -->
              <div class="col-12 col-md-6 col-lg-4">
                <div class="card book-card h-100">
                  <img src="<?php echo e($cover); ?>" 
                      class="card-img-top w-100 d-block" 
                      alt="Sampul buku <?php echo e($title); ?>" 
                      style="height:220px; object-fit:cover;" />
                  <div class="card-body">
                    <h3 class="card-title mb-1"><?php echo e($title); ?></h3>
                    <div class="book-meta mb-2">
                      <?php echo e($author); ?><?php echo $year ? ' ('.e($year).')' : ''; ?>
                    </div>
                    <div class="small">Penerbit: <strong><?php echo e($publisher); ?></strong></div>
                  </div>
                  <div class="card-footer bg-white text-center book-footer">
                    Penyumbang: <strong><?php echo e($donor ?: '-'); ?></strong>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  </body>
</html>
