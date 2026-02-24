<?php
$conn = new mysqli("localhost", "root", "", "barasat_icecream");
if ($conn->connect_error) {
    die(json_encode(['exists' => false, 'error' => 'DB error']));
}

$month = $_GET['month'] ?? '';

if (preg_match('/^\d{4}-\d{2}$/', $month)) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM emp_thrift WHERE thrift_month = ?");
    $stmt->bind_param("s", $month);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();

    echo json_encode(['exists' => $count > 0]);
} else {
    echo json_encode(['exists' => false, 'error' => 'Invalid month']);
}
?>
