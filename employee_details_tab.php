<?php 
include 'db.php';

$employee = null;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emp_code = $_POST['emp_code'] ?? '';

    if (!empty($emp_code)) {
        $stmt = $conn->prepare("SELECT * FROM emp_details WHERE emp_code = ?");
        $stmt->bind_param("s", $emp_code);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
    $employee = $result->fetch_assoc();

    $today = new DateTime();
    $employee['today'] = $today->format('Y-m-d');

// Fetch total share_income for this employee's account
$totalShareIncome = 0;
if (!empty($employee['emp_code'])) {
    $stmt = $conn->prepare("SELECT SUM(amount) as total_amount FROM share_income WHERE acno = ?");
    $stmt->bind_param("s", $employee['emp_code']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $totalShareIncome = $row['total_amount'] ?? 0;
    }
}

// Final share = share_value (from emp_details) + total amount (from share_income)
$employee['share_value'] = ($employee['share_value'] ?? 0) + $totalShareIncome;

    // Calculate membership period (Years + Months)
    if (!empty($employee['joining_date'])) {
        $joiningDate = new DateTime($employee['joining_date']);
        $interval = $today->diff($joiningDate);
        $membershipPeriod = $interval->y . ' Years ' . $interval->m . ' Months';
        $employee['membership_period'] = $membershipPeriod;
    } else {
        $employee['membership_period'] = 'N/A';
    }

    // Calculate service left in total months
  if (!empty($employee['retirement_date'])) {
    $retirementDate = new DateTime($employee['retirement_date']);
    if ($retirementDate > $today) {
        $interval = $today->diff($retirementDate);
        $monthsLeft = ($interval->y * 12) + $interval->m;
        $daysLeft = $interval->d;

        $employee['service_left'] = $monthsLeft . ' Months ' . $daysLeft . ' Days';
    } else {
        $employee['service_left'] = 'Already Retired';
    }
} else {
    $employee['service_left'] = 'N/A';
}

}
 else {
            $message = "No employee found with code $emp_code.";
        }
    } else {
        $message = "Please enter an employee code.";
    }
}

// After fetching employee details
$loan_due = 0;

$loanStmt = $conn->prepare("SELECT pending_loan, principal FROM loan_details 
                            WHERE emp_code = ? 
                            ORDER BY month DESC 
                            LIMIT 1");
$loanStmt->bind_param("s", $emp_code);
$loanStmt->execute();
$loanResult = $loanStmt->get_result();

if ($loanResult->num_rows > 0) {
    $loan = $loanResult->fetch_assoc();
    $pending = $loan['pending_loan'] ?? 0;
    $principal = $loan['principal'] ?? 0;
    $loan_due = $pending - $principal;
}

$employee['loan_due_calc'] = $loan_due;

// installment amount calculation & display
$employee['installment'] = 0;

if ($loan_due > 0) {
    $stmt = $conn->prepare("SELECT ins_amount FROM existing_loan WHERE emp_code = ? LIMIT 1");
    $stmt->bind_param("s", $emp_code);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $employee['installment'] = $row['ins_amount'] ?? 0;
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Employee Details</title>
    <style>
        body {
            font-family: 'Times New Roman', serif;
            padding: 20px;
        }
        .print-box {
            border: 1px solid black;
            padding: 25px;
            width: 80%;
            margin: auto;
        }
        h2, h4 {
            text-align: center;
            margin: 0;
        }
        table {
            width: 100%;
            margin-top: 25px;
        }
        td {
            padding: 5px 10px;
        }
        .label {
            width: 45%;
            font-weight: bold;
        }
        .value {
            width: 55%;
        }
        .section {
            margin-top: 10px;
        }
        .btn {
            margin-left: 20px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<a href="index.php" class="btn btn-primary m-3">Back</a> <br>
<h2>Employee Details Lookup</h2>
<form method="POST">
    <input type="text" name="emp_code" placeholder="Enter Employee Code" required>
    <button type="submit" class="btn">Search</button>
</form>

<?php if ($message): ?>
    <p style="color:red;"><?= $message ?></p>
<?php endif; ?>

<?php if ($employee): ?>
<div class="print-box">
    <h2>EMPLOYEE DETAILS</h2>
    <h4>METRO DAIRY EMP COOP. CREDIT SOCIETY</h4>

    <table>
      <tr><td class="label">NAME :</td><td class="value"><?= $employee['emp_name'] ?? '' ?></td></tr>
<tr><td class="label">CO-OPERATIVE A/C NO :</td><td class="value"><?= $employee['emp_ac'] ?? '' ?></td></tr>
<tr><td class="label">EMPLOYEE CODE :</td><td class="value"><?= $employee['emp_code'] ?? '' ?></td></tr>
<tr><td class="label">SHARE (RS.) :</td><td class="value"><?= number_format($employee['share_value'] ?? 0, 2) ?></td></tr>
<tr><td class="label">LOAN DUE :</td><td class="value"><?= number_format($employee['loan_due_calc'] ?? 0, 2) ?></td></tr>
<?php if (($employee['loan_due_calc'] ?? 0) > 0): ?>
<tr><td class="label">INSTALLMENT AMOUNT :</td><td class="value"><?= number_format($employee['installment'] ?? 0, 2) ?></td></tr>
<?php endif; ?>
<tr><td class="label">CO-OP JOINING DATE :</td><td class="value"><?= $employee['joining_date'] ?? '' ?></td></tr>
<tr><td class="label">MEMBERSHIP PERIOD AS ON <?= $employee['today'] ?? '' ?>:</td><td class="value"><?= $employee['membership_period'] ?? 'N/A' ?></td></tr>
<tr><td class="label">RETIREMENT DATE :</td><td class="value"><?= $employee['retirement_date'] ?? '' ?></td></tr>
<tr><td class="label">PERIOD OF SERVICE LEFT AS ON <?= $employee['today'] ?? '' ?>:</td><td class="value"><?= $employee['service_left'] ?? '' ?></td></tr>
<tr><td class="label">NOMINEE NAME :</td><td class="value"><?= $employee['nominee_name'] ?? '' ?></td></tr>
<tr><td class="label">NOMINEE RELATION :</td><td class="value"><?= $employee['nominee_relation'] ?? '' ?></td></tr>

    </table>
</div>
<?php endif; ?>

</body>
</html>
