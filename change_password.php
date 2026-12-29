<?php
require 'auth.php';
require_login();

$conn = new mysqli("localhost", "root", "", "school_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = ""; $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current'] ?? '';
    $new     = $_POST['new'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $username = $_SESSION['username'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user) {
        $error = "User not found";
    } elseif (!password_verify($current, $user['password']) && $current !== $user['password']) {
        $error = "❌ Current password wrong";
    } elseif (strlen($new) < 6) {
        $error = "❌ New password too short (min 6)";
    } elseif ($new !== $confirm) {
        $error = "❌ Passwords don't match";
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
        $stmt->bind_param("ss", $hashed, $username);
        $stmt->execute();
        $message = "✅ Password changed!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Change Password - School System</title>
    <style>
        body { font-family: 'Inter', Arial; background: linear-gradient(135deg, #134e5e, #71b280); min-height: 100vh; margin: 0; display: flex; align-items: center; justify-content: center; }
        .box { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); width: 340px; }
        h2 { text-align: center; color: #134e5e; margin-top: 0; }
        label { display: block; margin: 15px 0 5px; font-size: 14px; color: #555; }
        input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #134e5e; color: white; border: none; border-radius: 6px; margin-top: 20px; cursor: pointer; font-weight: bold; }
        .msg { padding: 10px; border-radius: 6px; margin-bottom: 10px; text-align: center; font-size: 14px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .back { text-align: center; margin-top: 15px; }
        .back a { color: #134e5e; text-decoration: none; font-size: 13px; }
    </style>
</head>
<body>
    <div class="box">
        <h2>🔐 Change Password</h2>
        <?php if ($message): ?><div class="msg success"><?= $message ?></div><?php endif; ?>
        <?php if ($error): ?><div class="msg error"><?= $error ?></div><?php endif; ?>
        <form method="POST">
            <label>Current Password</label>
            <input type="password" name="current" required>
            <label>New Password (min 6)</label>
            <input type="password" name="new" required>
            <label>Confirm New Password</label>
            <input type="password" name="confirm" required>
            <button type="submit">Change Password</button>
        </form>
        <div class="back"><a href="dashboard.php">← Back to Dashboard</a></div>
    </div>
</body>
</html>