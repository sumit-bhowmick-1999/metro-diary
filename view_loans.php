<?php
require 'db.php';

$data = [];
$message = "";
$selected_month = "";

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

        if (empty($data)) {
            $message = "No active employees found.";
        }

        $stmt->close();
    } else {
        $message = "Please select Month & Year.";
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

<div class="container mt-5">

    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Loan Details Monthly Report</h4>
        </div>

        <div class="card-body">

            <!-- Month Selection Form -->
            <form method="POST" class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label">Select Month & Year</label>
                    <input type="month" 
                           name="month_year" 
                           class="form-control" 
                           value="<?= htmlspecialchars($selected_month) ?>" 
                           required>
                </div>

                <div class="col-md-2 align-self-end">
                    <button type="submit" class="btn btn-success w-100">
                        Fetch Data
                    </button>
                </div>
            </form>

            <!-- Message -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-warning">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <!-- Data Table -->
            <?php if (!empty($data)): ?>

                <?php
                $total_principal = 0;
                $total_interest = 0;
                $sl = 1;
                ?>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead class="table-dark text-center">
                            <tr>
                                <th>SL</th>
                                <th>Emp Code</th>
                                <th>A/C No.</th>
                                <th>Name</th>
                                <th>Loan Due</th>
                                <th>Inst. No</th>
                                <th>No of Inst.</th>
                                <th>Inst. Amount</th>
                                <th>Interest</th>
                                <th>Principal + Interest</th>
                                <th>Thrift Fund</th>
                                <th>Total Deduct</th>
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

                                $total_principal += $principal;
                                $total_interest += $interest;

                                $principal_interest = $principal + $interest;
                                $thrift = 500;
                                $total_deduct = $thrift + $principal_interest;
                            ?>

                                <tr>
                                    <td><?= $sl++ ?></td>
                                    <td><?= htmlspecialchars($row['emp_code']) ?></td>
                                    <td><?= htmlspecialchars($row['emp_ac']) ?></td>
                                    <td><?= htmlspecialchars($row['emp_name']) ?></td>
                                    <td class="text-end"><?= round($pending) ?></td>
                                    <td class="text-end"><?= $ins_no ?></td>
                                    <td class="text-end"><?= htmlspecialchars($total_installments) ?></td>
                                    <td class="text-end"><?= round($principal) ?></td>
                                    <td class="text-end"><?= round($interest) ?></td>
                                    <td class="text-end"><?= round($principal_interest) ?></td>
                                    <td class="text-end"><?= $thrift ?></td>
                                    <td class="text-end"><?= round($total_deduct) ?></td>
                                </tr>

                            <?php endforeach; ?>
                        </tbody>

                        <!-- Grand Total -->
                        <tfoot class="table-secondary fw-bold">
                            <tr>
                                <td colspan="7" class="text-end">Grand Total</td>
                                <td class="text-end"><?= number_format($total_principal, 2) ?></td>
                                <td class="text-end"><?= number_format($total_interest, 2) ?></td>
                                <td class="text-end"><?= number_format($total_principal + $total_interest, 2) ?></td>
                                <td></td>
                                <td class="text-end">
                                    <?= number_format(($total_principal + $total_interest) + (count($data) * 500), 2) ?>
                                </td>
                            </tr>
                        </tfoot>

                    </table>
                </div>

            <?php endif; ?>

        </div>
    </div>

</div>

</body>
</html>