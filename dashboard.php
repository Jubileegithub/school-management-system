<?php
require 'auth.php';
require_login();

$conn = new mysqli("localhost", "root", "", "school_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$total_students = $conn->query("SELECT COUNT(*) c FROM students")->fetch_assoc()['c'];
$total_classes  = $conn->query("SELECT COUNT(*) c FROM classes")->fetch_assoc()['c'];
$today_fees     = $conn->query("SELECT COALESCE(SUM(amount),0) t FROM fees WHERE DATE(payment_date)=CURDATE()")->fetch_assoc()['t'];
$total_fees     = $conn->query("SELECT COALESCE(SUM(amount),0) t FROM fees")->fetch_assoc()['t'];

// Last 7 days fee collection chart
$chart_days = []; $chart_amounts = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chart_days[] = date('D', strtotime($d));
    $amt = $conn->query("SELECT COALESCE(SUM(amount),0) t FROM fees WHERE DATE(payment_date)='$d'")->fetch_assoc()['t'];
    $chart_amounts[] = floatval($amt);
}
$max_amount = max($chart_amounts) ?: 1;

$recent_payments = $conn->query("
    SELECT f.receipt_no, f.amount, f.payment_method, f.term, f.payment_date, s.full_name
    FROM fees f LEFT JOIN students s ON f.student_id = s.id
    ORDER BY f.id DESC LIMIT 5
");
$recent_students = $conn->query("SELECT student_code, full_name, gender, created_at FROM students ORDER BY id DESC LIMIT 5");

$hour = date('H');
$greeting = $hour < 12 ? "Good morning" : ($hour < 17 ? "Good afternoon" : "Good evening");
$today = date('l, d F Y');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - School System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', Arial; background: linear-gradient(135deg, #134e5e 0%, #71b280 100%); min-height: 100vh; padding: 25px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 25px; }
        .title-area h1 { color: white; font-size: 26px; font-weight: 800; }
        .title-area p { color: rgba(255,255,255,0.85); font-size: 14px; margin-top: 4px; }
        .role-badge { background: rgba(255,255,255,0.2); padding: 2px 10px; border-radius: 10px; font-size: 12px; margin-left: 6px; }
        .user-actions { display: flex; gap: 8px; }
        .user-actions a { color: white; text-decoration: none; background: rgba(255,255,255,0.2); padding: 10px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; transition: 0.2s; }
        .user-actions a:hover { background: rgba(255,255,255,0.3); }
        .user-actions a.logout { background: rgba(220,53,69,0.9); }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; margin-bottom: 25px; }
        .card { background: white; padding: 22px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); border-top: 5px solid #134e5e; }
        .card .icon { font-size: 28px; margin-bottom: 6px; }
        .card h4 { font-size: 12px; color: #777; text-transform: uppercase; margin-bottom: 6px; }
        .card p { font-size: 26px; font-weight: 800; color: #134e5e; }
        .card.green { border-top-color: #28a745; } .card.green p { color: #28a745; }
        .card.orange { border-top-color: #fd7e14; } .card.orange p { color: #fd7e14; }
        .two-col { display: grid; grid-template-columns: 1.3fr 1fr; gap: 20px; margin-bottom: 25px; }
        @media (max-width: 900px) { .two-col { grid-template-columns: 1fr; } }
        .panel { background: white; border-radius: 16px; padding: 22px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
        .panel h3 { color: #134e5e; font-size: 16px; font-weight: 800; margin-bottom: 15px; }
        .chart { display: flex; align-items: flex-end; gap: 10px; height: 180px; padding-top: 10px; }
        .bar-wrap { flex: 1; display: flex; flex-direction: column; align-items: center; height: 100%; justify-content: flex-end; }
        .bar { width: 100%; max-width: 45px; background: linear-gradient(180deg, #71b280, #134e5e); border-radius: 8px 8px 0 0; min-height: 4px; transition: 0.4s; }
        .bar:hover { background: linear-gradient(180deg, #134e5e, #0e3a45); }
        .bar-label { font-size: 11px; color: #666; margin-top: 6px; font-weight: 600; }
        .bar-value { font-size: 10px; color: #134e5e; font-weight: 700; margin-bottom: 3px; }
        .activity-item { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px dashed #eee; font-size: 13px; }
        .activity-item:last-child { border-bottom: none; }
        .activity-name { font-weight: 700; color: #134e5e; }
        .activity-sub { color: #888; font-size: 11px; }
        .activity-right { text-align: right; font-weight: 700; color: #28a745; }
        .empty { color: #aaa; font-size: 13px; text-align: center; padding: 20px 0; }
        .section-title { color: white; font-size: 18px; font-weight: 700; margin-bottom: 15px; }
        .menu { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 16px; }
        .menu a { background: white; padding: 24px 16px; border-radius: 16px; text-decoration: none; color: #134e5e; text-align: center; font-weight: 700; font-size: 14px; box-shadow: 0 8px 20px rgba(0,0,0,0.2); transition: 0.25s; display: flex; flex-direction: column; align-items: center; gap: 10px; }
        .menu a:hover { transform: translateY(-6px); background: linear-gradient(135deg, #ffffff, #e8fff0); }
        .menu a span { font-size: 34px; }
    </style>
</head>
<body>

<div class="topbar">
    <div class="title-area">
        <h1>🎓 School Management System</h1>
        <p>👋 <?= $greeting ?>, <strong><?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?></strong>
        <span class="role-badge"><?= strtoupper($_SESSION['role']) ?></span> · 📅 <?= $today ?></p>
    </div>
    <div class="user-actions">
        <a href="change_password.php">🔐 Change Password</a>
        <a href="logout.php" class="logout">🚪 Logout</a>
    </div>
</div>

<div class="stats">
    <div class="card"><div class="icon">👨‍🎓</div><h4>Total Students</h4><p><?= $total_students ?></p></div>
    <div class="card orange"><div class="icon">🏫</div><h4>Total Classes</h4><p><?= $total_classes ?></p></div>
    <div class="card green"><div class="icon">💰</div><h4>Today's Fees</h4><p>MK <?= number_format($today_fees, 0) ?></p></div>
    <div class="card green"><div class="icon">📈</div><h4>Total Collected</h4><p>MK <?= number_format($total_fees, 0) ?></p></div>
</div>

<div class="two-col">
    <div class="panel">
        <h3>📈 Fee Collection — Last 7 Days</h3>
        <div class="chart">
            <?php for ($i = 0; $i < 7; $i++): 
                $h = ($chart_amounts[$i] / $max_amount) * 100;
                if ($h < 3) $h = 3;
            ?>
                <div class="bar-wrap">
                    <div class="bar-value"><?= $chart_amounts[$i] > 0 ? 'MK ' . number_format($chart_amounts[$i]/1000, 1) . 'k' : '' ?></div>
                    <div class="bar" style="height: <?= $h ?>%;" title="MK <?= number_format($chart_amounts[$i], 2) ?>"></div>
                    <div class="bar-label"><?= $chart_days[$i] ?></div>
                </div>
            <?php endfor; ?>
        </div>
    </div>
    <div class="panel">
        <h3>🧾 Recent Fee Payments</h3>
        <?php if ($recent_payments->num_rows === 0): ?>
            <div class="empty">No payments yet.</div>
        <?php else: while ($p = $recent_payments->fetch_assoc()): ?>
            <div class="activity-item">
                <div>
                    <div class="activity-name"><?= htmlspecialchars($p['full_name'] ?? 'Unknown') ?></div>
                    <div class="activity-sub"><?= $p['receipt_no'] ?> · <?= $p['term'] ?> · <?= $p['payment_method'] ?></div>
                </div>
                <div class="activity-right">MK <?= number_format($p['amount'], 0) ?></div>
            </div>
        <?php endwhile; endif; ?>
    </div>
</div>

<div class="panel" style="margin-bottom:25px;">
    <h3>👥 Recently Registered Students</h3>
    <?php if ($recent_students->num_rows === 0): ?>
        <div class="empty">No students yet.</div>
    <?php else: while ($s = $recent_students->fetch_assoc()): ?>
        <div class="activity-item">
            <div>
                <div class="activity-name"><?= htmlspecialchars($s['full_name']) ?></div>
                <div class="activity-sub"><?= $s['student_code'] ?> · <?= $s['gender'] ?></div>
            </div>
            <div style="font-size:11px;color:#888;"><?= date('d M, H:i', strtotime($s['created_at'])) ?></div>
        </div>
    <?php endwhile; endif; ?>
</div>

<h2 class="section-title">⚡ Quick Actions</h2>
<div class="menu">
    <a href="students.php"><span>👨‍🎓</span>Students</a>
    <a href="classes.php"><span>🏫</span>Classes</a>
    <?php if (in_array($_SESSION['role'], ['admin', 'cashier'])): ?>
        <a href="fees.php"><span>💰</span>Fees</a>
        <a href="reports.php"><span>📊</span>Reports</a>
    <?php endif; ?>
    <?php if (in_array($_SESSION['role'], ['admin', 'teacher'])): ?>
        <a href="marks.php"><span>📝</span>Marks & Reports</a>
    <?php endif; ?>
    <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="staff.php"><span>👨‍🏫</span>Staff</a>
    <?php endif; ?>
    <a href="change_password.php"><span>🔐</span>Change Password</a>
    <?php if (in_array($_SESSION['role'], ['admin', 'teacher', 'cashier'])): ?>
    <a href="results.php"><span>📄</span>Student Results</a>
    <a href="class_results.php"><span>🏆</span>Class Ranking</a>
<?php endif; ?>
</div>

</body>
</html>