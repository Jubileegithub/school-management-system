<?php
require 'auth.php';
require_role(['admin', 'cashier']);

$conn = new mysqli("localhost", "root", "", "school_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$from = $_GET['from'] ?? date('Y-m-d');
$to   = $_GET['to']   ?? date('Y-m-d');

$fees = $conn->query("
    SELECT f.*, s.full_name, s.student_code
    FROM fees f
    LEFT JOIN students s ON f.student_id = s.id
    WHERE DATE(f.payment_date) BETWEEN '$from' AND '$to'
    ORDER BY f.payment_date DESC
");

$rows = [];
while ($r = $fees->fetch_assoc()) $rows[] = $r;

$total = 0;
$by_method = ['Cash'=>0,'Mpamba'=>0,'Airtel Money'=>0,'NB Bank'=>0];
foreach ($rows as $r) {
    $total += $r['amount'];
    if (isset($by_method[$r['payment_method']])) $by_method[$r['payment_method']] += $r['amount'];
}

// Student balances (expected = class term fee, paid = sum)
$balances = $conn->query("
    SELECT s.id, s.student_code, s.full_name, c.class_name, c.term_fee,
        COALESCE((SELECT SUM(amount) FROM fees WHERE student_id = s.id), 0) AS paid
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id
    ORDER BY s.full_name
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reports - School System</title>
    <style>
        body { font-family: 'Inter', Arial; background: #f0f4f8; padding: 20px; }
        h1 { color: #134e5e; }
        .filter { background: white; padding: 15px; border-radius: 12px; margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
        input, button { padding: 8px; font-size: 14px; border-radius: 5px; }
        button { background: #134e5e; color: white; border: none; cursor: pointer; font-weight: bold; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .card { background: white; padding: 20px; border-radius: 12px; text-align: center; border-top: 5px solid #134e5e; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
        .card.green { border-top-color: #28a745; }
        .card h4 { font-size: 12px; color: #666; text-transform: uppercase; margin-bottom: 5px; }
        .card p { font-size: 22px; font-weight: 800; color: #134e5e; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; margin-bottom: 25px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #134e5e; color: white; }
        .clear { color: #28a745; font-weight: bold; }
        .debt { color: #dc3545; font-weight: bold; }
        .back { margin-top: 20px; display: inline-block; background: #134e5e; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; }
    </style>
</head>
<body>

<h1>📊 School Reports</h1>

<div class="filter">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <label>From:</label><input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
        <label>To:</label><input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
        <button type="submit">Show</button>
    </form>
</div>

<div class="stats">
    <div class="card green"><h4>Total Collected</h4><p>MK <?= number_format($total, 0) ?></p></div>
    <div class="card"><h4>💵 Cash</h4><p>MK <?= number_format($by_method['Cash'], 0) ?></p></div>
    <div class="card"><h4>📱 Mpamba</h4><p>MK <?= number_format($by_method['Mpamba'], 0) ?></p></div>
    <div class="card"><h4>📱 Airtel</h4><p>MK <?= number_format($by_method['Airtel Money'], 0) ?></p></div>
    <div class="card"><h4>🏦 NB Bank</h4><p>MK <?= number_format($by_method['NB Bank'], 0) ?></p></div>
</div>

<h3>📋 Payments from <?= htmlspecialchars($from) ?> to <?= htmlspecialchars($to) ?></h3>
<table>
    <tr><th>Receipt</th><th>Date</th><th>Student</th><th>Term</th><th>Amount</th><th>Method</th></tr>
    <?php if (empty($rows)): ?>
        <tr><td colspan="6" style="text-align:center;padding:15px;">No payments.</td></tr>
    <?php else: foreach ($rows as $r): ?>
        <tr>
            <td><strong><?= htmlspecialchars($r['receipt_no']) ?></strong></td>
            <td><?= date('Y-m-d H:i', strtotime($r['payment_date'])) ?></td>
            <td><?= htmlspecialchars($r['full_name'] ?? 'Unknown') ?></td>
            <td><?= htmlspecialchars($r['term']) ?></td>
            <td>MK <?= number_format($r['amount'], 2) ?></td>
            <td><?= htmlspecialchars($r['payment_method']) ?></td>
        </tr>
    <?php endforeach; endif; ?>
</table>

<h3>💰 Student Fee Balances</h3>
<table>
    <tr><th>Code</th><th>Student</th><th>Class</th><th>Expected Fee</th><th>Paid</th><th>Balance</th></tr>
    <?php while ($b = $balances->fetch_assoc()): 
        $balance = max(0, $b['term_fee'] - $b['paid']);
    ?>
        <tr>
            <td><?= $b['student_code'] ?></td>
            <td><?= htmlspecialchars($b['full_name']) ?></td>
            <td><?= htmlspecialchars($b['class_name'] ?? '-') ?></td>
            <td>MK <?= number_format($b['term_fee'] ?? 0, 0) ?></td>
            <td>MK <?= number_format($b['paid'], 0) ?></td>
            <td class="<?= $balance > 0 ? 'debt' : 'clear' ?>">MK <?= number_format($balance, 0) ?></td>
        </tr>
    <?php endwhile; ?>
</table>

<a href="dashboard.php" class="back">← Back to Dashboard</a>

</body>
</html>