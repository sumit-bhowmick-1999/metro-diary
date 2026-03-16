<?php
require 'db.php';

$data = [];
$message = "";
$selected_month = "";

/* ================================
   EXCEL EXPORT SECTION
================================= */
if (isset($_GET['export']) && $_GET['export'] == 'excel' && !empty($_GET['month'])) {

    $selected_month = $_GET['month'];

    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=loan_report_$selected_month.xls");
    header("Pragma: no-cache");
    header("Expires: 0");

    $stmt = $conn->prepare("
        SELECT 
            e.emp_code,
            e.emp_ac,
            e.emp_name,
            el.ins_total,
            el.ins_total_new,
            l.pending_loan,
            l.ins_no,
            l.principal,
            l.interest
        FROM emp_details e
        LEFT JOIN loan_details l 
            ON e.emp_code = l.emp_code 
            AND l.month = ?
        LEFT JOIN existing_loan el
            ON e.emp_code = el.emp_code
        WHERE e.status = 1
        ORDER BY e.emp_code ASC
    ");

    $stmt->bind_param("s", $selected_month);
    $stmt->execute();
    $result = $stmt->get_result();

    echo "<h3>Demand List Report</h3>";
    echo "<h4>Month : ".date("F Y", strtotime($selected_month))."</h4><br>";

    echo "<table border='1'>";

    echo "<tr>
            <th>Emp Code</th>
            <th>A/C No.</th>
            <th>Name</th>
            <th>Loan Due</th>
            <th>Inst. No</th>
            <th>No of Inst.</th>
            <th>Inst. Amount</th>
            <th>Interest</th>
            <th>Principal + Interest</th>
            <th>Thrift</th>
            <th>Total Deduct</th>
          </tr>";

    $total_principal = 0;
    $total_interest = 0;
    $total_thrift = 0;

    while ($row = $result->fetch_assoc()) {

        $principal = $row['principal'] ?? 0;
        $interest = $row['interest'] ?? 0;
        $pending = $row['pending_loan'] ?? 0;
        $ins_no = $row['ins_no'] ?? 0;

        $total_installments = !empty($row['ins_total_new']) 
            ? $row['ins_total_new'] 
            : ($row['ins_total'] ?? 0);

        $thrift = 500;
        $principal_interest = $principal + $interest;
        $total_deduct = $thrift + $principal_interest;

        $total_principal += $principal;
        $total_interest += round($interest);
        $total_thrift += $thrift;

        echo "<tr>
                <td>{$row['emp_code']}</td>
                <td>{$row['emp_ac']}</td>
                <td>{$row['emp_name']}</td>
                <td>" . round($pending) . "</td>
                <td>{$ins_no}</td>
                <td>{$total_installments}</td>
                <td>" . round($principal) . "</td>
                <td>" . round($interest) . "</td>
                <td>" . round($principal_interest) . "</td>
                <td>{$thrift}</td>
                <td>" . round($total_deduct) . "</td>
              </tr>";
    }

    $grand_total = $total_principal + $total_interest + $total_thrift;

    echo "<tr style='font-weight:bold;background:#eee'>
            <td colspan='6'>Grand Total</td>
            <td>".round($total_principal)."</td>
            <td>".round($total_interest)."</td>
            <td>".round($total_principal+$total_interest)."</td>
            <td>".$total_thrift."</td>
            <td>".round($grand_total)."</td>
          </tr>";

    echo "</table>";
    exit();
}


/* ================================
   NORMAL PAGE SECTION
================================= */

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $selected_month = $_POST['month_year'] ?? '';

    if (!empty($selected_month)) {

        $stmt = $conn->prepare("
            SELECT 
                e.emp_code,
                e.emp_ac,
                e.emp_name,
                el.ins_total,
                el.ins_total_new,
                l.pending_loan,
                l.ins_no,
                l.principal,
                l.interest
            FROM emp_details e
            LEFT JOIN loan_details l 
                ON e.emp_code = l.emp_code 
                AND l.month = ?
            LEFT JOIN existing_loan el
                ON e.emp_code = el.emp_code
            WHERE e.status = 1
            ORDER BY e.emp_code ASC
        ");

        $stmt->bind_param("s", $selected_month);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Loan Monthly Report</title>

<meta charset="UTF-8">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<div class="container-fluid mt-4">

<div class="card shadow-lg">

<div class="card-header bg-primary text-white">

<h4 class="mb-0">Demand List Monthly Report</h4>

</div>

<div class="card-body">

<form method="POST" class="row g-3 mb-4">

<div class="col-md-4">

<label class="form-label">Select Month & Year</label>

<input type="month" name="month_year" class="form-control"
value="<?= htmlspecialchars($selected_month) ?>" required>

</div>

<div class="col-md-2 align-self-end">

<button type="submit" class="btn btn-success w-100">
Fetch Data
</button>

</div>

<?php if (!empty($selected_month)): ?>

<div class="col-md-2 align-self-end">

<a href="?export=excel&month=<?= $selected_month ?>"
class="btn btn-warning w-100">

Download Excel

</a>

</div>

<div class="col-md-2 align-self-end">

<a target="_blank" href="demand_list_pdf.php?month=<?= $selected_month ?> " 
class="btn btn-danger w-100">

Download PDF

</a>

</div>

<?php endif; ?>

<div class="col-md-2 align-self-end">

<a href="index.php"
class="btn btn-primary w-100">

Dashboard

</a>

</div>

</form>

<?php if (!empty($data)): ?>

<div class="alert alert-info text-center fw-bold">

Demand List For Month :
<?= date("F Y", strtotime($selected_month)) ?>

</div>

<?php
$total_principal = 0;
$total_interest = 0;
$total_thrift = 0;
$sl = 1;
?>

<table class="table table-bordered table-striped">

<thead class="table-dark text-center">

<tr>

<th>SL No</th>
<th>Emp Code</th>
<th>Emp A/C</th>
<th>Emp Name</th>
<th>Loan Due</th>
<th>Installment No</th>
<th>Total Installments</th>
<th>Installment Amount</th>
<th>Interest Amount</th>
<th>Principal + Interest</th>
<th>Thrift Amount</th>
<th>Total Deduction</th>

</tr>

</thead>

<tbody>

<?php foreach ($data as $row): 

$principal = $row['principal'] ?? 0;
$interest = $row['interest'] ?? 0;
$pending = $row['pending_loan'] ?? 0;
$ins_no = $row['ins_no'] ?? 0;

$total_installments = !empty($row['ins_total_new']) 
? $row['ins_total_new'] 
: ($row['ins_total'] ?? 0);

$thrift = 500;
$principal_interest = $principal + $interest;
$total_deduct = $thrift + $principal_interest;

$total_principal += $principal;
$total_interest += round($interest);
$total_thrift += $thrift;
?>

<tr>

<td><?= $sl++ ?></td>
<td><?= $row['emp_code'] ?></td>
<td><?= $row['emp_ac'] ?></td>
<td><?= $row['emp_name'] ?></td>
<td class="text-end"><?= round($pending) ?></td>
<td class="text-end"><?= $ins_no ?></td>
<td class="text-end"><?= $total_installments ?></td>
<td class="text-end"><?= round($principal) ?></td>
<td class="text-end"><?= round($interest) ?></td>
<td class="text-end"><?= round($principal_interest) ?></td>
<td class="text-end"><?= $thrift ?></td>
<td class="text-end"><?= round($total_deduct) ?></td>

</tr>

<?php endforeach; ?>

</tbody>

<tfoot class="table-secondary fw-bold">

<tr>

<td colspan="7" class="text-end">Grand Total</td>

<td class="text-end"><?= number_format($total_principal,2) ?></td>

<td class="text-end"><?= number_format($total_interest,2) ?></td>

<td class="text-end"><?= number_format($total_principal+$total_interest,2) ?></td>

<td class="text-end"><?= number_format($total_thrift,2) ?></td>

<td class="text-end"><?= number_format(($total_principal+$total_interest+$total_thrift),2) ?></td>

</tr>

</tfoot>

</table>

<?php endif; ?>

</div>
</div>
</div>

</body>
</html>