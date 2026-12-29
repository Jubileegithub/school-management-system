<?php
require 'auth.php';
require_role(['admin', 'teacher', 'cashier']);

$conn = new mysqli("localhost", "root", "", "school_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$classes = $conn->query("SELECT * FROM classes ORDER BY class_name");
$class_id = intval($_GET['class_id'] ?? 0);
$term     = $_GET['term'] ?? 'Term 1';

$class = null;
$results = [];

if ($class_id > 0) {
    $class = $conn->query("SELECT * FROM classes WHERE id = $class_id")->fetch_assoc();

    $res = $conn->query("
        SELECT s.id, s.student_code, s.full_name, s.gender,
            COUNT(m.id) AS subjects,
            COALESCE(SUM(m.mark), 0) AS total,
            COALESCE(AVG(m.mark), 0) AS average
        FROM students s
        LEFT JOIN marks m ON m.student_id = s.id AND m.term = '" . $conn->real_escape_string($term) . "'
        WHERE s.class_id = $class_id
        GROUP BY s.id
        ORDER BY average DESC, total DESC, s.full_name
    ");

    $rank = 1;
    while ($r = $res->fetch_assoc()) {
        $avg = floatval($r['average']);
        if ($avg >= 80) $grade = 'A';
        elseif ($avg >= 70) $grade = 'B';
        elseif ($avg >= 60) $grade = 'C';
        elseif ($avg >= 50) $grade = 'D';
        elseif ($r['subjects'] > 0) $grade = 'F';
        else $grade = '-';

        $r['rank'] = $rank++;
        $r['grade'] = $grade;
        $results[] = $r;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Class Results - School System</title>
    <style>
        body { font-family: 'Inter', Arial; background: #f0f4f8; padding: 20px; }
        h1 { color: #134e5e; }
        .filter { background: white; padding: 18px; border-radius: 12px; margin-bottom: 20px; display: flex; gap: 12px; flex-wrap: wrap; align-items: end; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
        .filter label { display: block; font-size: 13px; color: #555; margin-bottom: 5px; }
        .filter select { padding: 8px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; }
        .filter button { padding: 9px 18px; border: none; border-radius: 5px; background: #134e5e; color: white; cursor: pointer; font-weight: bold; }
        .filter button.print { background: #007bff; margin-left: auto; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        th, td { padding: 12px 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #134e5e; color: white; }
        .grade { padding: 3px 10px; border-radius: 10px; font-weight: bold; font-size: 12px; color: white; display: inline-block; }
        .A { background: #28a745; } .B { background: #007bff; } .C { background: #fd7e14; } .D { background: #6c757d; } .F { background: #dc3545; }
        .rank-badge { font-weight: 800; color: #134e5e; }
        .rank-1 { color: #ffb800; }
        .rank-2 { color: #a8a8a8; }
        .rank-3 { color: #cd7f32; }
        .view-btn { background: #007bff; color: white; padding: 4px 10px; border-radius: 5px; text-decoration: none; font-size: 12px; }
        .empty { text-align: center; color: #aaa; padding: 40px; background: white; border-radius: 12px; }
        .back { display: inline-block; margin-top: 20px; background: #134e5e; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; }
        .header-info { background: white; padding: 18px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
        .header-info h2 { color: #134e5e; margin: 0 0 5px; }
        .header-info p { margin: 3px 0; color: #666; font-size: 14px; }
    </style>
</head>
<body>

<h1>🏆 Class Results & Ranking</h1>

<div class="filter">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;width:100%;">
        <div>
            <label>Class</label>
            <select name="class_id" required>
                <option value="">-- Select Class --</option>
                <?php while ($c = $classes->fetch_assoc()): ?>
                    <option value="<?= $c['id'] ?>" <?= $class_id == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['class_name']) ?></option>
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
        <?php if (!empty($results)): ?>
            <button type="button" class="print" onclick="window.print()">🖨️ Print Class Sheet</button>
        <?php endif; ?>
    </form>
</div>

<?php if (!$class): ?>
    <div class="empty">Select a class and term to view ranking.</div>
<?php elseif (empty($results)): ?>
    <div class="empty">No students in this class.</div>
<?php else: ?>
    <div class="header-info">
        <h2>🏫 <?= htmlspecialchars($class['class_name']) ?> — <?= htmlspecialchars($term) ?> Results</h2>
        <p>Students: <strong><?= count($results) ?></strong> · Report Date: <strong><?= date('d F Y') ?></strong></p>
    </div>

    <table>
        <tr>
            <th>Rank</th><th>Student Code</th><th>Full Name</th><th>Subjects</th><th>Total</th><th>Average</th><th>Grade</th><th>Action</th>
        </tr>
        <?php foreach ($results as $r): ?>
            <tr>
                <td class="rank-badge <?= $r['rank'] <= 3 ? 'rank-'.$r['rank'] : '' ?>">
                    <?= $r['rank'] == 1 ? '🥇' : ($r['rank'] == 2 ? '🥈' : ($r['rank'] == 3 ? '🥉' : '')) ?> <?= $r['rank'] ?>
                </td>
                <td><?= $r['student_code'] ?></td>
                <td><strong><?= htmlspecialchars($r['full_name']) ?></strong></td>
                <td><?= $r['subjects'] ?></td>
                <td><?= number_format($r['total'], 1) ?></td>
                <td><strong><?= number_format($r['average'], 2) ?>%</strong></td>
                <td><span class="grade <?= $r['grade'] ?>"><?= $r['grade'] ?></span></td>
                <td><a href="results.php?student_id=<?= $r['id'] ?>&term=<?= urlencode($term) ?>" class="view-btn">📄 View</a></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<a href="dashboard.php" class="back">← Back to Dashboard</a>

</body>
</html>