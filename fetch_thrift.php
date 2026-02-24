<?php
require 'db.php';

$month = $_POST['thrift_month'];

$sql = "SELECT * FROM emp_thrift WHERE thrift_month = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $month);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<table class='table table-bordered'>
            <thead>
                <tr>
                    <th>Employee Code</th>
                    <th>Thrift Value</th>
                </tr>
            </thead>
            <tbody>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>
                <td>{$row['emp_code']}</td>
                <td contenteditable='true' class='editable' data-id='{$row['emp_code']}'>" . number_format($row['thrift_value'], 2) . "</td>
              </tr>";
    }
    echo "</tbody></table>";
} else {
    echo "<div class='alert alert-info'>No records found for $month</div>";
}
?>