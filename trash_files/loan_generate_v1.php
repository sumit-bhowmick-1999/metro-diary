<?php
include 'db.php'; // your database connection file

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedMonth = $_POST['month']; // Format: YYYY-MM

    // Get latest available month less than selected
    $stmt = $conn->prepare("SELECT DISTINCT month FROM loan_details WHERE month < ? ORDER BY month DESC LIMIT 1");
    $stmt->bind_param("s", $selectedMonth);
    $stmt->execute();
    $result = $stmt->get_result();
    $prevRow = $result->fetch_assoc();

    if (!$prevRow) {
        echo "❌ No previous data available.";
        exit;
    }

    $prevMonth = $prevRow['month'];

    // Get previous month data
    $prevStmt = $conn->prepare("SELECT * FROM loan_details WHERE month = ?");
    $prevStmt->bind_param("s", $prevMonth);
    $prevStmt->execute();
    $prevResult = $prevStmt->get_result();

    while ($row = $prevResult->fetch_assoc()) {
        $emp = $row['emp_code'];

        // Check if already exists in new month
        $checkStmt = $conn->prepare("SELECT 1 FROM loan_details WHERE emp_code = ? AND month = ?");
        $checkStmt->bind_param("ss", $emp, $selectedMonth);
        $checkStmt->execute();
        $checkStmt->store_result();

        if ($checkStmt->num_rows > 0) continue; // Condition 3
        if ($row['pending_loan'] == $row['principal']) continue; // Condition 4

        // Get existing loan info
        $loanStmt = $conn->prepare("SELECT pending_loan, ins_amount, ins_total FROM existing_loan WHERE emp_code = ?");
        $loanStmt->bind_param("s", $emp);
        $loanStmt->execute();
        $loanInfo = $loanStmt->get_result()->fetch_assoc();

        $prev_pending = floatval($row['pending_loan']);
        $prev_principal = floatval($row['principal']);
        $prev_interest = floatval($row['interest']);
        $prev_ins_no = intval($row['ins_no']);

        // Initialize new row data
        $new_ins_no = $prev_ins_no;
        $new_pending = $prev_pending;
        $new_principal = $prev_principal;
        $new_interest = 0;

        if ($prev_principal == 0 && $prev_interest == 0) {
            // Condition 2
            $new_principal = $loanInfo['ins_amount'];
            $new_interest = round((0.07 * ($new_pending)) / 12 * 2, 2);
            $new_ins_no = $prev_ins_no + 1;
          } elseif ($prev_principal == 0) {
            // Condition 1
            $new_principal = $loanInfo['ins_amount'];
            $new_interest = round((0.07 * ($new_pending)) / 12, 2);
            $new_ins_no = $prev_ins_no + 1;
        } else {
            // Normal case
            $new_pending = $prev_pending - $prev_principal;
            $new_ins_no = $prev_ins_no + 1;
            $new_interest = round((0.07 * $new_pending) / 12, 2);
        }

        // Insert new row
        $insertStmt = $conn->prepare("INSERT INTO loan_details (emp_code, pending_loan, ins_no, principal, interest, month) VALUES (?, ?, ?, ?, ?, ?)");
        $insertStmt->bind_param("siddds", $emp, $new_pending, $new_ins_no, $new_principal, $new_interest, $selectedMonth);
        $insertStmt->execute();
    }
 echo "<script>alert('✅ loan ledger of $selectedMonth added successfully.'); window.location.href = 'index.php';</script>";
}
?>

<!-- HTML Form -->
<!DOCTYPE html>
<html>
<head>
    <title>Loan Month Selection</title>
</head>
<body>
    <a href="index.php" class="btn btn-primary">Back</a> <br><br>
    <h2>Select Month (YYYY-MM)</h2>
    <form method="POST">
        <input type="month" name="month" required>
        <button type="submit">Generate Next Month's Data</button>
    </form>
</body>
</html>
