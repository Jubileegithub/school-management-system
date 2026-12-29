<?php
require 'auth.php';
require_role(['admin', 'teacher']);

$conn = new mysqli("localhost", "root", "", "school_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";

// Add / update mark
if (isset($_POST['save_mark'])) {
    $student_id = intval($_POST['student_id']);
    $subject    = trim($_POST['subject']);
    $term       = $_POST['term'];
    $mark       = floatval($_POST['mark']);

    // Auto-grade
    if ($mark >= 80) $grade = 'A';
    elseif ($mark >= 70) $grade = 'B';
    elseif ($mark >= 60) $grade = 'C';
    elseif ($mark >= 50) $grade = 'D';
    else $grade = 'F';

    $user = $conn->query("SELECT id FROM users WHERE username='" . $conn->real_escape_string($_SESSION['username']) . "'")->fetch_assoc();
    $uid = intval($user['id'] ?? 1);

    if ($student_id > 0 && $subject !== '' && $mark >= 0) {
        // Check if mark exists for same student+subject+term → update
        $check = $conn->query("SELECT id FROM marks WHERE student_id=$student_id AND subject='" . $conn->real_escape_string($subject) . "' AND term='" . $conn->real_escape_string($term) . "'");
        if ($check->num_rows > 0) {
            $row = $check->fetch_assoc();
            $id = $row['id'];
            $stmt = $conn->prepare("UPDATE marks SET mark=?, grade=?, recorded_by=? WHERE id=?");
            $stmt->bind_param("dsii", $mark, $grade, $uid, $id);
            $stmt->execute();
            $message = "✅ Mark updated: $subject = $mark ($grade)";
        } else {
            $stmt = $conn->prepare("INSERT INTO marks (student_id, subject, term, mark, grade, recorded_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issddi", $student_id, $subject, $term, $mark, $grade, $uid);
            $stmt->execute();
            $message = "✅ Mark saved: $subject = $mark ($grade)";
        }
    }
}

// Delete mark
if (isset($_POST['delete_mark'])) {
    $id = intval($_POST['id']);
    $conn->query("DELETE FROM marks WHERE id=$id");
    $message = "🗑️ Mark deleted.";
}

$students = $conn->query("
    SELECT s.id, s.student_code, s.full_name, c.class_name 
    FROM students s LEFT JOIN classes c ON s.class_id = c.id
    ORDER BY s.full_name
");

$filter_student = intval($_GET['student_id'] ?? 0);
$filter_term    = $_GET['term'] ?? 'Term 1';

$marks = $conn->query("
    SELECT m.*, s.full_name, s.student_code, c.class_name
    FROM marks m
    LEFT JOIN students s ON m.student_id = s.id
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE m.term = '" . $conn->real_escape_string($filter_term) . "'
    " . ($filter_student > 0 ? "AND m.student_id = $filter_student" : "") . "
    ORDER BY s.full_name, m.subject
");

// For report card
$report_student = $filter_student > 0 ? $conn->query("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id=c.id WHERE s.id=$filter_student")->fetch_assoc() : null;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Marks & Reports - School System</title>
    <style>
        body { font-family: 'Inter', Arial; background: #f0f4f8; padding: 20px; }
        h1 { color: #134e5e; }
        .msg { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .box { background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
        .form-grid { display: grid; grid-template-columns: 2fr 2fr 1fr 1fr auto; gap: 10px; align-items: end; }
        input, select { padding: 8px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; width: 100%; box-sizing: border-box; }
        button { padding: 10px 18px; border: none; border-radius: 5px; background: #134e5e; color: white; cursor: pointer; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #134e5e; color: white; }
        .grade { padding: 3px 10px; border-radius: 10px; font-weight: bold; font-size: 12px; color: white; display: inline-block; }
        .A { background: #28a745; }
        .B { background: #007bff; }
        .C { background: #fd7e14; }
        .D { background: #6c757d; }
        .F { background: #dc3545; }
        .filter { background: white; padding: 15px; border-radius: 12px; margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .btn-print { background: #007bff; padding: 5px 12px; font-size: 12px; }
        .btn-del { background: #dc3545; padding: 5px 10px; font-size: 12px; }
        .back { margin-top: 20px; display: inline-block; background: #134e5e; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; }
    </style>
</head>
<body>

<h1>📝 Marks & Report Cards</h1>

<?php if ($message): ?><div class="msg"><?= htmlspecialchars($message) ?></div><?php endif; ?>

<div class="box">
    <h3>➕ Enter / Update Mark</h3>
    <form method="POST" class="form-grid" style="margin-top:10px;">
        <div><label>Student</label>
            <select name="student_id" required>
                <option value="">-- Select --</option>
                <?php while ($s = $students->fetch_assoc()): ?>
                    <option value="<?= $s['id'] ?>"><?= $s['student_code'] ?> - <?= htmlspecialchars($s['full_name']) ?> (<?= $s['class_name'] ?? '-' ?>)</option>
                <?php endwhile; ?>
            </select>
        </div>
        <div><label>Subject</label>
            <input type="text" name="subject" list="subjects" placeholder="e.g. Mathematics" required>
            <datalist id="subjects">
                <option>Mathematics</option><option>English</option><option>Chichewa</option>
                <option>Biology</option><option>Chemistry</option><option>Physics</option>
                <option>Geography</option><option>History</option><option>Agriculture</option>
                <option>Bible Knowledge</option><option>French</option>
            </datalist>
        </div>
        <div><label>Term</label>
            <select name="term">
                <option value="Term 1">Term 1</option>
                <option value="Term 2">Term 2</option>
                <option value="Term 3">Term 3</option>
            </select>
        </div>
        <div><label>Mark (0-100)</label>
            <input type="number" name="mark" step="0.01" min="0" max="100" required>
        </div>
        <div><button type="submit" name="save_mark" style="background:#28a745;">Save</button></div>
    </form>
</div>

<div class="filter">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <label>View term:</label>
        <select name="term">
            <option value="Term 1" <?= $filter_term=='Term 1'?'selected':'' ?>>Term 1</option>
            <option value="Term 2" <?= $filter_term=='Term 2'?'selected':'' ?>>Term 2</option>
            <option value="Term 3" <?= $filter_term=='Term 3'?'selected':'' ?>>Term 3</option>
        </select>
        <label>Student (optional for report):</label>
        <select name="student_id">
            <option value="0">-- All --</option>
            <?php $students2 = $conn->query("SELECT id, student_code, full_name FROM students ORDER BY full_name"); while ($s = $students2->fetch_assoc()): ?>
                <option value="<?= $s['id'] ?>" <?= $filter_student==$s['id']?'selected':'' ?>><?= $s['student_code'] ?> - <?= htmlspecialchars($s['full_name']) ?></option>
            <?php endwhile; ?>
        </select>
        <button type="submit" style="background:#2a5298;">Show</button>
    </form>
    <?php if ($filter_student > 0 && $report_student): ?>
        <button class="btn-print" onclick="printReport()">🖨️ Print Report Card</button>
    <?php endif; ?>
</div>

<h3>📋 Marks for <?= htmlspecialchars($filter_term) ?> <?= $report_student ? '— ' . htmlspecialchars($report_student['full_name']) : '' ?></h3>
<table>
    <tr><th>Student</th><th>Class</th><th>Subject</th><th>Mark</th><th>Grade</th><th>Action</th></tr>
    <?php $total_marks = 0; $count_marks = 0;
    while ($m = $marks->fetch_assoc()): 
        $total_marks += $m['mark']; $count_marks++;
    ?>
        <tr>
            <td><?= htmlspecialchars($m['full_name'] ?? 'Unknown') ?> <small>(<?= $m['student_code'] ?? '-' ?>)</small></td>
            <td><?= htmlspecialchars($m['class_name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($m['subject']) ?></td>
            <td><strong><?= number_format($m['mark'], 1) ?></strong></td>
            <td><span class="grade <?= $m['grade'] ?>"><?= $m['grade'] ?></span></td>
            <td>
                <form method="POST" style="display:inline" onsubmit="return confirm('Delete mark?')">
                    <input type="hidden" name="id" value="<?= $m['id'] ?>">
                    <button type="submit" name="delete_mark" class="btn-del">🗑️</button>
                </form>
            </td>
        </tr>
    <?php endwhile; ?>
</table>

<?php if ($report_student && $count_marks > 0): ?>
    <div class="box" style="margin-top:20px;">
        <h3>📄 Report Card Summary — <?= htmlspecialchars($report_student['full_name']) ?></h3>
        <p><b>Class:</b> <?= htmlspecialchars($report_student['class_name'] ?? '-') ?> · 
        <b>Term:</b> <?= htmlspecialchars($filter_term) ?> · 
        <b>Average:</b> <?= number_format($total_marks / $count_marks, 2) ?>%</p>
    </div>
<?php endif; ?>

<a href="dashboard.php" class="back">← Back to Dashboard</a>

<script>
function printReport() {
    let student = <?= json_encode($report_student['full_name'] ?? '') ?>;
    let code    = <?= json_encode($report_student['student_code'] ?? '') ?>;
    let cls     = <?= json_encode($report_student['class_name'] ?? '') ?>;
    let term    = <?= json_encode($filter_term) ?>;
    let rows = [
        <?php
        $marks2 = $conn->query("SELECT subject, mark, grade FROM marks WHERE student_id=$filter_student AND term='" . $conn->real_escape_string($filter_term) . "' ORDER BY subject");
        while ($r = $marks2->fetch_assoc()) {
            echo json_encode($r) . ",";
        }
        ?>
    ];
    let total = 0;
    let rowHtml = '';
    rows.forEach(r => {
        total += parseFloat(r.mark);
        rowHtml += `<tr><td>${r.subject}</td><td style="text-align:right">${parseFloat(r.mark).toFixed(1)}</td><td style="text-align:center"><b>${r.grade}</b></td></tr>`;
    });
    let avg = rows.length ? (total / rows.length).toFixed(2) : 0;

    let html = `
        <div style="font-family: monospace; width: 350px; padding: 15px;">
            <div style="text-align:center;border-bottom:2px solid #000;padding-bottom:10px;">
                <h2 style="margin:0;">🎓 SCHOOL REPORT CARD</h2>
                <p style="margin:5px 0;font-size:12px;">${term}</p>
            </div>
            <p style="font-size:12px;"><b>Student:</b> ${student} (${code})</p>
            <p style="font-size:12px;"><b>Class:</b> ${cls}</p>
            <p style="font-size:12px;"><b>Date:</b> ${new Date().toLocaleString()}</p>
            <hr>
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <tr style="border-bottom:1px solid #000;"><th style="text-align:left">Subject</th><th style="text-align:right">Mark</th><th style="text-align:center">Grade</th></tr>
                ${rowHtml}
            </table>
            <hr>
            <p style="font-size:14px;font-weight:bold;text-align:right;">AVERAGE: ${avg}%</p>
            <p style="font-size:11px;text-align:center;margin-top:15px;">Head Teacher Signature: ___________</p>
        </div>
    `;
    let w = window.open('', '', 'width=400,height=700');
    w.document.write(html);
    w.document.close();
    w.focus();
    w.print();
    w.close();
}
</script>

</body>
</html>