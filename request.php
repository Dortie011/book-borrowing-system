<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db = getDB();
$user_id = $_SESSION['user_id'];
$error = '';
$success = false;

// Pre-fill from book_id GET param
$book_id = (int)($_GET['book_id'] ?? 0);
$prefill = null;
if ($book_id > 0) {
    $stmt = $db->prepare("SELECT * FROM books WHERE id=?");
    $stmt->bind_param('i', $book_id);
    $stmt->execute();
    $prefill = $stmt->get_result()->fetch_assoc();
}

// Handle POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bid   = (int)($_POST['book_id'] ?? 0);
    $title = trim($_POST['book_title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $dd1 = str_pad(trim($_POST['borrow_dd'] ?? ''), 2, '0', STR_PAD_LEFT);
    $mm1 = str_pad(trim($_POST['borrow_mm'] ?? ''), 2, '0', STR_PAD_LEFT);
    $yy1 = trim($_POST['borrow_yy'] ?? '');
    $dd2 = str_pad(trim($_POST['return_dd'] ?? ''), 2, '0', STR_PAD_LEFT);
    $mm2 = str_pad(trim($_POST['return_mm'] ?? ''), 2, '0', STR_PAD_LEFT);
    $yy2 = trim($_POST['return_yy'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');
    $borrow_date = "$yy1-$mm1-$dd1";
    $return_date = "$yy2-$mm2-$dd2";

    // Resolve book
    if ($bid > 0) {
        $stmt = $db->prepare("SELECT * FROM books WHERE id=?");
        $stmt->bind_param('i', $bid);
        $stmt->execute();
        $bk = $stmt->get_result()->fetch_assoc();
    } else {
        $stmt = $db->prepare("SELECT * FROM books WHERE title=? OR (title LIKE ? AND author LIKE ?) LIMIT 1");
        $tl = "%$title%"; $al = "%$author%";
        $stmt->bind_param('sss', $title, $tl, $al);
        $stmt->execute();
        $bk = $stmt->get_result()->fetch_assoc();
    }

    if (!$bk) {
        $error = "Book not found. Please check the title and author.";
    } elseif (!$borrow_date || $borrow_date === '--' || !checkdate((int)$mm1, (int)$dd1, (int)$yy1)) {
        $error = "Please enter a valid borrow date.";
    } elseif (!$return_date || $return_date === '--' || !checkdate((int)$mm2, (int)$dd2, (int)$yy2)) {
        $error = "Please enter a valid return date.";
    } else {
        $ins = $db->prepare("INSERT INTO requests (user_id, book_id, borrow_date, return_date, purpose, status) VALUES (?,?,?,?,?,'Pending')");
        $ins->bind_param('iisss', $user_id, $bk['id'], $borrow_date, $return_date, $purpose);
        $ins->execute();
        header('Location: home.php?requested=1');
        exit;
    }
}

// Get user initials for navbar
$fullname = $_SESSION['fullname'] ?? 'User';
$nameParts = explode(' ', trim($fullname));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
$db->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Request – HTU Library</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f0f0f0; color: #333; min-height: 100vh; display: flex; flex-direction: column; }

        /* NAVBAR */
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 12px 40px; background: #fff; border-bottom: 1px solid #e0e0e0; box-shadow: 0 1px 8px rgba(0,0,0,0.06); }
        .nav-logo { display: flex; align-items: center; gap: 14px; }
        .nav-logo img { width: 50px; height: 50px; object-fit: contain; }
        .logo-text h1 { font-size: 20px; font-weight: 700; color: #111; }
        .logo-text p { font-size: 11px; color: #888; }
        .nav-actions { display: flex; align-items: center; gap: 12px; }
        .btn-home { background: #f0f0f0; color: #333; text-decoration: none; padding: 9px 20px; border-radius: 8px; font-size: 13px; font-weight: 600; border: 1px solid #ddd; }
        .btn-request { background: #1e1e1e; color: #fff; text-decoration: none; padding: 9px 20px; border-radius: 8px; font-size: 13px; font-weight: 600; }
        .btn-profile { width: 40px; height: 40px; border-radius: 50%; background: #e8dbf2; color: #784ba0; font-size: 13px; font-weight: 700; display: flex; align-items: center; justify-content: center; text-decoration: none; }
        .btn-logout { color: #be3835; text-decoration: none; font-size: 13px; font-weight: 600; border: 1.5px solid #be3835; border-radius: 20px; padding: 6px 14px; }

        /* MAIN FORM */
        .form-page { max-width: 680px; width: 100%; margin: 40px auto; padding: 0 20px 60px; }
        .form-header { text-align: center; margin-bottom: 28px; }
        .form-header h2 { font-size: 28px; font-weight: 800; color: #1a1a1a; margin-bottom: 8px; }
        .form-header p { font-size: 14px; color: #888; }
        .form-card { background: #fff; border-radius: 16px; padding: 40px; box-shadow: 0 4px 24px rgba(0,0,0,0.09); }
        .form-group { margin-bottom: 22px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #555; margin-bottom: 8px; }
        .form-group input[type=text], .form-group select, .form-group textarea {
            width: 100%; padding: 12px 15px; border: 1.5px solid #e0e0e0; border-radius: 8px;
            font-size: 14px; font-family: 'Inter', sans-serif; outline: none;
            transition: border-color 0.2s; background: #fafafa;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: #be3835; background: #fff; }
        .date-row { display: flex; gap: 10px; }
        .date-box { width: 80px !important; text-align: center; }
        .date-box.wide { width: 110px !important; }
        .btn-submit {
            width: 100%; padding: 14px; background: linear-gradient(135deg, #8c1515, #be3835);
            color: #fff; border: none; border-radius: 10px; font-size: 15px; font-weight: 700;
            cursor: pointer; font-family: 'Inter', sans-serif; transition: opacity 0.2s; margin-top: 8px;
        }
        .btn-submit:hover { opacity: 0.9; }
        .link-back { display: block; text-align: center; margin-top: 16px; color: #be3835; font-size: 14px; font-weight: 600; text-decoration: none; }
        .link-back:hover { text-decoration: underline; }
        .alert-error { background: #f8d7da; color: #721c24; border-radius: 8px; padding: 12px 16px; font-size: 13px; margin-bottom: 20px; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>

<header class="navbar">
    <div class="nav-logo">
        <img src="images/htulogo.png" alt="HTU Logo">
        <div class="logo-text">
            <h1>Holy Trinity University Library</h1>
            <p>Knowledge &amp; Discovery</p>
        </div>
    </div>
    <div class="nav-actions">
        <a href="home.php" class="btn-home">Home</a>
        <a href="request.php" class="btn-request">Book Request</a>
        <a href="profile.php" class="btn-profile"><?= htmlspecialchars($initials) ?></a>
        <a href="logout.php" onclick="return confirm('Are you sure you want to log out?');" class="btn-logout">Logout</a>
    </div>
</header>

<main class="form-page">
    <div class="form-header">
        <h2>Book Request Form</h2>
        <p>Fill in the details below to request your desired book</p>
    </div>

    <div class="form-card">
        <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="request.php<?= $book_id ? '?book_id='.$book_id : '' ?>" onsubmit="return confirm('Are you sure you want to submit this book request?');">
            <input type="hidden" name="book_id" value="<?= $book_id ?: '' ?>">

            <div class="form-group">
                <label for="book-title">Book Title</label>
                <input type="text" id="book-title" name="book_title" placeholder="Enter book title" required
                    value="<?= htmlspecialchars($prefill['title'] ?? ($_POST['book_title'] ?? '')) ?>">
            </div>

            <div class="form-group">
                <label for="author">Author</label>
                <input type="text" id="author" name="author" placeholder="Enter the author's name" required
                    value="<?= htmlspecialchars($prefill['author'] ?? ($_POST['author'] ?? '')) ?>">
            </div>

            <div class="form-group">
                <label for="genre">Genre / Category</label>
                <select id="genre" name="genre" required>
                    <option value="" disabled <?= !($prefill || ($_POST['genre'] ?? '')) ? 'selected' : '' ?>>Select Genre</option>
                    <?php foreach (['Fiction','Non-Fiction','Science','History','Technology'] as $g): ?>
                    <option value="<?= $g ?>" <?= (($prefill['category'] ?? ($_POST['genre'] ?? '')) === $g) ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Preferred Borrow Date</label>
                <div class="date-row">
                    <input type="text" class="date-box" name="borrow_dd" placeholder="DD" maxlength="2" value="<?= htmlspecialchars($_POST['borrow_dd'] ?? '') ?>">
                    <input type="text" class="date-box" name="borrow_mm" placeholder="MM" maxlength="2" value="<?= htmlspecialchars($_POST['borrow_mm'] ?? '') ?>">
                    <input type="text" class="date-box wide" name="borrow_yy" placeholder="YYYY" maxlength="4" value="<?= htmlspecialchars($_POST['borrow_yy'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Preferred Return Date</label>
                <div class="date-row">
                    <input type="text" class="date-box" name="return_dd" placeholder="DD" maxlength="2" value="<?= htmlspecialchars($_POST['return_dd'] ?? '') ?>">
                    <input type="text" class="date-box" name="return_mm" placeholder="MM" maxlength="2" value="<?= htmlspecialchars($_POST['return_mm'] ?? '') ?>">
                    <input type="text" class="date-box wide" name="return_yy" placeholder="YYYY" maxlength="4" value="<?= htmlspecialchars($_POST['return_yy'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="purpose">Purpose / Reason</label>
                <textarea id="purpose" name="purpose" rows="4" placeholder="Why do you need this book?"><?= htmlspecialchars($_POST['purpose'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn-submit">Submit Book Request</button>
        </form>
        <a href="home.php" class="link-back">← Back to Home</a>
    </div>
</main>

</body>
</html>
