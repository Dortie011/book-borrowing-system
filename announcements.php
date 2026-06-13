<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$db         = getDB();
$action_msg = '';

// ── Handle POST actions ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title        = trim($_POST['title']   ?? '');
        $content      = trim($_POST['content'] ?? '');
        $date_created = trim($_POST['date']    ?? date('Y-m-d'));

        if ($title && $content) {
            $stmt = $db->prepare("INSERT INTO announcements (title, content, date_created) VALUES (?,?,?)");
            $stmt->bind_param("sss", $title, $content, $date_created);
            $stmt->execute();
            $stmt->close();
            header('Location: announcements.php?posted=1');
            exit;
        }
    }

    if ($action === 'edit') {
        $edit_id      = (int)($_POST['edit_id'] ?? 0);
        $title        = trim($_POST['title']    ?? '');
        $content      = trim($_POST['content']  ?? '');
        $date_created = trim($_POST['date']     ?? date('Y-m-d'));

        if ($edit_id && $title && $content) {
            $stmt = $db->prepare("UPDATE announcements SET title=?, content=?, date_created=? WHERE id=?");
            $stmt->bind_param("sssi", $title, $content, $date_created, $edit_id);
            $stmt->execute();
            $stmt->close();
            header('Location: announcements.php?updated=1');
            exit;
        }
    }

    if ($action === 'delete') {
        $del_id = (int)($_POST['id'] ?? 0);
        if ($del_id > 0) {
            $stmt = $db->prepare("DELETE FROM announcements WHERE id=?");
            $stmt->bind_param("i", $del_id);
            $stmt->execute();
            $stmt->close();
            header('Location: announcements.php?deleted=1');
            exit;
        }
    }
}

// ── Fetch all announcements ─────────────────────────
$announcements = $db->query(
    "SELECT * FROM announcements ORDER BY date_created DESC, id DESC"
)->fetch_all(MYSQLI_ASSOC);

$admin_name = $_SESSION['name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HTU Library – Announcements</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #f4f5f7; color: #333;
            min-height: 100vh; display: flex; flex-direction: column; overflow-x: hidden;
        }

        /* ── Navbar ── */
        .navbar {
            display: flex; justify-content: space-between; align-items: center;
            padding: 10px 40px; background: #fff;
            border-bottom: 2px solid #e2e2e2; height: 75px; width: 100%;
            position: sticky; top: 0; z-index: 200;
        }
        .nav-logo { display: flex; align-items: center; gap: 14px; }
        .logo-img  { width: 52px; height: 52px; object-fit: contain; }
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
            display: flex; flex-direction: column;
            flex-shrink: 0; align-self: flex-start;
            position: sticky; top: 95px;
        }
        .sidebar-nav { display: flex; flex-direction: column; gap: 14px; }
        .nav-item {
            display: block; width: 100%; padding: 11px 18px;
            text-align: center; font-size: 13.5px; font-weight: 600;
            color: #111; background: #ccc; text-decoration: none;
            border-radius: 20px; border: 1px solid #a3a3a3; transition: all 0.2s;
        }
        .nav-item.active { background: #555; color: #fff; border-color: #333; }
        .nav-item:hover:not(.active) { background: #bebebe; }

        /* ── Main Content ── */
        .main-content-area {
            flex: 1; padding: 32px 38px;
            display: flex; flex-direction: column; gap: 26px;
        }

        /* ── Page Header ── */
        .page-header {
            display: flex; align-items: center; justify-content: space-between;
        }
        .page-header h2 { font-size: 28px; font-weight: 800; color: #1a1a1a; }
        .btn-new-announcement {
            display: inline-flex; align-items: center; gap: 7px;
            background: linear-gradient(135deg, #8c1515, #be3835);
            color: #fff; text-decoration: none; font-size: 14px; font-weight: 700;
            padding: 10px 22px; border-radius: 10px; border: none;
            box-shadow: 0 4px 14px rgba(140,21,21,0.3);
            cursor: pointer; font-family: 'Inter', sans-serif; transition: opacity 0.2s;
        }
        .btn-new-announcement:hover { opacity: 0.88; }

        /* ── Announcements List ── */
        .announcements-list { display: flex; flex-direction: column; gap: 16px; }

        .announcement-card {
            background: #fff; border-radius: 12px; padding: 24px 28px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
            display: flex; align-items: stretch; gap: 0;
            transition: transform 0.15s, box-shadow 0.15s;
        }
        .announcement-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.10);
        }

        .accent-bar {
            width: 4px; background: #be3835; border-radius: 2px;
            margin-right: 20px; flex-shrink: 0;
        }

        .announcement-body { flex: 1; min-width: 0; }
        .announcement-date {
            font-size: 12px; color: #888; font-style: italic; font-weight: 500;
        }
        .announcement-title {
            font-size: 16px; font-weight: 700; color: #1a1a1a; margin: 6px 0 8px;
        }
        .announcement-content {
            font-size: 13.5px; color: #555; line-height: 1.6;
            display: -webkit-box; -webkit-line-clamp: 3;
            -webkit-box-orient: vertical; overflow: hidden;
        }

        .announcement-actions {
            display: flex; flex-direction: column; gap: 8px;
            align-items: flex-end; justify-content: center;
            margin-left: 20px; flex-shrink: 0;
        }

        .btn-outline {
            display: inline-flex; align-items: center; gap: 5px;
            border-radius: 8px; padding: 7px 16px;
            font-size: 12.5px; font-weight: 700; font-family: 'Inter', sans-serif;
            cursor: pointer; background: #fff; transition: all 0.18s;
            white-space: nowrap;
        }
        .btn-outline svg { width: 14px; height: 14px; }
        .btn-outline.edit   { border: 1.5px solid #be3835; color: #be3835; }
        .btn-outline.edit   svg { fill: #be3835; }
        .btn-outline.edit:hover { background: #fde8e8; }
        .btn-outline.del    { border: 1.5px solid #e74c3c; color: #e74c3c; }
        .btn-outline.del    svg { fill: #e74c3c; }
        .btn-outline.del:hover  { background: #fde8e8; }

        /* Empty state */
        .empty-state {
            text-align: center; padding: 70px 20px; color: #bbb;
            background: #fff; border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        }
        .empty-state svg { width: 60px; height: 60px; fill: #ddd; display: block; margin: 0 auto 14px; }
        .empty-state p { font-size: 16px; font-weight: 600; }

        /* ════════════════════════════════════
           MODAL
        ════════════════════════════════════ */
        .modal-overlay {
            display: none;
            position: fixed; inset: 0;
            background: rgba(0,0,0,0.52);
            z-index: 999;
            align-items: center; justify-content: center;
        }
        .modal-overlay.active { display: flex; }

        .modal-box {
            background: #fff; border-radius: 16px; padding: 40px;
            width: 100%; max-width: 620px; position: relative;
            box-shadow: 0 20px 60px rgba(0,0,0,0.22);
            animation: modalIn 0.25s ease;
        }
        @keyframes modalIn {
            from { opacity:0; transform:scale(0.94) translateY(-18px); }
            to   { opacity:1; transform:scale(1)    translateY(0); }
        }

        .modal-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 28px;
        }
        .modal-header h3 { font-size: 22px; font-weight: 800; color: #1a1a1a; }
        .btn-close-modal {
            width: 32px; height: 32px; border-radius: 50%;
            background: #f0f0f0; border: none; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; color: #666; transition: background 0.18s;
        }
        .btn-close-modal:hover { background: #e0e0e0; }

        .modal-fields { display: flex; flex-direction: column; gap: 18px; }

        .field-group { display: flex; flex-direction: column; gap: 6px; }
        .field-group label {
            font-size: 11.5px; font-weight: 700; color: #888;
            text-transform: uppercase; letter-spacing: 0.04em;
        }
        .field-group input[type="text"],
        .field-group input[type="date"],
        .field-group textarea {
            padding: 10px 14px; border: 1.5px solid #e0e0e0; border-radius: 9px;
            font-size: 14px; font-family: 'Inter', sans-serif; color: #1a1a1a;
            background: #fff; outline: none; transition: border-color 0.2s; width: 100%;
        }
        .field-group input:focus,
        .field-group textarea:focus { border-color: #be3835; box-shadow: 0 0 0 3px rgba(190,56,53,0.08); }
        .field-group textarea { resize: vertical; }

        .btn-submit-modal {
            width: 100%; padding: 13px; margin-top: 6px;
            background: linear-gradient(135deg, #8c1515, #be3835);
            color: #fff; border: none; border-radius: 10px;
            font-size: 15px; font-weight: 700; font-family: 'Inter', sans-serif;
            cursor: pointer; box-shadow: 0 4px 14px rgba(140,21,21,0.3);
            transition: opacity 0.2s;
        }
        .btn-submit-modal:hover { opacity: 0.88; }

        /* Toast */
        .toast {
            position: fixed; bottom: 28px; right: 28px;
            background: #27ae60; color: #fff; padding: 13px 24px;
            border-radius: 10px; font-size: 14px; font-weight: 600;
            box-shadow: 0 4px 18px rgba(0,0,0,0.15); z-index: 9999;
            animation: fadeUp 0.4s ease;
        }
        .toast.red { background: #e74c3c; }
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

<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar-panel">
        <nav class="sidebar-nav">
            <a href="admin.php"          class="nav-item">Dashboard Overview</a>
            <a href="book_request.php"   class="nav-item">Book Request</a>
            <a href="books.php"          class="nav-item">Books</a>
            <a href="announcements.php"  class="nav-item active">Announcements</a>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="main-content-area">

        <!-- Header -->
        <div class="page-header">
            <h2>Announcements</h2>
            <button class="btn-new-announcement" onclick="openModal()">
                <svg viewBox="0 0 24 24" style="width:18px;height:18px;fill:#fff;"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                New Announcement
            </button>
        </div>

        <!-- List -->
        <div class="announcements-list">
            <?php if (empty($announcements)): ?>
                <div class="empty-state">
                    <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H5.17L4 17.17V4h16v12z"/></svg>
                    <p>No announcements yet. Click <strong>+ New Announcement</strong> to add one.</p>
                </div>
            <?php else: ?>
                <?php foreach ($announcements as $ann): ?>
                <div class="announcement-card">
                    <div class="accent-bar"></div>
                    <div class="announcement-body">
                        <span class="announcement-date">
                            <?= date('F j, Y', strtotime($ann['date_created'])) ?>
                        </span>
                        <h4 class="announcement-title"><?= htmlspecialchars($ann['title']) ?></h4>
                        <p class="announcement-content"><?= nl2br(htmlspecialchars($ann['content'])) ?></p>
                    </div>
                    <div class="announcement-actions">
                        <!-- Edit button: passes data to JS -->
                        <button type="button" class="btn-outline edit"
                            data-id="<?= $ann['id'] ?>"
                            data-title="<?= htmlspecialchars($ann['title'], ENT_QUOTES) ?>"
                            data-content="<?= htmlspecialchars($ann['content'], ENT_QUOTES) ?>"
                            data-date="<?= htmlspecialchars($ann['date_created']) ?>"
                            onclick="openEditModal(this)">
                            <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zm17.71-10.21a1 1 0 000-1.41l-2.34-2.34a1 1 0 00-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                            Edit
                        </button>
                        <!-- Delete form -->
                        <form method="POST" action="announcements.php"
                              onsubmit="return confirm('Delete this announcement?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id"     value="<?= $ann['id'] ?>">
                            <button type="submit" class="btn-outline del">
                                <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div><!-- /announcements-list -->

    </main>
</div>

<!-- ════════════════════════════════════
     MODAL (New / Edit Announcement)
════════════════════════════════════ -->
<div class="modal-overlay" id="modal-overlay" onclick="handleOverlayClick(event)">
    <div class="modal-box" id="modal-box">
        <div class="modal-header">
            <h3 id="modal-heading">New Announcement</h3>
            <button class="btn-close-modal" onclick="closeModal()" title="Close">✕</button>
        </div>

        <form method="POST" action="announcements.php" id="announcement-form">
            <input type="hidden" name="action"  id="form-action"  value="add">
            <input type="hidden" name="edit_id" id="form-edit-id" value="0">

            <div class="modal-fields">

                <div class="field-group">
                    <label>Title <span style="color:#e74c3c">*</span></label>
                    <input type="text" name="title" id="field-title"
                           placeholder="Announcement title" required>
                </div>

                <div class="field-group">
                    <label>Date <span style="color:#e74c3c">*</span></label>
                    <input type="date" name="date" id="field-date"
                           value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="field-group">
                    <label>Content <span style="color:#e74c3c">*</span></label>
                    <textarea name="content" id="field-content" rows="6"
                              placeholder="Write your announcement here…" required></textarea>
                </div>

                <button type="submit" class="btn-submit-modal" id="modal-submit-btn">
                    Post Announcement
                </button>

            </div>
        </form>
    </div>
</div>

<!-- Toast notifications -->
<?php if (isset($_GET['posted'])): ?>
    <div class="toast" id="toast">✔ Announcement posted successfully!</div>
<?php elseif (isset($_GET['updated'])): ?>
    <div class="toast" id="toast">✔ Announcement updated successfully!</div>
<?php elseif (isset($_GET['deleted'])): ?>
    <div class="toast red" id="toast">🗑 Announcement deleted.</div>
<?php endif; ?>

<script>
    // ─── Modal helpers ───────────────────────────────────
    const overlay     = document.getElementById('modal-overlay');
    const heading     = document.getElementById('modal-heading');
    const formAction  = document.getElementById('form-action');
    const formEditId  = document.getElementById('form-edit-id');
    const fieldTitle  = document.getElementById('field-title');
    const fieldDate   = document.getElementById('field-date');
    const fieldContent= document.getElementById('field-content');
    const submitBtn   = document.getElementById('modal-submit-btn');

    function openModal() {
        heading.textContent    = 'New Announcement';
        formAction.value       = 'add';
        formEditId.value       = '0';
        fieldTitle.value       = '';
        fieldDate.value        = new Date().toISOString().slice(0, 10);
        fieldContent.value     = '';
        submitBtn.textContent  = 'Post Announcement';
        overlay.classList.add('active');
        fieldTitle.focus();
    }

    function openEditModal(btn) {
        const id      = btn.dataset.id;
        const title   = btn.dataset.title;
        const content = btn.dataset.content;
        const date    = btn.dataset.date;

        heading.textContent    = 'Edit Announcement';
        formAction.value       = 'edit';
        formEditId.value       = id;
        fieldTitle.value       = title;
        fieldDate.value        = date;
        fieldContent.value     = content;
        submitBtn.textContent  = 'Save Changes';
        overlay.classList.add('active');
        fieldTitle.focus();
    }

    function closeModal() {
        overlay.classList.remove('active');
    }

    function handleOverlayClick(e) {
        if (e.target === overlay) closeModal();
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeModal();
    });

    // ─── Auto-dismiss toast ──────────────────────────────
    const toast = document.getElementById('toast');
    if (toast) {
        setTimeout(() => {
            toast.style.transition = 'opacity 0.4s';
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 420);
        }, 3500);
    }
</script>
</body>
</html>
