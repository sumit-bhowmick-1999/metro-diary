<?php
include 'db.php';

if(isset($_POST['id'])){

    $stmt = $conn->prepare("
        UPDATE emp_details 
        SET emp_name = ?, 
            joining_date = ?, 
            retirement_date = ?, 
            nominee_name = ?, 
            nominee_relation = ?, 
            salary = ?
        WHERE id = ?
    ");

    $stmt->bind_param(
        "ssssssi",
        $_POST['emp_name'],
        $_POST['joining_date'],
        $_POST['retirement_date'],
        $_POST['nominee_name'],
        $_POST['nominee_relation'],
        $_POST['salary'],
        $_POST['id']
    );

    $stmt->execute();
    $stmt->close();
}
$conn->close();
?>