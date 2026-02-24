<?php
include 'db.php';

$message = "";
$showExtraFields = false;
$eligibleLimit = 0;
$today = date('Y-m-d');

$share_value = 0;
$shareAmounts = [];
$totalShareIncome = 0;

// Handle submission of new loan input values
if (isset($_POST['loan_amount'], $_POST['total_installment'], $_POST['emp_ac'])) {
    $emp_ac = ($_POST['emp_ac']);
    $loan_amount = floatval($_POST['loan_amount']);
    $total_installment = intval($_POST['total_installment']);

    if ($loan_amount <= 0 || $total_installment < 20 || $total_installment > 60) {
        echo "<script>alert('Invalid loan amount or installment count.');</script>";
    } else {
        $ins_amount = round($loan_amount / $total_installment, 2);
        $nextMonth = date('Y-m');

        // Get emp_code from existing_loan using emp_ac
        $empCodeQuery = $conn->prepare("SELECT emp_code FROM existing_loan WHERE emp_ac = ?");
        $empCodeQuery->bind_param("s", $emp_ac);
        $empCodeQuery->execute();
        $empCodeResult = $empCodeQuery->get_result();
        $emp_code = null;

        if ($row = $empCodeResult->fetch_assoc()) {
            $emp_code = $row['emp_code'];
        }
        $empCodeQuery->close();

        if (!$emp_code) {
            echo "<script>alert('Employee code not found for this account.');</script>";
            return;
        }

        // Update existing_loan table
        $update = $conn->prepare("UPDATE existing_loan SET pending_loan = ?, ins_no = 1, ins_total = ?, ins_amount = ?, timing = ?, purpose = ? WHERE emp_ac = ?");
       $loan_date = $_POST['loan_date'] ?? date('Y-m-d'); // fallback if not set
$update->bind_param("ddssss", $loan_amount, $total_installment, $ins_amount, $loan_date, $purpose, $emp_ac);

        if ($update->execute()) {
            // Insert into loan_details
            $principal = round($loan_amount / $total_installment, 2);
            $interest = round(($loan_amount * 0.07) / 12, 2);
            $month = date('Y-m');

            $insertLoanDetails = $conn->prepare("
                INSERT INTO loan_details (emp_code, pending_loan, ins_no, principal, interest, month) 
                VALUES (?, ?, 1, ?, ?, ?)
            ");
            $insertLoanDetails->bind_param("sddds", $emp_code, $loan_amount, $principal, $interest, $month);
            $insertLoanDetails->execute();
            $insertLoanDetails->close();

            // Insert into gf_income
            $gf_amount = round($loan_amount * 0.01, 2);
            $gf_month = date('Y-m');
            $insertGF = $conn->prepare("
                INSERT INTO gf_income (acno, amount, month) 
                VALUES (?, ?, ?)
            ");
            $insertGF->bind_param("sds", $emp_code, $gf_amount, $gf_month);
            $insertGF->execute();
            $insertGF->close();

            // --- FETCH SHARE DATA for share_income check ---
            $share_value = 0;
            $shareAmounts = [];

            // Fetch share_value from emp_details
            $shareStmt = $conn->prepare("SELECT share_value FROM emp_details WHERE emp_ac = ?");
            $shareStmt->bind_param("s", $emp_ac);
            $shareStmt->execute();
            $shareStmt->bind_result($share_value);
            $shareStmt->fetch();
            $shareStmt->close();

            // Fetch share income amounts
            $shareQuery = $conn->prepare("SELECT amount FROM share_income WHERE acno = ?");
            $shareQuery->bind_param("s", $emp_code);
            $shareQuery->execute();
            $shareResult = $shareQuery->get_result();
            while ($row = $shareResult->fetch_assoc()) {
                $shareAmounts[] = floatval($row['amount']);
            }
            $shareQuery->close();

            // --- SHARE INCOME CONDITION ---
            $tenPercentLoan = $loan_amount * 0.10;
            $currentShareValue = $share_value + array_sum($shareAmounts);

            if ($tenPercentLoan > $currentShareValue) {
                $difference = round($tenPercentLoan - $currentShareValue, 2);
                $currentMonth = date('Y-m');

                $insertShareIncome = $conn->prepare("
                    INSERT INTO share_income (acno, amount, month)
                    VALUES (?, ?, ?)
                ");
                $insertShareIncome->bind_param("sds", $emp_code, $difference, $currentMonth);
                $insertShareIncome->execute();
                $insertShareIncome->close();
            } else {
                // No insertion needed
                // Optionally log or notify
                // error_log("Share value sufficient for $emp_code; no insertion to share_income.");
            }

            echo "<script>
                alert('Loan added successfully');
                window.location.href = 'loan_application.php';
            </script>";
        } else {
            echo "<script>alert('Failed to add Loan. Try again.'); window.location.href = 'loan_application.php';</script>";
        }

        $update->close();
    }
}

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
        <form method="POST" class="mt-4">
            <input type="hidden" name="emp_ac" value="<?= htmlspecialchars($emp_ac) ?>">

            <div class="mb-3">
                <label for="loan_amount" class="form-label">Enter Loan Amount (max ₹<?= number_format($eligibleLimit) ?>)</label>
                <input type="number" name="loan_amount" id="loan_amount" class="form-control" required max="<?= $eligibleLimit ?>" min="1000">
            </div>

            <div class="mb-3">
                <label for="total_installment" class="form-label">Enter Total Installments (20 to 60)</label>
                <input type="number" name="total_installment" id="total_installment" class="form-control" required min="20" max="60">
            </div>

            <div class="mb-3">
                <label for="purpose" class="form-label">Enter Purpose of Loan</label>
                <input type="text" name="purpose" id="purpose" class="form-control" required >
            </div>

            <div class="mb-3">
                <label class="form-label">Today's Date</label>
                <input type="date" name="loan_date" class="form-control" value="<?= $today ?>">
            </div>

            <button type="submit" class="btn btn-success">Submit Loan Request</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
