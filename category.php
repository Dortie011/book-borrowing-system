<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db = getDB();

$genre  = $_GET['genre']  ?? 'All';
$search = $_GET['search'] ?? '';
$sort   = $_GET['sort']   ?? 'title_asc';

$order_by = ($sort === 'title_desc') ? 'b.title DESC' : 'b.title ASC';

// Build query dynamically
$params      = [];
$types       = '';
$conditions  = [];

if ($genre !== 'All' && $genre !== '') {
    $conditions[] = 'b.category = ?';
    $params[]     = $genre;
    $types       .= 's';
}
if ($search !== '') {
    $like = '%' . $search . '%';
    $conditions[] = '(b.title LIKE ? OR b.author LIKE ?)';
    $params[]  = $like;
    $params[]  = $like;
    $types    .= 'ss';
}

$where_clause = count($conditions) > 0 ? 'WHERE ' . implode(' AND ', $conditions) : '';
$sql = "SELECT * FROM books b $where_clause ORDER BY $order_by";

$stmt = $db->prepare($sql);
if (count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$books  = [];
while ($row = $result->fetch_assoc()) {
    $books[] = $row;
}
$stmt->close();

$total_books = count($books);

$genre_labels = [
    'All'         => 'All Books',
    'Fiction'     => 'Fiction Books',
    'Non-Fiction' => 'Non-Fiction Books',
    'Science'     => 'Science Books',
    'History'     => 'History Books',
    'Technology'  => 'Technology Books',
];
$page_title = $genre_labels[$genre] ?? htmlspecialchars($genre) . ' Books';

$categories = ['All', 'Fiction', 'Non-Fiction', 'Science', 'History', 'Technology'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title><?= $page_title ?> – HTU Library</title>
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
    cursor: pointer;
    text-decoration: none;
    transition: background 0.18s, color 0.18s;
  }
  .navbar-nav .btn-logout:hover { background: #be3835; color: #fff; }

  /* ===== PAGE HEADER ===== */
  .page-header {
    padding: 40px 40px 20px;
  }
  .page-header h2 {
    font-size: 26px;
    font-weight: 800;
    color: #1a1a1a;
    margin-bottom: 4px;
  }
  .page-header p {
    font-size: 14px;
    color: #888;
    font-weight: 400;
  }
  .page-header p strong { color: #be3835; }

  /* ===== FILTER BAR ===== */
  .filter-bar {
    background: #fff;
    border-radius: 12px;
    padding: 20px 30px;
    margin: 0 40px 30px;
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    align-items: center;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
  }
  .search-wrap {
    position: relative;
    flex: 1;
    min-width: 200px;
  }
  .search-wrap svg {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #aaa;
  }
  .search-wrap input {
    width: 100%;
    border: 1.5px solid #e5e5e5;
    border-radius: 9px;
    padding: 10px 14px 10px 38px;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    color: #1a1a1a;
    outline: none;
    transition: border-color 0.18s;
    background: #fafafa;
  }
  .search-wrap input:focus { border-color: #be3835; background: #fff; }

  .category-pills {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
  }
  .category-pills a {
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    padding: 7px 16px;
    border-radius: 20px;
    background: #eee;
    color: #666;
    transition: background 0.18s, color 0.18s;
    white-space: nowrap;
  }
  .category-pills a:hover { background: #ddd; color: #333; }
  .category-pills a.pill-active { background: #8c1515; color: #fff; }

  .sort-select {
    border: 1.5px solid #e5e5e5;
    border-radius: 9px;
    padding: 10px 14px;
    font-size: 13px;
    font-family: 'Inter', sans-serif;
    color: #555;
    background: #fafafa;
    cursor: pointer;
    outline: none;
    transition: border-color 0.18s;
  }
  .sort-select:focus { border-color: #be3835; }

  /* ===== BOOKS GRID ===== */
  .books-section { padding: 0 40px 60px; }
  .books-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 20px;
  }

  .book-card {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    cursor: pointer;
    text-decoration: none;
    display: block;
    transition: transform 0.2s, box-shadow 0.2s;
  }
  .book-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.14);
  }

  .book-cover {
    width: 100%;
    height: 240px;
    object-fit: cover;
    display: block;
  }
  .book-cover-placeholder {
    width: 100%;
    height: 240px;
    background: linear-gradient(135deg, #8c1515, #be3835);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 48px;
    font-weight: 700;
    color: rgba(255,255,255,0.85);
    letter-spacing: 2px;
    text-transform: uppercase;
  }
  .book-body {
    padding: 15px;
  }
  .book-body h5 {
    font-size: 14px;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 5px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-height: 1.4;
    min-height: 40px;
  }
  .book-body .book-author {
    font-size: 12px;
    color: #888;
    margin-bottom: 10px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .status-badge {
    display: inline-block;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 10px;
  }
  .status-available    { background: #d4edda; color: #155724; }
  .status-unavailable  { background: #f8d7da; color: #721c24; }

  /* ===== EMPTY STATE ===== */
  .empty-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 80px 20px;
    color: #aaa;
  }
  .empty-state svg { display: block; margin: 0 auto 20px; }
  .empty-state h4 { font-size: 18px; font-weight: 600; color: #bbb; margin-bottom: 6px; }
  .empty-state p  { font-size: 14px; }

  @media (max-width: 768px) {
    .page-header, .books-section { padding-left: 20px; padding-right: 20px; }
    .filter-bar { margin: 0 20px 24px; padding: 16px 20px; }
    .books-grid { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 14px; }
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

<!-- PAGE HEADER -->
<div class="page-header">
  <h2><?= htmlspecialchars($page_title) ?></h2>
  <p><strong><?= number_format($total_books) ?></strong> book<?= $total_books !== 1 ? 's' : '' ?> found</p>
</div>

<!-- FILTER BAR -->
<form method="GET" action="category.php" id="filterForm">
  <div class="filter-bar">
    <!-- Search -->
    <div class="search-wrap">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.099zm-5.242 1.1a5.5 5.5 0 1 1 0-11 5.5 5.5 0 0 1 0 11z"/>
      </svg>
      <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by title or author..." onchange="this.form.submit()"/>
    </div>

    <!-- Category Pills -->
    <div class="category-pills">
      <?php foreach ($categories as $cat): ?>
        <?php
          $pill_url = 'category.php?genre=' . urlencode($cat);
          if ($search !== '') $pill_url .= '&search=' . urlencode($search);
          if ($sort !== 'title_asc') $pill_url .= '&sort=' . urlencode($sort);
          $is_active = ($genre === $cat) || ($cat === 'All' && ($genre === '' || $genre === 'All'));
        ?>
        <a href="<?= $pill_url ?>" class="<?= $is_active ? 'pill-active' : '' ?>"><?= htmlspecialchars($cat) ?></a>
      <?php endforeach; ?>
    </div>

    <!-- Sort -->
    <select name="sort" class="sort-select" onchange="this.form.submit()">
      <option value="title_asc"  <?= $sort === 'title_asc'  ? 'selected' : '' ?>>Title A–Z</option>
      <option value="title_desc" <?= $sort === 'title_desc' ? 'selected' : '' ?>>Title Z–A</option>
    </select>

    <!-- Keep genre in form -->
    <input type="hidden" name="genre" value="<?= htmlspecialchars($genre) ?>"/>
  </div>
</form>

<!-- BOOKS GRID -->
<div class="books-section">
  <div class="books-grid">
    <?php if (empty($books)): ?>
      <div class="empty-state">
        <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="#ccc" viewBox="0 0 16 16">
          <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.099zm-5.242 1.1a5.5 5.5 0 1 1 0-11 5.5 5.5 0 0 1 0 11z"/>
        </svg>
        <h4>No books found</h4>
        <p>Try adjusting your search or browse a different category.</p>
      </div>
    <?php else: ?>
      <?php foreach ($books as $book):
        $is_available = (strtolower($book['status'] ?? 'available') === 'available');
        $cover_url    = !empty($book['image_path']) ? htmlspecialchars($book['image_path']) : '';
        $title_letter = strtoupper(mb_substr($book['title'], 0, 1));
      ?>
      <a href="book_detail.php?id=<?= (int)$book['id'] ?>" class="book-card">
        <?php if ($cover_url): ?>
          <img src="<?= $cover_url ?>" alt="<?= htmlspecialchars($book['title']) ?>" class="book-cover" loading="lazy"/>
        <?php else: ?>
          <div class="book-cover-placeholder"><?= htmlspecialchars($title_letter) ?></div>
        <?php endif; ?>
        <div class="book-body">
          <h5><?= htmlspecialchars($book['title']) ?></h5>
          <p class="book-author"><?= htmlspecialchars($book['author']) ?></p>
          <span class="status-badge <?= $is_available ? 'status-available' : 'status-unavailable' ?>">
            <?= $is_available ? 'Available' : 'Not Available' ?>
          </span>
        </div>
      </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

</body>
</html>
