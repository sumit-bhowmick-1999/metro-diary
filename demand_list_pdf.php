<?php
require 'db.php';
require 'fpdf/fpdf.php';

$month = $_GET['month'];

class PDF extends FPDF {

function Header(){

    global $month;

    $this->SetFont('Arial','B',16);
    $this->Cell(0,10,'Loan Demand Monthly Report',0,1,'C');

    $this->SetFont('Arial','B',12);
    $this->Cell(0,8,'Month : '.date("F Y", strtotime($month)),0,1,'C');

    $this->Ln(3);

    $this->SetFont('Arial','B',8);

    $this->Cell(10,8,'SL No',1);
    $this->Cell(18,8,'Emp Code',1);
    $this->Cell(22,8,'Emp A/C',1);
    $this->Cell(40,8,'Emp Name',1);
    $this->Cell(20,8,'Loan Due',1);
    $this->Cell(18,8,'Inst. No',1);
    $this->Cell(20,8,'Total Inst.',1);
    $this->Cell(22,8,'Inst. Amount',1);
    $this->Cell(20,8,'Interest ',1);
    $this->Cell(27,8,'Principal + Interest',1);
    $this->Cell(20,8,'Thrift Amount',1);
    $this->Cell(25,8,'Total Deduction',1);

    $this->Ln();
}

}

$pdf = new PDF('L','mm','A4'); // LANDSCAPE MODE
$pdf->AddPage();

$pdf->SetFont('Arial','',8);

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
ON e.emp_code=l.emp_code AND l.month=?
LEFT JOIN existing_loan el
ON e.emp_code=el.emp_code
WHERE e.status=1
ORDER BY e.emp_code ASC
");

$stmt->bind_param("s",$month);
$stmt->execute();
$result = $stmt->get_result();

$sl=1;

$total_principal=0;
$total_interest=0;
$total_thrift=0;

while($row=$result->fetch_assoc()){

$principal=$row['principal'] ?? 0;
$interest=$row['interest'] ?? 0;
$pending=$row['pending_loan'] ?? 0;
$ins_no=$row['ins_no'] ?? 0;

$total_installments = !empty($row['ins_total_new']) 
? $row['ins_total_new'] 
: ($row['ins_total'] ?? 0);

$thrift=500;

$principal_interest=$principal+$interest;
$total_deduct=$principal_interest+$thrift;

$pdf->Cell(10,8,$sl++,1);
$pdf->Cell(18,8,$row['emp_code'],1);
$pdf->Cell(22,8,$row['emp_ac'],1);
$pdf->Cell(40,8,$row['emp_name'],1);
$pdf->Cell(20,8,round($pending),1);
$pdf->Cell(18,8,$ins_no,1);
$pdf->Cell(20,8,$total_installments,1);
$pdf->Cell(22,8,round($principal),1);
$pdf->Cell(20,8,round($interest),1);
$pdf->Cell(27,8,round($principal_interest),1);
$pdf->Cell(20,8,$thrift,1);
$pdf->Cell(25,8,round($total_deduct),1);

$pdf->Ln();

$total_principal += $principal;
$total_interest += round($interest);
$total_thrift += $thrift;
}

$pdf->SetFont('Arial','B',9);

$grand_total = $total_principal + $total_interest + $total_thrift;

$pdf->Cell(148,10,'Grand Total',1);
$pdf->Cell(22,10,round($total_principal),1);
$pdf->Cell(20,10,round($total_interest),1);
$pdf->Cell(25,10,round($total_principal+$total_interest),1);
$pdf->Cell(20,10,$total_thrift,1);
$pdf->Cell(25,10,round($grand_total),1);

$pdf->Output();
?>