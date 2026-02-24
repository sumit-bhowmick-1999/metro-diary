<?php
include 'db.php';

$message = "";
$showExtraFields = false;
$eligibleLimit = 0;
$today = date('Y-m-d');

$share_value = 0;
$shareAmounts = [];
$totalShareIncome = 0;



// Handle eligibility check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['emp_ac'])) {
    $emp_ac = trim($_POST['emp_ac']);
    $todayObj = new DateTime();

    $stmt = $conn->prepare("SELECT emp_code, salary, joining_date, share_value FROM emp_details WHERE emp_ac = ?");
    $stmt->bind_param("s", $emp_ac);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 0) {
        $message = "<div class='alert alert-danger'>No employee found with account: $emp_ac</div>";
    } else {
        $stmt->bind_result($emp_code, $salary, $joining_date, $share_value);
        $stmt->fetch();

        $joinDate = new DateTime($joining_date);
        $interval = $joinDate->diff($todayObj);
        $years = $interval->y;

        if ($years < 1) {
            $message = "<div class='alert alert-warning'>Not eligible for loan (less than 1 year of service)</div>";
        } elseif ($years < 5) {
            $eligibleLimit = 50000;
            $message = "<div class='alert alert-info'>Eligible for loan: Max ₹50,000</div>";
            $showExtraFields = true;
        } else {
            $salary12 = $salary * 12;
            $eligibleLimit = min(300000, $salary12);
            $formattedLoan = number_format($eligibleLimit, 2);
            $message = "<div class='alert alert-success'>Eligible for loan: Max ₹$formattedLoan</div>";

            $stmt2 = $conn->prepare("SELECT id FROM loan_details WHERE emp_code = ? ORDER BY id DESC LIMIT 1");
            $stmt2->bind_param("s", $emp_code);
            $stmt2->execute();
            $result2 = $stmt2->get_result();

            if ($result2->num_rows == 0) {
                $message .= "<div class='alert alert-warning mt-2'>No existing loan records found for employee code: $emp_code</div>";
                $showExtraFields = true;
            } else {
                $row = $result2->fetch_assoc();
                $latest_id = $row['id'];

                $stmt3 = $conn->prepare("SELECT pending_loan, principal, ins_no FROM loan_details WHERE id = ?");
                $stmt3->bind_param("i", $latest_id);
                $stmt3->execute();
                $stmt3->bind_result($pending_loan, $principal, $ins_no);
                $stmt3->fetch();

                if ($pending_loan == $principal) {
                    $message .= "<div class='alert alert-success mt-2'>Old loan closed, no active loan found</div>";
                    $showExtraFields = true;
                } elseif ($pending_loan > $principal) {
                    if ($ins_no <= 6) {
                        $message .= "<div class='alert alert-danger mt-2'>Loan cannot be disbursed (less than 6 installments paid)</div>";
                    } else {
                        $difference = $pending_loan - $principal;
                        $message .= "<div class='alert alert-info mt-2'>Pending due of old loan: ₹" . number_format($difference, 2) . "</div>";
                        $showExtraFields = true;
                    }
                }

                $stmt3->close();
            }

            $stmt2->close();
        }
    }

    $stmt->close();

    // Get share income from share_income table
    $shareAmounts = [];
    $totalShareIncome = 0;

    $shareStmt = $conn->prepare("SELECT amount FROM share_income WHERE acno = ?");
    $shareStmt->bind_param("s", $emp_code);
    $shareStmt->execute();
    $result = $shareStmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $amount = floatval($row['amount']);
        $shareAmounts[] = $amount;
        $totalShareIncome += $amount;
    }

    $shareStmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Loan Eligibility Checker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<a href="index.php" class="btn btn-primary m-3">Back</a>

<div class="container mt-3">
    <h3 class="mb-4">Check Loan Eligibility</h3>

    <form method="POST" class="mb-4">
        <div class="mb-3">
            <label for="emp_ac" class="form-label">Enter Employee Account</label>
            <input type="text" name="emp_ac" id="emp_ac" class="form-control" required value="<?= isset($_POST['emp_ac']) ? htmlspecialchars($_POST['emp_ac']) : '' ?>">
        </div>
        <button type="submit" class="btn btn-primary">Check Eligibility</button>
    </form>

    <?= $message ?>
<?php if (isset($share_value) && !empty($shareAmounts)): ?>
    <?php 
        $totalShareIncome = array_sum($shareAmounts); 
        $grandTotal = $share_value + $totalShareIncome;
    ?>
    <div class="alert alert-success">
        <strong>Current Share Value:</strong> ₹<?= number_format($grandTotal, 2) ?>
    </div>
<?php elseif (isset($share_value)): ?>
    <div class="alert alert-secondary">
        <strong>Current Share Value:</strong> ₹<?= number_format($share_value, 2) ?>
    </div>
<?php elseif (!empty($shareAmounts)): ?>
    <?php $totalShareIncome = array_sum($shareAmounts); ?>
    <div class="alert alert-info">
        <strong>Current Share Value:</strong> ₹<?= number_format($totalShareIncome, 2) ?>
    </div>
<?php else: ?>
    <div class="alert alert-warning">
        No Share Income records found for this employee.
    </div>
<?php endif; ?>




    <?php if ($showExtraFields): ?>
        <form method="POST" action="preview_loan.php" class="mt-4" target="_blank">
    <input type="hidden" name="emp_ac" value="<?= htmlspecialchars($emp_ac) ?>">
    <input type="hidden" name="emp_code" value="<?= htmlspecialchars($emp_code) ?>">
    <input type="hidden" name="eligible_limit" value="<?= htmlspecialchars($eligibleLimit) ?>">
    <input type="hidden" name="share_value" value="<?= htmlspecialchars($share_value) ?>">
    <input type="hidden" name="share_income" value="<?= htmlspecialchars(array_sum($shareAmounts)) ?>">
    <input type="hidden" name="difference" value="<?= htmlspecialchars($difference) ?>">

    <div class="mb-3">
        <label for="loan_amount" class="form-label">Enter Loan Amount (max ₹<?= number_format($eligibleLimit) ?>)</label>
        <input type="number" name="loan_amount" id="loan_amount" class="form-control" required max="<?= $eligibleLimit ?>" min="1000">
    </div>

    <div class="mb-3">
        <label for="total_installment" class="form-label">Enter Total Installments (20 to 60)</label>
        <input type="number" name="total_installment" id="total_installment" class="form-control" required min="20" max="60">
    </div>

    <div class="mb-3">
        <label class="form-label">Today's Date</label>
        <input type="text" class="form-control" value="<?= $today ?>">
    </div>

    <button type="submit" class="btn btn-success">Preview Loan Request</button>
</form>

    <?php endif; ?>
</div>
</body>
</html>
