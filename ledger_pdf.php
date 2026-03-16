<?php

require('fpdf/fpdf.php');
include 'db.php';

$start_ac = $_GET['start_ac'];
$end_ac   = $_GET['end_ac'];

$stmt = $conn->prepare("SELECT * FROM emp_details 
WHERE emp_ac BETWEEN ? AND ?
ORDER BY emp_ac");

$stmt->bind_param("ss",$start_ac,$end_ac);
$stmt->execute();
$result = $stmt->get_result();

$months = [
"April","May","June","July","August","September",
"October","November","December","January","February","March"
];

$pdf = new FPDF('P','mm','A4');
$pdf->SetMargins(8,8,8);

function headerCell($pdf,$w,$text){

    $x = $pdf->GetX();
    $y = $pdf->GetY();

    $pdf->Cell($w,12,'',1);

    $lines = explode("\n",$text);

    $pdf->SetXY($x,$y+2);

    foreach($lines as $line){
        $pdf->Cell($w,3,$line,0,2,'C');
        $pdf->SetX($x);
    }

    $pdf->SetXY($x+$w,$y);
}

$count = 0;

while($emp = $result->fetch_assoc()){

if($count % 5 == 0){
$pdf->AddPage();
}

$pdf->SetFont('Arial','B',9);
$pdf->Cell(0,5,'METRO DAIRY EMPLOYEES CO-OPERATIVE CREDIT SOCIETY LTD.',0,1,'C');

$pdf->SetFont('Arial','B',8);
$pdf->Cell(0,4,'Statement Period- 01/04/2025 to 31/03/2026',0,1,'C');

$pdf->Ln(2);

$pdf->SetFont('Arial','B',8);

$pdf->Cell(60,4,'Co-op. A/C No.: '.$emp['emp_ac'],0,0);
$pdf->Cell(80,4,strtoupper($emp['emp_name']),0,0);
$pdf->Cell(40,4,'Emp Code: '.$emp['emp_code'],0,1);

$pdf->Ln(1);

$pdf->SetFont('Arial','B',6);

headerCell($pdf,14,"OP. Share\nAmount\n01.04.2025");
headerCell($pdf,14,"New Share\n01.04.2025-\n31.03.2026");
headerCell($pdf,16,"Cl. Share\nAmount\n31.03.2026");
headerCell($pdf,16,"Thrift Fund\nas on\n01.04.2025");
headerCell($pdf,16,"Thrift Fund\n01.04.2025 to\n31.03.2026");
headerCell($pdf,16,"Thrift\nFund\nInterest");
headerCell($pdf,18,"As on 31.03.2026\nTotal\nThrift Fund");
headerCell($pdf,16,"G. Fund\nas on\n01.04.2025");
headerCell($pdf,16,"G. Fund\n01.04.2025-\n31.03.2026");
headerCell($pdf,16,"G. Fund\nInst\n2025-26");
headerCell($pdf,16,"As on \n31.03.2026\nTotal G Fund");
headerCell($pdf,16,"Total\nBalance");

$pdf->Ln(12);


$year_start = 2025;
$cumulative_thrift = $emp['thrift_total'];
$total_gf_deposit  = 0;
$total_share_value = 0;
$thrift_total      = $emp['thrift_total'];
$gf_interest_total = 0;
$interest_total    = 0;
$gf_balance        = $emp['gf_total'];

$current_year  = date('Y');
$current_month = date('m');
$current_cutoff = "$current_year-$current_month";

foreach ($months as $index => $month){

$month_num = $index + 4;

if ($month_num > 12){
$month_num -= 12;
$year = $year_start + 1;
}else{
$year = $year_start;
}

$ledger_month = sprintf("%04d-%02d",$year,$month_num);

$is_current_or_past = $ledger_month <= $current_cutoff;


/* thrift */

$stmt2 = $conn->prepare("SELECT thrift_value FROM emp_thrift 
WHERE emp_code=? AND thrift_month=?");

$stmt2->bind_param("is",$emp['emp_code'],$ledger_month);
$stmt2->execute();

$r = $stmt2->get_result();
$row = $r->fetch_assoc();

if($row){

$monthly_deposit = floatval($row['thrift_value']);
$cumulative_thrift += $monthly_deposit;

$monthly_interest = round((0.04 * $cumulative_thrift)/12,2);

}else{

$monthly_deposit = 0;
$monthly_interest = 0;

}

$interest_total += $monthly_interest;


/* share */

$share_stmt = $conn->prepare("SELECT amount FROM share_income 
WHERE acno=? AND month=?");

$share_stmt->bind_param("is",$emp['emp_code'],$ledger_month);
$share_stmt->execute();

$share_result = $share_stmt->get_result();
$share_row = $share_result->fetch_assoc();

$share_value = $share_row ? floatval($share_row['amount']) : 0;

$total_share_value += $share_value;


/* gf */

$gf_stmt = $conn->prepare("SELECT amount FROM gf_income 
WHERE acno=? AND month=?");

$gf_stmt->bind_param("is",$emp['emp_code'],$ledger_month);
$gf_stmt->execute();

$gf_result = $gf_stmt->get_result();
$gf_row = $gf_result->fetch_assoc();

$gf_deposit = $gf_row ? floatval($gf_row['amount']) : 0;

$gf_balance += $gf_deposit;

$gf_monthly_interest = round(($gf_balance * 0.04)/12,2);

if($is_current_or_past){
$gf_interest_total += $gf_monthly_interest;
}

$total_gf_deposit += $gf_deposit;
$thrift_total += $monthly_deposit;

}

$total_gf = $emp['gf_total'] + $total_gf_deposit + $gf_interest_total;

$total_balance =
($emp['share_value'] + $total_share_value)
+ ($thrift_total + $interest_total)
+ $total_gf;

$pdf->SetFont('Arial','',6);

$pdf->Cell(14,8,number_format($emp['share_value'],2),1);
$pdf->Cell(14,8,number_format($total_share_value,2),1);
$pdf->Cell(16,8,number_format($emp['share_value']+$total_share_value,2),1);
$pdf->Cell(16,8,number_format($emp['thrift_total'],2),1);
$pdf->Cell(16,8,number_format($thrift_total-$emp['thrift_total'],2),1);
$pdf->Cell(16,8,number_format($interest_total,2),1);
$pdf->Cell(18,8,number_format($thrift_total+$interest_total,2),1);
$pdf->Cell(16,8,number_format($emp['gf_total'],2),1);
$pdf->Cell(16,8,number_format($total_gf_deposit,2),1);
$pdf->Cell(16,8,number_format($gf_interest_total,2),1);
$pdf->Cell(16,8,number_format($total_gf,2),1);
$pdf->Cell(16,8,number_format($total_balance,2),1);

$pdf->Ln(20);

$count++;

}

$pdf->Output("I","employee_ledgers.pdf");
?>