<?php
include 'db.php';

// Get distinct employee codes from loan_details
$employees = $conn->query("SELECT DISTINCT emp_code FROM loan_details ORDER BY emp_code");

// Define target months (April 2025 to March 2026)
$months = [];
$start = strtotime("2025-04-01");
for ($i = 0; $i < 12; $i++) {
    $months[] = date('Y-m', strtotime("+{$i} months", $start));
}

function formatMonth($monthStr) {
    return date('F Y', strtotime($monthStr));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Loan Ledger</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f2f2f2;
            padding: 20px;
        }
        .ledger-box {
            background: white;
            border: 1px solid #000;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 2px 2px 6px rgba(0, 0, 0, 0.1);
        }
        .ledger-title {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 10px;
        }
        .ledger-date {
            text-align: center;
            margin-bottom: 20px;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 14px;
        }
        td, th {
            border: 1px solid black;
            padding: 6px;
            text-align: center;
        }
        .no-border {
            border: none;
        }
        .header-info td {
            border: none;
            padding: 4px 6px;
        }

        @media print {
    .printable {
        page-break-after: always;
    }
}

    </style>

</head>
<body>
<a href="index.php" class="btn btn-primary">Back</a> <br><br>
<?php while ($emp = $employees->fetch_assoc()): 
    $code = $emp['emp_code'];
    $details = $conn->query("SELECT * FROM loan_details WHERE emp_code = '$code' AND month BETWEEN '2025-04' AND '2026-03' ORDER BY month");
    $rows = [];
    while ($row = $details->fetch_assoc()) {
        $rows[$row['month']] = $row;
    }
    
    // Get name and account number from existing_loan table
    $meta = $conn->query("SELECT * FROM existing_loan WHERE emp_code = '$code'");
    $name = $ac = $loanStart = $insTotal = $purpose = '';
    if ($meta->num_rows > 0) {
        $metaRow = $meta->fetch_assoc();
        $name = $metaRow['emp_name'];
        $ac = $metaRow['emp_ac'];
        $loanStart = $metaRow['timing'];
        $loanStartNew = $metaRow['timing_new'];
        $insTotal = $metaRow['ins_total'];
        $insTotalNew = $metaRow['ins_total_new'];
        $purpose = $metaRow['purpose'];
    }

$empMeta = $conn->query("SELECT prev_year_loan FROM emp_details WHERE emp_code = '$code'");
$prevLoan = '';
if ($empMeta->num_rows > 0) {
    $empRow = $empMeta->fetch_assoc();
    $prevLoan = $empRow['prev_year_loan'];
}
?>

<div class="ledger-box printable" id="printable_<?= $code ?>">
    <button onclick="printDiv('printable_<?= $code ?>')" style="float:right; margin-bottom:10px;">🖨️ Print</button>

    <div class="ledger-title">METRO DAIRY EMPLOYEES' CO-OPERATIVE CREDIT SOCIETY LTD.</div>
    <div class="ledger-date">Loan Ledger Period of (01.04.2025 - 31.03.2026)</div>

    <table class="header-info" width="100%">
        <tr>
            <td><strong>Name :</strong> <?= $name ?></td>
            <td><strong>Co-op. A/C No. :</strong> <?= $ac ?></td>
        </tr>
        <tr>
            <td><strong>Employee Code :</strong> <?= $code ?></td>
      <td>
<strong>Date of Loan :</strong> 
  <?= !empty($loanStartNew) ? $loanStartNew : $loanStart ?>
</td>
        </tr>
        <tr>
            <td><strong>Purpose :</strong> <?= $purpose ?></td>
          <td>
  <strong>Monthly Payable Inst. No :</strong>
  <?= !empty($insTotalNew) ? $insTotalNew : $insTotal ?>
</td>
        </tr>
    </table>

    <br>

    <table>
        <thead>
            <tr>
                <th>Demand List Month</th>
                <th>Installment No</th>
                <th colspan="2">Repayment</th>
                <th>New Loan</th>
                <th>Recover Amount</th>
                <th>Outstanding Loan</th>
            </tr>
            <tr>
                <th></th>
                <th></th>
                <th>Principal(Rs.)</th>
                <th>Interest(Rs.)</th>
                <th></th>
                <th></th>
                <th>
    <?= isset($prevLoan) && $prevLoan != '' ?  round($prevLoan) : '0.00' ?>
</th>

            </tr>
        </thead>
        <tbody>
        <?php 
        foreach ($months as $m): 
            $display = isset($rows[$m]);
            $r = $display ? $rows[$m] : null;

            if (!$display && $m == '2025-04') {
            
                $may = $rows['2025-05'] ?? null;
                $ex = $conn->query("SELECT ins_amount FROM existing_loan WHERE emp_code = '$code'");
                $ins = ($ex->num_rows > 0) ? $ex->fetch_assoc()['ins_amount'] : 0;
            }
        ?>
            <tr>
                <td><?= formatMonth($m) ?></td>


<td>
<?php 
if ($r) {

    // default
    $insTotalDynamic = $insTotal;

    // previous year loan
    if (
        !empty($metaRow['prev_year_ins_total']) &&
        strtotime($m) < strtotime(date('Y-m', strtotime($loanStart)))
    ) {
        $insTotalDynamic = $metaRow['prev_year_ins_total'];
    }

    // ✅ FIXED: normalize loanStartNew to Y-m
    if (!empty($loanStartNew)) {
        $loanStartNewMonth = date('Y-m', strtotime($loanStartNew));

        if ($m >= $loanStartNewMonth) {
            $insTotalDynamic = $insTotalNew;
        }
    }

    echo $r['ins_no'] . '/' . $insTotalDynamic;
}
?>
</td>



  
                <td><?= $r ? $r['principal'] : '' ?></td>
                <td><?= isset($r['interest']) ? number_format(round($r['interest']), 2) : '' ?></td>
<td>
<?php
    if ($r) {
        if ($r['ins_no'] == 1 ) {
            $applyAmount = $r['pending_loan'];
            echo number_format(round($applyAmount), 2);
        }
    }
?>
</td>

<td>
<?php
    if ($r) {
        $outstanding = $r['pending_loan'] - $r['principal'];

        if ($outstanding == 0) {
            // Loan is closed and fully recovered
            $recoveredAmount = $r['pending_loan']; // + $r['interest'];
            echo number_format(round($recoveredAmount), 2);
        } else {
            // New loan started or loan amount increased
            // So calculate Recover Amount as difference of previous and current pending loans
            // You need access to previous month's pending_loan
            // Let's fetch it:
            $prevMonth = date('Y-m', strtotime("$m -1 month"));
            $prevPendingLoan = isset($rows[$prevMonth]) ? $rows[$prevMonth]['pending_loan'] : 0;
            $prevPendingPrincipal = isset($rows[$prevMonth]) ? $rows[$prevMonth]['principal'] : 0;

            // If current pending_loan is greater than previous, then new loan added.
            if ($prevPendingLoan > 0 && $r['pending_loan'] > $prevPendingLoan) {
                $recover = $prevPendingLoan - $prevPendingPrincipal;
                echo number_format(round($recover), 2);
            }
        }
    }
?>
</td>

           <td> <?= $r ? ($r['pending_loan'] - $r['principal']) : '' ?> </td> 
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <br>

</div>
<?php endwhile; ?>


<script>
function printDiv(divId) {
    const printContents = document.getElementById(divId).innerHTML;
    const win = window.open('', '', 'height=800,width=1100');
    win.document.write('<html><head><title>Print Ledger</title>');
    win.document.write('<style>');
    win.document.write(`@page { size: A4 landscape; margin: 10mm; }
        body { font-family: Arial, sans-serif; }
        table { border-collapse: collapse; width: 100%; font-size: 12px; }
        td, th { border: 1px solid black; padding: 6px; text-align: center; }
        .no-border, .header-info td { border: none; padding: 4px 6px; }
        .ledger-title { text-align: center; font-size: 20px; font-weight: bold; text-decoration: underline; margin-bottom: 10px; }
        .ledger-date { text-align: center; margin-bottom: 20px; }
    `);
    win.document.write('</style></head><body>');
    win.document.write(printContents);
    win.document.write('</body></html>');
    win.document.close();
    win.focus();
    setTimeout(() => win.print(), 500);
}
</script>

</body>
</html>
