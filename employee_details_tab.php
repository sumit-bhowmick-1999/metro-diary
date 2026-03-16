<?php 
include 'db.php';

$employee = null;
$message = '';
$emp_code = '';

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

            // ================= SHARE CALCULATION =================
            $totalShareIncome = 0;

            $stmtShare = $conn->prepare("SELECT SUM(amount) as total_amount FROM share_income WHERE acno = ?");
            $stmtShare->bind_param("s", $emp_code);
            $stmtShare->execute();
            $resultShare = $stmtShare->get_result();

            if ($rowShare = $resultShare->fetch_assoc()) {
                $totalShareIncome = $rowShare['total_amount'] ?? 0;
            }

            $employee['share_value'] = ($employee['share_value'] ?? 0) + $totalShareIncome;

            // ================= MEMBERSHIP PERIOD =================
            if (!empty($employee['joining_date'])) {
                $joiningDate = new DateTime($employee['joining_date']);
                $interval = $today->diff($joiningDate);
                $employee['membership_period'] = $interval->y . ' Years ' . $interval->m . ' Months';
            } else {
                $employee['membership_period'] = 'N/A';
            }

            // ================= SERVICE LEFT =================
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

            // ================= LOAN CALCULATION =================
            $loan_due = 0;

            $loanStmt = $conn->prepare("SELECT pending_loan, principal 
                                        FROM loan_details 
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

            // ================= INSTALLMENT =================
            $employee['installment'] = 0;

            if ($loan_due > 0) {
                $stmtIns = $conn->prepare("SELECT ins_amount FROM existing_loan WHERE emp_code = ? LIMIT 1");
                $stmtIns->bind_param("s", $emp_code);
                $stmtIns->execute();
                $resultIns = $stmtIns->get_result();
                if ($rowIns = $resultIns->fetch_assoc()) {
                    $employee['installment'] = $rowIns['ins_amount'] ?? 0;
                }
            }

        } else {
            $message = "No employee found with code $emp_code.";
        }

    } else {
        $message = "Please enter an employee code.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Employee Smart Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            min-height: 100vh;
            color: #fff;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(12px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.4);
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 15px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .info-row:last-child { border-bottom: none; }
        .label { font-weight: 600; }
        .highlight { color: #00ffcc; font-weight: 700; }
        .danger-text { color: #ff4d6d; font-weight: 700; }
        .success-text { color: #00ff88; font-weight: 700; }

        @media print {
            body { background:#fff; color:#000; }
            .glass-card { background:#fff; box-shadow:none; }
            .no-print { display:none; }
        }
    </style>
</head>
<body>

<div class="container py-5">

    <div class="no-print mb-3">
        <a href="index.php" class="btn btn-light">⬅ Back</a>
    </div>

    <div class="glass-card">

        <h2 class="text-center fw-bold">EMPLOYEE PROFILE</h2>
        <p class="text-center opacity-75">METRO DAIRY CO-OP. CREDIT SOCIETY</p>

        <form method="POST" class="d-flex justify-content-center gap-2 mb-4 no-print">
            <input type="text" name="emp_code" class="form-control w-50"
                   placeholder="Enter Employee Code" required>
            <button type="submit" class="btn btn-warning">Search</button>
        </form>

        <?php if ($message): ?>
            <div class="alert alert-danger text-center"><?= $message ?></div>
        <?php endif; ?>

        <?php if (!empty($employee)): ?>

            <div class="info-row"><div class="label">Employee Name</div><div class="highlight"><?= $employee['emp_name'] ?></div></div>
            <div class="info-row"><div class="label">Co-Operative A/C No</div><div><?= $employee['emp_ac'] ?></div></div>
            <div class="info-row"><div class="label">Employee Code</div><div><?= $employee['emp_code'] ?></div></div>
            <div class="info-row"><div class="label">Total Share Value</div><div class="success-text">₹ <?= number_format($employee['share_value'],2) ?></div></div>
            <div class="info-row">
                <div class="label">Loan Due</div>
                <div class="<?= ($employee['loan_due_calc']>0)?'danger-text':'success-text' ?>">
                    ₹ <?= number_format($employee['loan_due_calc'],2) ?>
                </div>
            </div>

            <?php if ($employee['loan_due_calc'] > 0): ?>
                <div class="info-row"><div class="label">Installment Amount</div><div>₹ <?= number_format($employee['installment'],2) ?></div></div>
            <?php endif; ?>

            <div class="info-row"><div class="label">Joining Date</div><div><?= !empty($employee['joining_date']) 
    ? date("d F Y", strtotime($employee['joining_date'])) 
    : 'N/A'; ?></div></div>
            <div class="info-row"><div class="label">Membership Period as on (<?= !empty($employee['today']) 
    ? date("d F Y", strtotime($employee['today'])) 
    : date("d F Y"); ?>)</div><div><?= $employee['membership_period'] ?></div></div>
            <div class="info-row"><div class="label">Retirement Date</div><div><?= !empty($employee['retirement_date']) 
    ? date("d F Y", strtotime($employee['retirement_date'])) 
    : 'N/A'; ?></div></div>
            <div class="info-row"><div class="label">Service Left</div><div><?= $employee['service_left'] ?></div></div>
            <div class="info-row"><div class="label">Nominee Name</div><div><?= $employee['nominee_name'] ?></div></div>
            <div class="info-row"><div class="label">Nominee Relation</div><div><?= $employee['nominee_relation'] ?></div></div>

           

        <?php endif; ?>

    </div>
</div>

</body>
</html>