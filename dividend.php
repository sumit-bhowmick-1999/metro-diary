<?php
include 'db.php';

$employees = [];
$message = "";

$stmt = $conn->prepare("SELECT * FROM emp_details ORDER BY emp_code");
$stmt->execute();
$result = $stmt->get_result();

while ($employee = $result->fetch_assoc()) {

    $originalShare = $employee['share_value'] ?? 0;

    $shareDetails = [];

    $stmtIncome = $conn->prepare("
        SELECT amount, month 
        FROM share_income 
        WHERE acno = ?
        ORDER BY month
    ");

    $stmtIncome->bind_param("s", $employee['emp_code']);
    $stmtIncome->execute();
    $incomeResult = $stmtIncome->get_result();

    while ($row = $incomeResult->fetch_assoc()) {

        $amount = $row['amount'];
        $month = $row['month'];

        $start = DateTime::createFromFormat('Y-m', $month);
        $end = DateTime::createFromFormat('Y-m', '2026-04');

        $months = 0;

        if ($start && $end) {
            $interval = $start->diff($end);
            $months = ($interval->y * 12) + $interval->m;
        }

        $shareDetails[] = [
            "amount" => $amount,
            "months" => $months
        ];
    }

    $employee['original_share'] = $originalShare;
    $employee['share_details'] = $shareDetails;

    $employees[] = $employee;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dividend Calculation · Metro Dairy Co-op</title>
    <!-- Google Font & Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f4f7fc;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 2rem 1.5rem;
            color: #1e293b;
        }

        @import url('https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300..700&display=swap');

        /* back button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: white;
            color: #1e3c5c;
            text-decoration: none;
            font-weight: 500;
            padding: 0.7rem 1.6rem;
            border-radius: 60px;
            box-shadow: 0 5px 12px rgba(0,20,30,0.12);
            transition: 0.2s ease;
            border: 1px solid rgba(0,60,100,0.08);
            font-size: 0.95rem;
        }
        .back-btn i { font-size: 1rem; color: #2f5e8c; }
        .back-btn:hover {
            background: #f0f6ff;
            transform: translateY(-2px);
            box-shadow: 0 12px 22px rgba(0,40,70,0.15);
            border-color: #bdd3f0;
        }

        .dashboard {
            max-width: 1440px;
            margin: 0 auto;
        }

        .society-title {
            text-align: center;
            margin: 2rem 0 1.8rem;
        }
        .society-title h2 {
            font-weight: 600;
            font-size: 1.9rem;
            letter-spacing: -0.3px;
            color: #0b2a41;
            background: linear-gradient(145deg, #ffffffb0, #ffffff);
            display: inline-block;
            padding: 0.8rem 3rem;
            border-radius: 100px;
            box-shadow: 0 4px 12px rgba(0,33,64,0.06);
            backdrop-filter: blur(4px);
            border: 1px solid #ffffff70;
        }

        /* control card */
        .control-card {
            background: rgba(255,255,255,0.75);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.5);
            box-shadow: 0 25px 45px -12px rgba(0,40,80,0.25);
            border-radius: 36px;
            padding: 2rem 2.2rem;
            margin-bottom: 2.8rem;
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 2rem 2.5rem;
        }

        .input-group {
            display: flex;
            flex-direction: column;
            min-width: 140px;
        }
        .input-group label {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-weight: 600;
            color: #2b4b6f;
            margin-bottom: 0.4rem;
        }
        .input-group .input-wrapper {
            display: flex;
            align-items: center;
            background: white;
            border-radius: 60px;
            padding: 0.1rem 0.1rem 0.1rem 1.2rem;
            border: 1px solid #dbe4ee;
            box-shadow: inset 0 2px 5px #eef3f9;
            transition: 0.2s;
        }
        .input-wrapper:focus-within {
            border-color: #3d8cfa;
            box-shadow: 0 0 0 3px rgba(61,140,250,0.15);
        }
        .input-wrapper span.unit {
            font-size: 0.9rem;
            font-weight: 500;
            color: #4f6f8f;
            margin-right: 0.3rem;
        }
        .input-wrapper input {
            border: none;
            background: transparent;
            padding: 0.8rem 0.8rem 0.8rem 0.2rem;
            font-size: 1rem;
            font-weight: 500;
            width: 130px;
            outline: none;
            color: #0d2f4b;
        }
        .input-wrapper input[readonly] {
            background: #f3f8fe;
            color: #1b3f5e;
            font-weight: 600;
            border-radius: 0 60px 60px 0;
          
            width: 160px;
        }

        .calc-btn {
            background: #1a4c7a;
            border: none;
            color: white;
            font-weight: 600;
            padding: 0.8rem 2.6rem;
            border-radius: 50px;
            font-size: 1rem;
            letter-spacing: 0.3px;
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            cursor: pointer;
            box-shadow: 0 12px 22px -8px #1a4c7a70;
            transition: 0.15s;
            margin-left: auto;
            border: 1px solid #ffffff40;
        }
        .calc-btn i { font-size: 1.2rem; }
        .calc-btn:hover {
            background: #0f3d62;
            transform: scale(1.02);
            box-shadow: 0 18px 28px -8px #0f3d62b0;
        }

        .readonly-group {
            background: #e3edf8;
            border-radius: 50px;
            padding: 0.25rem 1.2rem 0.25rem 1.8rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .readonly-group .input-wrapper {
            border: none;
            background: transparent;
            box-shadow: none;
            padding-left: 0;
        }
        .readonly-group .input-wrapper input[readonly] {
            background: transparent;
            width: 120px;
            font-size: 1.2rem;
            font-weight: 700;
            color: #113855;
        }

        /* table design */
        .table-wrapper {
            background: white;
            border-radius: 28px;
            padding: 0.2rem 0.2rem 0.2rem 0;
            box-shadow: 0 25px 45px -18px rgba(0,33,68,0.25);
            border: 1px solid #eef4fe;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1100px;
            font-size: 0.9rem;
        }
        thead tr {
            background: #f0f7ff;
            border-bottom: 2px solid #cbddea;
        }
        th {
            text-align: center;
            padding: 1.2rem 0.6rem;
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #1e4c73;
            white-space: nowrap;
        }
        td {
            padding: 1rem 0.4rem;
            border-bottom: 1px solid #e6eef9;
            vertical-align: middle;
            text-align: center;
            background: white;
        }
        tr:last-child td {
            border-bottom: none;
        }

        .emp-code {
            font-weight: 600;
            color: #163a58;
        }
        .ac-no {
            font-family: 'Inter', monospace;
            font-weight: 500;
            color: #2a4f73;
        }
        .emp-name {
            font-weight: 500;
            color: #1b3b58;
        }

        .old-share {
            background: #d9ecff;
            padding: 0.3rem 0.8rem;
            border-radius: 40px;
            font-weight: 600;
            color: #054d8b;
            display: inline-block;
            font-size: 0.85rem;
        }

        .duration-pill {
            background: #ecf3fa;
            padding: 0.2rem 1rem;
            border-radius: 30px;
            font-size: 0.8rem;
            color: #2f557b;
            font-weight: 500;
            display: inline-block;
        }

        .new-share-group {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }
        .new-share-item {
            background: #e6f2fe;
            padding: 0.2rem 0.6rem;
            border-radius: 40px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            font-weight: 500;
            color: #04427c;
            box-shadow: inset 0 1px 3px #bddafc;
            white-space: nowrap;
        }
        .new-share-item i {
            font-size: 0.7rem;
            color: #1d6ec5;
        }

        .duration-stack {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }
        .duration-stack span {
            background: #f2f9ff;
            border-radius: 30px;
            padding: 0.15rem 1rem;
            font-size: 0.8rem;
            font-weight: 500;
            color: #1e5c96;
        }

        .dividend-cell {
            font-weight: 700;
            font-size: 1rem;
            color: #1b7c3c;
            background: #e0ffeb;
            padding: 0.4rem 0.2rem;
            border-radius: 50px;
            display: inline-block;
            min-width: 80px;
            box-shadow: 0 2px 8px #c7f0d6;
        }

        .signature-col {
            color: #abbacf;
            font-size: 0.75rem;
            letter-spacing: 0.3px;
        }

        .text-muted-light { color: #7599bb; }
        .fa-regular, .fas { pointer-events: none; }
    </style>
</head>
<body>
<div class="dashboard">
    <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> dashboard</a>

    <!-- control card -->
    <div class="control-card">
        <div class="input-group">
            <label><i class="fas fa-coins" style="margin-right: 4px;"></i> total profit (₹)</label>
            <div class="input-wrapper">
                <span class="unit">₹</span>
                <input type="number" id="profit" placeholder="0.00" step="0.01" value="100000">
            </div>
        </div>

        <div class="input-group">
            <label><i class="fas fa-percent"></i> dividend %</label>
            <div class="input-wrapper">
                <input type="number" id="percentage" min="0.1" max="15" step="0.1" value="5">
                <span class="unit" style="margin-left: -0.2rem;">%</span>
            </div>
        </div>

        <div class="input-group readonly-group">
            <label>total dividend received</label>
            <div class="input-wrapper">
                
                <input type="text" id="totalDividend" readonly value="0.00">
            </div>
        </div>

        <div class="input-group readonly-group">
            <label>difference (profit - dividend)</label>
            <div class="input-wrapper">
               
                <input type="text" id="difference" readonly value="0.00">
            </div>
        </div>

        <button class="calc-btn" onclick="calculateDividend()"><i class="fas fa-calculator"></i> compute</button>
    </div>

    <!-- title -->
    <div class="society-title">
        <h2>METRO DAIRY EMPLOYEES CO-OP CREDIT SOCIETY</h2>
    </div>

    <!-- table -->
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>emp code</th>
                    <th>a/c no</th>
                    <th>name</th>
                    <th>old share <span style="font-weight:400;">(31-03-25)</span></th>
                    <th>duration</th>
                    <th>new share details</th>
                    <th>duration</th>
                    <th>dividend</th>
                    <th>signature</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($employees as $emp): ?>
                <tr>
                    <td><span class="emp-code"><?= htmlspecialchars($emp['emp_code']) ?></span></td>
                    <td><span class="ac-no"><?= htmlspecialchars($emp['emp_ac']) ?></span></td>
                    <td><span class="emp-name"><?= htmlspecialchars($emp['emp_name']) ?></span></td>

                    <td><span class="old-share" data-old="<?= $emp['original_share'] ?>"><?= number_format($emp['original_share'], 2) ?></span></td>
                    <td><span class="duration-pill">12 months</span></td>

                    <td class="new-share-container">
                        <?php
                        $totalNewShare = 0;
                        if (!empty($emp['share_details'])):
                        ?>
                        <div class="new-share-group">
                        <?php foreach($emp['share_details'] as $s): ?>
                            <div class="new-share-item" data-amount="<?= $s['amount'] ?>" data-months="<?= $s['months'] ?>">
                                <i class="fas fa-plus-circle"></i> <?= number_format($s['amount'], 2) ?>
                            </div>
                        <?php endforeach; ?>
                        </div>
                        <?php else: echo '<span class="text-muted-light">—</span>'; endif; ?>
                    </td>

                    <td class="duration-stack">
                        <?php
                        if (!empty($emp['share_details'])):
                            foreach($emp['share_details'] as $s):
                                echo '<span>'.$s['months'].' month(s)</span>';
                            endforeach;
                        else:
                            echo '<span class="text-muted-light">0</span>';
                        endif;
                        ?>
                    </td>

                    <td><span class="dividend-cell" id="dividend-<?= preg_replace('/\D/', '', $emp['emp_code'].$emp['emp_code']) ?>">0.00</span></td>
                    <td class="signature-col"><i class="far fa-file-signature"></i> ..........</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function calculateDividend() {
    const percentage = parseFloat(document.getElementById('percentage').value);
    const profit = parseFloat(document.getElementById('profit').value);

    if (isNaN(percentage) || percentage <= 0) {
        alert('Please enter a valid dividend percentage.');
        return;
    }

    let totalDividend = 0;

    const rows = document.querySelectorAll('tbody tr');
    rows.forEach(row => {
        const oldSpan = row.querySelector('.old-share');
        let oldShare = 0;
        if (oldSpan) {
            oldShare = parseFloat(oldSpan.getAttribute('data-old') || oldSpan.innerText.replace(/,/g, ''));
        }

        let dividend = (percentage / 100) * oldShare;

        const newItems = row.querySelectorAll('.new-share-item');
        newItems.forEach(item => {
            const amount = parseFloat(item.dataset.amount);
            const months = parseInt(item.dataset.months);
            if (!isNaN(amount) && !isNaN(months)) {
                dividend += ((percentage / 100) * amount / 12) * months;
            }
        });

        const dividendCell = row.querySelector('.dividend-cell');
        if (dividendCell) {
            dividendCell.innerText = dividend.toFixed(2);
        }

        totalDividend += dividend;
    });

    document.getElementById('totalDividend').value = totalDividend.toFixed(2);

    if (!isNaN(profit) && profit > 0) {
        const diff = profit - totalDividend;
        document.getElementById('difference').value = diff.toFixed(2);
    } else {
        document.getElementById('difference').value = (0 - totalDividend).toFixed(2);
    }
}

window.addEventListener('load', function() {
    calculateDividend();
});
</script>
</body>
</html>