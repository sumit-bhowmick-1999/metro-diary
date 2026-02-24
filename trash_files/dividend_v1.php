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

<a href="index.php" class="btn btn-primary m-3">Back</a>
<h2>METRO DAIRY EMPLOYEES CO-OPERATIVES CREDIT SOCIETY</h2>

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
                <td><?= number_format($emp['original_share_value'], 2) ?></td>
                <td><?= number_format($emp['new_share_value'], 2) ?></td>
                <td><?= $emp['months_remaining'] !== null ? $emp['months_remaining'] . ' month(s)' : 0 ?></td>

            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

</body>
</html>
