<?php
require 'auth.php';
require_role(['admin', 'teacher', 'cashier']);

$conn = new mysqli("localhost", "root", "", "school_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";

if (isset($_POST['add_student'])) {
    $name    = trim($_POST['full_name']);
    $gender  = $_POST['gender'];
    $dob     = $_POST['dob'];
    $class_id = intval($_POST['class_id']);
    $parent  = trim($_POST['parent_name']);
    $phone   = trim($_POST['parent_phone']);

    $last = $conn->query("SELECT id FROM students ORDER BY id DESC LIMIT 1")->fetch_assoc();
    $next = ($last ? $last['id'] : 0) + 1;
    $code = 'STD-' . str_pad($next, 4, '0', STR_PAD_LEFT);

    if ($name !== '' && $class_id > 0) {
        $stmt = $conn->prepare("INSERT INTO students (student_code, full_name, gender, dob, class_id, parent_name, parent_phone) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssiss", $code, $name, $gender, $dob, $class_id, $parent, $phone);
        $stmt->execute();
        $message = "✅ Registered $name ($code)";
    }
}

$classes = $conn->query("SELECT * FROM classes ORDER BY class_name");
$students = $conn->query("
    SELECT s.*, c.class_name 
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id 
    ORDER BY s.id DESC
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Students - School System</title>
    <style>
        body { font-family: 'Inter', Arial; background: #f0f4f8; padding: 20px; }
        h1 { color: #134e5e; }
        .msg { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .box { background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; align-items: end; }
        input, select { padding: 8px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; width: 100%; box-sizing: border-box; }
        button { padding: 10px 18px; border: none; border-radius: 5px; background: #134e5e; color: white; cursor: pointer; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #134e5e; color: white; }
        .back { margin-top: 20px; display: inline-block; background: #134e5e; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; }
    </style>
</head>
<body>

<h1>👨‍🎓 Students</h1>

<?php if ($message): ?><div class="msg"><?= htmlspecialchars($message) ?></div><?php endif; ?>

<div class="box">
    <h3>➕ Register New Student</h3>
    <form method="POST" class="form-grid" style="margin-top:10px;">
        <div><label>Full Name</label><input type="text" name="full_name" required></div>
        <div><label>Gender</label>
            <select name="gender">
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
        </div>
        <div><label>Date of Birth</label><input type="date" name="dob"></div>
        <div><label>Class</label>
            <select name="class_id" required>
                <option value="">-- Select --</option>
                <?php while ($c = $classes->fetch_assoc()): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div><label>Parent/Guardian</label><input type="text" name="parent_name"></div>
        <div><label>Parent Phone</label><input type="text" name="parent_phone" placeholder="e.g. 0991234567"></div>
        <div><button type="submit" name="add_student">Register</button></div>
    </form>
</div>

<h3>📋 All Students</h3>
<table>
    <tr><th>Code</th><th>Name</th><th>Class</th><th>Gender</th><th>Parent Phone</th><th>Registered</th></tr>
    <?php while ($s = $students->fetch_assoc()): ?>
        <tr>
            <td><strong><?= $s['student_code'] ?></strong></td>
            <td><?= htmlspecialchars($s['full_name']) ?></td>
            <td><?= htmlspecialchars($s['class_name'] ?? '-') ?></td>
            <td><?= $s['gender'] ?></td>
            <td><?= htmlspecialchars($s['parent_phone'] ?: '-') ?></td>
            <td><?= date('Y-m-d', strtotime($s['created_at'])) ?></td>
        </tr>
    <?php endwhile; ?>
</table>

<a href="dashboard.php" class="back">← Back to Dashboard</a>

</body>
</html>