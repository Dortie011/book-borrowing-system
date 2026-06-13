<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$db = getDB();
$edit_id = (int)($_GET['id'] ?? 0);
$book    = null;

// Fetch existing book if editing
if ($edit_id > 0) {
    $stmt = $db->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $book   = $result->fetch_assoc();
    $stmt->close();
    if (!$book) {
        header('Location: books.php');
        exit;
    }
}

$is_edit    = $book !== null;
$page_title = $is_edit ? 'Edit Book' : 'Add New Book';
$error_msg  = '';

// Handle form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title          = trim($_POST['title']          ?? '');
    $author         = trim($_POST['author']         ?? '');
    $category       = trim($_POST['category']       ?? '');
    $isbn           = trim($_POST['isbn']           ?? '');
    $publisher      = trim($_POST['publisher']      ?? '');
    $year_published = trim($_POST['year_published'] ?? '');
    $quantity       = (int)($_POST['quantity']      ?? 1);
    $available      = (int)($_POST['available']     ?? 0);
    $description    = trim($_POST['description']    ?? '');
    $pid            = (int)($_POST['edit_id']       ?? 0);
    $is_featured    = isset($_POST['is_featured'])  ? 1 : 0;

    if (!$title || !$author) {
        $error_msg = 'Title and Author are required.';
    } else {
        // Handle image upload
        $image_path = $book['image_path'] ?? '';
        if (!empty($_FILES['cover']['name'])) {
            $ext       = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
            $allowed   = ['jpg','jpeg','png','gif','webp'];
            if (!in_array($ext, $allowed)) {
                $error_msg = 'Only image files (jpg, png, gif, webp) are allowed.';
            } else {
                $new_name   = 'book_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
                $upload_dir = __DIR__ . '/images/';
                if (move_uploaded_file($_FILES['cover']['tmp_name'], $upload_dir . $new_name)) {
                    $image_path = 'images/' . $new_name;
                } else {
                    $error_msg = 'Failed to upload image. Check folder permissions.';
                }
            }
        }

        if (!$error_msg) {
            if ($pid > 0) {
                // UPDATE
                $stmt = $db->prepare(
                    "UPDATE books SET title=?, author=?, category=?, isbn=?, quantity=?, available=?,
                     description=?, publisher=?, year_published=?, image_path=?, is_featured=? WHERE id=?"
                );
                $stmt->bind_param(
                    "ssssiissssii",
                    $title, $author, $category, $isbn, $quantity, $available,
                    $description, $publisher, $year_published, $image_path, $is_featured, $pid
                );
                $stmt->execute();
                $stmt->close();
            } else {
                // INSERT
                $stmt = $db->prepare(
                    "INSERT INTO books (title, author, category, isbn, quantity, available,
                     description, publisher, year_published, image_path, is_featured)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?)"
                );
                $stmt->bind_param(
                    "ssssiissssi",
                    $title, $author, $category, $isbn, $quantity, $available,
                    $description, $publisher, $year_published, $image_path, $is_featured
                );
                $stmt->execute();
                $stmt->close();
            }
            header('Location: books.php?saved=1');
            exit;
        }
    }
}

$admin_name = $_SESSION['name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HTU Library – <?= htmlspecialchars($page_title) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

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
            position: sticky; top: 0; z-index: 100;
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
            display: flex; flex-direction: column; gap: 22px;
        }

        /* Back link */
        .back-link {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 13.5px; font-weight: 600; color: #be3835;
            text-decoration: none; transition: opacity 0.18s;
        }
        .back-link:hover { opacity: 0.75; }

        .page-title { font-size: 27px; font-weight: 800; color: #1a1a1a; }

        /* Error */
        .error-box {
            background: #fde8e8; border: 1px solid #e8b4b4;
            border-radius: 10px; padding: 13px 18px;
            color: #c0392b; font-size: 13.5px; font-weight: 600;
        }

        /* ── Form Card ── */
        .form-card {
            background: #fff; border-radius: 16px; padding: 40px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.09);
            max-width: 920px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 260px 1fr;
            gap: 40px;
            align-items: start;
        }

        /* ── Upload Box ── */
        .upload-box {
            border: 2px dashed #ddd; border-radius: 12px;
            height: 310px; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            cursor: pointer; transition: border-color 0.2s, background 0.2s;
            overflow: hidden; position: relative; background: #fafafa;
        }
        .upload-box:hover { border-color: #be3835; background: #fff5f5; }
        .upload-box svg { width: 44px; height: 44px; fill: #ccc; margin-bottom: 12px; }
        .upload-box p   { font-size: 13px; color: #999; font-weight: 500; }
        .upload-box .cover-preview {
            width: 100%; height: 100%; object-fit: contain;
            position: absolute; top: 0; left: 0;
        }
        #cover-input { display: none; }
        .upload-hint { font-size: 11px; color: #bbb; margin-top: 6px; }

        /* ── Fields ── */
        .fields-col { display: flex; flex-direction: column; gap: 18px; }

        .field-group { display: flex; flex-direction: column; gap: 6px; }
        .field-group label {
            font-size: 11.5px; font-weight: 700; color: #888;
            text-transform: uppercase; letter-spacing: 0.04em;
        }
        .field-group input,
        .field-group select,
        .field-group textarea {
            padding: 10px 14px; border: 1.5px solid #e0e0e0; border-radius: 9px;
            font-size: 14px; font-family: 'Inter', sans-serif; color: #1a1a1a;
            background: #fff; outline: none; transition: border-color 0.2s;
            width: 100%;
        }
        .field-group input:focus,
        .field-group select:focus,
        .field-group textarea:focus { border-color: #be3835; box-shadow: 0 0 0 3px rgba(190,56,53,0.08); }
        .field-group textarea { resize: vertical; }

        /* Two-col sub-grid */
        .fields-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

        /* Submit button */
        .btn-submit {
            width: 100%; padding: 13px;
            background: linear-gradient(135deg, #8c1515, #be3835);
            color: #fff; border: none; border-radius: 10px;
            font-size: 15px; font-weight: 700; font-family: 'Inter', sans-serif;
            cursor: pointer; margin-top: 6px;
            box-shadow: 0 4px 14px rgba(140,21,21,0.3);
            transition: opacity 0.2s;
        }
        .btn-submit:hover { opacity: 0.88; }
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
            <a href="admin.php"         class="nav-item">Dashboard Overview</a>
            <a href="book_request.php"  class="nav-item">Book Request</a>
            <a href="books.php"         class="nav-item active">Books</a>
            <a href="announcements.php" class="nav-item">Announcements</a>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="main-content-area">

        <a href="books.php" class="back-link">
            <svg viewBox="0 0 24 24" style="width:16px;height:16px;fill:#be3835;"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
            Back to Books
        </a>

        <h2 class="page-title"><?= htmlspecialchars($page_title) ?></h2>

        <?php if ($error_msg): ?>
            <div class="error-box"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>

        <div class="form-card">
            <form method="POST" action="add_book.php<?= $is_edit ? '?id='.$edit_id : '' ?>" enctype="multipart/form-data" onsubmit="return confirm('Are you sure you want to save this book?');">
                <input type="hidden" name="edit_id" value="<?= $is_edit ? $edit_id : 0 ?>">

                <div class="form-grid">

                    <!-- LEFT: Cover Upload -->
                    <div>
                        <div class="upload-box" id="upload-box" onclick="document.getElementById('cover-input').click()">
                            <?php if ($is_edit && !empty($book['image_path'])): ?>
                                <img src="<?= htmlspecialchars($book['image_path']) ?>" alt="Cover" class="cover-preview" id="cover-preview">
                            <?php else: ?>
                                <svg viewBox="0 0 24 24" id="upload-icon"><path d="M9 3L7.17 5H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2h-3.17L15 3H9zm3 15c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.65 0-3 1.35-3 3s1.35 3 3 3 3-1.35 3-3-1.35-3-3-3z"/></svg>
                                <p>Upload Book Cover</p>
                                <span class="upload-hint">Click to browse image</span>
                                <img src="" alt="" class="cover-preview" id="cover-preview" style="display:none;">
                            <?php endif; ?>
                        </div>
                        <input type="file" name="cover" id="cover-input" accept="image/*">
                    </div>

                    <!-- RIGHT: Fields -->
                    <div class="fields-col">

                        <div class="field-group">
                            <label>Book Title <span style="color:#e74c3c">*</span></label>
                            <input type="text" name="title" placeholder="Enter book title"
                                   value="<?= htmlspecialchars($book['title'] ?? '') ?>" required>
                        </div>

                        <div class="field-group">
                            <label>Author <span style="color:#e74c3c">*</span></label>
                            <input type="text" name="author" placeholder="Enter author name"
                                   value="<?= htmlspecialchars($book['author'] ?? '') ?>" required>
                        </div>

                        <div class="field-group">
                            <label>Category</label>
                            <select name="category">
                                <?php
                                $cats = ['Fiction', 'Non-Fiction', 'Science', 'History', 'Technology'];
                                foreach ($cats as $c):
                                    $sel = (($book['category'] ?? '') === $c) ? 'selected' : '';
                                ?>
                                    <option value="<?= $c ?>" <?= $sel ?>><?= $c ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="fields-row">
                            <div class="field-group">
                                <label>ISBN</label>
                                <input type="text" name="isbn" placeholder="e.g. 978-3-16-148410-0"
                                       value="<?= htmlspecialchars($book['isbn'] ?? '') ?>">
                            </div>
                            <div class="field-group">
                                <label>Publisher</label>
                                <input type="text" name="publisher" placeholder="Publisher name"
                                       value="<?= htmlspecialchars($book['publisher'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="fields-row">
                            <div class="field-group">
                                <label>Year Published</label>
                                <input type="text" name="year_published" placeholder="YYYY"
                                       value="<?= htmlspecialchars($book['year_published'] ?? '') ?>">
                            </div>
                            <div class="field-group">
                                <label>Quantity</label>
                                <input type="number" name="quantity" min="1"
                                       value="<?= (int)($book['quantity'] ?? 1) ?>">
                            </div>
                        </div>

                        <div class="field-group">
                            <label>Available Copies</label>
                            <input type="number" name="available" min="0"
                                   value="<?= (int)($book['available'] ?? 0) ?>">
                        </div>

                        <div class="field-group" style="display: flex; align-items: center; gap: 10px; margin-top: 10px; margin-bottom: 20px;">
                            <input type="checkbox" name="is_featured" id="is_featured" value="1" <?= (isset($book['is_featured']) && $book['is_featured'] == 1) ? 'checked' : '' ?> style="width: auto; height: auto; cursor: pointer; margin: 0;">
                            <label for="is_featured" style="margin-bottom: 0; cursor: pointer; font-weight: 600; display: inline-block;">✨ Mark as Featured Book</label>
                        </div>

                        <div class="field-group">
                            <label>Description</label>
                            <textarea name="description" rows="4" placeholder="Brief description of the book…"><?= htmlspecialchars($book['description'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn-submit">
                            <?= $is_edit ? '💾 Save Changes' : '➕ Add Book' ?>
                        </button>

                    </div><!-- /fields-col -->

                </div><!-- /form-grid -->
            </form>
        </div><!-- /form-card -->

    </main>
</div>

<script>
    // Live preview on file select
    document.getElementById('cover-input').addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            const preview = document.getElementById('cover-preview');
            const icon    = document.getElementById('upload-icon');
            preview.src = e.target.result;
            preview.style.display = 'block';
            if (icon) icon.style.display = 'none';
            // Hide placeholder text
            const pTags = document.querySelectorAll('#upload-box p, #upload-box .upload-hint');
            pTags.forEach(p => p.style.display = 'none');
        };
        reader.readAsDataURL(file);
    });
</script>
</body>
</html>
