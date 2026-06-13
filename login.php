<?php
session_start();
require_once 'db_connect.php';

// Handle JSON POST login request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    $role     = $data['role'] ?? 'student';

    if ($role === 'admin') {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE student_id = ? AND role = 'admin' LIMIT 1");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin = $result->fetch_assoc();
            $stmt->close();
            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['user_id']  = $admin['id'];
                $_SESSION['role']     = 'admin';
                $_SESSION['fullname'] = $admin['fullname'] ?? 'Administrator';
                echo json_encode(['success' => true, 'redirect' => 'admin.php']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid admin credentials.']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE student_id = ? AND role = 'student' LIMIT 1");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['role']       = 'student';
                $_SESSION['fullname']   = $user['fullname'];
                $_SESSION['student_id'] = $user['student_id'];
                echo json_encode(['success' => true, 'redirect' => 'home.php']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid Student ID or password.']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HTU Library - Login</title>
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
            background: linear-gradient(135deg, #8c1515 0%, #be3835 50%, #d4534f 100%);
        }

        /* Header */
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

        /* Main area */
        .main-area {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        /* Login card */
        .login-card {
            width: 420px;
            background: #f8f8f8;
            border-radius: 24px;
            padding: 45px 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
            text-align: center;
        }
        .login-card .card-logo {
            height: 80px;
            width: auto;
            margin-bottom: 15px;
        }
        .login-card h2 {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 22px;
            color: #1a1a1a;
            font-weight: normal;
            margin-bottom: 4px;
        }
        .login-card .subtitle {
            display: block;
            font-size: 13px;
            color: #888;
            margin-bottom: 25px;
        }

        /* Input group */
        .input-group {
            position: relative;
            margin-bottom: 16px;
            text-align: left;
        }
        .input-group .icon {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }
        .input-group input {
            width: 100%;
            padding: 12px 14px 12px 42px;
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            background: #fff;
            color: #333;
            transition: border-color 0.2s;
            outline: none;
        }
        .input-group input:focus {
            border-color: #be3835;
        }

        /* Role select */
        .role-select {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            background: #fff;
            color: #333;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%23be3835' stroke-width='2' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
            cursor: pointer;
            margin-bottom: 18px;
            outline: none;
            transition: border-color 0.2s;
        }
        .role-select:focus { border-color: #be3835; }

        /* Error message */
        #error-msg {
            display: none;
            color: #be3835;
            font-size: 13px;
            margin-bottom: 10px;
            text-align: left;
            background: #fff0f0;
            border: 1px solid #f5c6c6;
            border-radius: 6px;
            padding: 8px 12px;
        }

        /* Submit button */
        .btn-login {
            width: 100%;
            background: linear-gradient(135deg, #8c1515, #be3835);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-size: 15px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: opacity 0.2s, transform 0.1s;
            letter-spacing: 0.3px;
        }
        .btn-login:hover  { opacity: 0.88; }
        .btn-login:active { transform: scale(0.98); }

        /* Signup link */
        .signup-text {
            margin-top: 20px;
            font-size: 13px;
            color: #666;
        }
        .signup-text a {
            color: #be3835;
            text-decoration: none;
            font-weight: 600;
        }
        .signup-text a:hover { text-decoration: underline; }

        /* Divider */
        .divider {
            height: 1px;
            background: #e8e8e8;
            margin: 20px 0;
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

    <!-- Main Content -->
    <main class="main-area">
        <div class="login-card">
            <img src="images/htulogo.png" alt="HTU Logo" class="card-logo">
            <h2>HTU Library Portal</h2>
            <span class="subtitle">Sign in to continue</span>

            <form id="login-form" onsubmit="login(event)">

                <!-- Username -->
                <div class="input-group">
                    <span class="icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="#be3835">
                            <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
                        </svg>
                    </span>
                    <input type="text" id="username" name="username" placeholder="Student ID or Username" autocomplete="username" required>
                </div>

                <!-- Password -->
                <div class="input-group">
                    <span class="icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="#be3835">
                            <path d="M18 8h-1V6c0-2.8-2.2-5-5-5S7 3.2 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.7 1.4-3.1 3.1-3.1 1.7 0 3.1 1.4 3.1 3.1v2z"/>
                        </svg>
                    </span>
                    <input type="password" id="password" name="password" placeholder="Password" autocomplete="current-password" required>
                </div>

                <!-- Role -->
                <select id="role" name="role" class="role-select">
                    <option value="student">Student</option>
                    <option value="admin">Admin</option>
                </select>

                <!-- Error -->
                <div id="error-msg"></div>

                <!-- Submit -->
                <button type="submit" class="btn-login">Sign In</button>
            </form>

            <div class="divider"></div>
            <p class="signup-text">
                Don't have an account? <a href="register.php">Sign up</a>
            </p>
        </div>
    </main>

    <script>
        async function login(event) {
            event.preventDefault();

            const username  = document.getElementById('username').value.trim();
            const password  = document.getElementById('password').value;
            const role      = document.getElementById('role').value;
            const errorDiv  = document.getElementById('error-msg');
            const btn       = document.querySelector('.btn-login');

            errorDiv.style.display = 'none';
            btn.textContent = 'Signing in...';
            btn.disabled = true;

            try {
                const response = await fetch('login.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username, password, role })
                });

                const result = await response.json();

                if (result.success) {
                    btn.textContent = 'Redirecting...';
                    window.location.href = result.redirect;
                } else {
                    errorDiv.textContent = result.message || 'Invalid credentials. Please try again.';
                    errorDiv.style.display = 'block';
                    btn.textContent = 'Sign In';
                    btn.disabled = false;
                }
            } catch (err) {
                errorDiv.textContent = 'Connection error. Please try again.';
                errorDiv.style.display = 'block';
                btn.textContent = 'Sign In';
                btn.disabled = false;
            }
        }
    </script>
</body>
</html>
