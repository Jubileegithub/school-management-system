<?php
require 'auth.php';
require_role(['admin', 'teacher', 'cashier']);

$conn = new mysqli("localhost", "root", "", "school_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$students = $conn->query("
    SELECT s.id, s.student_code, s.full_name, c.class_name
    FROM students s LEFT JOIN classes c ON s.class_id = c.id
    ORDER BY s.full_name
");

$student_id = intval($_GET['student_id'] ?? 0);
$term       = $_GET['term'] ?? 'Term 1';

$student = null;
$marks = [];
$total = 0;
$count = 0;
$average = 0;
$overall_grade = '';
$position = null;
$class_size = 0;

if ($student_id > 0) {
    $student = $conn->query("
        SELECT s.*, c.class_name, c.term_fee
        FROM students s LEFT JOIN classes c ON s.class_id = c.id
        WHERE s.id = $student_id
    ")->fetch_assoc();

    $marks_res = $conn->query("
        SELECT subject, mark, grade
        FROM marks
        WHERE student_id = $student_id AND term = '" . $conn->real_escape_string($term) . "'
        ORDER BY subject
    ");
    while ($m = $marks_res->fetch_assoc()) {
        $marks[] = $m;
        $total += $m['mark'];
        $count++;
    }
    $average = $count > 0 ? $total / $count : 0;

    if ($average >= 80) $overall_grade = 'A';
    elseif ($average >= 70) $overall_grade = 'B';
    elseif ($average >= 60) $overall_grade = 'C';
    elseif ($average >= 50) $overall_grade = 'D';
    elseif ($count > 0) $overall_grade = 'F';
    else $overall_grade = '-';

    // Position in class (rank among classmates for same term)
    if ($student && $student['class_id']) {
        $classmates = $conn->query("
            SELECT s.id, COALESCE(AVG(m.mark),0) AS avg_mark
            FROM students s
            LEFT JOIN marks m ON m.student_id = s.id AND m.term = '" . $conn->real_escape_string($term) . "'
            WHERE s.class_id = " . intval($student['class_id']) . "
            GROUP BY s.id
            ORDER BY avg_mark DESC
        ");
        $rank = 1;
        $class_size = $classmates->num_rows;
        while ($c = $classmates->fetch_assoc()) {
            if ($c['id'] == $student_id) {
                $position = $rank;
                break;
            }
            $rank++;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Results - School System</title>
    <style>
        body { font-family: 'Inter', Arial; background: #f0f4f8; padding: 20px; }
        h1 { color: #134e5e; }
        .filter { background: white; padding: 18px; border-radius: 12px; margin-bottom: 20px; display: flex; gap: 12px; flex-wrap: wrap; align-items: end; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
        .filter label { display: block; font-size: 13px; color: #555; margin-bottom: 5px; }
        .filter select { padding: 8px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; }
        .filter button { padding: 9px 18px; border: none; border-radius: 5px; background: #134e5e; color: white; cursor: pointer; font-weight: bold; }
        .filter button.print { background: #007bff; margin-left: auto; }
        .report-card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.12); max-width: 800px; margin: 0 auto; }
        .rc-header { text-align: center; border-bottom: 3px double #134e5e; padding-bottom: 15px; margin-bottom: 20px; }
        .rc-header h2 { color: #134e5e; margin: 0 0 5px; font-size: 24px; }
        .rc-header p { margin: 2px 0; font-size: 13px; color: #666; }
        .rc-info { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 20px; font-size: 14px; }
        .rc-info div { padding: 6px 0; }
        .rc-info b { color: #134e5e; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { padding: 10px; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #134e5e; color: white; text-align: left; }
        .grade { padding: 3px 10px; border-radius: 10px; font-weight: bold; font-size: 12px; color: white; }
        .A { background: #28a745; } .B { background: #007bff; } .C { background: #fd7e14; } .D { background: #6c757d; } .F { background: #dc3545; }
        .summary { background: #f0f9f5; padding: 20px; border-radius: 10px; display: flex; justify-content: space-around; text-align: center; margin-bottom: 20px; }
        .summary h4 { font-size: 12px; color: #666; text-transform: uppercase; margin-bottom: 6px; }
        .summary p { font-size: 22px; font-weight: 800; color: #134e5e; margin: 0; }
        .signature { margin-top: 30px; display: flex; justify-content: space-between; font-size: 13px; color: #666; }
        .empty { text-align: center; color: #aaa; padding: 40px; }
        .back { display: inline-block; margin-top: 20px; background: #134e5e; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; }
    </style>
</head>
<body>

<h1>📄 Student Results & Report Card</h1>

<div class="filter">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;width:100%;">
        <div>
            <label>Student</label>
            <select name="student_id" required>
                <option value="">-- Select Student --</option>
                <?php while ($s = $students->fetch_assoc()): ?>
                    <option value="<?= $s['id'] ?>" <?= $student_id == $s['id'] ? 'selected' : '' ?>>
                        <?= $s['student_code'] ?> - <?= htmlspecialchars($s['full_name']) ?> (<?= htmlspecialchars($s['class_name'] ?? '-') ?>)
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div>
            <label>Term</label>
            <select name="term">
                <option value="Term 1" <?= $term == 'Term 1' ? 'selected' : '' ?>>Term 1</option>
                <option value="Term 2" <?= $term == 'Term 2' ? 'selected' : '' ?>>Term 2</option>
                <option value="Term 3" <?= $term == 'Term 3' ? 'selected' : '' ?>>Term 3</option>
            </select>
        </div>
        <button type="submit">Show Results</button>
        <?php if ($student && $count > 0): ?>
            <button type="button" class="print" onclick="printReport()">🖨️ Print Report Card</button>
        <?php endif; ?>
    </form>
</div>

<?php if (!$student): ?>
    <div class="report-card"><div class="empty">Select a student and term to view their results.</div></div>
<?php elseif ($count === 0): ?>
    <div class="report-card"><div class="empty">No marks recorded for <?= htmlspecialchars($student['full_name']) ?> in <?= htmlspecialchars($term) ?>.</div></div>
<?php else: ?>
    <div class="report-card" id="report-card">
        <div class="rc-header">
            <h2>🎓 SCHOOL REPORT CARD</h2>
            <p>Academic Performance Report</p>
            <p><?= htmlspecialchars($term) ?> · <?= date('F Y') ?></p>
        </div>

        <div class="rc-info">
            <div><b>Student Name:</b> <?= htmlspecialchars($student['full_name']) ?></div>
            <div><b>Student Code:</b> <?= htmlspecialchars($student['student_code']) ?></div>
            <div><b>Class:</b> <?= htmlspecialchars($student['class_name'] ?? '-') ?></div>
            <div><b>Gender:</b> <?= $student['gender'] ?></div>
            <div><b>Date of Birth:</b> <?= $student['dob'] ?: '-' ?></div>
            <div><b>Parent/Guardian:</b> <?= htmlspecialchars($student['parent_name'] ?: '-') ?></div>
        </div>

        <table>
            <tr><th>Subject</th><th>Mark</th><th>Grade</th></tr>
            <?php foreach ($marks as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['subject']) ?></td>
                    <td><strong><?= number_format($m['mark'], 1) ?></strong></td>
                    <td><span class="grade <?= $m['grade'] ?>"><?= $m['grade'] ?></span></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <div class="summary">
            <div><h4>Total Marks</h4><p><?= number_format($total, 1) ?></p></div>
            <div><h4>Subjects</h4><p><?= $count ?></p></div>
            <div><h4>Average</h4><p><?= number_format($average, 2) ?>%</p></div>
            <div><h4>Overall Grade</h4><p><span class="grade <?= $overall_grade ?>"><?= $overall_grade ?></span></p></div>
            <?php if ($position): ?>
                <div><h4>Class Position</h4><p><?= $position ?> / <?= $class_size ?></p></div>
            <?php endif; ?>
        </div>

        <div class="signature">
            <div>_____________________<br>Class Teacher</div>
            <div>_____________________<br>Head Teacher</div>
        </div>
    </div>
<?php endif; ?>

<a href="dashboard.php" class="back">← Back to Dashboard</a>

<script>
function printReport() {
    let content = document.getElementById('report-card').innerHTML;
    let html = `
        <html><head><title>Report Card</title>
        <style>
            body { font-family: Arial; padding: 20px; }
            .rc-header { text-align: center; border-bottom: 3px double #134e5e; padding-bottom: 15px; margin-bottom: 20px; }
            .rc-header h2 { color: #134e5e; margin: 0 0 5px; font-size: 24px; }
            .rc-info { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 20px; font-size: 14px; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            th, td { padding: 10px; border-bottom: 1px solid #eee; font-size: 14px; text-align: left; }
            th { background: #134e5e; color: white; }
            .grade { padding: 3px 10px; border-radius: 10px; font-weight: bold; font-size: 12px; color: white; }
            .A { background: #28a745; } .B { background: #007bff; } .C { background: #fd7e14; } .D { background: #6c757d; } .F { background: #dc3545; }
            .summary { background: #f0f9f5; padding: 20px; border-radius: 10px; display: flex; justify-content: space-around; text-align: center; margin-bottom: 20px; }
            .summary h4 { font-size: 12px; color: #666; margin-bottom: 6px; }
            .summary p { font-size: 22px; font-weight: 800; color: #134e5e; margin: 0; }
            .signature { margin-top: 30px; display: flex; justify-content: space-between; font-size: 13px; color: #666; }
        </style></head><body>${content}</body></html>
    `;
    let w = window.open('', '', 'width=850,height=900');
    w.document.write(html);
    w.document.close();
    w.focus();
    w.print();
    w.close();
}
</script>

</body>
</html>