<?php
include 'db.php'; // Your DB connection

$loan = null;
$error = '';
$success = '';

if (isset($_POST['submit'])) {
    $emp_code = $_POST['emp_code'];

    if (!empty($emp_code)) {
        $stmt = $conn->prepare("SELECT * FROM loan_details WHERE emp_code = ? ORDER BY id DESC LIMIT 1");
        $stmt->bind_param("s", $emp_code);
        $stmt->execute();
        $result = $stmt->get_result();
        $loan = $result->fetch_assoc();
        $stmt->close();

        if (!$loan) {
            $error = "No loan record found for employee code: $emp_code";
        }
    } else {
        $error = "Please enter an employee code.";
    }
}

if (isset($_POST['insert_new'])) {
    $emp_code = $_POST['emp_code_hidden'];
    $pending_loan = floatval($_POST['pending_loan_hidden']);
    $principal = $pending_loan;
    $interest = number_format((0.02 * $pending_loan) / 12, 2, '.', '');
    $ins_no = intval($_POST['ins_no_hidden']) + 1;

    // Calculate next month
    $last_month = $_POST['month_hidden'];
    $next_month = date('Y-m', strtotime($last_month . '-01 +1 month'));

    // Insert new record
    $stmt = $conn->prepare("INSERT INTO loan_details (emp_code, pending_loan, ins_no, principal, interest, month) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("siddds", $emp_code, $pending_loan, $ins_no, $principal, $interest, $next_month);

    if ($stmt->execute()) {
       echo "<script>alert('✅ loan closed successfully.'); window.location.href = 'index.php';</script>";
    } else {
        $error = "Insert failed: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fetch and Insert Loan Record</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="p-4">
    <a href="index.php" class="btn btn-primary m-3">Back</a>
    <div class="container">
        <h2 class="mb-4">Fetch Latest Loan Record by Employee Code</h2>

        <form method="post" class="mb-4">
            <div class="mb-3">
                <label for="emp_code" class="form-label">Employee Code:</label>
                <input type="text" name="emp_code" id="emp_code" class="form-control" required>
            </div>
            <button type="submit" name="submit" class="btn btn-primary">Fetch Loan Record</button>
        </form>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php elseif ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php elseif ($loan): 
            $current_pending = $loan['pending_loan'] - $loan['principal'];
            $calculated_interest = (0.02 * $current_pending) / 12;
            $next_month = date('Y-m', strtotime($loan['month'] . '-01 +1 month'));
        ?>
            <h4>Latest Loan Details for <?= htmlspecialchars($loan['emp_code']) ?> till the month <?= $loan['month'] ?> :</h4>
            <table class="table table-bordered mt-3">
                <tr><th>Currently Pending Loan</th><td><?= $current_pending ?></td></tr>
                <tr><th>Currently Paid Installments</th><td><?= $loan['ins_no'] ?></td></tr>
                <tr><th>Loan Foreclosing interest</th><td><?= number_format($calculated_interest, 2) ?></td></tr>
                <tr><th>Loan Foreclosing Total Amount</th><td><?= number_format($current_pending + $calculated_interest, 2) ?></td></tr>
            </table>

            <?php if ($loan['ins_no'] > 5): ?>
    <form method="post">
        <input type="hidden" name="emp_code_hidden" value="<?= $loan['emp_code'] ?>">
        <input type="hidden" name="pending_loan_hidden" value="<?= $current_pending ?>">
        <input type="hidden" name="ins_no_hidden" value="<?= $loan['ins_no'] ?>">
        <input type="hidden" name="month_hidden" value="<?= $loan['month'] ?>">
        <button type="submit" name="insert_new" class="btn btn-success">
            Foreclose Loan
        </button>
    </form>
<?php else: ?>
    <div class="alert alert-warning">
        To close loan, Installments Paid must be 6 (currently <?= $loan['ins_no'] ?>).
    </div>
<?php endif; ?>

        <?php endif; ?>
    </div>
</body>
</html>
