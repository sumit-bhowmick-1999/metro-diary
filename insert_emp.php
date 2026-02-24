<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $emp_code = $_POST['emp_code'];
    $emp_ac = $_POST['emp_ac'];
    $emp_name = $_POST['emp_name'];
    $share_no = $_POST['share_no'];
    $share_value = $_POST['share_value'];
    $salary = $_POST['salary'];
    $joining_date = $_POST['joining_date'];
    $nominee_name = $_POST['nominee_name'];
    $nominee_relation = $_POST['nominee_relation'];
    $retirement_date = $_POST['retirement_date'];

    // Validation
    if (!$emp_code || !$emp_ac || !$emp_name || !$share_no || !$share_value || !$salary || !$nominee_name || !$nominee_relation || !$retirement_date ) {
        echo "All fields are required.";
        exit;
    }

    // First: Insert into emp_details
    $stmt1 = $conn->prepare("INSERT INTO emp_details 
        (emp_code, emp_ac, emp_name, share_no, share_value, salary, joining_date, nominee_name, nominee_relation, retirement_date) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt1->bind_param("sssiiissss", 
        $emp_code, $emp_ac, $emp_name, $share_no, $share_value, $salary, $joining_date, $nominee_name, $nominee_relation, $retirement_date);

    // Second: Insert into existing_loan
    $stmt2 = $conn->prepare("INSERT INTO existing_loan 
        (emp_code, emp_ac, emp_name) 
        VALUES (?, ?, ?)");
    $stmt2->bind_param("sss", $emp_code, $emp_ac, $emp_name);

    // Execute both
    if ($stmt1->execute() && $stmt2->execute()) {
        echo "Employee record added successfully.";
    } else {
        echo "Error: " . ($stmt1->error ?: $stmt2->error);
    }

    // Close statements and connection
    $stmt1->close();
    $stmt2->close();
    $conn->close();
}
?>
