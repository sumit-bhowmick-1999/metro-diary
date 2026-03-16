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

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Loan Month Generator</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Poppins',sans-serif;
}

body{
height:100vh;
display:flex;
align-items:center;
justify-content:center;
background:linear-gradient(135deg,#1e3c72,#2a5298,#6dd5ed);
background-size:400% 400%;
animation:bgMove 10s infinite alternate;
}

@keyframes bgMove{
0%{background-position:left}
100%{background-position:right}
}

.container{
width:420px;
padding:40px;
border-radius:18px;
background:rgba(255,255,255,0.12);
backdrop-filter:blur(14px);
box-shadow:0 20px 50px rgba(0,0,0,0.3);
color:white;
text-align:center;
}

.container h2{
font-weight:600;
margin-bottom:10px;
font-size:28px;
}

.container p{
font-size:14px;
opacity:0.8;
margin-bottom:25px;
}

input[type="month"]{
width:100%;
padding:12px;
border-radius:8px;
border:none;
outline:none;
font-size:16px;
margin-bottom:20px;
}

button{
width:100%;
padding:14px;
border:none;
border-radius:10px;
font-size:16px;
font-weight:500;
cursor:pointer;
background:linear-gradient(45deg,#ff9966,#ff5e62);
color:white;
transition:0.3s;
}

button:hover{
transform:translateY(-2px);
box-shadow:0 8px 20px rgba(0,0,0,0.4);
}

.backBtn{
position:absolute;
top:25px;
left:25px;
text-decoration:none;
background:white;
color:#333;
padding:10px 18px;
border-radius:8px;
font-weight:500;
box-shadow:0 5px 15px rgba(0,0,0,0.2);
transition:0.3s;
}

.backBtn:hover{
background:#f1f1f1;
transform:translateY(-2px);
}

.icon{
font-size:40px;
margin-bottom:10px;
}

.footer{
margin-top:25px;
font-size:12px;
opacity:0.7;
}

@media(max-width:500px){

.container{
width:90%;
padding:30px;
}

}

</style>
</head>

<body>

<a href="index.php" class="backBtn">⬅ Back</a>

<div class="container">

<div class="icon">📅</div>

<h2>Loan Ledger Generator</h2>
<p>Select the month to generate next month's loan data automatically.</p>

<form method="POST">

<input type="month" name="month" required>

<button type="submit">
⚡ Generate Next Month Data
</button>

</form>

<div class="footer">
Loan Management System
</div>

</div>

</body>
</html>
