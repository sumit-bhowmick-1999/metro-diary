<?php
// Connect to MySQL
include 'db.php';

// Fetch all employees
$query = "SELECT * FROM emp_details ORDER BY emp_ac";
$result = $conn->query($query);

$employees = [];
while ($row = $result->fetch_assoc()) {
    $employees[] = $row;
}

// Months to show in the ledger
$months = [
    "April", "May", "June", "July", "August", "September",
    "October", "November", "December", "January", "February", "March"
];

?>
<!DOCTYPE html>
<html>
<head>
    <title>Employee Ledgers</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        table, th, td {
            border: 1px solid black;
        }
        th, td {
            padding: 3px;
            text-align: center;
        }
        .no-border td {
            border: none !important;
        }
        .ledger-title {
            font-weight: bold;
            text-align: center;
            font-size: 1.2rem;
            margin-top: 30px;
        }
    </style>
</head>
<body class="bg-white p-4">

<?php foreach ($employees as $emp):
    $ledger_id = 'ledger_' . $emp['emp_code']; ?>
    <div class="ledger" id="<?= $ledger_id ?>">
        <div class="text-center mb-2">
            <h5>METRO DAIRY EMPLOYEES CO-OPERATIVE CREDIT SOCIETY LTD.</h5>
            <div class="fw-bold">Statement Period 01/04/2025 to 31/03/2026</div>
        </div>

        <table class="table table-sm">
            <tr class="no-border">
                <td colspan="3">Co-op. A/C No.: <?= $emp['emp_ac'] ?></td>
                <td colspan="5"> <?= strtoupper($emp['emp_name']) ?></td>
                <td colspan="2">Emp. Code: <?= $emp['emp_code'] ?></td>
            </tr>
        </table>

        <table class="table table-sm table-bordered">
            <thead>
                <tr>
                    <th> OP. Share Amount 01.04.2025</th>
                    <th> New Share issued 01.04.2025-31.03.2026 </th>
                    <th >Cl. Share Amount 01.03.2026</th>
                    <th >Thrift Fund as on 01.04.2025</th>
                    <th>Thrift Fund 01.04.2025 to 31.03.2026</th>
                    <th>Thrift Fund Interest</th>
                    <th>As on 31.03.2026 Total Thrift Fund</th>
                    <th>G. Fund as on 01.04.2025</th>
                    <th>G. Fund 01.04.2025-31.03.2026</th>
                    <th>G. Fund inst 01.04.2025-31.03.2026</th>
                    <th>As on 31.03.2026 Total G Fund</th>
                    <th>Total Balance</th>
                </tr>
            </thead>
            <tbody>

<?php
$year_start = 2025;
$cumulative_thrift = $emp['thrift_total'];
$total_gf_deposit = 0;
$total_share_value = 0;
$total_share_no = 0;
$thrift_total = $emp['thrift_total'];
$gf_interest_total = 0;
$interest_total = 0;
$gf_balance = $emp['gf_total']; 


$current_year = date('Y');
$current_month = date('m');
$current_cutoff = "$current_year-$current_month";

// Year when the statement starts
$year_start = 2025;
// Months elapsed since April 2025 (inclusive)
$months_elapsed = ($current_year - $year_start) * 12
                + ($current_month - 4 + 1);
// Guard against negative (if someone views before April 2025)
$months_elapsed = max(0, $months_elapsed);


foreach ($months as $index => $month):
    $month_num = $index + 4;
    if ($month_num > 12) {
        $month_num -= 12;
        $year = $year_start + 1;
    } else {
        $year = $year_start;
    }

    $ledger_month = sprintf("%04d-%02d", $year, $month_num);

    $is_current_or_past = $ledger_month <= $current_cutoff;


    // Fetch thrift deposit
    $stmt = $conn->prepare("SELECT thrift_value FROM emp_thrift WHERE emp_code = ? AND thrift_month = ?");
    $stmt->bind_param("is", $emp['emp_code'], $ledger_month);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    if ($row) {
        $monthly_deposit = floatval($row['thrift_value']);
        $cumulative_thrift += $monthly_deposit;
        $monthly_interest = round((0.04 * $cumulative_thrift) / 12, 2);
    } else {
        $monthly_deposit = 0;
        $monthly_interest = 0;
    }
    $interest_total += $monthly_interest;

    // Fetch share info
    $share_stmt = $conn->prepare("SELECT amount FROM share_income WHERE acno = ? AND month = ?");
    $share_stmt->bind_param("is", $emp['emp_code'], $ledger_month);
    $share_stmt->execute();
    $share_result = $share_stmt->get_result();
    $share_row = $share_result->fetch_assoc();
    $share_value = $share_row ? floatval($share_row['amount']) : 0;
    $share_no = $share_value > 0 ? ($share_value / 10) : 0;
    $total_share_value += $share_value;
    $total_share_no += $share_no;

    // Fetch GF deposit
    $gf_stmt = $conn->prepare("SELECT amount FROM gf_income WHERE acno = ? AND month = ?");
    $gf_stmt->bind_param("is", $emp['emp_code'], $ledger_month);
    $gf_stmt->execute();
    $gf_result = $gf_stmt->get_result();
    $gf_row = $gf_result->fetch_assoc();
    $gf_deposit = $gf_row ? floatval($gf_row['amount']) : 0;
    $gf_balance += $gf_deposit;
    $total_gf_deposit += $gf_deposit;
    $thrift_total += $monthly_deposit;

// 4% of opening GF, spread equally over 12 months
$monthly_gf_inst = (0.04 * $emp['gf_total']) / 12;
// Total GF installments accrued up to now
$gf_installment_total = number_format($monthly_gf_inst * $months_elapsed, 2);

endforeach;
?>

<tr>    
    <td><?= number_format($emp['share_value'], 2) ?></td>
    <td><?= number_format($total_share_value, 2) ?></td>
    <td><?= number_format($emp['share_value'] + $total_share_value, 2) ?></td>
    <td><?= number_format($emp['thrift_total'], 2) ?></td>
    <td><?= number_format($thrift_total - $emp['thrift_total'], 2) ?></td>
    <td><?= number_format($interest_total, 2) ?></td>
    <td><?= number_format($thrift_total + $interest_total, 2) ?></td>

    <td><?= number_format($emp['gf_total'], 2) ?></td>
    <td><?= number_format($total_gf_deposit, 2) ?></td>
<td>
  <?= number_format($gf_installment_total, 2) ?>
</td>

<td>
  <?= number_format(
        $emp['gf_total']    
      + $total_gf_deposit  
      + $gf_installment_total, 2
    )  ?>
</td>
<td>
  <?= number_format(
                ($emp['share_value'] + $total_share_value) +
        ($thrift_total + $interest_total)
      + (
          $emp['gf_total']
          + $total_gf_deposit
          + $gf_installment_total
        ),
        2
    ) ?>
</td>

</tr>

</tbody> </table>
<img src="pictures/secretary.jpg" style="float:right;"  height="50px"  alt="signature......." /> 
<br><br><hr></div>
<?php endforeach; ?>
<br><br><br><br>
<a href="index.php" class="btn btn-primary">Back</a> 
</body>
</html>
