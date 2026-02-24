<?php
$connect = new mysqli("localhost", "root", "", "barasat_icecream");

$output = '
<table class="table table-bordered table-hover table-striped">
  <thead class="thead-dark">
     <tr>
      <th>Emp Code</th>
      <th>Emp AC</th>
      <th>Name</th>
      <th>Share No</th>
      <th>Share Value</th>
      <th>Total TF (opening + current year) </th>
      <th>Thrift Fund Interest</th>
 <th>Total Thrift Fund (as on 31-03-2025)  </th>
      <th>GF Value</th>
      <th>GF Interest</th>
<th>Total Guarantee Fund (as on 31-03-2025)  </th>
      <th>Loan Due</th>
    </tr>

  </thead>
  <tbody>
';

$query = "SELECT * FROM emp_details";
if (!empty($_POST["query"])) {
  $search = $connect->real_escape_string($_POST["query"]);
  $query .= " WHERE emp_name LIKE '%$search%' OR emp_code LIKE '%$search%'";
}
$result = $connect->query($query);

$year_start = 2025; // Financial year: April 2025 to March 2026
$months = [
  "April", "May", "June", "July", "August", "September",
  "October", "November", "December", "January", "February", "March"
];

if ($result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $emp_code = $row['emp_code'];
    $base_thrift = (float) $row['thrift_value'];
    $base_interest = (float) $row['thrift_interest'];

    // Fetch all thrift values for the employee
    $stmt = $connect->prepare("SELECT thrift_month, thrift_value FROM emp_thrift WHERE emp_code = ?");
    $stmt->bind_param("i", $emp_code);
    $stmt->execute();
    $thrift_result = $stmt->get_result();

    $thrift_by_month = [];
    while ($r = $thrift_result->fetch_assoc()) {
      $thrift_by_month[$r['thrift_month']] = (float) $r['thrift_value'];
    }

    $cumulative_thrift = $base_thrift;
    $interest_addition = 0;

    foreach ($months as $i => $month) {
      $month_num = $i + 4;
      if ($month_num > 12) {
        $month_num -= 12;
        $year = $year_start + 1;
      } else {
        $year = $year_start;
      }
      $key = sprintf("%04d-%02d", $year, $month_num);

      if (array_key_exists($key, $thrift_by_month)) {
        $deposit = $thrift_by_month[$key];

        if ($deposit > 0) {
          $cumulative_thrift += $deposit;
        }
        // even if deposit is 0, still calculate interest on cumulative_thrift
        $monthly_interest = round((0.04 * $cumulative_thrift) / 12, 2);
      } else {
        // month doesn't exist in DB, treat as no activity, no interest
        $deposit = 0;
        $monthly_interest = 0;
      }

      $interest_addition += $monthly_interest;
    }

    $final_thrift = $base_thrift + array_sum($thrift_by_month);
    $final_interest = $base_interest + $interest_addition;

 $output .= '
<tr>
  <td contenteditable="true" data-id="'.$emp_code.'" data-column="emp_code">'.(int) $emp_code.'</td>
  <td contenteditable="true" data-id="'.$emp_code.'" data-column="emp_ac">'.$row["emp_ac"].'</td>
  <td contenteditable="true" data-id="'.$emp_code.'" data-column="emp_name">'.$row["emp_name"].'</td>
  <td contenteditable="true" data-id="'.$emp_code.'" data-column="share_no">'.$row["share_no"].'</td>
  <td contenteditable="true" data-id="'.$emp_code.'" data-column="share_value">'.$row["share_value"].'</td>
  <td>'.number_format($final_thrift, 2).'</td>
  <td>'.number_format($final_interest, 2).'</td>
  <td contenteditable="true" data-id="'.$emp_code.'" data-column="thrift_total">'.($final_thrift + $final_interest).'</td>
  <td contenteditable="true" data-id="'.$emp_code.'" data-column="gf_value">'.$row["gf_value"].'</td>
  <td contenteditable="true" data-id="'.$emp_code.'" data-column="gf_interest">'.$row["gf_interest"].'</td>
  <td contenteditable="true" data-id="'.$emp_code.'" data-column="gf_total">'.($row["gf_value"] + $row["gf_interest"]).'</td>
  <td contenteditable="true" data-id="'.$emp_code.'" data-column="loan_due">'.$row["loan_due"].'</td>
</tr>
';

  }
} else {
  $output .= '<tr><td colspan="10" class="text-center">No records found</td></tr>';
}

$output .= '</tbody></table>';
echo $output;
?>
