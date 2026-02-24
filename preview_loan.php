<?php
include 'db.php'; 




function convert_number_to_words($number) {
    $hyphen      = '-';
    $conjunction = ' and ';
    $separator   = ', ';
    $negative    = 'negative ';
    $decimal     = ' point ';
    $dictionary  = [
        0 => 'zero',
        1 => 'one',
        2 => 'two',
        3 => 'three',
        4 => 'four',
        5 => 'five',
        6 => 'six',
        7 => 'seven',
        8 => 'eight',
        9 => 'nine',
        10 => 'ten',
        11 => 'eleven',
        12 => 'twelve',
        13 => 'thirteen',
        14 => 'fourteen',
        15 => 'fifteen',
        16 => 'sixteen',
        17 => 'seventeen',
        18 => 'eighteen',
        19 => 'nineteen',
        20 => 'twenty',
        30 => 'thirty',
        40 => 'forty',
        50 => 'fifty',
        60 => 'sixty',
        70 => 'seventy',
        80 => 'eighty',
        90 => 'ninety',
        100 => 'hundred',
        1000 => 'thousand',
        1000000 => 'million',
        1000000000 => 'billion'
    ];

    if (!is_numeric($number)) {
        return false;
    }

    if (($number >= 0 && (int) $number < 0) || (int) $number < 0 - PHP_INT_MAX) {
        // overflow
        trigger_error('convert_number_to_words only accepts numbers between -' . PHP_INT_MAX . ' and ' . PHP_INT_MAX, E_USER_WARNING);
        return false;
    }

    if ($number < 0) {
        return $negative . convert_number_to_words(abs($number));
    }

    $string = $fraction = null;

    if (strpos($number, '.') !== false) {
        list($number, $fraction) = explode('.', $number);
    }

    switch (true) {
        case $number < 21:
            $string = $dictionary[$number];
            break;
        case $number < 100:
            $tens   = ((int) ($number / 10)) * 10;
            $units  = $number % 10;
            $string = $dictionary[$tens];
            if ($units) {
                $string .= $hyphen . $dictionary[$units];
            }
            break;
        case $number < 1000:
            $hundreds  = (int) ($number / 100);
            $remainder = $number % 100;
            $string = $dictionary[$hundreds] . ' ' . $dictionary[100];
            if ($remainder) {
                $string .= $conjunction . convert_number_to_words($remainder);
            }
            break;
        default:
            $baseUnit = pow(1000, floor(log($number, 1000)));
            $numBaseUnits = (int) ($number / $baseUnit);
            $remainder = $number % $baseUnit;
            $string = convert_number_to_words($numBaseUnits) . ' ' . $dictionary[$baseUnit];
            if ($remainder) {
                $string .= $remainder < 100 ? $conjunction : $separator;
                $string .= convert_number_to_words($remainder);
            }
            break;
    }

    if (null !== $fraction && is_numeric($fraction)) {
        $string .= $decimal;
        $words = [];
        foreach (str_split((string) $fraction) as $digit) {
            $words[] = $dictionary[$digit];
        }
        $string .= implode(' ', $words);
    }

    return ucfirst($string);
}













if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emp_ac = $_POST['emp_ac'] ?? '';
    $emp_code = $_POST['emp_code'] ?? '';
    $loan_amount = $_POST['loan_amount'] ?? 0;
    $total_installment = $_POST['total_installment'] ?? 0;
    $eligible_limit = $_POST['eligible_limit'] ?? 0;
    $share_value = $_POST['share_value'] ?? 0;
    $share_income = $_POST['share_income'] ?? 0;
    $difference = isset($_POST['difference']) && is_numeric($_POST['difference']) ? $_POST['difference'] : 0;
    $total_share = $share_value + $share_income;
    $today = date('d/m/Y');
    $ten_percent_loan = 0.10 * $loan_amount;
    $share_diff = 0;
    if ($ten_percent_loan > $total_share) {
        $share_diff = $ten_percent_loan - $total_share;
    }
    $share_diff_message = number_format($share_diff, 2);
    $gf_amount = 0.01 * $loan_amount;
    $total = $share_diff + $difference + $gf_amount;
    $final_payment = $loan_amount - $total;


// Fetch emp_name from emp_details using emp_code
$emp_name = '';
$stmt = $conn->prepare("SELECT emp_name FROM emp_details WHERE emp_code = ?");
$stmt->bind_param("s", $emp_code);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $emp_name = $row['emp_name'];
}
$stmt->close();

} else {
    echo "<h4>No data submitted</h4>";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Loan Voucher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .voucher-box {
            border: 1px solid #000;
            padding: 25px;
            margin: 40px auto;
            width: 700px;
            background: #fff;
        }
        .voucher-header {
            text-align: center;
            line-height: 1.5;
            font-weight: bold;
        }
        .voucher-section {
            margin-top: 20px;
        }
        .table-bordered td, .table-bordered th {
            border: 1px solid black !important;
        }
        .signature-box {
            margin-top: 60px;
            display: flex;
            justify-content: space-between;
        }
        .signature-box div {
            text-align: center;
            width: 30%;
        }
        .signature-box div span {
            display: block;
            margin-top: 50px;
            border-top: 1px solid #000;
        }


        @media print {
    body {
        margin: 0;
        -webkit-print-color-adjust: exact;
    }
    @page {
        size: A4 portrait;
        margin: 20mm;
    }
    .d-print-none {
        display: none !important;
    }
    .voucher-box {
        box-shadow: none !important;
        border: 1px solid #000 !important;
    }
}

    </style>
</head>
<body class="bg-white">
    <div class="text-center mt-3 d-print-none">
        <a href="index.php" class="btn btn-primary m-3">Back</a>
        <button onclick="window.print()" class="btn btn-success">🖨️ Print Voucher</button>
    </div>

    <div class="voucher-box">
        <div class="voucher-header">
            <h4 style="color:blue;" > METRO DAIRY EMPLOYEES’ CO-OPERATIVE CREDIT SOCIETY LTD. </h4> 
            <h5> Registration No: 12/24 Parganas (North) <h5> 
            <h5> P.O. - Neelgunj Bazar, Barasat, Kolkata - 700 121 <h5>
        </div>
<hr>
        <div class="voucher-section">
          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
<strong style="font-size:20px;" >DEBIT/CREDIT VOUCHER</strong><br>
            <strong>Date:</strong> <?= $today ?> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <strong>Voucher No:</strong> ___________
        </div>

        <div class="voucher-section">
        <strong>
    Paid to: <?= htmlspecialchars($emp_name) ?> 
    (CO-OP A/C NO. : <?= htmlspecialchars($emp_ac) ?> ; EMP CODE: <?= htmlspecialchars($emp_code) ?>)
    <br>
</strong>

            <strong>Loan Applied (Rs): <?= number_format($loan_amount, 2) ?>  </strong>
        </div>

        <div class="voucher-section">
            <strong>Receipt / Payment</strong>
            <table class="table table-bordered mt-2">
                <thead>
                    <tr>
                        <th>Deductions</th>
                        <th>Amount (Rs)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Share</td>
                        <td><?= number_format($share_diff, 2) ?></td>
                    </tr>
                    <tr>
                        <td>G.F</td>
                        <td><?= number_format($gf_amount, 2) ?></td>
                    </tr>
                    <tr>
                        <td>Dues</td>
                        <td><?= number_format($difference, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Total Deduct</th>
                        <th><?= number_format($total, 2) ?></th>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="voucher-section">
          <strong>Total Payment: <?= number_format($final_payment, 2) ?></strong><br>
<strong>In Words: <?= convert_number_to_words($final_payment) ?> only</strong><br>

        
        </div>

        <div class="voucher-section">
            <strong>Cheque No: __________________ (BOB/PNB) </strong>&nbsp;&nbsp;&nbsp; <strong>Date:</strong> <?= $today ?>
        </div>
<br><br><br><br><br><br><br>
        <div class="signature-box">
            <div><span>Received Payment</span></div>
            <div><span>Chairman / Secretary        </span></div>
            <div><span>Treasurer / Vice Chairman         </span></div>
        </div>
    </div>
</body>
</html>

