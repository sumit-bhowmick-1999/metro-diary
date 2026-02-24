<?php
require 'db.php';

$emp_code = $_POST['emp_code'];
$thrift_value = $_POST['thrift_value'];
$thrift_month = $_POST['thrift_month'];

$sql = "UPDATE emp_thrift SET thrift_value = ? WHERE emp_code = ? AND thrift_month = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("dis", $thrift_value, $emp_code, $thrift_month);

if ($stmt->execute()) {
    echo "Updated successfully";
} else {
    echo "Failed to update";
}
?> 