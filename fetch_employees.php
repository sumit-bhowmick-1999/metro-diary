<?php
include 'db.php';

$output = '<table class="table table-bordered text-center">
<thead>
<tr>
<th>Emp Code</th>
<th>Emp Co-op A/C</th>
<th>Emp Name</th>
<th>Joining Date</th>
<th>Retirement Date</th>
<th>Nominee Name</th>
<th>Nominee Relation</th>
<th>Salary</th>
<th>Action</th>
</tr>
</thead><tbody>';

$query = "SELECT * FROM emp_details";

if (!empty($_POST["query"])) {
    $search = $conn->real_escape_string($_POST["query"]);
    $query .= " WHERE emp_name LIKE '%$search%' OR emp_code LIKE '%$search%'";
}

$result = $conn->query($query);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {

        $joining_date = date("d M Y", strtotime($row['joining_date']));
        $retirement_date = date("d M Y", strtotime($row['retirement_date']));

        $output .= "<tr>
            <td>" . strtoupper($row['emp_code']) . "</td>
            <td>{$row['emp_ac']}</td>
            <td>" . strtoupper($row['emp_name']) . "</td>
            <td>{$joining_date}</td>
            <td>{$retirement_date}</td>
            <td>" . strtoupper($row['nominee_name']) . "</td>
            <td>" . strtoupper($row['nominee_relation']) . "</td>
            <td>" . number_format($row['salary'], 2) . "</td>
            <td>
                <button class='btn btn-warning btn-sm editBtn' data-id='{$row['id']}'>
                    Edit
                </button>
            </td>
        </tr>";
    }
} else {
    $output .= "<tr><td colspan='9'>No records found</td></tr>";
}

$output .= "</tbody></table>";
echo $output;
?>