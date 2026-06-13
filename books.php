<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$db = getDB();
$message = '';

// Handle DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $del_id = (int)($_POST['id'] ?? 0);
    if ($del_id > 0) {
        $stmt = $db->prepare("DELETE FROM books WHERE id = ?");
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        $stmt->close();
        header('Location: books.php?deleted=1');
        exit;
    }
}

// Filters
$search = trim($_GET['search'] ?? '');
$cat    = $_GET['category'] ?? 'All';

// Build WHERE
$where  = [];
$params = [];
$types  = '';

if ($search !== '') {
    $where[]  = "(title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= 'sss';
}

if ($cat !== 'All' && $cat !== '') {
    $where[]  = "category = ?";
    $params[] = $cat;
    $types   .= 's';
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Fetch books
$sql   = "SELECT * FROM books $where_sql ORDER BY id DESC";
$stmt  = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$books_result = $stmt->get_result();
$books = $books_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Metrics
$total_books     = $db->query("SELECT COALESCE(SUM(quantity), 0) AS v FROM books")->fetch_assoc()['v'];
$available_books = $db->query("SELECT COALESCE(SUM(available), 0) AS v FROM books")->fetch_assoc()['v'];
$borrowed_books  = $db->query("SELECT COALESCE(SUM(quantity - available), 0) AS v FROM books")->fetch_assoc()['v'];
$total_titles    = $db->query("SELECT COUNT(*) AS v FROM books")->fetch_assoc()['v'];

$admin_name = $_SESSION['name'] ?? 'Admin';

$categories_list = ['All', 'Fiction', 'Non-Fiction', 'Science', 'History', 'Technology'];

function categoryBadge($cat) {
    $map = [
        'Fiction'     => ['bg' => '#fde8e8', 'color' => '#c0392b'],
        'Non-Fiction' => ['bg' => '#e8f5e9', 'color' => '#27ae60'],
        'Science'     => ['bg' => '#e3f2fd', 'color' => '#1565c0'],
        'History'     => ['bg' => '#fff3e0', 'color' => '#e65100'],
        'Technology'  => ['bg' => '#f3e5f5', 'color' => '#7b1fa2'],
    ];
    $style = $map[$cat] ?? ['bg' => '#f0f0f0', 'color' => '#555'];
    return '<span style="background:' . $style['bg'] . ';color:' . $style['color'] . ';padding:3px 12px;border-radius:20px;font-size:11.5px;font-weight:600;">' . htmlspecialchars($cat) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HTU Library – Books Inventory</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ── Reset & Base ── */
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #f4f5f7;
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* ── Navbar ── */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 40px;
            background: #fff;
            border-bottom: 2px solid #e2e2e2;
            height: 75px;
            width: 100%;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .nav-logo { display: flex; align-items: center; gap: 14px; }
        .logo-img { width: 52px; height: 52px; object-fit: contain; }
        .logo-text h1 { font-size: 20px; font-weight: 700; color: #111; }
        .logo-text p  { font-size: 11.5px; color: #666; font-weight: 500; }
        .nav-right { display: flex; align-items: center; gap: 14px; }
        .welcome-text { font-size: 15px; font-weight: 700; color: #111; }
        .admin-avatar { width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; }
        .admin-avatar svg { width: 32px; height: 32px; fill: #111; }
        .btn-logout {
            display: flex; align-items: center; gap: 8px;
            border: 1px solid #777; border-radius: 20px;
            padding: 6px 16px; color: #111; font-size: 13px; font-weight: 600;
            text-decoration: none; background: #fff; transition: background 0.2s;
        }
        .btn-logout:hover { background: #f5f5f5; }
        .btn-logout svg { width: 17px; height: 17px; fill: #111; }

        /* ── Layout ── */
        .dashboard-layout { display: flex; flex: 1; width: 100%; min-height: calc(100vh - 75px); }

        /* ── Sidebar ── */
        .sidebar-panel {
            width: 250px;
            background: linear-gradient(180deg, #be3835 0%, #8c2321 100%);
            padding: 40px 20px;
            border-top-right-radius: 32px;
            border-bottom-right-radius: 32px;
            margin: 20px 0 20px 15px;
            box-shadow: 2px 4px 10px rgba(0,0,0,0.18);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            align-self: flex-start;
            position: sticky;
            top: 95px;
        }
        .sidebar-nav { display: flex; flex-direction: column; gap: 14px; }
        .nav-item {
            display: block; width: 100%; padding: 11px 18px;
            text-align: center; font-size: 13.5px; font-weight: 600;
            color: #111; background: #ccc; text-decoration: none;
            border-radius: 20px; border: 1px solid #a3a3a3;
            transition: all 0.2s ease;
        }
        .nav-item.active { background: #555; color: #fff; border-color: #333; }
        .nav-item:hover:not(.active) { background: #bebebe; }

        /* ── Main Content ── */
        .main-content-area {
            flex: 1; padding: 32px 38px;
            display: flex; flex-direction: column; gap: 24px;
        }

        /* ── Page Header Row ── */
        .page-header {
            display: flex; align-items: center; justify-content: space-between;
        }
        .page-header h2 {
            font-size: 28px; font-weight: 800; color: #1a1a1a;
        }
        .btn-add-book {
            display: inline-flex; align-items: center; gap: 7px;
            background: linear-gradient(135deg, #8c1515, #be3835);
            color: #fff; text-decoration: none; font-size: 14px; font-weight: 700;
            padding: 10px 22px; border-radius: 10px;
            box-shadow: 0 4px 14px rgba(140,21,21,0.35);
            transition: opacity 0.2s;
        }
        .btn-add-book:hover { opacity: 0.88; }

        /* ── Metrics Row ── */
        .metrics-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
        .metric-card {
            background: #fff; border-radius: 12px; padding: 18px 22px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
            display: flex; align-items: center; gap: 14px;
            border-left: 4px solid transparent;
        }
        .metric-card.red   { border-left-color: #be3835; }
        .metric-card.green { border-left-color: #27ae60; }
        .metric-card.blue  { border-left-color: #1565c0; }
        .metric-card.purple{ border-left-color: #7b1fa2; }
        .metric-icon {
            width: 46px; height: 46px; border-radius: 11px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .metric-icon svg { width: 24px; height: 24px; }
        .metric-icon.red-bg    { background: #fde8e8; } .metric-icon.red-bg svg    { fill: #be3835; }
        .metric-icon.green-bg  { background: #e8f5e9; } .metric-icon.green-bg svg  { fill: #27ae60; }
        .metric-icon.blue-bg   { background: #e3f2fd; } .metric-icon.blue-bg svg   { fill: #1565c0; }
        .metric-icon.purple-bg { background: #f3e5f5; } .metric-icon.purple-bg svg { fill: #7b1fa2; }
        .metric-info .val   { font-size: 26px; font-weight: 800; color: #1a1a1a; line-height: 1; }
        .metric-info .label { font-size: 11.5px; color: #888; font-weight: 600; margin-top: 3px; }

        /* ── Filter Bar ── */
        .filter-bar {
            background: #fff; border-radius: 12px; padding: 18px 24px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
            display: flex; align-items: center; gap: 16px; flex-wrap: wrap;
        }
        .filter-bar input[type="text"] {
            flex: 1; min-width: 200px; padding: 9px 16px;
            border: 1.5px solid #e0e0e0; border-radius: 8px;
            font-size: 13.5px; font-family: 'Inter', sans-serif; color: #333;
            outline: none; transition: border-color 0.2s;
        }
        .filter-bar input[type="text"]:focus { border-color: #be3835; }
        .cat-pills { display: flex; gap: 8px; flex-wrap: wrap; }
        .cat-pill {
            display: inline-block; padding: 6px 16px;
            border-radius: 20px; border: 1.5px solid #ddd;
            font-size: 12.5px; font-weight: 600; color: #555;
            background: #f8f8f8; cursor: pointer;
            text-decoration: none; transition: all 0.18s;
        }
        .cat-pill:hover { border-color: #be3835; color: #be3835; background: #fff5f5; }
        .cat-pill.active { background: #8c1515; color: #fff; border-color: #8c1515; }
        .btn-search {
            padding: 9px 22px; background: linear-gradient(135deg,#8c1515,#be3835);
            color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 700;
            cursor: pointer; font-family: 'Inter', sans-serif; transition: opacity 0.2s;
        }
        .btn-search:hover { opacity: 0.88; }

        /* ── Books Table Card ── */
        .table-card {
            background: #fff; border-radius: 14px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.08); padding: 25px; overflow: hidden;
        }
        .table-card table {
            width: 100%; border-collapse: collapse;
        }
        .table-card thead tr th {
            background: #ebdcdb; padding: 13px 14px;
            font-size: 12.5px; font-weight: 700; color: #333;
            text-align: left; white-space: nowrap;
        }
        .table-card thead tr th:first-child { border-radius: 8px 0 0 8px; }
        .table-card thead tr th:last-child  { border-radius: 0 8px 8px 0; }
        .table-card tbody tr { border-bottom: 1px solid #f0f0f0; transition: background 0.15s; }
        .table-card tbody tr:hover { background: #fafafa; }
        .table-card tbody tr:last-child { border-bottom: none; }
        .table-card td { padding: 14px 14px; vertical-align: middle; font-size: 13.5px; }

        .book-id   { font-family: monospace; font-size: 12px; color: #888; }
        .book-title  { font-size: 14px; font-weight: 700; color: #1a1a1a; display: block; }
        .book-author { font-size: 12px; color: #888; display: block; margin-top: 2px; }

        .badge-status {
            display: inline-block; padding: 4px 12px; border-radius: 20px;
            font-size: 11.5px; font-weight: 700;
        }
        .badge-status.available { background: #e8f5e9; color: #27ae60; }
        .badge-status.out       { background: #fde8e8; color: #c0392b; }

        /* Actions */
        .action-btns { display: flex; align-items: center; gap: 8px; }
        .btn-icon {
            width: 34px; height: 34px; border-radius: 8px; border: none;
            display: inline-flex; align-items: center; justify-content: center;
            cursor: pointer; text-decoration: none; transition: background 0.18s;
        }
        .btn-icon svg { width: 17px; height: 17px; }
        .btn-edit  { background: #fff5f5; }
        .btn-edit  svg { fill: #be3835; }
        .btn-edit:hover  { background: #fde8e8; }
        .btn-del   { background: #fff5f5; }
        .btn-del   svg { fill: #e74c3c; }
        .btn-del:hover   { background: #fde8e8; }

        /* Empty state */
        .empty-state {
            text-align: center; padding: 60px 20px; color: #aaa;
        }
        .empty-state svg { width: 56px; height: 56px; fill: #ddd; margin-bottom: 14px; }
        .empty-state p { font-size: 15px; font-weight: 600; }

        /* Toast */
        .toast {
            position: fixed; bottom: 28px; right: 28px;
            background: #27ae60; color: #fff; padding: 13px 24px;
            border-radius: 10px; font-size: 14px; font-weight: 600;
            box-shadow: 0 4px 18px rgba(0,0,0,0.15); z-index: 9999;
            animation: fadeUp 0.4s ease;
        }
        @keyframes fadeUp { from { opacity:0; transform:translateY(18px); } to { opacity:1; transform:translateY(0); } }
    </style>
</head>
<body>

<!-- ═══ NAVBAR ═══ -->
<header class="navbar">
    <div class="nav-logo">
        <img src="images/htulogo.png" alt="HTU Logo" class="logo-img">
        <div class="logo-text">
            <h1>Holy Trinity University Library</h1>
            <p>Knowledge &amp; Discovery</p>
        </div>
    </div>
    <div class="nav-right">
        <span class="welcome-text">Welcome, <?= htmlspecialchars($admin_name) ?></span>
        <div class="admin-avatar">
            <svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
        </div>
        <a href="logout.php" onclick="return confirm('Are you sure you want to log out?');" class="btn-logout">
            <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
            Logout
        </a>
    </div>
</header>

<!-- ═══ MAIN LAYOUT ═══ -->
<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar-panel">
        <nav class="sidebar-nav">
            <a href="admin.php"          class="nav-item">Dashboard Overview</a>
            <a href="book_request.php"   class="nav-item">Book Request</a>
            <a href="books.php"          class="nav-item active">Books</a>
            <a href="announcements.php"  class="nav-item">Announcements</a>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="main-content-area">

        <!-- Page Header -->
        <div class="page-header">
            <h2>Books Inventory</h2>
            <a href="add_book.php" class="btn-add-book">
                <svg viewBox="0 0 24 24" style="width:18px;height:18px;fill:#fff;"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                Add New Book
            </a>
        </div>

        <!-- Metrics -->
        <div class="metrics-row">
            <div class="metric-card red">
                <div class="metric-icon red-bg">
                    <svg viewBox="0 0 24 24"><path d="M12 11.55C9.64 9.35 6.48 8 3 8v11c3.48 0 6.64 1.35 9 3.55 2.36-2.2 5.52-3.55 9-3.55V8c-3.48 0-6.64 1.35-9 3.55z"/></svg>
                </div>
                <div class="metric-info">
                    <div class="val"><?= number_format($total_books) ?></div>
                    <div class="label">Total Books</div>
                </div>
            </div>
            <div class="metric-card green">
                <div class="metric-icon green-bg">
                    <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
                </div>
                <div class="metric-info">
                    <div class="val"><?= number_format($available_books) ?></div>
                    <div class="label">Available Books</div>
                </div>
            </div>
            <div class="metric-card blue">
                <div class="metric-icon blue-bg">
                    <svg viewBox="0 0 24 24"><path d="M18 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-1 14H7v-2h10v2zm0-4H7v-2h10v2zm0-4H7V6h10v2z"/></svg>
                </div>
                <div class="metric-info">
                    <div class="val"><?= number_format($borrowed_books) ?></div>
                    <div class="label">Borrowed Books</div>
                </div>
            </div>
            <div class="metric-card purple">
                <div class="metric-icon purple-bg">
                    <svg viewBox="0 0 24 24"><path d="M4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6zm16-4H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H8V4h12v12z"/></svg>
                </div>
                <div class="metric-info">
                    <div class="val"><?= number_format($total_titles) ?></div>
                    <div class="label">Total Titles</div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="books.php">
            <div class="filter-bar">
                <input type="text" name="search" placeholder="Search by title, author or ISBN…" value="<?= htmlspecialchars($search) ?>">
                <div class="cat-pills">
                    <?php foreach ($categories_list as $c): ?>
                        <a href="?search=<?= urlencode($search) ?>&category=<?= urlencode($c) ?>"
                           class="cat-pill <?= ($cat === $c) ? 'active' : '' ?>">
                            <?= htmlspecialchars($c) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="category" value="<?= htmlspecialchars($cat) ?>">
                <button type="submit" class="btn-search">Search</button>
            </div>
        </form>

        <!-- Books Table -->
        <div class="table-card">
            <?php if (empty($books)): ?>
                <div class="empty-state">
                    <svg viewBox="0 0 24 24"><path d="M12 11.55C9.64 9.35 6.48 8 3 8v11c3.48 0 6.64 1.35 9 3.55 2.36-2.2 5.52-3.55 9-3.55V8c-3.48 0-6.64 1.35-9 3.55z"/></svg>
                    <p>No books found<?= ($search || $cat !== 'All') ? ' for your filters' : '' ?>.</p>
                </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Book ID</th>
                        <th>Title &amp; Author</th>
                        <th>Category</th>
                        <th>ISBN</th>
                        <th>Qty</th>
                        <th>Available</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($books as $b): ?>
                    <tr>
                        <td><span class="book-id">#<?= $b['id'] ?></span></td>
                        <td>
                            <span class="book-title">
                                <?= htmlspecialchars($b['title']) ?>
                                <?php if (isset($b['is_featured']) && $b['is_featured'] == 1): ?>
                                    <span style="font-size: 11px; padding: 2px 6px; border-radius: 4px; background: #fff2cc; color: #b25900; font-weight: 700; display: inline-block; margin-left: 5px; vertical-align: middle;">Featured</span>
                                <?php endif; ?>
                            </span>
                            <span class="book-author"><?= htmlspecialchars($b['author']) ?></span>
                        </td>
                        <td><?= categoryBadge($b['category'] ?? '') ?></td>
                        <td style="font-size:12.5px;color:#666;"><?= htmlspecialchars($b['isbn'] ?? '—') ?></td>
                        <td style="font-weight:700;text-align:center;"><?= (int)$b['quantity'] ?></td>
                        <td style="font-weight:700;text-align:center;"><?= (int)$b['available'] ?></td>
                        <td>
                            <?php if ((int)$b['available'] > 0): ?>
                                <span class="badge-status available">Available</span>
                            <?php else: ?>
                                <span class="badge-status out">Out of Stock</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-btns">
                                <a href="add_book.php?id=<?= $b['id'] ?>" class="btn-icon btn-edit" title="Edit">
                                    <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zm17.71-10.21a1 1 0 000-1.41l-2.34-2.34a1 1 0 00-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                </a>
                                <form method="POST" action="books.php" style="display:inline;" onsubmit="return confirm('Delete this book? This action cannot be undone.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id"     value="<?= $b['id'] ?>">
                                    <button type="submit" class="btn-icon btn-del" title="Delete">
                                        <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div><!-- /table-card -->

    </main>
</div>

<?php if (isset($_GET['deleted'])): ?>
    <div class="toast" id="toast">Book deleted successfully.</div>
    <script>setTimeout(()=>{ document.getElementById('toast').style.opacity=0; }, 3000);</script>
<?php endif; ?>

</body>
</html>
