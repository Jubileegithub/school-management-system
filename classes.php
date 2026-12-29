<?php
require 'auth.php';
require_role(['admin', 'teacher', 'cashier']);

$conn = new mysqli("localhost", "root", "", "school_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";

if (isset($_POST['add_class'])) {
    $name = trim($_POST['class_name']);
    $fee  = floatval($_POST['term_fee']);
    if ($name !== '') {
        $stmt = $conn->prepare("INSERT INTO classes (class_name, term_fee) VALUES (?, ?)");
        $stmt->bind_param("sd", $name, $fee);
        $stmt->execute();
        $message = "✅ Class added: $name";
    }
}

if (isset($_POST['update_class'])) {
    $id   = intval($_POST['id']);
    $name = trim($_POST['class_name']);
    $fee  = floatval($_POST['term_fee']);
    $stmt = $conn->prepare("UPDATE classes SET class_name=?, term_fee=? WHERE id=?");
    $stmt->bind_param("sdi", $name, $fee, $id);
    $stmt->execute();
    $message = "✅ Updated: $name";
}

if (isset($_POST['delete_class'])) {
    $id = intval($_POST['id']);
    $check = $conn->query("SELECT COUNT(*) c FROM students WHERE class_id=$id")->fetch_assoc()['c'];
    if ($check > 0) {
        $message = "⚠️ Cannot delete — students are in this class.";
    } else {
        $conn->query("DELETE FROM classes WHERE id=$id");
        $message = "🗑️ Class deleted.";
    }
}

$classes = $conn->query("SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) AS student_count FROM classes c ORDER BY class_name");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Classes - School System</title>
    <style>
        body { font-family: 'Inter', Arial; background: #f0f4f8; padding: 20px; }
        h1 { color: #134e5e; }
        .msg { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .box { background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
        .form-grid { display: grid; grid-template-columns: 2fr 2fr auto; gap: 10px; align-items: end; }
        input { padding: 8px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; width: 100%; box-sizing: border-box; }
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

<h1>🏫 Classes</h1>

<?php if ($message): ?><div class="msg"><?= htmlspecialchars($message) ?></div><?php endif; ?>

<div class="box">
    <h3>➕ Add New Class</h3>
    <form method="POST" class="form-grid" style="margin-top:10px;">
        <div><label>Class Name</label><input type="text" name="class_name" placeholder="e.g. Form 1" required></div>
        <div><label>Term Fee (MK)</label><input type="number" name="term_fee" step="0.01" min="0" required></div>
        <div><button type="submit" name="add_class">Add</button></div>
    </form>
</div>

<h3>📋 All Classes</h3>
<table>
    <tr><th>Class Name</th><th>Term Fee</th><th>Students</th><th>Update</th><th>Delete</th></tr>
    <?php while ($c = $classes->fetch_assoc()): ?>
        <tr>
            <form method="POST">
                <td>
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <input type="text" name="class_name" value="<?= htmlspecialchars($c['class_name']) ?>" required>
                </td>
                <td><input type="number" name="term_fee" step="0.01" value="<?= $c['term_fee'] ?>" required></td>
                <td><strong><?= $c['student_count'] ?></strong></td>
                <td><button type="submit" name="update_class" class="btn-save">💾 Save</button></td>
            </form>
            <td>
                <form method="POST" onsubmit="return confirm('Delete this class?')">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button type="submit" name="delete_class" class="btn-del">🗑️</button>
                </form>
            </td>
        </tr>
    <?php endwhile; ?>
</table>

<a href="dashboard.php" class="back">← Back to Dashboard</a>

</body>
</html>