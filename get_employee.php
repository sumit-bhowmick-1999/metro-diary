<?php
include 'db.php';

if(isset($_POST['id'])){

    $id = intval($_POST['id']);

    $stmt = $conn->prepare("SELECT * FROM emp_details WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0){
        echo json_encode($result->fetch_assoc());
    }

    $stmt->close();
}
$conn->close();
?>