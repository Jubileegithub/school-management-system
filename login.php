<?php
session_start();
$conn = new mysqli("localhost", "root", "", "school_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $valid = false;
        if (password_verify($password, $user['password']) || $password === $user['password']) {
            $valid = true;
        }

        if ($valid) {
            $_SESSION['logged_in'] = true;
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "❌ Wrong password";
        }
    } else {
        $error = "❌ User not found";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>School Login</title>
    <style>
        body { font-family: 'Segoe UI', Arial; background: linear-gradient(135deg, #134e5e, #71b280); height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0; }
        .box { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); width: 340px; }
        h2 { text-align: center; margin-top: 0; color: #134e5e; }
        label { display: block; margin: 15px 0 5px; font-size: 14px; color: #555; }
        input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 14px; }
        button { width: 100%; padding: 12px; background: #134e5e; color: white; border: none; border-radius: 6px; margin-top: 20px; font-size: 15px; cursor: pointer; font-weight: bold; }
        button:hover { background: #0e3a45; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 6px; margin-bottom: 10px; text-align: center; font-size: 14px; }
        .hint { text-align: center; color: #888; font-size: 12px; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="box">
        <h2>🎓 School System Login</h2>
        <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
        <form method="POST">
            <label>Username</label>
            <input type="text" name="username" required autofocus>
            <label>Password</label>
            <input type="password" name="password" required>
            <button type="submit">Login</button>
        </form>
        <div class="hint">admin / admin123</div>
    </div>
</body>
</html>