<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: home.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM books WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$book) {
    header('Location: home.php');
    exit;
}

$is_available   = (strtolower($book['status'] ?? 'available') === 'available');
$cover_url      = !empty($book['image_path']) ? htmlspecialchars($book['image_path']) : '';
$title_letter   = strtoupper(mb_substr($book['title'], 0, 1));
$category       = $book['category'] ?? 'General';

// Copies
$available_copies = (int)($book['available_copies'] ?? ($is_available ? 1 : 0));
$total_copies     = (int)($book['total_copies']     ?? 1);

// Format year published
$year_published = $book['year_published'] ?? $book['published_year'] ?? ($book['publish_year'] ?? 'N/A');

// Description fallback
$description = $book['description'] ?? 'No description available for this book.';

// ISBN / Publisher
$isbn      = $book['isbn']      ?? 'N/A';
$publisher = $book['publisher'] ?? 'N/A';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title><?= htmlspecialchars($book['title']) ?> – HTU Library</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Inter', sans-serif; background: #f4f4f4; min-height: 100vh; }

  /* ===== NAVBAR ===== */
  .navbar {
    background: #fff;
    height: 68px;
    display: flex;
    align-items: center;
    padding: 0 40px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    position: sticky;
    top: 0;
    z-index: 100;
  }
  .navbar-brand {
    display: flex;
    align-items: center;
    gap: 14px;
    text-decoration: none;
  }
  .navbar-brand img { height: 44px; width: 44px; object-fit: contain; }
  .brand-text .university { font-size: 13px; font-weight: 700; color: #8c1515; letter-spacing: 0.3px; }
  .brand-text .library    { font-size: 11px; font-weight: 500; color: #888; }
  .navbar-nav {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-left: auto;
  }
  .navbar-nav a {
    text-decoration: none;
    color: #555;
    font-size: 14px;
    font-weight: 500;
    padding: 8px 16px;
    border-radius: 8px;
    transition: background 0.18s, color 0.18s;
  }
  .navbar-nav a:hover  { background: #fdf2f2; color: #8c1515; }
  .navbar-nav a.active { background: #8c1515; color: #fff; }
  .navbar-nav .btn-logout {
    background: transparent;
    border: 1.5px solid #be3835;
    color: #be3835;
    padding: 7px 18px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.18s, color 0.18s;
  }
  .navbar-nav .btn-logout:hover { background: #be3835; color: #fff; }

  /* ===== BREADCRUMB ===== */
  .breadcrumb {
    padding: 18px 40px;
    font-size: 13px;
    color: #aaa;
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
  }
  .breadcrumb a { color: #888; text-decoration: none; transition: color 0.15s; }
  .breadcrumb a:hover { color: #be3835; }
  .breadcrumb .sep { color: #ccc; }
  .breadcrumb .current { color: #1a1a1a; font-weight: 500; }

  /* ===== MAIN CONTENT ===== */
  .page-content {
    max-width: 1000px;
    margin: 0 auto 60px;
    padding: 0 40px;
    display: flex;
    gap: 40px;
    align-items: flex-start;
  }

  /* ===== LEFT COLUMN ===== */
  .book-left {
    flex: 0 0 260px;
    display: flex;
    flex-direction: column;
    gap: 16px;
  }
  .book-cover-img {
    width: 100%;
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.2);
    display: block;
    object-fit: cover;
    aspect-ratio: 3 / 4;
  }
  .book-cover-placeholder-lg {
    width: 100%;
    aspect-ratio: 3 / 4;
    background: linear-gradient(135deg, #8c1515, #be3835);
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 80px;
    font-weight: 700;
    color: rgba(255,255,255,0.8);
    text-transform: uppercase;
  }

  .avail-badge-large {
    display: block;
    text-align: center;
    padding: 10px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 700;
    letter-spacing: 0.3px;
  }
  .avail-badge-large.available    { background: #d4edda; color: #155724; }
  .avail-badge-large.unavailable  { background: #f8d7da; color: #721c24; }

  .copies-info {
    text-align: center;
    font-size: 13px;
    color: #888;
    font-weight: 500;
  }
  .copies-info strong { color: #1a1a1a; }

  .btn-request {
    display: block;
    width: 100%;
    padding: 14px;
    border-radius: 10px;
    background: linear-gradient(135deg, #8c1515, #be3835);
    color: #fff;
    text-align: center;
    font-size: 15px;
    font-weight: 700;
    text-decoration: none;
    transition: opacity 0.18s, transform 0.15s;
    box-shadow: 0 4px 16px rgba(140,21,21,0.3);
  }
  .btn-request:hover { opacity: 0.88; transform: translateY(-1px); }

  .link-back {
    display: block;
    text-align: center;
    font-size: 13px;
    color: #888;
    text-decoration: none;
    transition: color 0.15s;
  }
  .link-back:hover { color: #be3835; }

  /* ===== RIGHT COLUMN ===== */
  .book-right {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 22px;
  }

  .category-pill {
    display: inline-block;
    background: #fdf2f2;
    color: #be3835;
    border: 1px solid #f5c0c0;
    border-radius: 20px;
    padding: 4px 14px;
    font-size: 12px;
    font-weight: 600;
  }
  .book-title {
    font-size: 28px;
    font-weight: 800;
    color: #1a1a1a;
    line-height: 1.3;
    margin-top: 6px;
  }
  .book-author-label {
    font-size: 16px;
    color: #be3835;
    font-weight: 600;
  }

  .divider {
    height: 1px;
    background: #e8e8e8;
    border: none;
  }

  /* About section */
  .section-heading {
    font-size: 16px;
    font-weight: 700;
    color: #1a1a1a;
    border-left: 4px solid #be3835;
    padding-left: 12px;
    margin-bottom: 12px;
  }
  .book-description {
    font-size: 15px;
    color: #444;
    line-height: 1.75;
  }

  /* Details table */
  .details-table {
    width: 100%;
    border-collapse: collapse;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #f0f0f0;
  }
  .details-table tr:nth-child(even) { background: #fafafa; }
  .details-table tr:nth-child(odd)  { background: #fff; }
  .details-table td {
    padding: 11px 16px;
    font-size: 14px;
  }
  .details-table td:first-child {
    font-weight: 600;
    color: #888;
    width: 38%;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
  }
  .details-table td:last-child {
    color: #1a1a1a;
    font-weight: 500;
  }

  /* Info boxes */
  .info-box {
    padding: 15px 18px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    line-height: 1.5;
    display: flex;
    align-items: flex-start;
    gap: 10px;
  }
  .info-box.green { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
  .info-box.red   { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
  .info-box svg   { flex-shrink: 0; margin-top: 1px; }

  @media (max-width: 768px) {
    .page-content { flex-direction: column; padding: 0 20px; }
    .book-left    { flex: none; width: 100%; max-width: 300px; margin: 0 auto; }
    .breadcrumb   { padding: 16px 20px; }
    .book-title   { font-size: 22px; }
  }
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <a href="home.php" class="navbar-brand">
    <img src="images/htulogo.png" alt="HTU Logo"/>
    <div class="brand-text">
      <div class="university">Holy Trinity University</div>
      <div class="library">Library Management System</div>
    </div>
  </a>
  <div class="navbar-nav">
    <a href="home.php">Home</a>
    <a href="category.php" class="active">Books</a>
    <a href="profile.php">My Profile</a>
    <a href="logout.php" onclick="return confirm('Are you sure you want to log out?');" class="btn-logout">Logout</a>
  </div>
</nav>

<!-- BREADCRUMB -->
<div class="breadcrumb">
  <a href="home.php">Home</a>
  <span class="sep">›</span>
  <a href="category.php?genre=<?= urlencode($category) ?>"><?= htmlspecialchars($category) ?></a>
  <span class="sep">›</span>
  <span class="current"><?= htmlspecialchars($book['title']) ?></span>
</div>

<!-- MAIN -->
<div class="page-content">

  <!-- ====== LEFT COLUMN ====== -->
  <div class="book-left">
    <?php if ($cover_url): ?>
      <img src="<?= $cover_url ?>" alt="<?= htmlspecialchars($book['title']) ?>" class="book-cover-img"/>
    <?php else: ?>
      <div class="book-cover-placeholder-lg"><?= htmlspecialchars($title_letter) ?></div>
    <?php endif; ?>

    <span class="avail-badge-large <?= $is_available ? 'available' : 'unavailable' ?>">
      <?= $is_available ? '✓ Available' : '✗ Not Available' ?>
    </span>

    <p class="copies-info">
      Available copies: <strong><?= $available_copies ?></strong> of <strong><?= $total_copies ?></strong>
    </p>

    <a href="request.php?book_id=<?= (int)$book['id'] ?>" class="btn-request">
      &#43; Request this Book
    </a>

    <a href="category.php?genre=<?= urlencode($category) ?>" class="link-back">
      &#8592; Back to <?= htmlspecialchars($category) ?>
    </a>
  </div>

  <!-- ====== RIGHT COLUMN ====== -->
  <div class="book-right">

    <div>
      <span class="category-pill"><?= htmlspecialchars($category) ?></span>
      <h2 class="book-title"><?= htmlspecialchars($book['title']) ?></h2>
      <p class="book-author-label">by <?= htmlspecialchars($book['author']) ?></p>
    </div>

    <hr class="divider"/>

    <!-- About -->
    <div>
      <h3 class="section-heading">About this Book</h3>
      <p class="book-description"><?= nl2br(htmlspecialchars($description)) ?></p>
    </div>

    <!-- Details Table -->
    <div>
      <h3 class="section-heading">Book Details</h3>
      <table class="details-table">
        <tr>
          <td>ISBN</td>
          <td><?= htmlspecialchars($isbn) ?></td>
        </tr>
        <tr>
          <td>Publisher</td>
          <td><?= htmlspecialchars($publisher) ?></td>
        </tr>
        <tr>
          <td>Year Published</td>
          <td><?= htmlspecialchars((string)$year_published) ?></td>
        </tr>
        <tr>
          <td>Category</td>
          <td><?= htmlspecialchars($category) ?></td>
        </tr>
        <tr>
          <td>Status</td>
          <td>
            <span style="color: <?= $is_available ? '#155724' : '#721c24' ?>; font-weight: 600;">
              <?= $is_available ? 'Available' : 'Not Available' ?>
            </span>
          </td>
        </tr>
      </table>
    </div>

    <!-- Availability info box -->
    <?php if ($is_available): ?>
      <div class="info-box green">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="#155724" viewBox="0 0 16 16">
          <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm3.97-9.03a.75.75 0 0 0-1.08-1.04L7.25 10.6 5.53 8.88a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.07-.02l4.18-4.5z"/>
        </svg>
        <span>This book is <strong>available</strong> for borrowing. Click the button on the left to request it.</span>
      </div>
    <?php else: ?>
      <div class="info-box red">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="#721c24" viewBox="0 0 16 16">
          <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm-.75-4.75a.75.75 0 0 1 1.5 0v.5a.75.75 0 0 1-1.5 0v-.5zm0-6.5a.75.75 0 0 1 1.5 0v4a.75.75 0 0 1-1.5 0v-4z"/>
        </svg>
        <span>This book is <strong>currently not available</strong>. You can still request it and you will be notified when it becomes available.</span>
      </div>
    <?php endif; ?>

  </div><!-- end book-right -->

</div><!-- end page-content -->

</body>
</html>
