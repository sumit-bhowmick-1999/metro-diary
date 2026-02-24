<?php
// Database connection (edit with your DB credentials)
include 'db.php';

// Fixed reference date (May 2025)
$reference_date = new DateTime("2025-05-01");

// Get selected month if form submitted
$selected_month = $_POST['month'] ?? null;
$month_diff = 0;

if ($selected_month) {
    try {
        $selected_date = new DateTime($selected_month . "-01");
        if ($selected_date > $reference_date) {
            $interval = $reference_date->diff($selected_date);
            $month_diff = ($interval->y * 12) + $interval->m;
        }
    } catch (Exception $e) {
        // invalid date format
        $month_diff = 0;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Existing Loans</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .form-container { margin-bottom: 20px; }
    </style>
    
</head>
<body>
<a href="index.php" class="btn btn-primary">Back</a> <br><br>
<h2>Generate Demand List</h2>

<div class="form-container">
    <form method="POST">
        <label for="month">Select Month:</label>
        <input 
            type="month" 
            name="month" 
            id="month" 
            required 
            value="<?= htmlspecialchars($selected_month) ?>" 
            min="2025-06"
        >
        <button type="submit">View</button>
    </form>
</div>

<?php if ($selected_month): ?>
    <h3>DL list for the month: <?= date('F Y', strtotime($selected_month)) ?></h3>

    <?php
    $sql = "SELECT * FROM existing_loan";
    $result = $conn->query($sql);

    if ($result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Emp Code</th>
                    <th>Account No</th>
                    <th>Name</th>
                    <th>Pending Loan</th>
                    <th>Instalment No</th>
                    <th>Total Instalments</th>
                    <th>Instalment Amount</th>
                    <th>Loan Interest</th>
                    <th>Total (Principal + Interest)</th>
                    <th>Thrift Fund</th>
                    <th>Total Deduction</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>

<?php
// Initialize totals
$grand_pending_loan = 0;
$grand_interest = 0;
$grand_principal = 0;
$grand_total_pi = 0;
$grand_thrift = 0;
$grand_total_deduction = 0;

while($row = $result->fetch_assoc()):
    $pending_loan = $row['pending_loan'] ?? 0;
    $ins_no = $row['ins_no'] ?? 0;
    $ins_total = $row['ins_total'] ?? 0;
    $ins_amount = $row['ins_amount'] ?? 0;
    $timing = $row['timing'] ?? ''; // e.g., '2025-08'

    // Default reference date
    try {
        $row_reference_date = !empty($timing) ? new DateTime($timing . "-01") : new DateTime("2025-05-01");
    } catch (Exception $e) {
        $row_reference_date = new DateTime("2025-05-01");
    }

    $show_zero = false;
    $row_month_diff = 0;

    // Check if selected month is before row's timing
    if (!empty($selected_month)) {
        try {
            $selected_date = new DateTime($selected_month . "-01");
            if ($selected_date < $row_reference_date && !empty($timing)) {
                $show_zero = true;
            } elseif ($selected_date > $row_reference_date) {
                $interval = $row_reference_date->diff($selected_date);
                $row_month_diff = ($interval->y * 12) + $interval->m;
            }
        } catch (Exception $e) {
            $row_month_diff = 0;
        }
    }

    if ($show_zero) {
        $adjusted_pending_loan = 0;
        $adjusted_ins_no = 0;
        $adjusted_ins_total = 0;
        $loan_interest = 0;
        $principal = 0;
        $total_principal_interest = 0;
        $thrift_fund = 500;
        $total_deduction = $thrift_fund; // Only thrift shown
    } else {
        $adjusted_pending_loan = $pending_loan - ($ins_amount * $row_month_diff);
        if ($adjusted_pending_loan < 0) $adjusted_pending_loan = 0;

        $adjusted_ins_no = ($pending_loan > 0) ? ($ins_no + $row_month_diff) : $ins_no;
        $adjusted_ins_total = $ins_total;
        $loan_interest = ($adjusted_pending_loan * 0.07) / 12;
        $principal = $ins_amount;
        $total_principal_interest = $principal + $loan_interest;
        $thrift_fund = 500;
        $total_deduction = $total_principal_interest + $thrift_fund;

        // Accumulate totals
        $grand_pending_loan += $adjusted_pending_loan;
        $grand_interest += $loan_interest;
        $grand_principal += $principal;
        $grand_total_pi += $total_principal_interest;
        $grand_thrift += $thrift_fund;
        $grand_total_deduction += $total_deduction;
    }
?>
<tr>
    <td><?= $row['id'] ?></td>
    <td><?= htmlspecialchars($row['emp_code']) ?></td>
    <td><?= htmlspecialchars($row['emp_ac']) ?></td>
    <td><?= htmlspecialchars($row['emp_name']) ?></td>
    <td><?= number_format($adjusted_pending_loan, 2) ?></td>
    <td><?= $adjusted_ins_no ?></td>
    <td><?= $show_zero ? 0 : $adjusted_ins_total ?></td>
    <td><?= number_format($principal, 2) ?></td>
    <td><?= number_format(round($loan_interest), 2) ?></td>
    <td><?= number_format(round($total_principal_interest), 2) ?></td>
    <td><?= number_format($thrift_fund, 2) ?></td>
    <td><?= number_format(round($total_deduction), 2) ?></td>
    <td><?= htmlspecialchars($row['remarks']) ?></td>
</tr>
<?php endwhile; ?>


<!-- Grand Total Row -->
<tr style="font-weight: bold; background-color: #f9f9f9;">
    <td colspan="4" style="text-align: right;">Grand Total:</td>
    <td><?= number_format($grand_pending_loan, 2) ?></td>
    <td></td>
    <td></td>
    <td><?= number_format($grand_principal, 2) ?></td>
    <td><?= number_format($grand_interest, 2) ?></td>
    <td><?= number_format($grand_total_pi, 2) ?></td>
    <td><?= number_format($grand_thrift, 2) ?></td>
    <td><?= number_format($grand_total_deduction, 2) ?></td>
    <td></td>
</tr>
</tbody>
</table>
  <?php else: ?>
        <p>No data found.</p>
    <?php endif; ?>

<?php endif; ?>
</body>
</html>

<?php $conn->close(); ?>
