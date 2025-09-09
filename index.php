<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Perpustakaan Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous" />
    <style>
      .navbar-custom {
        background-color: #ff1a1a;
      }

      .navbar-custom .nav-link,
      .navbar-custom .navbar-brand {
        color: #fff;
        font-weight: 600;
      }
      .navbar-custom .nav-link:hover,
      .navbar-custom .nav-link:focus {
        opacity: 0.85;
      }

      /* Hero */
      .hero {
        min-height: calc(100vh - 56px);
        display: grid;
        align-items: center;
        padding-top: 2rem;
        padding-bottom: 2rem;
      }
      .hero .kicker {
        font-size: clamp(1.25rem, 1.5vw + 1rem, 1.75rem);
        font-weight: 700;
        letter-spacing: 0.2px;
        color: #111;
      }
      .hero .title {
        font-size: clamp(2rem, 4vw + 1rem, 3.25rem);
        font-weight: 800;
        line-height: 1.1;
        color: #111;
        text-shadow: 0 2px 0 rgba(0, 0, 0, 0.15);
      }
      .hero .title .accent {
        color: #f1c40f;
        text-shadow: 0 2px 0 rgba(0, 0, 0, 0.08);
      }
      .hero .tagline {
        font-style: italic;
        font-size: 1.1rem;
        color: #222;
        opacity: 0.85;
      }

      .book-illust {
        max-width: 520px;
        width: 100%;
        height: auto;
        filter: drop-shadow(0 12px 8px rgba(0, 0, 0, 0.15));
      }

      @media (max-width: 991.98px) {
        .hero {
          text-align: center;
        }
      }
    </style>
  </head>
  <body>
    <!-- NAV -->
    <nav class="navbar navbar-expand-lg navbar-custom">
      <div class="container">
        <a class="navbar-brand" href="index.html">Perpus</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon" style="filter: invert(1)"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
          <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
            <li class="nav-item"><a class="nav-link" href="perpustakaan.php">Perpustakaan</a></li>
            <li class="nav-item"><a class="nav-link" href="#kontak">kontak</a></li>
            <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
          </ul>
        </div>
      </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
      <div class="container">
        <div class="row align-items-center gy-5">
          <div class="col-lg-6">
            <p class="kicker mb-2">Selamat datang di</p>
            <h1 class="title mb-3">Perpustakaan <span class="accent">Online</span></h1>
            <p class="tagline mb-0">“Buku adalah jendela ilmu”</p>
          </div>

          <div class="col-lg-6 text-center">
            <img src="assets/book.png" alt="Ilustrasi tumpukan buku" class="book-illust img-fluid" />
          </div>
        </div>
      </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  </body>
</html>
