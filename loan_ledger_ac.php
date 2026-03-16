<?php
include 'db.php';

$employees = [];
$start_ac = "";
$end_ac = "";

/* ==============================
   FILTER BY EMP AC RANGE
==============================*/
if(isset($_POST['load'])){

    $start_ac = $_POST['start_ac'];
    $end_ac   = $_POST['end_ac'];

    $sql = "SELECT emp_code 
            FROM existing_loan
            WHERE emp_ac BETWEEN '$start_ac' AND '$end_ac'
            ORDER BY emp_ac";

    $employees = $conn->query($sql);
}


/* ==============================
   MONTH LIST
==============================*/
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

body{
font-family:Arial;
background:#f2f2f2;
padding:20px;
}

.ledger-box{
background:white;
border:1px solid #000;
padding:20px;
margin-bottom:40px;
box-shadow:2px 2px 6px rgba(0,0,0,0.1);
}

.ledger-title{
text-align:center;
font-size:20px;
font-weight:bold;
text-decoration:underline;
margin-bottom:10px;
}

.ledger-date{
text-align:center;
margin-bottom:20px;
}

table{
border-collapse:collapse;
width:100%;
font-size:14px;
}

td,th{
border:1px solid black;
padding:6px;
text-align:center;
}

.header-info td{
border:none;
padding:4px 6px;
}

.filter-box{
background:white;
padding:20px;
margin-bottom:30px;
border-radius:6px;
box-shadow:0 0 10px rgba(0,0,0,0.1);
}

input{
padding:8px;
margin-right:10px;
}

button{
padding:8px 15px;
cursor:pointer;
}

.print-btn{
background:#28a745;
color:white;
border:none;
}

@media print{

.no-print{
display:none;
}

.printable{
page-break-after:always;
}

}

</style>
</head>

<body>

<div class="no-print">

<a href="index.php">⬅ Back</a>

<br><br>

<div class="filter-box">

<form method="post">

Start Emp A/C :
<input type="text" name="start_ac" placeholder="A/1" required value="<?= $start_ac ?>">

End Emp A/C :
<input type="text" name="end_ac" placeholder="A/500" required value="<?= $end_ac ?>">

<button type="submit" name="load">Load Members</button>

</form>

</div>


<?php if(!empty($employees)){ ?>

<button class="print-btn" onclick="window.print()">🖨 Print All</button>

<br><br>

<?php } ?>

</div>


<?php
if(!empty($employees)):

while ($emp = $employees->fetch_assoc()):

$code = $emp['emp_code'];

/* =============================
   FETCH LOAN DETAILS
=============================*/

$details = $conn->query("
SELECT * FROM loan_details 
WHERE emp_code='$code'
AND month BETWEEN '2025-04' AND '2026-03'
ORDER BY month
");

$rows=[];

while($row=$details->fetch_assoc()){
$rows[$row['month']]=$row;
}


/* =============================
   EMP META
=============================*/

$meta = $conn->query("SELECT * FROM existing_loan WHERE emp_code='$code'");

$name="";
$ac="";
$loanStart="";
$insTotal="";
$purpose="";
$loanStartNew="";
$insTotalNew="";

if($meta->num_rows>0){

$metaRow=$meta->fetch_assoc();

$name=$metaRow['emp_name'];
$ac=$metaRow['emp_ac'];
$loanStart=$metaRow['timing'];
$loanStartNew=$metaRow['timing_new'];
$insTotal=$metaRow['ins_total'];
$insTotalNew=$metaRow['ins_total_new'];
$purpose=$metaRow['purpose'];

}


/* =============================
   PREVIOUS LOAN
=============================*/

$empMeta=$conn->query("SELECT prev_year_loan FROM emp_details WHERE emp_code='$code'");

$prevLoan=0;

if($empMeta->num_rows>0){

$empRow=$empMeta->fetch_assoc();
$prevLoan=$empRow['prev_year_loan'];

}

?>

<div class="ledger-box printable">

<div class="ledger-title">
METRO DAIRY EMPLOYEES' CO-OPERATIVE CREDIT SOCIETY LTD.
</div>

<div class="ledger-date">
Loan Ledger Period of (01.04.2025 - 31.03.2026)
</div>

<table class="header-info">

<tr>
<td><strong>Name :</strong> <?= $name ?></td>
<td><strong>Co-op. A/C No :</strong> <?= $ac ?></td>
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
<th><?= round($prevLoan) ?></th>
</tr>

</thead>

<tbody>

<?php foreach ($months as $m):

$display = isset($rows[$m]);
$r = $display ? $rows[$m] : null;

?>

<tr>

<td><?= formatMonth($m) ?></td>

<td>
<?php 
if($r){

$insTotalDynamic=$insTotal;

if(!empty($metaRow['prev_year_ins_total']) &&
strtotime($m) < strtotime(date('Y-m',strtotime($loanStart))))
{
$insTotalDynamic=$metaRow['prev_year_ins_total'];
}

if(!empty($loanStartNew)){

$loanStartNewMonth=date('Y-m',strtotime($loanStartNew));

if($m >= $loanStartNewMonth){
$insTotalDynamic=$insTotalNew;
}

}

echo $r['ins_no']."/".$insTotalDynamic;

}
?>
</td>

<td><?= $r ? $r['principal'] : '' ?></td>

<td><?= isset($r['interest']) ? number_format(round($r['interest']),2) : '' ?></td>

<td>
<?php
if($r && $r['ins_no']==1){
echo number_format(round($r['pending_loan']),2);
}
?>
</td>

<td>
<?php
if($r){

$outstanding=$r['pending_loan']-$r['principal'];

if($outstanding==0){

echo number_format(round($r['pending_loan']),2);

}else{

$prevMonth=date('Y-m',strtotime("$m -1 month"));

$prevPendingLoan=isset($rows[$prevMonth]) ? $rows[$prevMonth]['pending_loan'] : 0;
$prevPendingPrincipal=isset($rows[$prevMonth]) ? $rows[$prevMonth]['principal'] : 0;

if($prevPendingLoan>0 && $r['pending_loan']>$prevPendingLoan){

$recover=$prevPendingLoan-$prevPendingPrincipal;

echo number_format(round($recover),2);

}

}

}
?>
</td>

<td>
<?= $r ? ($r['pending_loan'] - $r['principal']) : '' ?>
</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

<?php endwhile; endif; ?>

</body>
</html>