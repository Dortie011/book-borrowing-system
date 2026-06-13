<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$db = getDB();

// ── Handle POST actions ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        if ($action === 'approve') {
            // Get the book_id first
            $stmt = $db->prepare("SELECT book_id FROM requests WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $upd = $db->prepare("UPDATE requests SET status='Approved' WHERE id = ?");
            $upd->bind_param("i", $id);
            $upd->execute();
            $upd->close();

            if ($row) {
                $decr = $db->prepare("UPDATE books SET available = available - 1 WHERE id = ? AND available > 0");
                $decr->bind_param("i", $row['book_id']);
                $decr->execute();
                $decr->close();
            }
        } elseif ($action === 'reject') {
            $upd = $db->prepare("UPDATE requests SET status='Rejected' WHERE id = ?");
            $upd->bind_param("i", $id);
            $upd->execute();
            $upd->close();
        }
    }
    // Redirect to avoid form re-submission
    header('Location: book_request.php' . (isset($_GET['filter']) ? '?filter='.$_GET['filter'] : ''));
    exit;
}

// ── Metrics ──────────────────────────────────────────────────────────────────
$totalReqs    = ($res = $db->query("SELECT COUNT(*) FROM requests")) ? ($res->fetch_row()[0] ?? 0) : 0;
$pendingCount = ($res = $db->query("SELECT COUNT(*) FROM requests WHERE status='Pending'")) ? ($res->fetch_row()[0] ?? 0) : 0;
$approvedCount= ($res = $db->query("SELECT COUNT(*) FROM requests WHERE status='Approved'")) ? ($res->fetch_row()[0] ?? 0) : 0;
$rejectedCount= ($res = $db->query("SELECT COUNT(*) FROM requests WHERE status='Rejected'")) ? ($res->fetch_row()[0] ?? 0) : 0;

// ── Filter & Search ───────────────────────────────────────────────────────────
$filter = $_GET['filter'] ?? 'All';
$search = trim($_GET['search'] ?? '');
$allowedFilters = ['All', 'Pending', 'Approved', 'Rejected'];
if (!in_array($filter, $allowedFilters)) $filter = 'All';

$sql    = "SELECT r.*, u.fullname, u.student_id AS sid, b.title AS book_title
           FROM requests r
           JOIN users u ON r.user_id = u.id
           JOIN books b ON r.book_id = b.id
           WHERE 1=1";
$params = [];
$types  = "";

if ($filter !== 'All') {
    $sql .= " AND r.status = ?";
    $params[] = $filter;
    $types .= "s";
}
if ($search !== '') {
    $sql .= " AND (u.fullname LIKE ? OR b.title LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $types .= "ss";
}
$sql .= " ORDER BY r.request_date DESC";

$stmt = $db->prepare($sql);
if (count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$requests = [];
if ($result = $stmt->get_result()) {
    $requests = $result->fetch_all(MYSQLI_ASSOC);
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Book Requests – HTU Library Admin</title>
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

  /* ── NAVBAR ── */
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
    z-index: 200;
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

  /* ── LAYOUT ── */
  .dashboard-layout { display: flex; flex: 1; min-height: calc(100vh - 75px); }

  /* ── SIDEBAR ── */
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

  /* ── MAIN CONTENT ── */
  .main-content { flex: 1; padding: 30px 35px; overflow-y: auto; }
  .page-header h2 { font-size: 24px; font-weight: 800; color: #1a1a1a; }
  .page-header p { font-size: 14px; color: #777; margin-top: 4px; }

  /* ── METRIC MINI-CARDS ── */
  .mini-metrics {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-top: 24px;
  }
  .mini-card {
    background: #fff;
    border-radius: 12px;
    padding: 15px 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
    border-left: 4px solid #aaa;
    display: flex;
    flex-direction: column;
    gap: 4px;
  }
  .mini-card.total   { border-left-color: #7b1fa2; }
  .mini-card.pending { border-left-color: #f9a825; }
  .mini-card.approved{ border-left-color: #2e7d32; }
  .mini-card.rejected{ border-left-color: #c62828; }
  .mini-card-number { font-size: 22px; font-weight: 800; color: #1a1a1a; }
  .mini-card-label  { font-size: 12px; color: #888; font-weight: 500; }

  /* ── FILTER BAR ── */
  .filter-bar {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 22px 0;
  }
  .filter-bar form { display: flex; gap: 15px; flex: 1; }
  .search-input {
    flex: 1;
    padding: 10px 16px;
    border: 1.5px solid #e0e0e0;
    border-radius: 10px;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    background: #fff;
    color: #1a1a1a;
    transition: border-color .2s;
    outline: none;
  }
  .search-input:focus { border-color: #8c1515; }
  .search-btn {
    padding: 10px 20px;
    background: #8c1515;
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: background .2s;
  }
  .search-btn:hover { background: #be3835; }
  .filter-pills {
    display: flex;
    gap: 8px;
  }
  .filter-pills a {
    padding: 9px 18px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    border: 1.5px solid #e0e0e0;
    background: #fff;
    color: #555;
    transition: all .2s;
  }
  .filter-pills a.active { background: #8c1515; color: #fff; border-color: #8c1515; }
  .filter-pills a:hover:not(.active) { background: #f0f0f0; }

  /* ── TABLE CARD ── */
  .table-card {
    background: #fff;
    border-radius: 14px;
    padding: 25px 30px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.07);
  }
  .table-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
  }
  .table-card-header h3 { font-size: 17px; font-weight: 700; }
  .result-count { font-size: 13px; color: #888; }
  .req-table { width: 100%; border-collapse: collapse; }
  .req-table thead th {
    background: #f9f9f9;
    font-size: 11.5px;
    text-transform: uppercase;
    color: #888;
    padding: 12px 14px;
    text-align: left;
    font-weight: 600;
    letter-spacing: .5px;
  }
  .req-table tbody td {
    padding: 13px 14px;
    border-bottom: 1px solid #f0f0f0;
    font-size: 13.5px;
    color: #2a2a2a;
    vertical-align: middle;
  }
  .req-table tbody tr:last-child td { border-bottom: none; }
  .req-table tbody tr:hover { background: #fafafa; }
  .req-id { font-family: monospace; font-size: 12.5px; color: #666; }

  /* Badges */
  .badge { display: inline-block; border-radius: 20px; padding: 4px 12px; font-size: 11px; font-weight: 700; }
  .badge-pending  { background: #fff3cd; color: #856404; }
  .badge-approved { background: #d4edda; color: #155724; }
  .badge-rejected { background: #f8d7da; color: #721c24; }

  /* Action buttons */
  .actions { display: flex; gap: 8px; align-items: center; }
  .btn-action {
    width: 32px; height: 32px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    transition: opacity .2s, transform .1s;
    flex-shrink: 0;
  }
  .btn-action:hover:not(:disabled) { opacity: .8; transform: scale(1.08); }
  .btn-action:disabled { opacity: .35; cursor: not-allowed; }
  .btn-view     { background: #e3f2fd; color: #1565c0; }
  .btn-approve  { background: #d4edda; color: #155724; }
  .btn-reject   { background: #f8d7da; color: #721c24; }
  .btn-action svg { width: 16px; height: 16px; }

  /* Empty state */
  .empty-state {
    text-align: center;
    padding: 50px 20px;
    color: #bbb;
  }
  .empty-state svg { width: 52px; height: 52px; margin-bottom: 12px; opacity: .4; }
  .empty-state p { font-size: 14px; }

  /* ── MODAL ── */
  .modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: 500;
    align-items: center;
    justify-content: center;
  }
  .modal-overlay.open { display: flex; }
  .modal {
    background: #fff;
    border-radius: 18px;
    padding: 32px 36px;
    width: 520px;
    max-width: 95vw;
    box-shadow: 0 8px 40px rgba(0,0,0,0.18);
    position: relative;
    animation: modalIn .2s ease;
  }
  @keyframes modalIn { from { transform: scale(.95); opacity: 0; } to { transform: scale(1); opacity: 1; } }
  .modal-close {
    position: absolute; top: 16px; right: 18px;
    background: none; border: none; cursor: pointer;
    font-size: 22px; color: #888; line-height: 1;
  }
  .modal-close:hover { color: #333; }
  .modal h3 { font-size: 18px; font-weight: 700; margin-bottom: 20px; color: #1a1a1a; }
  .modal-row {
    display: flex; gap: 12px; margin-bottom: 12px; font-size: 14px;
  }
  .modal-row .label { color: #888; font-weight: 600; min-width: 130px; }
  .modal-row .value { color: #1a1a1a; }
</style>
</head>
<body>

<!-- NAVBAR -->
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

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <nav>
      <a href="admin.php"         class="inactive">Dashboard Overview</a>
      <a href="book_request.php"  class="active">Book Request</a>
      <a href="books.php"         class="inactive">Books</a>
      <a href="announcements.php" class="inactive">Announcements</a>
    </nav>
  </aside>

  <!-- MAIN -->
  <main class="main-content">
    <div class="page-header">
      <h2>Book Requests</h2>
      <p>Review, approve, or reject student borrow requests.</p>
    </div>

    <!-- MINI METRICS -->
    <div class="mini-metrics">
      <div class="mini-card total">
        <div class="mini-card-number"><?= number_format((int)$totalReqs) ?></div>
        <div class="mini-card-label">Total Requests</div>
      </div>
      <div class="mini-card pending">
        <div class="mini-card-number"><?= number_format((int)$pendingCount) ?></div>
        <div class="mini-card-label">Pending</div>
      </div>
      <div class="mini-card approved">
        <div class="mini-card-number"><?= number_format((int)$approvedCount) ?></div>
        <div class="mini-card-label">Approved</div>
      </div>
      <div class="mini-card rejected">
        <div class="mini-card-number"><?= number_format((int)$rejectedCount) ?></div>
        <div class="mini-card-label">Rejected</div>
      </div>
    </div>

    <!-- FILTER BAR -->
    <div class="filter-bar">
      <form method="GET" action="book_request.php">
        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>"/>
        <input
          type="text"
          name="search"
          class="search-input"
          placeholder="Search by student name or book title..."
          value="<?= htmlspecialchars($search) ?>"
        />
        <button type="submit" class="search-btn">Search</button>
      </form>
      <div class="filter-pills">
        <?php foreach (['All', 'Pending', 'Approved', 'Rejected'] as $f): ?>
        <a href="book_request.php?filter=<?= $f ?><?= $search ? '&search='.urlencode($search) : '' ?>"
           class="<?= $filter === $f ? 'active' : '' ?>"><?= $f ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- TABLE CARD -->
    <div class="table-card">
      <div class="table-card-header">
        <h3>All Requests</h3>
        <span class="result-count"><?= count($requests) ?> result<?= count($requests) !== 1 ? 's' : '' ?></span>
      </div>

      <?php if (empty($requests)): ?>
      <div class="empty-state">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <p>No requests found<?= $search ? ' for "<strong>'.htmlspecialchars($search).'</strong>"' : '' ?>.</p>
      </div>
      <?php else: ?>
      <table class="req-table">
        <thead>
          <tr>
            <th>Request ID</th>
            <th>Student</th>
            <th>Student ID</th>
            <th>Book Title</th>
            <th>Borrow Date</th>
            <th>Return Date</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $req):
            $isPending  = $req['status'] === 'Pending';
            $badgeClass = 'badge-pending';
            if ($req['status'] === 'Approved') $badgeClass = 'badge-approved';
            elseif ($req['status'] === 'Rejected') $badgeClass = 'badge-rejected';
            $shortId      = strtoupper(substr((string)$req['id'], -6));
            $borrowDate   = $req['request_date'] ? date('M d, Y', strtotime($req['request_date'])) : '—';
            $returnDate   = !empty($req['return_date']) ? date('M d, Y', strtotime($req['return_date'])) : '—';
            $modalId      = 'modal-' . $req['id'];
          ?>
          <tr>
            <td><span class="req-id">#<?= htmlspecialchars($shortId) ?></span></td>
            <td><?= htmlspecialchars($req['fullname']) ?></td>
            <td><?= htmlspecialchars($req['sid']) ?></td>
            <td><?= htmlspecialchars($req['book_title']) ?></td>
            <td><?= $borrowDate ?></td>
            <td><?= $returnDate ?></td>
            <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($req['status']) ?></span></td>
            <td>
              <div class="actions">
                <!-- View -->
                <button type="button" class="btn-action btn-view"
                        onclick="openModal('<?= $modalId ?>')"
                        title="View details">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                    <circle cx="12" cy="12" r="3"/>
                  </svg>
                </button>

                <!-- Approve -->
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action" value="approve"/>
                  <input type="hidden" name="id" value="<?= $req['id'] ?>"/>
                  <button type="submit" class="btn-action btn-approve"
                          <?= !$isPending ? 'disabled' : '' ?>
                          title="Approve"
                          <?= $isPending ? 'onclick="return confirm(\'Approve this request?\')"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="20 6 9 17 4 12"/>
                    </svg>
                  </button>
                </form>

                <!-- Reject -->
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action" value="reject"/>
                  <input type="hidden" name="id" value="<?= $req['id'] ?>"/>
                  <button type="submit" class="btn-action btn-reject"
                          <?= !$isPending ? 'disabled' : '' ?>
                          title="Reject"
                          <?= $isPending ? 'onclick="return confirm(\'Reject this request?\')"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                      <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                  </button>
                </form>
              </div>

              <!-- DETAIL MODAL -->
              <div class="modal-overlay" id="<?= $modalId ?>">
                <div class="modal">
                  <button class="modal-close" onclick="closeModal('<?= $modalId ?>')">&times;</button>
                  <h3>Request Details</h3>
                  <div class="modal-row">
                    <span class="label">Request ID</span>
                    <span class="value" style="font-family:monospace;">#<?= htmlspecialchars($shortId) ?></span>
                  </div>
                  <div class="modal-row">
                    <span class="label">Student Name</span>
                    <span class="value"><?= htmlspecialchars($req['fullname']) ?></span>
                  </div>
                  <div class="modal-row">
                    <span class="label">Student ID</span>
                    <span class="value"><?= htmlspecialchars($req['sid']) ?></span>
                  </div>
                  <div class="modal-row">
                    <span class="label">Book Title</span>
                    <span class="value"><?= htmlspecialchars($req['book_title']) ?></span>
                  </div>
                  <div class="modal-row">
                    <span class="label">Borrow Date</span>
                    <span class="value"><?= $borrowDate ?></span>
                  </div>
                  <div class="modal-row">
                    <span class="label">Return Date</span>
                    <span class="value"><?= $returnDate ?></span>
                  </div>
                  <div class="modal-row">
                    <span class="label">Status</span>
                    <span class="value"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($req['status']) ?></span></span>
                  </div>
                </div>
              </div>

            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

  </main>
</div>

<script>
  function openModal(id) {
    document.getElementById(id).classList.add('open');
  }
  function closeModal(id) {
    document.getElementById(id).classList.remove('open');
  }
  // Close on backdrop click
  document.querySelectorAll('.modal-overlay').forEach(function(overlay) {
    overlay.addEventListener('click', function(e) {
      if (e.target === overlay) overlay.classList.remove('open');
    });
  });
</script>

</body>
</html>

