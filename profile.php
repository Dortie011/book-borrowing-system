<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header('Location: login.php');
    exit;
}

$db = getDB();
$user_id = $_SESSION['user_id'];

// Handle profile update
$success_msg = '';
$error_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $contact  = trim($_POST['contact'] ?? '');
    $address  = trim($_POST['address'] ?? '');

    if ($fullname === '' || $email === '') {
        $error_msg = 'Full Name and Email are required.';
    } else {
        $stmt = $db->prepare("UPDATE users SET fullname=?, email=?, contact=?, address=? WHERE id=?");
        $stmt->bind_param("ssssi", $fullname, $email, $contact, $address, $user_id);
        if ($stmt->execute()) {
            $success_msg = 'Profile updated successfully!';
        } else {
            $error_msg = 'Failed to update profile. Please try again.';
        }
        $stmt->close();
    }
}

// Fetch user info
$stmt = $db->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Initials (up to 2)
$initials = '';
$name_parts = explode(' ', trim($user['fullname']));
foreach ($name_parts as $part) {
    if ($part !== '') $initials .= strtoupper($part[0]);
    if (strlen($initials) >= 2) break;
}
if ($initials === '') $initials = '?';

// Format dates
function format_date_long($date_str) {
    if (!$date_str) return 'N/A';
    $ts = strtotime($date_str);
    return $ts ? date('F d, Y', $ts) : 'N/A';
}
function format_date_month_year($date_str) {
    if (!$date_str) return 'N/A';
    $ts = strtotime($date_str);
    return $ts ? date('F Y', $ts) : 'N/A';
}

// Borrowed books
$stmt2 = $db->prepare("SELECT r.*, b.title, b.author, b.category FROM requests r JOIN books b ON r.book_id = b.id WHERE r.user_id=? ORDER BY r.request_date DESC");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$borrowed_result = $stmt2->get_result();
$borrowed_books = [];
while ($row = $borrowed_result->fetch_assoc()) {
    $borrowed_books[] = $row;
}
$stmt2->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>My Profile – HTU Library</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Inter', sans-serif; background: #f0f0f0; min-height: 100vh; }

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
  .brand-text { line-height: 1.15; }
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
  .navbar-nav a:hover   { background: #fdf2f2; color: #8c1515; }
  .navbar-nav a.active  { background: #8c1515; color: #fff; }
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

  /* ===== MAIN CONTENT ===== */
  .page-wrapper {
    max-width: 900px;
    margin: 40px auto;
    padding: 0 20px;
  }

  /* ===== ALERT MESSAGES ===== */
  .alert {
    padding: 14px 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 14px;
    font-weight: 500;
  }
  .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
  .alert-error   { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

  /* ===== PROFILE HEADER CARD ===== */
  .profile-header {
    background: #fff;
    border-radius: 16px;
    padding: 35px 40px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    display: flex;
    align-items: center;
    gap: 30px;
  }
  .avatar-circle {
    width: 100px;
    height: 100px;
    background: linear-gradient(135deg, #8c1515, #be3835);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 36px;
    font-weight: 700;
    color: #fff;
    flex-shrink: 0;
    letter-spacing: 2px;
  }
  .profile-header-info { flex: 1; }
  .profile-header-info h2 {
    font-size: 24px;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 4px;
  }
  .profile-header-info .student-id {
    font-size: 15px;
    color: #888;
    margin-bottom: 10px;
  }
  .role-badge {
    display: inline-block;
    background: #fdf2f2;
    color: #be3835;
    border: 1px solid #f5c0c0;
    border-radius: 20px;
    padding: 4px 14px;
    font-size: 12px;
    font-weight: 600;
  }
  .btn-edit {
    background: #fff;
    border: 1.5px solid #be3835;
    color: #be3835;
    border-radius: 8px;
    padding: 10px 24px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.18s, color 0.18s;
    white-space: nowrap;
    flex-shrink: 0;
  }
  .btn-edit:hover { background: #be3835; color: #fff; }

  /* ===== INFO CARD ===== */
  .info-card {
    background: #fff;
    border-radius: 16px;
    padding: 35px 40px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    margin-top: 20px;
  }
  .info-card h3 {
    font-size: 16px;
    font-weight: 700;
    color: #1a1a1a;
    border-left: 4px solid #be3835;
    padding-left: 12px;
    margin-bottom: 24px;
  }
  .info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 40px;
  }
  .info-item {
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
  }
  .info-item .label {
    font-size: 11px;
    text-transform: uppercase;
    color: #888;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
  }
  .info-item .value {
    font-size: 15px;
    color: #1a1a1a;
    font-weight: 500;
  }

  /* ===== BORROWED BOOKS CARD ===== */
  .books-table-wrapper { overflow-x: auto; }
  table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
  }
  table thead tr {
    background: #fafafa;
    border-bottom: 2px solid #f0f0f0;
  }
  table th {
    text-align: left;
    padding: 12px 14px;
    font-size: 12px;
    font-weight: 600;
    color: #888;
    text-transform: uppercase;
    letter-spacing: 0.4px;
  }
  table td {
    padding: 14px;
    border-bottom: 1px solid #f5f5f5;
    color: #333;
    vertical-align: middle;
  }
  table tbody tr:hover { background: #fafafa; }

  /* Status badges */
  .badge {
    display: inline-block;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    padding: 4px 12px;
  }
  .badge-pending  { background: #fff3cd; color: #856404; }
  .badge-approved { background: #d4edda; color: #155724; }
  .badge-rejected { background: #f8d7da; color: #721c24; }
  .badge-returned { background: #d1ecf1; color: #0c5460; }

  .empty-state {
    text-align: center;
    padding: 40px;
    color: #aaa;
    font-size: 15px;
  }

  /* ===== MODAL ===== */
  .modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 999;
    align-items: center;
    justify-content: center;
  }
  .modal-overlay.active { display: flex; }
  .modal-card {
    background: #fff;
    border-radius: 16px;
    padding: 40px;
    width: 100%;
    max-width: 520px;
    position: relative;
    box-shadow: 0 20px 60px rgba(0,0,0,0.25);
    animation: fadeUp 0.22s ease;
  }
  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
  }
  .modal-card h3 {
    font-size: 20px;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 24px;
    border-left: 4px solid #be3835;
    padding-left: 12px;
  }
  .modal-close {
    position: absolute;
    top: 18px;
    right: 20px;
    background: none;
    border: none;
    font-size: 22px;
    color: #aaa;
    cursor: pointer;
    line-height: 1;
    transition: color 0.15s;
  }
  .modal-close:hover { color: #333; }
  .form-group { margin-bottom: 18px; }
  .form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #555;
    margin-bottom: 6px;
  }
  .form-group input,
  .form-group textarea {
    width: 100%;
    border: 1.5px solid #e0e0e0;
    border-radius: 9px;
    padding: 11px 14px;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    color: #1a1a1a;
    transition: border-color 0.18s;
    outline: none;
    background: #fafafa;
  }
  .form-group input:focus,
  .form-group textarea:focus { border-color: #be3835; background: #fff; }
  .form-group textarea { resize: vertical; min-height: 80px; }
  .modal-actions {
    display: flex;
    gap: 12px;
    margin-top: 24px;
  }
  .btn-save {
    flex: 1;
    padding: 13px;
    border: none;
    border-radius: 10px;
    background: linear-gradient(135deg, #8c1515, #be3835);
    color: #fff;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: opacity 0.18s;
  }
  .btn-save:hover { opacity: 0.88; }
  .btn-cancel {
    flex: 1;
    padding: 13px;
    border: 1.5px solid #ddd;
    border-radius: 10px;
    background: #fff;
    color: #555;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: border-color 0.18s, color 0.18s;
  }
  .btn-cancel:hover { border-color: #be3835; color: #be3835; }

  /* ===== FOOTER LOGOUT ===== */
  .logout-row {
    text-align: center;
    margin: 30px 0 10px;
  }
  .logout-row a {
    color: #be3835;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
  }
  .logout-row a:hover { text-decoration: underline; }

  @media (max-width: 640px) {
    .profile-header { flex-direction: column; text-align: center; }
    .info-grid { grid-template-columns: 1fr; }
    .info-card, .profile-header { padding: 24px 20px; }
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
    <a href="category.php">Books</a>
    <a href="profile.php" class="active">My Profile</a>
    <a href="logout.php" onclick="return confirm('Are you sure you want to log out?');" class="btn-logout">Logout</a>
  </div>
</nav>

<!-- MAIN CONTENT -->
<div class="page-wrapper">

  <?php if ($success_msg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success_msg) ?></div>
  <?php endif; ?>
  <?php if ($error_msg): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error_msg) ?></div>
  <?php endif; ?>

  <!-- PROFILE HEADER CARD -->
  <div class="profile-header">
    <div class="avatar-circle"><?= htmlspecialchars($initials) ?></div>
    <div class="profile-header-info">
      <h2><?= htmlspecialchars($user['fullname']) ?></h2>
      <p class="student-id"><?= htmlspecialchars($user['student_id'] ?? $_SESSION['student_id'] ?? '') ?></p>
      <span class="role-badge">Student</span>
    </div>
    <button class="btn-edit" onclick="openModal()">&#9998; Edit Profile</button>
  </div>

  <!-- PERSONAL INFORMATION CARD -->
  <div class="info-card">
    <h3>Personal Information</h3>
    <div class="info-grid">
      <div class="info-item">
        <div class="label">Student ID</div>
        <div class="value"><?= htmlspecialchars($user['student_id'] ?? 'N/A') ?></div>
      </div>
      <div class="info-item">
        <div class="label">Full Name</div>
        <div class="value"><?= htmlspecialchars($user['fullname'] ?? 'N/A') ?></div>
      </div>
      <div class="info-item">
        <div class="label">Gender</div>
        <div class="value"><?= htmlspecialchars($user['gender'] ?? 'N/A') ?></div>
      </div>
      <div class="info-item">
        <div class="label">Email Address</div>
        <div class="value"><?= htmlspecialchars($user['email'] ?? 'N/A') ?></div>
      </div>
      <div class="info-item">
        <div class="label">Contact Number</div>
        <div class="value"><?= htmlspecialchars($user['contact'] ?? 'N/A') ?></div>
      </div>
      <div class="info-item">
        <div class="label">Date of Birth</div>
        <div class="value"><?= format_date_long($user['birth_date'] ?? null) ?></div>
      </div>
      <div class="info-item">
        <div class="label">Address</div>
        <div class="value"><?= htmlspecialchars($user['address'] ?? 'N/A') ?></div>
      </div>
      <div class="info-item">
        <div class="label">Member Since</div>
        <div class="value"><?= format_date_month_year($user['created_at'] ?? null) ?></div>
      </div>
    </div>
  </div>

  <!-- BORROWED BOOKS CARD -->
  <div class="info-card">
    <h3>My Borrowed Books</h3>
    <?php if (empty($borrowed_books)): ?>
      <div class="empty-state">No borrowing history yet.</div>
    <?php else: ?>
      <div class="books-table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Book Title</th>
              <th>Author</th>
              <th>Category</th>
              <th>Borrow Date</th>
              <th>Return Date</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($borrowed_books as $book): ?>
            <tr>
              <td><?= htmlspecialchars($book['title']) ?></td>
              <td><?= htmlspecialchars($book['author']) ?></td>
              <td><?= htmlspecialchars($book['category']) ?></td>
              <td><?= $book['request_date'] ? date('M d, Y', strtotime($book['request_date'])) : 'N/A' ?></td>
              <td><?= $book['return_date'] ? date('M d, Y', strtotime($book['return_date'])) : '—' ?></td>
              <td>
                <?php
                  $st = strtolower($book['status'] ?? 'pending');
                  $badge_class = 'badge-pending';
                  if ($st === 'approved')  $badge_class = 'badge-approved';
                  elseif ($st === 'rejected') $badge_class = 'badge-rejected';
                  elseif ($st === 'returned')  $badge_class = 'badge-returned';
                ?>
                <span class="badge <?= $badge_class ?>"><?= ucfirst(htmlspecialchars($book['status'])) ?></span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- LOGOUT LINK -->
  <div class="logout-row">
    <a href="logout.php" onclick="return confirm('Are you sure you want to log out?');">&#8594; Sign Out</a>
  </div>

</div>

<!-- EDIT PROFILE MODAL -->
<div class="modal-overlay" id="editModal">
  <div class="modal-card">
    <button class="modal-close" onclick="closeModal()" title="Close">&times;</button>
    <h3>Edit Profile</h3>
    <form method="POST" action="profile.php">
      <div class="form-group">
        <label for="fullname">Full Name</label>
        <input type="text" id="fullname" name="fullname" value="<?= htmlspecialchars($user['fullname'] ?? '') ?>" required/>
      </div>
      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required/>
      </div>
      <div class="form-group">
        <label for="contact">Contact Number</label>
        <input type="text" id="contact" name="contact" value="<?= htmlspecialchars($user['contact'] ?? '') ?>"/>
      </div>
      <div class="form-group">
        <label for="address">Address</label>
        <textarea id="address" name="address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
      </div>
      <div class="modal-actions">
        <button type="submit" name="update_profile" class="btn-save">Save Changes</button>
        <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openModal()  { document.getElementById('editModal').classList.add('active'); }
  function closeModal() { document.getElementById('editModal').classList.remove('active'); }
  // Close modal when clicking overlay background
  document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
  });
  <?php if ($success_msg): ?>
  // Auto-hide success alert
  setTimeout(function() {
    var el = document.querySelector('.alert-success');
    if (el) el.style.display = 'none';
  }, 3500);
  <?php endif; ?>
</script>
</body>
</html>
