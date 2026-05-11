<?php
// ============================================================
// admin/login.php  –  Admin login with session management
// ============================================================
require_once __DIR__ . '/../php/config.php';

// If already logged in, redirect to dashboard
if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM admin_users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Regenerate session ID to prevent fixation attacks
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username']  = $user['username'];

            // Set a "remember me" cookie for 7 days
            if (!empty($_POST['remember'])) {
                setcookie('admin_remember', base64_encode($user['username']), time() + (7 * 24 * 3600), '/', '', false, true);
            }

            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login – Portfolio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background: #0a0a0a;
            font-family: 'Syne', sans-serif;
            color: #e0e0e0;
        }
        .login-box {
            background: #111;
            border: 1px solid #2a2a2a;
            border-radius: 4px;
            padding: 2.5rem;
            width: 380px;
        }
        .login-box h1 { font-size: 1.4rem; color: #7fff7f; margin-bottom: 0.3rem; }
        .login-box p  { font-size: .8rem; color: #555; margin-bottom: 1.8rem; font-family: 'Space Mono', monospace; }
        label  { display: block; font-size: .75rem; color: #888; margin-bottom: .35rem; letter-spacing: .05em; text-transform: uppercase; }
        input[type=text], input[type=password] {
            width: 100%; padding: .7rem .9rem;
            background: #0d0d0d; border: 1px solid #2a2a2a;
            color: #e0e0e0; font-family: 'Space Mono', monospace;
            font-size: .9rem; border-radius: 3px;
            transition: border-color .2s;
        }
        input:focus { outline: none; border-color: #7fff7f; }
        .field { margin-bottom: 1.2rem; }
        .remember { display: flex; align-items: center; gap: .5rem; font-size: .8rem; color: #666; margin-bottom: 1.5rem; cursor: pointer; }
        .remember input { width: auto; }
        .btn {
            width: 100%; padding: .8rem;
            background: #7fff7f; color: #0a0a0a;
            border: none; font-family: 'Syne', sans-serif;
            font-weight: 700; font-size: .95rem; cursor: pointer;
            border-radius: 3px; transition: background .2s;
        }
        .btn:hover { background: #5fdf5f; }
        .error { background: #1a0000; border: 1px solid #500; color: #f88; padding: .7rem .9rem; border-radius: 3px; font-size: .85rem; margin-bottom: 1.2rem; }
    </style>
</head>
<body>
<div class="login-box">
    <h1>Admin Panel</h1>
    <p>// portfolio management system</p>
    <?php if ($error): ?>
        <div class="error"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autocomplete="username">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <label class="remember">
            <input type="checkbox" name="remember"> Remember me for 7 days
        </label>
        <button type="submit" class="btn">Sign In</button>
    </form>
</div>
</body>
</html>
