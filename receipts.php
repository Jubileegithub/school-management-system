<?php
require 'auth.php';
require_role(['admin', 'cashier']);

$conn = new mysqli("localhost", "root", "", "school_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$from = $_GET['from'] ?? date('Y-m-d');
$to   = $_GET['to']   ?? date('Y-m-d');
$search = trim($_GET['search'] ?? '');

$where = "DATE(f.payment_date) BETWEEN '$from' AND '$to'";
if ($search !== '') {
    $esc = $conn->real_escape_string($search);
    $where .= " AND (s.full_name LIKE '%$esc%' OR f.receipt_no LIKE '%$esc%')";
}

$fees = $conn->query("
    SELECT f.*, s.full_name, s.student_code, s.parent_phone
    FROM fees f LEFT JOIN students s ON f.student_id = s.id
    WHERE $where ORDER BY f.payment_date DESC LIMIT 200
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reprint Receipts - School System</title>
    <style>
        body { font-family: 'Inter', Arial; background: #f0f4f8; padding: 20px; }
        h1 { color: #134e5e; }
        .filter { background: white; padding: 15px; border-radius: 12px; margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
        input, button { padding: 8px; font-size: 14px; border-radius: 5px; }
        button { background: #134e5e; color: white; border: none; cursor: pointer; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #134e5e; color: white; }
        .btn-print { background: #007bff; padding: 5px 12px; font-size: 12px; }
        .back { margin-top: 20px; display: inline-block; background: #134e5e; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; }
    </style>
</head>
<body>

<h1>🧾 Reprint Fee Receipts</h1>

<div class="filter">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <label>From:</label><input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
        <label>To:</label><input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
        <input type="text" name="search" placeholder="Student or receipt #" value="<?= htmlspecialchars($search) ?>" style="width:200px;">
        <button type="submit">🔍 Search</button>
    </form>
</div>

<table>
    <tr><th>Receipt #</th><th>Date</th><th>Student</th><th>Term</th><th>Amount</th><th>Method</th><th>Action</th></tr>
    <?php if ($fees->num_rows === 0): ?>
        <tr><td colspan="7" style="text-align:center;padding:15px;">No receipts found.</td></tr>
    <?php else: while ($f = $fees->fetch_assoc()): ?>
        <tr>
            <td><strong><?= htmlspecialchars($f['receipt_no']) ?></strong></td>
            <td><?= date('Y-m-d H:i', strtotime($f['payment_date'])) ?></td>
            <td><?= htmlspecialchars($f['full_name'] ?? 'Unknown') ?> <small>(<?= $f['student_code'] ?? '-' ?>)</small></td>
            <td><?= htmlspecialchars($f['term']) ?></td>
            <td>MK <?= number_format($f['amount'], 2) ?></td>
            <td><?= htmlspecialchars($f['payment_method']) ?></td>
            <td><button class="btn-print" onclick='reprint(<?= json_encode($f) ?>)'>🖨️ Reprint</button></td>
        </tr>
    <?php endwhile; endif; ?>
</table>

<a href="dashboard.php" class="back">← Back to Dashboard</a>

<script>
function reprint(f) {
    let now = new Date().toLocaleString();
    let methodColors = { 'Cash': '#28a745', 'Mpamba': '#007bff', 'Airtel Money': '#dc3545', 'NB Bank': '#0066cc' };
    let color = methodColors[f.payment_method] || '#28a745';
    let html = `
        <div style="font-family: monospace; width: 320px; padding: 15px;">
            <div style="text-align:center;border-bottom:2px solid #000;padding-bottom:10px;">
                <h2 style="margin:0;">🎓 SCHOOL SYSTEM</h2>
                <p style="margin:5px 0;font-size:12px;">Fee Payment Receipt (Reprint)</p>
            </div>
            <p style="font-size:12px;"><b>Receipt #:</b> ${f.receipt_no}</p>
            <p style="font-size:12px;"><b>Date:</b> ${f.payment_date}</p>
            <p style="font-size:12px;"><b>Student:</b> ${f.full_name} (${f.student_code})</p>
            ${f.parent_phone ? `<p style="font-size:12px;"><b>Parent Phone:</b> ${f.parent_phone}</p>` : ''}
            <hr>
            <p style="font-size:13px;"><b>${f.term} School Fees</b></p>
            <p style="font-size:16px;font-weight:bold;text-align:right;">TOTAL: MK ${parseFloat(f.amount).toFixed(2)}</p>
            <div style="text-align:center;background:${color};color:white;padding:8px;border-radius:5px;margin:10px 0;font-weight:bold;font-size:13px;">
                Paid via ${f.payment_method}
            </div>
            <p style="text-align:center;color:green;font-weight:bold;">✅ PAID</p>
            <p style="text-align:center;font-size:11px;margin-top:15px;">Thank you!</p>
        </div>
    `;
    let w = window.open('', '', 'width=380,height=650');
    w.document.write(html);
    w.document.close();
    w.focus();
    w.print();
    w.close();
}
</script>

</body>
</html>