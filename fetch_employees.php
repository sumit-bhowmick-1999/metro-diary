<?php
include 'db.php';

$output = '
<table class="table table-bordered table-hover table-striped">
  <thead class="thead-dark">
    <tr>
      <th>Emp Code</th>
      <th>Emp Co-op A/C No.</th>
      <th>Emp Name</th>
      <th>Joining Date</th>
      <th>Retirement Date</th>
            <th>Nominee Name</th>
      <th>Nominee Relation</th>
      <th>Salary</th>
    </tr>
  </thead>
  <tbody>
';

$query = "SELECT * FROM emp_details";
if (!empty($_POST["query"])) {
  $search = $conn->real_escape_string($_POST["query"]);
  $query .= " WHERE emp_name LIKE '%$search%' OR emp_code LIKE '%$search%'";
}
$result = $conn->query($query);

if ($result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $output .= '
    <tr>
      <td contenteditable="true" data-id="'.$row["emp_code"].'" data-column="emp_code">'.(int) $row["emp_code"].'</td>
      <td contenteditable="true" data-id="'.$row["emp_code"].'" data-column="emp_ac">'.$row["emp_ac"].'</td>
      <td contenteditable="true" data-id="'.$row["emp_code"].'" data-column="emp_name">'.$row["emp_name"].'</td>
      <td contenteditable="true" data-id="'.$row["emp_code"].'" data-column="joining_date">'.$row["joining_date"].'</td>
      <td contenteditable="true" data-id="'.$row["emp_code"].'" data-column="retirement_date">'.$row["retirement_date"].'</td>
      <td contenteditable="true" data-id="'.$row["emp_code"].'" data-column="nominee_name">'.$row["nominee_name"].'</td>
      <td contenteditable="true" data-id="'.$row["emp_code"].'" data-column="nominee_relation">'.$row["nominee_relation"].'</td>
      <td contenteditable="true" data-id="'.$row["emp_code"].'" data-column="salary">'.$row["salary"].'</td>
    </tr>
    ';
  }
} else {
  $output .= '<tr><td colspan="10" class="text-center">No records found</td></tr>';
}

$output .= '</tbody></table>';
echo $output;
?>
