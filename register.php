<?php
session_start();
require_once 'db_connect.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id  = trim($_POST['student_id']  ?? '');
    $fullname    = trim($_POST['fullname']     ?? '');
    $gender      = trim($_POST['gender']       ?? '');
    $email       = trim($_POST['email']        ?? '');
    $contact     = trim($_POST['contact']      ?? '');
    $day         = trim($_POST['birth_day']    ?? '');
    $month       = trim($_POST['birth_month']  ?? '');
    $year        = trim($_POST['birth_year']   ?? '');
    $address     = trim($_POST['address']      ?? '');
    $password    = $_POST['password']          ?? '';
    $terms       = isset($_POST['terms']);

    // Basic validation
    if (!$student_id || !$fullname || !$email || !$password) {
        $error = 'Please fill in all required fields.';
    } elseif (!$terms) {
        $error = 'You must agree to the Terms and Conditions.';
    } else {
        // Build birth date
        $birth_date = null;
        if ($year && $month && $day) {
            $birth_date = sprintf('%04d-%02d-%02d', (int)$year, (int)$month, (int)$day);
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        try {
            $db = getDB();

            // Check duplicate student_id
            $check = $db->prepare("SELECT id FROM users WHERE student_id = ? LIMIT 1");
            $check->bind_param("s", $student_id);
            $check->execute();
            $check_res = $check->get_result();
            if ($check_res->num_rows > 0) {
                $error = 'Student ID already exists. Please use a different ID or login.';
                $check->close();
            } else {
                $check->close();
                $stmt = $db->prepare("
                    INSERT INTO users (student_id, fullname, gender, email, contact, birth_date, address, password, role, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'student', NOW())
                ");
                $stmt->bind_param("ssssssss", $student_id, $fullname, $gender, $email, $contact, $birth_date, $address, $hashed);
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: login.php?registered=1');
                    exit;
                } else {
                    $error = 'Registration failed: ' . $stmt->error;
                    $stmt->close();
                }
            }
        } catch (Exception $e) {
            $error = 'Registration failed: ' . $e->getMessage();
        }
    }
}

$showSuccess = isset($_GET['registered']) && $_GET['registered'] == '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HTU Library - Register</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: #f0f0f0;
        }

        /* ── Header ── */
        .site-header {
            background: #ffffff;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 50px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.10);
            flex-shrink: 0;
            z-index: 10;
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .header-left img {
            height: 55px;
            width: auto;
        }
        .header-left .site-title h1 {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 20px;
            color: #111111;
            font-weight: 700;
            line-height: 1.2;
        }
        .header-left .site-title p {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #222222;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-top: 2px;
        }
        .header-right a {
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            color: #be3835;
            text-decoration: none;
            font-weight: 600;
            padding: 8px 18px;
            border: 1.5px solid #be3835;
            border-radius: 8px;
            transition: background 0.2s, color 0.2s;
        }
        .header-right a:hover {
            background: #be3835;
            color: #fff;
        }

        /* ── Main container ── */
        .main-container {
            max-width: 700px;
            margin: 0 auto;
            padding: 40px 20px;
            width: 100%;
        }

        /* ── Form header ── */
        .form-header {
            text-align: center;
            margin-bottom: 28px;
        }
        .form-header h2 {
            font-family: 'Inter', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 8px;
        }
        .form-header p {
            font-size: 14px;
            color: #666;
            line-height: 1.5;
        }

        /* ── Banner messages ── */
        .banner-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            border-radius: 8px;
            padding: 12px 18px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        .banner-error {
            background: #fff0f0;
            border: 1px solid #f5c6c6;
            color: #be3835;
            border-radius: 8px;
            padding: 12px 18px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        /* ── Form card ── */
        .form-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        /* ── Field styling ── */
        .field-row {
            margin-bottom: 20px;
        }
        .field-row label {
            display: block;
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            color: #555;
            font-weight: 600;
            margin-bottom: 6px;
        }
        .field-row input[type="text"],
        .field-row input[type="email"],
        .field-row input[type="tel"],
        .field-row input[type="password"],
        .field-row input[type="number"] {
            width: 100%;
            padding: 12px 15px;
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            color: #333;
            background: #fff;
            outline: none;
            transition: border-color 0.2s;
        }
        .field-row input:focus {
            border-color: #be3835;
        }

        /* ── Gender pills ── */
        .gender-pills {
            display: flex;
            gap: 10px;
            margin-top: 2px;
        }
        .gender-pills input[type="radio"] {
            display: none;
        }
        .gender-pills label {
            display: inline-block;
            padding: 8px 24px;
            border-radius: 20px;
            background: #eeeeee;
            color: #333;
            font-size: 13px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            margin-bottom: 0;
            transition: background 0.2s, color 0.2s;
            border: 1.5px solid transparent;
            user-select: none;
        }
        .gender-pills input[type="radio"]:checked + label {
            background: #8c1515;
            color: #ffffff;
            border-color: #8c1515;
        }
        .gender-pills label:hover {
            border-color: #be3835;
        }

        /* ── Birth date row ── */
        .birth-row {
            display: flex;
            gap: 10px;
        }
        .birth-row input {
            flex: 1;
            padding: 12px 10px;
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            color: #333;
            text-align: center;
            outline: none;
            transition: border-color 0.2s;
        }
        .birth-row input:focus {
            border-color: #be3835;
        }

        /* ── Terms checkbox ── */
        .terms-row {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 22px;
        }
        .terms-row input[type="checkbox"] {
            margin-top: 2px;
            accent-color: #be3835;
            width: 16px;
            height: 16px;
            cursor: pointer;
            flex-shrink: 0;
        }
        .terms-row span {
            font-size: 13px;
            color: #555;
            line-height: 1.5;
        }
        .terms-row a {
            color: #be3835;
            text-decoration: none;
            font-weight: 600;
        }
        .terms-row a:hover { text-decoration: underline; }

        /* ── Submit button ── */
        .btn-register {
            width: 100%;
            background: linear-gradient(135deg, #8c1515, #be3835);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-size: 15px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: opacity 0.2s, transform 0.1s;
            letter-spacing: 0.3px;
            margin-bottom: 16px;
        }
        .btn-register:hover  { opacity: 0.88; }
        .btn-register:active { transform: scale(0.98); }

        /* ── Login link ── */
        .login-link {
            text-align: center;
            font-size: 13px;
            color: #666;
        }
        .login-link a {
            color: #be3835;
            text-decoration: none;
            font-weight: 600;
        }
        .login-link a:hover { text-decoration: underline; }

        /* ── Divider ── */
        .divider {
            height: 1px;
            background: #f0f0f0;
            margin: 24px 0;
        }

        /* ── Section label ── */
        .section-label {
            font-size: 11px;
            font-weight: 700;
            color: #aaa;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 16px;
            margin-top: 4px;
        }
    </style>
</head>
<body>

    <!-- Site Header -->
    <header class="site-header">
        <div class="header-left">
            <img src="images/htulogo.png" alt="HTU Logo">
            <div class="site-title">
                <h1>Holy Trinity University Library</h1>
                <p>Knowledge &amp; Discovery</p>
            </div>
        </div>
        <div class="header-right">
            <a href="login.php">Login</a>
        </div>
    </header>

    <!-- Main content -->
    <div class="main-container">

        <!-- Form header -->
        <div class="form-header">
            <h2>Register Form</h2>
            <p>Fill in the details below to become a Trinitas Library borrower</p>
        </div>

        <!-- Success / Error banners -->
        <?php if ($showSuccess): ?>
            <div class="banner-success">
                &#10003; Registration successful! Please <a href="login.php" style="color:#155724;font-weight:700;">login</a>.
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="banner-error">
                &#9888; <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Form card -->
        <div class="form-card">
            <form method="POST" action="register.php">

                <p class="section-label">Personal Information</p>

                <!-- Student ID -->
                <div class="field-row">
                    <label for="student-id">Student ID <span style="color:#be3835">*</span></label>
                    <input type="text" id="student-id" name="student_id"
                           placeholder="e.g. 2024100949"
                           value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>"
                           required>
                </div>

                <!-- Full Name -->
                <div class="field-row">
                    <label for="fullname">Full Name <span style="color:#be3835">*</span></label>
                    <input type="text" id="fullname" name="fullname"
                           placeholder="Lastname, Firstname, Middlename"
                           value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>"
                           required>
                </div>

                <!-- Gender pills -->
                <div class="field-row">
                    <label>Gender</label>
                    <div class="gender-pills">
                        <input type="radio" id="gender-male" name="gender" value="Male"
                            <?= (($_POST['gender'] ?? '') === 'Male') ? 'checked' : '' ?>>
                        <label for="gender-male">Male</label>

                        <input type="radio" id="gender-female" name="gender" value="Female"
                            <?= (($_POST['gender'] ?? '') === 'Female') ? 'checked' : '' ?>>
                        <label for="gender-female">Female</label>
                    </div>
                </div>

                <!-- Email -->
                <div class="field-row">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email"
                           placeholder="yourname@example.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <!-- Contact -->
                <div class="field-row">
                    <label for="contact">Contact Number</label>
                    <input type="tel" id="contact" name="contact"
                           placeholder="09XXXXXXXXX"
                           value="<?= htmlspecialchars($_POST['contact'] ?? '') ?>">
                </div>

                <!-- Birth Date -->
                <div class="field-row">
                    <label>Birth Date</label>
                    <div class="birth-row">
                        <input type="text" name="birth_day"   placeholder="DD"   maxlength="2"
                               value="<?= htmlspecialchars($_POST['birth_day'] ?? '') ?>">
                        <input type="text" name="birth_month" placeholder="MM"   maxlength="2"
                               value="<?= htmlspecialchars($_POST['birth_month'] ?? '') ?>">
                        <input type="text" name="birth_year"  placeholder="YYYY" maxlength="4"
                               value="<?= htmlspecialchars($_POST['birth_year'] ?? '') ?>">
                    </div>
                </div>

                <!-- Address -->
                <div class="field-row">
                    <label for="address">Home Address</label>
                    <input type="text" id="address" name="address"
                           placeholder="House No., Street, Barangay, City"
                           value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
                </div>

                <div class="divider"></div>
                <p class="section-label">Account Credentials</p>



                <!-- Password -->
                <div class="field-row">
                    <label for="password">Password <span style="color:#be3835">*</span></label>
                    <input type="password" id="password" name="password"
                           placeholder="Create a strong password"
                           required>
                </div>

                <div class="divider"></div>

                <!-- Terms -->
                <div class="terms-row">
                    <input type="checkbox" id="terms" name="terms"
                           <?= isset($_POST['terms']) ? 'checked' : '' ?>>
                    <span>
                        By signing up you are agreeing to our
                        <a href="terms_and_conditions.html">Terms and Conditions</a>
                    </span>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn-register">Register</button>

                <!-- Login link -->
                <p class="login-link">
                    Already have an account? <a href="login.php">Login here</a>
                </p>

            </form>
        </div><!-- /form-card -->
    </div><!-- /main-container -->

</body>
</html>
