<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$db = getDB();

// Metrics
$totalBooks = ($res = $db->query("SELECT SUM(quantity) FROM books")) ? ($res->fetch_row()[0] ?? 0) : 0;
$activeStudents = ($res = $db->query("SELECT COUNT(*) FROM users WHERE role='student'")) ? ($res->fetch_row()[0] ?? 0) : 0;
$pendingReqs = ($res = $db->query("SELECT COUNT(*) FROM requests WHERE status='Pending'")) ? ($res->fetch_row()[0] ?? 0) : 0;
$booksBorrowed = ($res = $db->query("SELECT COUNT(*) FROM requests WHERE status='Approved'")) ? ($res->fetch_row()[0] ?? 0) : 0;

// Recent Requests
$recentStmt = $db->query(
    "SELECT r.id, u.fullname, u.student_id, b.title, r.request_date, r.status
     FROM requests r
     JOIN users u ON r.user_id = u.id
     JOIN books b ON r.book_id = b.id
     ORDER BY r.request_date DESC
     LIMIT 5"
);
$recentRequests = [];
if ($recentStmt) {
    $recentRequests = $recentStmt->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Admin Dashboard - HTU Library</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Inter', sans-serif;
    background: #f5f5f5;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    color: #1a1a1a;
  }
  .navbar {
    background: #fff;
    height: 75px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 40px;
    border-bottom: 2px solid #e2e2e2;
    position: sticky;
    top: 0;
    z-index: 100;
    flex-shrink: 0;
  }
  .navbar-left { display: flex; align-items: center; gap: 14px; }
  .navbar-left img { width: 52px; height: 52px; object-fit: contain; }
  .navbar-left h1 { font-size: 17px; font-weight: 700; color: #8c1515; line-height: 1.2; }
  .navbar-left p { font-size: 11.5px; color: #888; }
  .navbar-right { display: flex; align-items: center; gap: 14px; }
  .navbar-right .welcome-text { font-size: 18px; font-weight: 700; }
  .avatar { width: 32px; height: 32px; color: #555; }
  .logout-btn {
    text-decoration: none; color: #111; border: 1px solid #777;
    border-radius: 20px; padding: 6px 16px; font-size: 13px; font-weight: 500;
    transition: background .2s, color .2s;
  }
  .logout-btn:hover { background: #8c1515; color: #fff; border-color: #8c1515; }
  .dashboard-layout { display: flex; flex: 1; min-height: calc(100vh - 75px); }
  .sidebar {
    width: 240px;
    background: linear-gradient(180deg, #be3835 0%, #8c2321 100%);
    border-top-right-radius: 28px;
    border-bottom-right-radius: 28px;
    margin: 20px 0 20px 15px;
    padding: 35px 15px;
    box-shadow: 2px 4px 10px rgba(0,0,0,0.15);
    display: flex; flex-direction: column; flex-shrink: 0;
    align-self: flex-start; position: sticky; top: 95px;
  }
  .sidebar nav { display: flex; flex-direction: column; gap: 12px; }
  .sidebar nav a {
    display: block; padding: 11px 18px; text-align: center;
    font-size: 13.5px; font-weight: 600; border-radius: 20px;
    text-decoration: none; transition: background .2s, color .2s;
  }
  .sidebar nav a.active { background: #4a4a4a; color: #fff; border: 1.5px solid #333; }
  .sidebar nav a.inactive { background: #ddd; color: #111; border: 1px solid #aaa; }
  .sidebar nav a.inactive:hover { background: #c9c9c9; }
  .main-content { flex: 1; padding: 30px 35px; overflow-y: auto; }
  .page-header h2 { font-size: 24px; font-weight: 800; color: #1a1a1a; }
  .page-header p { font-size: 14px; color: #777; margin-top: 4px; }
  .metrics-grid {
    display: grid; grid-template-columns: repeat(4, 1fr);
    gap: 20px; margin-top: 24px;
  }
  .metric-card {
    background: #fff; border-radius: 14px; padding: 22px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.07);
    display: flex; align-items: center; gap: 18px;
  }
  .metric-icon {
    width: 52px; height: 52px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
  }
  .metric-icon svg { width: 26px; height: 26px; }
  .metric-info { flex: 1; }
  .metric-number { font-size: 26px; font-weight: 800; color: #1a1a1a; line-height: 1; }
  .metric-label { font-size: 12.5px; color: #777; margin-top: 4px; font-weight: 500; }
  .metric-sub { font-size: 11px; margin-top: 6px; font-weight: 600; color: #2e7d32; }
  .recent-card {
    background: #fff; border-radius: 14px; padding: 25px 30px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.07); margin-top: 30px;
  }
  .recent-card h3 { font-size: 18px; font-weight: 700; color: #1a1a1a; margin-bottom: 20px; }
  .requests-table { width: 100%; border-collapse: collapse; }
  .requests-table thead th {
    background: #f9f9f9; font-size: 12px; text-transform: uppercase;
    color: #888; padding: 12px 16px; text-align: left; font-weight: 600; letter-spacing: .5px;
  }
  .requests-table tbody td {
    padding: 14px 16px; border-bottom: 1px solid #f0f0f0; font-size: 14px; color: #2a2a2a;
  }
  .requests-table tbody tr:last-child td { border-bottom: none; }
  .requests-table tbody tr:hover { background: #fafafa; }
  .req-id { font-family: monospace; font-size: 13px; color: #666; }
  .badge { display: inline-block; border-radius: 20px; padding: 4px 12px; font-size: 11px; font-weight: 700; }
  .badge-pending  { background: #fff3cd; color: #856404; }
  .badge-approved { background: #d4edda; color: #155724; }
  .badge-rejected { background: #f8d7da; color: #721c24; }
</style>
</head>
<body>

<nav class="navbar">
  <div class="navbar-left">
    <img src="images/htulogo.png" alt="HTU Logo"/>
    <div>
      <h1>Holy Trinity University Library</h1>
      <p>Knowledge &amp; Discovery</p>
    </div>
  </div>
  <div class="navbar-right">
    <span class="welcome-text">Welcome, Admin</span>
    <svg class="avatar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="12" cy="8" r="4"/>
      <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
    </svg>
    <a href="logout.php" onclick="return confirm('Are you sure you want to log out?');" class="logout-btn">Logout</a>
  </div>
</nav>

<div class="dashboard-layout">

  <aside class="sidebar">
    <nav>
      <a href="admin.php"         class="active">Dashboard Overview</a>
      <a href="book_request.php"  class="inactive">Book Request</a>
      <a href="books.php"         class="inactive">Books</a>
      <a href="announcements.php" class="inactive">Announcements</a>
    </nav>
  </aside>

  <main class="main-content">
    <div class="page-header">
      <h2>Dashboard Overview</h2>
      <p>Welcome back! Here's what's happening today.</p>
    </div>

    <div class="metrics-grid">

      <!-- Total Books -->
      <div class="metric-card">
        <div class="metric-icon" style="background:#fde8e8;">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" stroke="#be3835" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" stroke="#be3835" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
        <div class="metric-info">
          <div class="metric-number"><?= number_format((int)$totalBooks) ?></div>
          <div class="metric-label">Total Books</div>
          <div class="metric-sub">+120 this month</div>
        </div>
      </div>

      <!-- Active Students -->
      <div class="metric-card">
        <div class="metric-icon" style="background:#e8f5e9;">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="#2e7d32" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="9" cy="7" r="4" stroke="#2e7d32" stroke-width="2"/>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87" stroke="#2e7d32" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M16 3.13a4 4 0 0 1 0 7.75" stroke="#2e7d32" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
        <div class="metric-info">
          <div class="metric-number"><?= number_format((int)$activeStudents) ?></div>
          <div class="metric-label">Active Students</div>
          <div class="metric-sub">+45 this week</div>
        </div>
      </div>

      <!-- Pending Requests -->
      <div class="metric-card">
        <div class="metric-icon" style="background:#fffde7;">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="#f9a825" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <polyline points="14 2 14 8 20 8" stroke="#f9a825" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <line x1="16" y1="13" x2="8" y2="13" stroke="#f9a825" stroke-width="2" stroke-linecap="round"/>
            <line x1="16" y1="17" x2="8" y2="17" stroke="#f9a825" stroke-width="2" stroke-linecap="round"/>
          </svg>
        </div>
        <div class="metric-info">
          <div class="metric-number"><?= number_format((int)$pendingReqs) ?></div>
          <div class="metric-label">Pending Requests</div>
          <div class="metric-sub" style="color:#f9a825;">5 today</div>
        </div>
      </div>

      <!-- Books Borrowed -->
      <div class="metric-card">
        <div class="metric-icon" style="background:#e3f2fd;">
          <svg viewBox="0 0 24 24" fill="none">
            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" stroke="#1565c0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
        <div class="metric-info">
          <div class="metric-number"><?= number_format((int)$booksBorrowed) ?></div>
          <div class="metric-label">Books Borrowed</div>
          <div class="metric-sub" style="color:#1565c0;">+12% from last month</div>
        </div>
      </div>

    </div>

    <!-- RECENT REQUESTS -->
    <div class="recent-card">
      <h3>Recent Book Requests</h3>
      <table class="requests-table">
        <thead>
          <tr>
            <th>Request ID</th>
            <th>Student</th>
            <th>Student ID</th>
            <th>Book Title</th>
            <th>Date</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentRequests)): ?>
          <tr>
            <td colspan="6" style="text-align:center;color:#aaa;padding:30px 0;font-size:14px;">No requests found.</td>
          </tr>
          <?php else: ?>
          <?php foreach ($recentRequests as $req):
            $badgeClass = 'badge-pending';
            if ($req['status'] === 'Approved') $badgeClass = 'badge-approved';
            elseif ($req['status'] === 'Rejected') $badgeClass = 'badge-rejected';
            $shortId = strtoupper(substr((string)$req['id'], -6));
            $dateFormatted = date('M d, Y', strtotime($req['request_date']));
          ?>
          <tr>
            <td><span class="req-id">#<?= htmlspecialchars($shortId) ?></span></td>
            <td><?= htmlspecialchars($req['fullname']) ?></td>
            <td><?= htmlspecialchars($req['student_id']) ?></td>
            <td><?= htmlspecialchars($req['title']) ?></td>
            <td><?= $dateFormatted ?></td>
            <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($req['status']) ?></span></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </main>
</div>

</body>
</html>

