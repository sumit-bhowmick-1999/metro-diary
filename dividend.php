<?php   
include 'db.php';

$employees = [];
$message = "";
$today = new DateTime();

$stmt = $conn->prepare("SELECT * FROM emp_details ORDER BY emp_code");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($employee = $result->fetch_assoc()) {

        // Save original share_value
        $originalShareValue = $employee['share_value'] ?? 0;

        // Fetch total share_income for this employee's account
       // Fetch total share_income and latest month for this employee's account
$totalShareIncome = 0;
$latestMonth = null;

if (!empty($employee['emp_code'])) {
    $stmtIncome = $conn->prepare("SELECT SUM(amount) as total_amount, MAX(month) as latest_month FROM share_income WHERE acno = ?");
    $stmtIncome->bind_param("s", $employee['emp_code']);
    $stmtIncome->execute();
    $resultIncome = $stmtIncome->get_result();

    if ($row = $resultIncome->fetch_assoc()) {
        $totalShareIncome = $row['total_amount'] ?? 0;
        $latestMonth = $row['latest_month'] ?? null;
    }
}

// Calculate difference in months to 2026-03
$monthsRemaining = null;
if ($latestMonth) {
    $start = DateTime::createFromFormat('Y-m', $latestMonth);
    $end = DateTime::createFromFormat('Y-m', '2026-04');

    if ($start && $end) {
        $interval = $start->diff($end);
        $monthsRemaining = ($interval->y * 12) + $interval->m;
    }
}

$employee['original_share_value'] = $originalShareValue;
$employee['new_share_value'] = $totalShareIncome;
$employee['months_remaining'] = $monthsRemaining;

$employees[] = $employee;

    }
} else {
    $message = "No employees found.";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Employee Details</title>
    <style>
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #999; padding: 1px; text-align: center; }
        th { background-color: #f2f2f2; }
        .label { font-weight: bold; }
    </style>
</head>
<body>
<a href="index.php" class="btn btn-primary m-3">Back</a><br>
<div style="margin-top:20px; border:1px solid #ccc; padding:10px; background:#f9f9f9;">
    <label>Enter Total Profit: ₹ 
        <input type="number" step="0.01" id="customAmount" />
    </label>
    <br><br>
    <label>Enter Percentage (1-12)%: 
        <input type="number" step="0.01" min="1" max="12" id="percentage" />
    </label>
    <br><br>
    <label> Total Received Amount by Members: ₹ 
        <input type="text" id="calculatedTotal" readonly />
    </label>
    <br><br>
    <label>Difference (Profit - Received): ₹ 
        <input type="text" id="difference" readonly />
    </label>
    <br><br>
    <button onclick="calculateDividend()">Calculate</button>
</div>
<br><h2>METRO DAIRY EMPLOYEES CO-OPERATIVES CREDIT SOCIETY</h2>
<?php if ($message): ?>
    <p style="color:red;"><?= $message ?></p>
<?php endif; ?>

<?php if (!empty($employees)): ?>
    <table>
        <thead>
            <tr>
                <th>EMPLOYEE CODE</th>
                <th>EMPLOYEE A/C NO</th>
                <th>EMPLOYEE NAME</th>
                <th>SHARE AMOUNT as on 31-03-2025</th>
                <th>NEW SHARE AMOUNT as on 01-04-2025 to 31-03-2026</th>
                <th>DURATION OF NEW SHARE (MONTH)</th>
                <th>DIVIDEND FOR THE PERIOD 2025 to 2026</th>
                <th>RECEIVER SIGNATURE</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($employees as $emp): ?>
           <tr>
    <td><?= htmlspecialchars($emp['emp_code']) ?></td>
    <td><?= htmlspecialchars($emp['emp_ac']) ?></td>
    <td><?= htmlspecialchars($emp['emp_name']) ?></td>
    <td class="original"><?= number_format($emp['original_share_value'], 2) ?></td>
    <td class="new"><?= number_format($emp['new_share_value'], 2) ?></td>
    <td class="duration" data-months="<?= $emp['months_remaining'] ?? 0 ?>">
        <?= $emp['months_remaining'] !== null ? $emp['months_remaining'] . ' month(s)' : 0 ?>
    </td>
    <td class="dividend">0.00</td>
    <td></td>
</tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<script>
function calculateDividend() {
    const percentage = parseFloat(document.getElementById('percentage').value);
    const customAmount = parseFloat(document.getElementById('customAmount').value);
    let totalDividend = 0;

    if (isNaN(percentage) || percentage < 1 || percentage > 12) {
        alert("Please enter a valid percentage between 1 and 12.");
        return;
    }

    document.querySelectorAll('table tbody tr').forEach(row => {
        const original = parseFloat(row.querySelector('.original').innerText.replace(/,/g, ''));
        const newShare = parseFloat(row.querySelector('.new').innerText.replace(/,/g, ''));
        const duration = parseInt(row.querySelector('.duration').getAttribute('data-months')) || 0;

        const part1 = (percentage / 100) * original;
        const part2 = ((percentage / 100) * newShare / 12) * duration;
        const dividend = part1 + part2;

        totalDividend += dividend;

        row.querySelector('.dividend').innerText = dividend.toFixed(2);
    });

    document.getElementById('calculatedTotal').value = totalDividend.rounded.toFixed(2);

    if (!isNaN(customAmount)) {
        const diff = customAmount - totalDividend;
        document.getElementById('difference').value = diff.toFixed(2);
    }
}
</script>

</body>
</html>
