<?php
include 'db.php';

$prefix = $_GET['prefix'] ?? '';
$data = ['emp_ac' => '', 'emp_code' => ''];

// Generate next emp_code (starting from 200001, 6-digit, no duplicates)
$res = $conn->query("SELECT emp_code FROM emp_details WHERE emp_code REGEXP '^[0-9]{6}$' ORDER BY emp_code DESC LIMIT 1");

if ($row = $res->fetch_assoc()) {
    $last_code = intval($row['emp_code']);
    $next_code = max(200001, $last_code + 1);  // Ensure minimum is 200001
    $data['emp_code'] = str_pad($next_code, 6, '0', STR_PAD_LEFT);
} else {
    $data['emp_code'] = '200001';
}

// If no prefix selected, return only emp_code
if (!$prefix) {
    echo json_encode($data);
    exit;
}

// Get highest emp_ac with matching prefix
$stmt = $conn->prepare("SELECT emp_ac FROM emp_details WHERE emp_ac LIKE CONCAT(?, '/%') ORDER BY id DESC LIMIT 1");
$stmt->bind_param("s", $prefix);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    if (preg_match('/^' . $prefix . '\/(\d+)$/i', $row['emp_ac'], $matches)) {
        $next_num = intval($matches[1]) + 1;
        $data['emp_ac'] = $prefix . '/' . str_pad($next_num, 3, '0', STR_PAD_LEFT);
    } else {
        $data['emp_ac'] = $prefix . '/001';
    }
} else {
    $data['emp_ac'] = $prefix . '/001';
}

echo json_encode($data);
?>
