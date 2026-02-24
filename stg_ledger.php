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
<a href="index.php" class="btn btn-primary">Back</a> <br><br>
<?php foreach ($employees as $emp):
    $ledger_id = 'ledger_' . $emp['emp_code']; // Unique ID
    
  // Get loan timing for this employee (e.g., "2025-06")
$loan_timing = '';
$loan_timing_month_num = 0;

$loan_stmt = $conn->prepare("SELECT timing FROM existing_loan WHERE emp_ac = ?");
$loan_stmt->bind_param("s", $emp['emp_ac']); // emp_ac is a string like "B/313"
$loan_stmt->execute();
$loan_result = $loan_stmt->get_result();
if ($loan_row = $loan_result->fetch_assoc()) {
    $loan_timing = $loan_row['timing']; // e.g. "2025-06"
    $loan_timing_month_num = (int)date('m', strtotime($loan_timing)); // e.g. 6 for June
}
    ?>

    <div class="ledger" id="<?= $ledger_id ?>">
        <div class="text-center mb-2">
            <h5>METRO DAIRY EMPLOYEES CO-OPERATIVE CREDIT SOCIETY LTD.</h5>
            <div class="fw-bold">LEDGER OF SHARES THRIFT & GUARANTEE FUND</div>
        </div>

        <table class="table table-sm">
            <tr class="no-border">
                <td colspan="3"> <strong>  Co-op. A/C No.: <?= $emp['emp_ac'] ?>  </strong>    </td>
                <td colspan="5"><strong>  Name of Member: <?= strtoupper($emp['emp_name']) ?> </strong> </td>
                <td colspan="2"> <strong> Emp. Code: <?= $emp['emp_code'] ?> </strong> </td>
            </tr>
            <tr class="no-border">
                <td colspan="10">Address: [INSERT ADDRESS IF AVAILABLE]</td>
            </tr>
        </table>

        <table class="table table-sm table-bordered">
            <thead>
                <tr>
                    <th rowspan="2">Month</th>
                    <th colspan="3">SHARES</th>
                    <th colspan="2">THRIFT FUND</th>
                    <th colspan="2">GUARANTEE FUND</th>
                    <th >Loan Date</th>
                    <th >Total</th>
                </tr>
                <tr>
                    <th>No</th>
                    <th>Value (Rs.)</th>
                    <th>=</th>
                    <th>Deposit</th>
                    <th>Interest</th>
                    <th>Deposit</th>
                    <th>Interest</th>
                    <th></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <!-- B/F row -->
                <tr>
                    <td>B/F</td>
                    <td><?= $emp['share_no'] ?></td>
                    <td><?= $emp['share_value'] ?></td>
                    <td>=</td>
                    <td><?= $emp['thrift_total'] ?></td>
                    <td>=</td>
                    <td><?= $emp['gf_total'] ?></td>
                    <td>=</td>
                    <td ></td>
                    <td ></td>
                </tr>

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

    // Update GF balance with deposit before calculating next month's interest
    $gf_balance += $gf_deposit;
    //$gf_monthly_interest = round((0.04 * $gf_balance) / 12, 2);
    //$gf_interest_total += $gf_monthly_interest;
    $total_gf_deposit += $gf_deposit;
?>

<tr>
    <td><?= $month ?></td>
    <td><?= $share_no ?></td>
    <td><?= $share_value ?></td>
    <td>=</td>
    <td><?= $monthly_deposit ?></td>
    <td><?= number_format($monthly_interest, 2) ?></td>
    <td><?= $gf_deposit ?></td>
    <td>
        <?php
            // Calculate GF interest
            $gf_monthly_interest = round(($gf_balance * 0.04) / 12, 2);
            if ($is_current_or_past) {
                echo number_format($gf_monthly_interest, 2);
                $gf_interest_total += $gf_monthly_interest;
            }
        ?>
    </td>

  <td>
    <?php
    // Show timing only in the row where month matches the timing's month
    if (!empty($loan_timing) && $month_num == $loan_timing_month_num) {
        echo $loan_timing;
    }
    ?>
</td>
    <td>  </td>
</tr>

<?php
    $thrift_total += $monthly_deposit;
endforeach;
?>

<tr>
    <td>31-03-26</td>
    <td>0</td>
    <td>0</td>
    <td>=</td>
    <td><?= $thrift_total - $emp['thrift_total'] ?></td>
    <td><?= number_format($interest_total, 2) ?></td>
    <td><?= $total_gf_deposit ?></td>
    <td><?= number_format($gf_interest_total, 2) ?></td>
    <td >  </td>
    <td > </td>
</tr>

<?php
    $final_total = 
        ($emp['share_value'] + $total_share_value) +
        $thrift_total +
        $interest_total +
        ($emp['gf_total'] + $total_gf_deposit) +
        $gf_interest_total;
?>

<tr>
    <td>Total</td>
    <td><?= ($emp['share_no'] + $total_share_no) ?></td>
    <td><?= number_format($emp['share_value'] + $total_share_value, 2) ?></td>
    <td>=</td>
    <td><?= number_format($thrift_total, 2) ?></td>
    <td><?= number_format(round($interest_total), 2) ?></td>
    <td><?= number_format($emp['gf_total'] + $total_gf_deposit, 2) ?></td>
    
<td><?= number_format(round($gf_interest_total), 2) ?></td>
<td > </td>
   <td><?= number_format(round($final_total), 2) ?></td>
</tr>
        </tbody>
        </table>
        <hr class="my-5">
    </div>
        <!-- PRINT BUTTON -->
    <div class="text-end mb-5">
        <button class="btn btn-success" onclick="printLedger('<?= $ledger_id ?>')">🖨️ Print Ledger</button>
    </div>

<?php endforeach; ?>


<!-- JavaScript for selective print -->
<!-- JavaScript for selective print in A4 Landscape -->
<script>
function printLedger(ledgerId) {
    const content = document.getElementById(ledgerId).outerHTML;

    const printWindow = window.open('', '', 'height=842,width=1190'); // A4 landscape size in pixels

    printWindow.document.write(`
        <html>
        <head>
            <title>Print Ledger</title>
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
            <style>
                @media print {
                    @page {
                        size: A4 landscape;
                        margin: 20mm;
                    }
                    body {
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                        font-size: 12px;
                        color: black;
                    }
                    table, th, td {
                        border: 1px solid black !important;
                        border-collapse: collapse;
                    }
                    th, td {
                        padding: 3px !important;
                        text-align: center;
                    }
                    .no-border td {
                        border: none !important;
                    }
                }
                body {
                    padding: 10px;
                }
            </style>
        </head>
        <body onload="window.print(); window.close();">
            ${content}
        </body>
        </html>
    `);
    printWindow.document.close();
}
</script>

</body>
</html>
