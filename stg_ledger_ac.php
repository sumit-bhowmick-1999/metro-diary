<?php
include 'db.php';

$employees = [];

if (isset($_POST['search'])) {

    $start_ac = $_POST['start_ac'];
    $end_ac   = $_POST['end_ac'];

    $stmt = $conn->prepare("SELECT * FROM emp_details 
                            WHERE emp_ac BETWEEN ? AND ?
                            ORDER BY emp_ac");
    $stmt->bind_param("ss", $start_ac, $end_ac);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }
}

$months = [
    "April","May","June","July","August","September",
    "October","November","December","January","February","March"
];
?>

<!DOCTYPE html>
<html>
<head>

<title>Employee Ledgers</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

table,th,td{
border:1px solid black;
}

th,td{
padding:3px;
text-align:center;
}

.no-border td{
border:none !important;
}

.ledger{
page-break-after:always;
}

</style>

</head>

<body class="bg-white p-4">

<a href="index.php" class="btn btn-primary">Back</a>

<br><br>

<!-- SEARCH -->

<div class="card shadow-sm mb-4">
<div class="card-body">

<form method="POST" class="row g-3 align-items-end">

<div class="col-md-4">
<label class="form-label">Start A/C No</label>
<input type="text" name="start_ac" class="form-control" placeholder="Example A/100" required>
</div>

<div class="col-md-4">
<label class="form-label">End A/C No</label>
<input type="text" name="end_ac" class="form-control" placeholder="Example A/200" required>
</div>

<div class="col-md-4">
<button type="submit" name="search" class="btn btn-success w-100">
Load Ledgers
</button>
</div>

</form>

</div>
</div>

<?php if(!empty($employees)): ?>

<div class="text-end mb-3">

<button class="btn btn-success btn-lg" onclick="printAllLedgers()">
🖨 Print All Ledgers
</button>

</div>

<div id="allLedgers">

<?php foreach ($employees as $emp):

$ledger_id = 'ledger_'.$emp['emp_code'];

$loan_timing='';
$loan_timing_month_num=0;

$loan_stmt=$conn->prepare("SELECT timing FROM existing_loan WHERE emp_ac=?");
$loan_stmt->bind_param("s",$emp['emp_ac']);
$loan_stmt->execute();
$loan_result=$loan_stmt->get_result();

if($loan_row=$loan_result->fetch_assoc()){

$loan_timing=$loan_row['timing'];
$loan_timing_month_num=(int)date('m',strtotime($loan_timing));

}
?>

<div class="ledger" id="<?= $ledger_id ?>">

<div class="text-center mb-2">

<h5>METRO DAIRY EMPLOYEES CO-OPERATIVE CREDIT SOCIETY LTD.</h5>

<div class="fw-bold">
LEDGER OF SHARES THRIFT & GUARANTEE FUND
</div>

</div>

<table class="table table-sm">

<tr class="no-border">

<td colspan="3"><strong>Co-op A/C No: <?= $emp['emp_ac'] ?></strong></td>

<td colspan="5"><strong>Name: <?= strtoupper($emp['emp_name']) ?></strong></td>

<td colspan="2"><strong>Emp Code: <?= $emp['emp_code'] ?></strong></td>

</tr>

</table>

<table class="table table-sm table-bordered">

<thead>

<tr>

<th rowspan="2">Month</th>

<th colspan="3">SHARES</th>

<th colspan="2">THRIFT FUND</th>

<th colspan="2">GUARANTEE FUND</th>

<th>Loan Date</th>

<th>Total</th>

</tr>

<tr>

<th>No</th>
<th>Value</th>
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

<tr>

<td>B/F</td>

<td><?= $emp['share_no'] ?></td>
<td><?= $emp['share_value'] ?></td>
<td>=</td>

<td><?= $emp['thrift_total'] ?></td>
<td>=</td>

<td><?= $emp['gf_total'] ?></td>
<td>=</td>

<td></td>
<td></td>

</tr>

<?php

$year_start=2025;

$cumulative_thrift=$emp['thrift_total'];

$total_gf_deposit=0;
$total_share_value=0;
$total_share_no=0;

$thrift_total=$emp['thrift_total'];

$gf_interest_total=0;
$interest_total=0;

$gf_balance=$emp['gf_total'];

$current_year=date('Y');
$current_month=date('m');

$current_cutoff="$current_year-$current_month";

foreach($months as $index=>$month):

$month_num=$index+4;

if($month_num>12){
$month_num-=12;
$year=$year_start+1;
}else{
$year=$year_start;
}

$ledger_month=sprintf("%04d-%02d",$year,$month_num);

$is_current_or_past=$ledger_month<=$current_cutoff;

$stmt=$conn->prepare("SELECT thrift_value FROM emp_thrift WHERE emp_code=? AND thrift_month=?");
$stmt->bind_param("is",$emp['emp_code'],$ledger_month);
$stmt->execute();

$res=$stmt->get_result()->fetch_assoc();

if($res){

$monthly_deposit=$res['thrift_value'];

$cumulative_thrift+=$monthly_deposit;

$monthly_interest=round((0.04*$cumulative_thrift)/12,2);

}else{

$monthly_deposit=0;
$monthly_interest=0;

}

$interest_total+=$monthly_interest;

$share_stmt=$conn->prepare("SELECT amount FROM share_income WHERE acno=? AND month=?");
$share_stmt->bind_param("is",$emp['emp_code'],$ledger_month);
$share_stmt->execute();

$share_row=$share_stmt->get_result()->fetch_assoc();

$share_value=$share_row?$share_row['amount']:0;

$share_no=$share_value>0?$share_value/10:0;

$total_share_value+=$share_value;
$total_share_no+=$share_no;

$gf_stmt=$conn->prepare("SELECT amount FROM gf_income WHERE acno=? AND month=?");
$gf_stmt->bind_param("is",$emp['emp_code'],$ledger_month);
$gf_stmt->execute();

$gf_row=$gf_stmt->get_result()->fetch_assoc();

$gf_deposit=$gf_row?$gf_row['amount']:0;

$gf_balance+=$gf_deposit;

$total_gf_deposit+=$gf_deposit;

?>

<tr>

<td><?= $month ?></td>

<td><?= $share_no ?></td>
<td><?= $share_value ?></td>
<td>=</td>

<td><?= $monthly_deposit ?></td>
<td><?= number_format($monthly_interest,2) ?></td>

<td><?= $gf_deposit ?></td>

<td>

<?php

$gf_monthly_interest=round(($gf_balance*0.04)/12,2);

if($is_current_or_past){

echo number_format($gf_monthly_interest,2);

$gf_interest_total+=$gf_monthly_interest;

}

?>

</td>

<td>

<?php

if(!empty($loan_timing) && $month_num==$loan_timing_month_num){
echo $loan_timing;
}

?>

</td>

<td></td>

</tr>

<?php

$thrift_total+=$monthly_deposit;

endforeach;

?>

<tr>

<td>31-03-26</td>

<td>0</td>
<td>0</td>
<td>=</td>

<td><?= $thrift_total-$emp['thrift_total'] ?></td>
<td><?= number_format($interest_total,2) ?></td>

<td><?= $total_gf_deposit ?></td>
<td><?= number_format($gf_interest_total,2) ?></td>

<td></td>
<td></td>

</tr>

<?php

$final_total=
($emp['share_value']+$total_share_value)+
$thrift_total+
$interest_total+
($emp['gf_total']+$total_gf_deposit)+
$gf_interest_total;

?>

<tr>

<td>Total</td>

<td><?= ($emp['share_no']+$total_share_no) ?></td>

<td><?= number_format($emp['share_value']+$total_share_value,2) ?></td>

<td>=</td>

<td><?= number_format($thrift_total,2) ?></td>

<td><?= number_format(round($interest_total),2) ?></td>

<td><?= number_format($emp['gf_total']+$total_gf_deposit,2) ?></td>

<td><?= number_format(round($gf_interest_total),2) ?></td>

<td></td>

<td><?= number_format(round($final_total),2) ?></td>

</tr>

</tbody>

</table>

<hr class="my-5">

</div>

<?php endforeach; ?>

</div>

<?php endif; ?>

<script>

function printAllLedgers(){

const content=document.getElementById("allLedgers").innerHTML;

const win=window.open('','','height=842,width=1190');

win.document.write(`

<html>

<head>

<title>Print Ledgers</title>

<style>

@page{
size:A4 landscape;
margin:15mm;
}

body{
font-size:12px;
}

table,th,td{
border:1px solid black;
border-collapse:collapse;
}

th,td{
padding:3px;
text-align:center;
}

.ledger{
page-break-after:always;
}

</style>

</head>

<body onload="window.print();window.close();">

${content}

</body>

</html>

`);

win.document.close();

}

</script>

</body>
</html>