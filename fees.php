<?php
require 'auth.php';
require_role(['admin', 'cashier']);

$conn = new mysqli("localhost", "root", "", "school_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_fee'])) {
    $student_id = intval($_POST['student_id']);
    $amount     = floatval($_POST['amount']);
    $method     = $_POST['payment_method'];
    $term       = $_POST['term'];

    if ($student_id > 0 && $amount > 0) {
        $last = $conn->query("SELECT id FROM fees ORDER BY id DESC LIMIT 1")->fetch_assoc();
        $next = ($last ? $last['id'] : 0) + 1;
        $receipt_no = 'RCP-' . date('Ymd') . '-' . str_pad($next, 4, '0', STR_PAD_LEFT);

        $stmt = $conn->prepare("INSERT INTO fees (receipt_no, student_id, amount, payment_method, term) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sidss", $receipt_no, $student_id, $amount, $method, $term);
        $stmt->execute();

        $stu = $conn->query("SELECT full_name, student_code, parent_phone FROM students WHERE id=$student_id")->fetch_assoc();
        echo json_encode([
            "status" => "success",
            "receipt_no" => $receipt_no,
            "student" => $stu['full_name'],
            "code" => $stu['student_code'],
            "phone" => $stu['parent_phone'],
            "amount" => $amount,
            "method" => $method,
            "term" => $term
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Please fill all fields"]);
    }
    exit;
}

$students = $conn->query("
    SELECT s.id, s.student_code, s.full_name, c.class_name, c.term_fee
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id 
    ORDER BY s.full_name
");

$fees = $conn->query("
    SELECT f.*, s.full_name, s.student_code
    FROM fees f
    LEFT JOIN students s ON f.student_id = s.id
    ORDER BY f.payment_date DESC
    LIMIT 100
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fees & Payments - School System</title>
    <style>
        body { font-family: 'Inter', Arial; background: #f0f4f8; padding: 20px; }
        h1 { color: #134e5e; }
        .box { background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
        .form-grid { display: grid; grid-template-columns: 2fr 1.5fr 1fr 1fr auto; gap: 10px; align-items: end; }
        input, select { padding: 8px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; width: 100%; box-sizing: border-box; }
        button { padding: 10px 18px; border: none; border-radius: 5px; background: #28a745; color: white; cursor: pointer; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #134e5e; color: white; }
        .back { margin-top: 20px; display: inline-block; background: #134e5e; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; }
    </style>
</head>
<body>

<h1>💰 Fee Payments</h1>

<div class="box">
    <h3>➕ Record Fee Payment</h3>
    <form method="POST" class="form-grid" style="margin-top:10px;" onsubmit="return payFee(event)">
        <div><label>Student</label>
            <select name="student_id" id="student_id" required>
                <option value="">-- Select Student --</option>
                <?php while ($s = $students->fetch_assoc()): ?>
                    <option value="<?= $s['id'] ?>" data-fee="<?= $s['term_fee'] ?>">
                        <?= $s['student_code'] ?> - <?= htmlspecialchars($s['full_name']) ?> (<?= htmlspecialchars($s['class_name'] ?? '-') ?>)
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div><label>Amount (MK)</label><input type="number" name="amount" id="amount" step="0.01" min="1" required></div>
        <div><label>Term</label>
            <select name="term" id="term">
                <option value="Term 1">Term 1</option>
                <option value="Term 2">Term 2</option>
                <option value="Term 3">Term 3</option>
            </select>
        </div>
        <div><label>Method</label>
            <select name="payment_method" id="method" required>
                <option value="Cash">💵 Cash</option>
                <option value="Mpamba">📱 Mpamba</option>
                <option value="Airtel Money">📱 Airtel Money</option>
                <option value="NB Bank">🏦 NB Bank</option>
            </select>
        </div>
        <div><button type="submit" name="pay_fee">Pay & Print</button></div>
    </form>
</div>

<h3>📋 Recent Payments</h3>
<table>
    <tr><th>Receipt #</th><th>Date</th><th>Student</th><th>Term</th><th>Amount</th><th>Method</th></tr>
    <?php while ($f = $fees->fetch_assoc()): ?>
        <tr>
            <td><strong><?= htmlspecialchars($f['receipt_no']) ?></strong></td>
            <td><?= date('Y-m-d H:i', strtotime($f['payment_date'])) ?></td>
            <td><?= htmlspecialchars($f['full_name'] ?? 'Unknown') ?> <small>(<?= $f['student_code'] ?? '-' ?>)</small></td>
            <td><?= htmlspecialchars($f['term']) ?></td>
            <td>MK <?= number_format($f['amount'], 2) ?></td>
            <td><?= htmlspecialchars($f['payment_method']) ?></td>
        </tr>
    <?php endwhile; ?>
</table>

<a href="dashboard.php" class="back">← Back to Dashboard</a>

<script>
function payFee(e) {
    e.preventDefault();
    let form = e.target;
    let formData = new FormData(form);
    formData.append('pay_fee', '1');

    fetch('fees.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                printReceipt(data);
                setTimeout(() => location.reload(), 800);
            } else {
                alert("Error: " + data.message);
            }
        });
    return false;
}

function printReceipt(d) {
    let now = new Date().toLocaleString();
    let methodColors = { 'Cash': '#28a745', 'Mpamba': '#007bff', 'Airtel Money': '#dc3545', 'NB Bank': '#0066cc' };
    let color = methodColors[d.method] || '#28a745';

    let html = `
        <div style="font-family: monospace; width: 320px; padding: 15px;">
            <div style="text-align:center;border-bottom:2px solid #000;padding-bottom:10px;">
                <h2 style="margin:0;">🎓 SCHOOL SYSTEM</h2>
                <p style="margin:5px 0;font-size:12px;">Fee Payment Receipt</p>
            </div>
            <p style="font-size:12px;"><b>Receipt #:</b> ${d.receipt_no}</p>
            <p style="font-size:12px;"><b>Date:</b> ${now}</p>
            <p style="font-size:12px;"><b>Student:</b> ${d.student} (${d.code})</p>
            ${d.phone ? `<p style="font-size:12px;"><b>Parent Phone:</b> ${d.phone}</p>` : ''}
            <hr>
            <p style="font-size:13px;"><b>${d.term} School Fees</b></p>
            <p style="font-size:16px;font-weight:bold;text-align:right;">TOTAL: MK ${parseFloat(d.amount).toFixed(2)}</p>
            <div style="text-align:center;background:${color};color:white;padding:8px;border-radius:5px;margin:10px 0;font-weight:bold;font-size:13px;">
                Paid via ${d.method}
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