<?php
require 'auth.php';
require_role(['admin']);

$conn = new mysqli("localhost", "root", "", "school_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";

if (isset($_POST['add_staff'])) {
    $username  = trim($_POST['username']);
    $password  = $_POST['password'];
    $full_name = trim($_POST['full_name']);
    $role      = $_POST['role'];

    if ($username !== '' && $password !== '' && $full_name !== '') {
        $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $message = "❌ Username already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $hashed, $full_name, $role);
            $stmt->execute();
            $message = "✅ Added: $full_name ($role)";
        }
    }
}

if (isset($_POST['update_staff'])) {
    $id        = intval($_POST['id']);
    $full_name = trim($_POST['full_name']);
    $role      = $_POST['role'];
    $password  = $_POST['password'];

    if ($password !== '') {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET full_name=?, role=?, password=? WHERE id=?");
        $stmt->bind_param("sssi", $full_name, $role, $hashed, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET full_name=?, role=? WHERE id=?");
        $stmt->bind_param("ssi", $full_name, $role, $id);
    }
    $stmt->execute();
    $message = "✅ Updated: $full_name";
}

if (isset($_POST['delete_staff'])) {
    $id = intval($_POST['id']);
    $username = $conn->query("SELECT username FROM users WHERE id=$id")->fetch_assoc()['username'];
    if ($username === 'admin') {
        $message = "⚠️ Cannot delete main admin.";
    } else {
        $conn->query("DELETE FROM users WHERE id=$id");
        $message = "🗑️ Staff removed.";
    }
}

$staff = $conn->query("SELECT * FROM users ORDER BY role, full_name");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Staff - School System</title>
    <style>
        body { font-family: 'Inter', Arial; background: #f0f4f8; padding: 20px; }
        h1 { color: #134e5e; }
        .msg { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .box { background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
        .form-grid { display: grid; grid-template-columns: 2fr 2fr 2fr 2fr auto; gap: 10px; align-items: end; }
        input, select { padding: 8px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; width: 100%; box-sizing: border-box; }
        button { padding: 10px 18px; border: none; border-radius: 5px; background: #134e5e; color: white; cursor: pointer; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #134e5e; color: white; }
        .btn-save { background: #007bff; padding: 5px 10px; font-size: 12px; }
        .btn-del { background: #dc3545; padding: 5px 10px; font-size: 12px; }
        .back { margin-top: 20px; display: inline-block; background: #134e5e; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; }
    </style>
</head>
<body>

<h1>👨‍🏫 Staff Management</h1>

<?php if ($message): ?><div class="msg"><?= htmlspecialchars($message) ?></div><?php endif; ?>

<div class="box">
    <h3>➕ Add Staff</h3>
    <form method="POST" class="form-grid" style="margin-top:10px;">
        <div><label>Full Name</label><input type="text" name="full_name" required></div>
        <div><label>Username</label><input type="text" name="username" required></div>
        <div><label>Password</label><input type="text" name="password" required></div>
        <div><label>Role</label>
            <select name="role" required>
                <option value="teacher">Teacher</option>
                <option value="cashier">Cashier</option>
                <option value="admin">Admin</option>
            </select>
        </div>
        <div><button type="submit" name="add_staff">Add</button></div>
    </form>
</div>

<h3>📋 All Staff</h3>
<table>
    <tr><th>Full Name</th><th>Username</th><th>Role</th><th>New Password</th><th>Update</th><th>Delete</th></tr>
    <?php while ($s = $staff->fetch_assoc()): ?>
        <tr>
            <form method="POST">
                <td>
                    <input type="hidden" name="id" value="<?= $s['id'] ?>">
                    <input type="text" name="full_name" value="<?= htmlspecialchars($s['full_name']) ?>" required>
                </td>
                <td><?= htmlspecialchars($s['username']) ?></td>
                <td>
                    <select name="role">
                        <option value="admin" <?= $s['role']=='admin'?'selected':'' ?>>Admin</option>
                        <option value="teacher" <?= $s['role']=='teacher'?'selected':'' ?>>Teacher</option>
                        <option value="cashier" <?= $s['role']=='cashier'?'selected':'' ?>>Cashier</option>
                    </select>
                </td>
                <td><input type="text" name="password" placeholder="Leave blank to keep"></td>
                <td><button type="submit" name="update_staff" class="btn-save">💾 Save</button></td>
            </form>
            <td>
                <form method="POST" onsubmit="return confirm('Delete this staff?')">
                    <input type="hidden" name="id" value="<?= $s['id'] ?>">
                    <button type="submit" name="delete_staff" class="btn-del">🗑️</button>
                </form>
            </td>
        </tr>
    <?php endwhile; ?>
</table>

<a href="dashboard.php" class="back">← Back to Dashboard</a>

</body>
</html>