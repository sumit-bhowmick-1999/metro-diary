<?php
require 'db.php';

$month = $_POST['thrift_month'] ?? '';

if (!$month) {
    echo "<div class='alert alert-danger'>Invalid month selected.</div>";
    exit;
}

/*
    Joining emp_thrift + emp_details
    emp_code is common in both tables
*/

$sql = "SELECT 
            t.emp_code,
            t.thrift_value,
            e.emp_ac,
            e.emp_name
        FROM emp_thrift t
        LEFT JOIN emp_details e 
            ON t.emp_code = e.emp_code
        WHERE t.thrift_month = ?
        ORDER BY t.emp_code ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $month);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {

    echo "<table class='table table-bordered table-hover'>
            <thead>
                <tr>
                    <th>Employee Code</th>
                    <th>Employee A/C</th>
                    <th>Employee Name</th>
                    <th>Thrift Value</th>
                </tr>
            </thead>
            <tbody>";

    while ($row = $result->fetch_assoc()) {

        echo "<tr>
                <td>{$row['emp_code']}</td>
                <td>{$row['emp_ac']}</td>
                <td>{$row['emp_name']}</td>
                <td contenteditable='true' 
                    class='editable' 
                    data-id='{$row['emp_code']}'>
                    " . number_format($row['thrift_value'], 2) . "
                </td>
              </tr>";
    }

    echo "</tbody></table>";

} else {
    echo "<div class='alert alert-info text-center'>
            No records found for $month
          </div>";
}
?>