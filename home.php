<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db = getDB();

// Fetch announcements
$announcements = $db->query("SELECT * FROM announcements ORDER BY date_created DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);

// Fetch category counts
$categories = ['Fiction', 'Non-Fiction', 'Science', 'History', 'Technology'];
$catCounts = [];
foreach ($categories as $cat) {
    $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM books WHERE category=?");
    $stmt->bind_param('s', $cat);
    $stmt->execute();
    $catCounts[$cat] = $stmt->get_result()->fetch_assoc()['cnt'];
}

// Fetch featured books (with images)
$featuredBooks = $db->query("SELECT * FROM books WHERE is_featured = 1 ORDER BY id DESC LIMIT 15")->fetch_all(MYSQLI_ASSOC);

// Get user initials
$fullname = $_SESSION['fullname'] ?? 'User';
$nameParts = explode(' ', trim($fullname));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));

$db->close();

// Requested success toast
$showToast = isset($_GET['requested']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Holy Trinity University Library</title>
    <meta name="description" content="Holy Trinity University Library - Your gateway to knowledge and discovery. Browse thousands of books, request borrowing, and explore our collections.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #fff; color: #333; }

        /* ---- NAVBAR ---- */
        .navbar {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 40px; background: #fff;
            border-bottom: 1px solid #e0e0e0; position: sticky; top: 0; z-index: 100;
            box-shadow: 0 1px 8px rgba(0,0,0,0.06);
        }
        .nav-logo { display: flex; align-items: center; gap: 14px; }
        .nav-logo img { width: 50px; height: 50px; object-fit: contain; }
        .logo-text h1 { font-size: 20px; font-weight: 700; color: #111; }
        .logo-text p { font-size: 11px; color: #888; font-weight: 500; }
        .nav-actions { display: flex; align-items: center; gap: 12px; }
        .btn-home {
            background: #1e1e1e; color: #fff; text-decoration: none;
            padding: 9px 20px; border-radius: 8px; font-size: 13px; font-weight: 600;
            transition: background 0.2s;
        }
        .btn-home:hover { background: #333; }
        .btn-request {
            background: #f0f0f0; color: #333; text-decoration: none;
            padding: 9px 20px; border-radius: 8px; font-size: 13px; font-weight: 600;
            transition: background 0.2s;
        }
        .btn-request:hover { background: #e0e0e0; }
        .btn-profile {
            width: 40px; height: 40px; border-radius: 50%; background: #e8dbf2;
            color: #784ba0; font-size: 13px; font-weight: 700; display: flex;
            align-items: center; justify-content: center; text-decoration: none;
            transition: transform 0.2s;
        }
        .btn-profile:hover { transform: scale(1.08); }
        .btn-logout {
            color: #be3835; text-decoration: none; font-size: 13px; font-weight: 600;
            border: 1.5px solid #be3835; border-radius: 20px; padding: 6px 14px;
            transition: all 0.2s;
        }
        .btn-logout:hover { background: #be3835; color: white; }

        /* ---- HERO ---- */
        .hero {
            position: relative; height: 440px;
            background: url('images/bg.webp') center/cover no-repeat;
            display: flex; align-items: center; padding: 0 60px;
        }
        .hero-overlay {
            position: absolute; inset: 0;
            background: rgba(255,255,255,0.18);
        }
        .hero-content { position: relative; z-index: 2; max-width: 520px; }
        .hero-badge {
            background: rgba(255,255,255,0.75); color: #333; padding: 6px 16px;
            border-radius: 20px; font-size: 11px; font-weight: 700;
            display: inline-block; margin-bottom: 20px;
            border: 1px solid rgba(255,255,255,0.6); backdrop-filter: blur(4px);
        }
        .hero-content h2 {
            font-size: 44px; font-weight: 800; line-height: 1.15;
            color: #0f0f0f; margin-bottom: 18px; font-family: 'Times New Roman', serif;
        }
        .hero-content p {
            font-size: 14px; font-weight: 600; color: #1a1a1a;
            line-height: 1.6; margin-bottom: 30px;
        }
        .btn-hero {
            background: #111; color: #fff; text-decoration: none;
            padding: 13px 30px; border-radius: 8px; font-size: 14px; font-weight: 700;
            display: inline-block; transition: background 0.2s;
        }
        .btn-hero:hover { background: #8c1515; }

        /* ---- INFO CARDS ---- */
        .info-section {
            display: flex; gap: 24px; padding: 50px 40px; background: #fff;
        }
        .info-card {
            flex: 1; background: #fff; border-radius: 14px; padding: 28px 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.07); position: relative;
            border-left: 4px solid #784ba0; transition: transform 0.2s;
        }
        .info-card:hover { transform: translateY(-3px); }
        .info-card h3 { font-size: 16px; font-weight: 700; color: #1a1a1a; margin-bottom: 12px; }
        .info-card p { font-size: 13.5px; color: #555; line-height: 1.6; }

        /* ---- SECTION WRAPPER ---- */
        .section-wrap { padding: 50px 40px; }
        .section-wrap.alt { background: #fdf2f2; }
        .section-header { text-align: center; margin-bottom: 36px; }
        .section-header h2 { font-size: 28px; font-weight: 800; color: #1a1a1a; margin-bottom: 8px; }
        .section-header p { font-size: 14px; color: #888; }

        /* ---- CATEGORY CARDS ---- */
        .category-grid { display: flex; gap: 18px; flex-wrap: wrap; justify-content: center; }
        .category-card {
            background: #fff; border-radius: 14px; padding: 24px 20px; text-align: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08); cursor: pointer; text-decoration: none;
            color: inherit; min-width: 160px; flex: 1; transition: transform 0.2s, box-shadow 0.2s;
        }
        .category-card:hover { transform: translateY(-4px); box-shadow: 0 8px 30px rgba(140,21,21,0.15); }
        .category-card img { width: 44px; height: 44px; object-fit: contain; margin-bottom: 12px; }
        .category-card h4 { font-size: 15px; font-weight: 700; color: #1a1a1a; margin-bottom: 5px; }
        .category-card p { font-size: 12px; color: #999; }

        /* ---- BOOK CARDS ---- */
        .books-grid {
            display: flex;
            gap: 18px;
            overflow-x: auto;
            flex-wrap: nowrap;
            padding-bottom: 12px;
            scroll-behavior: smooth;
            -webkit-overflow-scrolling: touch;
            -ms-overflow-style: none;  /* IE and Edge */
            scrollbar-width: none;  /* Firefox */
        }
        .books-grid::-webkit-scrollbar {
            display: none; /* Hide scrollbar */
        }
        .book-card {
            background: #fff; border-radius: 14px; overflow: hidden;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08); text-decoration: none;
            color: inherit; flex: 0 0 190px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .slide-btn {
            position: absolute;
            z-index: 10;
            background: #be3835;
            color: white;
            border: none;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            transition: opacity 0.2s, transform 0.2s, background-color 0.2s;
            font-size: 18px;
        }
        .slide-btn:hover {
            transform: scale(1.1);
            background: #8c1515;
        }
        .slide-btn:active {
            transform: scale(0.95);
        }
        .book-card:hover { transform: translateY(-4px); box-shadow: 0 8px 30px rgba(140,21,21,0.18); }
        .book-card img { width: 100%; height: 200px; object-fit: cover; display: block; }
        .book-meta { padding: 14px; }
        .book-meta h5 {
            font-size: 13px; font-weight: 700; color: #1a1a1a;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 4px;
        }
        .book-meta p { font-size: 12px; color: #999; }

        /* ---- SCHEDULE & GUIDELINES ---- */
        .split-section { display: flex; gap: 24px; padding: 50px 40px; background: #fff; }
        .panel-card {
            flex: 1; background: #fff; border-radius: 14px; padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.07);
        }
        .panel-title { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
        .panel-dot { width: 14px; height: 14px; border-radius: 50%; }
        .dot-red { background: #be3835; }
        .dot-green { background: #2ecc71; }
        .panel-card h3 { font-size: 17px; font-weight: 700; color: #1a1a1a; }
        .schedule-row {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 0; border-bottom: 1px solid #f0f0f0; font-size: 14px;
        }
        .schedule-row:last-child { border-bottom: none; }
        .schedule-row .day { font-weight: 600; color: #333; }
        .schedule-row .time { color: #8c1515; font-weight: 700; }
        .schedule-row .closed { color: #e74c3c; font-weight: 700; }
        .guidelines-list { list-style: none; display: flex; flex-direction: column; gap: 10px; }
        .guidelines-list li {
            font-size: 14px; color: #444; padding: 10px 14px;
            background: #f9f9f9; border-radius: 8px; font-weight: 500;
            border-left: 3px solid #2ecc71;
        }

        /* ---- ANNOUNCEMENTS ---- */
        .announce-grid { display: flex; gap: 20px; }
        .announce-card {
            flex: 1; background: #fff; border-radius: 14px; padding: 26px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08); transition: transform 0.2s;
        }
        .announce-card:hover { transform: translateY(-3px); }
        .announce-card .date { font-size: 12px; color: #aaa; font-style: italic; display: block; margin-bottom: 8px; }
        .announce-card h4 { font-size: 15px; font-weight: 700; color: #1a1a1a; margin-bottom: 10px; }
        .announce-card p {
            font-size: 13px; color: #666; line-height: 1.6;
            display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
        }

        /* ---- TOAST ---- */
        .toast {
            position: fixed; top: 24px; right: 24px; z-index: 9999;
            background: #1a7a4a; color: white; padding: 14px 22px;
            border-radius: 10px; font-size: 14px; font-weight: 600;
            box-shadow: 0 6px 20px rgba(0,0,0,0.2);
            animation: slideIn 0.4s ease; display: flex; align-items: center; gap: 10px;
        }
        @keyframes slideIn { from { transform: translateX(120px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

        /* ---- FOOTER ---- */
        footer {
            background: #1a1a1a; color: #aaa; text-align: center;
            padding: 24px 40px; font-size: 13px; margin-top: 20px;
        }
        footer strong { color: #fff; }
    </style>
</head>
<body>

<?php if ($showToast): ?>
<div class="toast" id="successToast">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="white"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
    Book request submitted successfully!
</div>
<script>setTimeout(() => { const t = document.getElementById('successToast'); if(t) t.style.display='none'; }, 3500);</script>
<?php endif; ?>

<!-- NAVBAR -->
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
        <a href="profile.php" class="btn-profile" title="My Profile"><?= htmlspecialchars($initials) ?></a>
        <a href="logout.php" onclick="return confirm('Are you sure you want to log out?');" class="btn-logout">Logout</a>
    </div>
</header>

<!-- HERO -->
<section class="hero">
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <span class="hero-badge">Welcome to your learning sanctuary</span>
        <h2>Discover Knowledge,<br>Inspire Curiosity</h2>
        <p>Your gateway to over 3,000 carefully curated books, journals,<br>
           and resources. A space designed for exploration,<br>
           learning, and academic excellence.</p>
        <a href="request.php" class="btn-hero">Request a Book</a>
    </div>
</section>

<!-- INFO CARDS -->
<section class="info-section">
    <div class="info-card">
        <h3>Our Mission</h3>
        <p><strong>To foster a love for reading and provide resources that support academic achievement and personal growth for all students.</strong></p>
    </div>
    <div class="info-card">
        <h3>What We Offer</h3>
        <p><strong>Extensive collection of books, quiet study spaces, research assistance, and digital resources to support your educational journey.</strong></p>
    </div>
    <div class="info-card">
        <h3>Join Our Community</h3>
        <p><strong>Connect with fellow readers, participate in book clubs, and attend workshops designed to enhance your learning experience.</strong></p>
    </div>
</section>

<!-- CATEGORIES -->
<section class="section-wrap alt">
    <div class="section-header">
        <h2>Explore by Category</h2>
        <p>Browse our diverse collection across multiple genres</p>
    </div>
    <div class="category-grid">
        <?php
        $catIcons = [
            'Fiction' => 'images/fiction.png',
            'Non-Fiction' => 'images/non-fiction.png',
            'Science' => 'images/science.png',
            'History' => 'images/history.png',
            'Technology' => 'images/technology.png',
        ];
        foreach ($categories as $cat):
            $icon = $catIcons[$cat] ?? '';
            $count = $catCounts[$cat] ?? 0;
            $slug = urlencode($cat);
        ?>
        <a href="category.php?genre=<?= $slug ?>" class="category-card">
            <?php if ($icon): ?><img src="<?= htmlspecialchars($icon) ?>" alt="<?= htmlspecialchars($cat) ?>"><?php endif; ?>
            <h4><?= htmlspecialchars($cat) ?></h4>
            <p><?= $count ?> books</p>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- FEATURED BOOKS -->
<section class="section-wrap alt" style="padding-top: 0;">
    <div class="section-header">
        <h2>Featured Books</h2>
        <p>Handpicked recommendations from our librarians</p>
    </div>
    <div class="featured-slider-container" style="position: relative; display: flex; align-items: center; padding: 0 10px;">
        <!-- Left Button -->
        <button id="slide-left" class="slide-btn" style="left: -22px;" aria-label="Slide Left">&#10094;</button>
        
        <div class="books-grid" id="featured-books-grid" style="width: 100%;">
            <?php foreach ($featuredBooks as $book): ?>
            <a href="book_detail.php?id=<?= $book['id'] ?>" class="book-card">
                <img src="<?= htmlspecialchars($book['image_path']) ?>" alt="<?= htmlspecialchars($book['title']) ?>">
                <div class="book-meta">
                    <h5><?= htmlspecialchars($book['title']) ?></h5>
                    <p><?= htmlspecialchars($book['author']) ?></p>
                </div>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Right Button -->
        <button id="slide-right" class="slide-btn" style="right: -22px;" aria-label="Slide Right">&#10095;</button>
    </div>
</section>

<!-- SCHEDULE & GUIDELINES -->
<section class="split-section">
    <div class="panel-card">
        <div class="panel-title">
            <div class="panel-dot dot-red"></div>
            <h3>Library Schedule</h3>
        </div>
        <div class="schedule-row"><span class="day">Monday – Friday</span><span class="time">8:00 AM – 5:00 PM</span></div>
        <div class="schedule-row"><span class="day">Saturday</span><span class="time">8:00 AM – 5:00 PM</span></div>
        <div class="schedule-row"><span class="day">Sunday</span><span class="closed">Closed</span></div>
    </div>
    <div class="panel-card">
        <div class="panel-title">
            <div class="panel-dot dot-green"></div>
            <h3>Library Guidelines</h3>
        </div>
        <ul class="guidelines-list">
            <li>Handle all books with care and respect</li>
            <li>Return books on or before the due date</li>
            <li>Maximum 3 books per student at a time</li>
            <li>Maintain silence in reading areas</li>
            <li>No food or drinks near books</li>
            <li>Report any damaged books immediately</li>
        </ul>
    </div>
</section>

<!-- ANNOUNCEMENTS -->
<section class="section-wrap alt">
    <div class="section-header">
        <h2>Announcements</h2>
    </div>
    <div class="announce-grid">
        <?php if (empty($announcements)): ?>
        <p style="text-align:center;color:#aaa;width:100%;">No announcements yet.</p>
        <?php else: ?>
        <?php foreach ($announcements as $ann): ?>
        <div class="announce-card">
            <span class="date"><?= date('M d, Y', strtotime($ann['date_created'])) ?></span>
            <h4><?= htmlspecialchars($ann['title']) ?></h4>
            <p><?= htmlspecialchars($ann['content']) ?></p>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<footer>
    <strong>Holy Trinity University Library</strong> &copy; <?= date('Y') ?> &nbsp;|&nbsp; Knowledge &amp; Discovery
</footer>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const grid = document.getElementById('featured-books-grid');
    const leftBtn = document.getElementById('slide-left');
    const rightBtn = document.getElementById('slide-right');

    if (grid && leftBtn && rightBtn) {
        // Scroll exactly by 208px (190px card width + 18px gap)
        leftBtn.addEventListener('click', function() {
            grid.scrollBy({ left: -208, behavior: 'smooth' });
        });
        rightBtn.addEventListener('click', function() {
            grid.scrollBy({ left: 208, behavior: 'smooth' });
        });
    }
});
</script>

</body>
</html>
