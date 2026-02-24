<?php
include 'db.php';

if (isset($_POST["id"], $_POST["column"], $_POST["value"])) {
    $id = $conn->real_escape_string($_POST["id"]);
    $column = $conn->real_escape_string($_POST["column"]);
    $value = $conn->real_escape_string($_POST["value"]);

    $sql = "UPDATE emp_details SET $column='$value' WHERE emp_code='$id'";
    if ($conn->query($sql)) {
        echo 'Updated';
    } else {
        echo 'Failed';
    }
}
?>
