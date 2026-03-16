<?php
require 'db.php';

// Total Employees
$totalQuery = $conn->query("SELECT COUNT(*) AS total FROM emp_details");
$totalEmployees = $totalQuery->fetch_assoc()['total'] ?? 0;

// Total Active Employees (status = 1)
$activeQuery = $conn->query("SELECT COUNT(*) AS active FROM emp_details WHERE status = 1");
$totalActive = $activeQuery->fetch_assoc()['active'] ?? 0;

// Total Inactive Employees (status = 0)
$inactiveQuery = $conn->query("SELECT COUNT(*) AS inactive FROM emp_details WHERE status = 0");
$totalInactive = $inactiveQuery->fetch_assoc()['inactive'] ?? 0;


// Get Last Entered Thrift Month
$thriftQuery = $conn->query("
    SELECT thrift_month 
    FROM emp_thrift 
    ORDER BY thrift_month DESC 
    LIMIT 1
");

$lastThriftMonth = "";

if ($thriftQuery && $thriftQuery->num_rows > 0) {
    $row = $thriftQuery->fetch_assoc();
    $rawMonth = $row['thrift_month']; // format: YYYY-MM

    // Convert to readable format (March 2026)
    $dateObj = DateTime::createFromFormat('Y-m', $rawMonth);
    $lastThriftMonth = $dateObj ? $dateObj->format('F Y') : $rawMonth;
}


// ===============================
// Get Latest Loan Month
// ===============================
$latestLoanMonth = "";
$latestLoanMonthRaw = "";
$totalLoansThisMonth = 0;
$activeLoansThisMonth = 0;

// Step 1: Get latest month
$loanMonthQuery = $conn->query("
    SELECT MAX(month) AS latest_month 
    FROM loan_details
");

if ($loanMonthQuery && $loanMonthQuery->num_rows > 0) {

    $row = $loanMonthQuery->fetch_assoc();
    $latestLoanMonthRaw = $row['latest_month']; // YYYY-MM format

    if (!empty($latestLoanMonthRaw)) {

        // Convert to readable format
        $dateObj = DateTime::createFromFormat('Y-m', $latestLoanMonthRaw);
        $latestLoanMonth = $dateObj ? $dateObj->format('F Y') : $latestLoanMonthRaw;

        // Step 2: Count total rows for that month
        $countQuery = $conn->prepare("
            SELECT COUNT(*) AS total_count 
            FROM loan_details 
            WHERE month = ?
        ");
        $countQuery->bind_param("s", $latestLoanMonthRaw);
        $countQuery->execute();
        $result = $countQuery->get_result()->fetch_assoc();
        $totalLoansThisMonth = $result['total_count'] ?? 0;

        // Step 3: Count active loans for that month
        // Assuming active loan = pending_loan > 0
        $activeQuery = $conn->prepare("
            SELECT COUNT(*) AS active_count 
            FROM loan_details 
            WHERE month = ? 
            AND pending_loan > 0
        ");
        $activeQuery->bind_param("s", $latestLoanMonthRaw);
        $activeQuery->execute();
        $result2 = $activeQuery->get_result()->fetch_assoc();
        $activeLoansThisMonth = $result2['active_count'] ?? 0;
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Metro Dairy Co-Operative Credit Society</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    margin: 0;
    font-family: 'Segoe UI', sans-serif;
    background: #f4f7fa;
}
.bg-purple { 
    background: linear-gradient(45deg, #6a11cb, #2575fc); 
}
/* Sidebar */
.sidebar {
    height: 108vh;
    background: linear-gradient(180deg, #1e3c72, #2a5298);
    padding-top: 20px;
    position:absolute; 
    width: 250px;
    color: white;
}

.sidebar h4 {
    text-align: center;
    font-weight: 700;
    margin-bottom: 30px;
}

.sidebar a {
    display: block;
    color: #dcdcdc;
    padding: 12px 20px;
    text-decoration: none;
    transition: 0.3s;
}

.sidebar a:hover {
    background: rgba(255,255,255,0.1);
    color: #fff;
    padding-left: 25px;
}

/* Main Content */
.main-content {
    margin-left: 250px;
    padding: 30px;
}

/* Top Navbar */
.topbar {
    background: white;
    padding: 15px 25px;
    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    margin-bottom: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.topbar h5 {
    margin: 0;
    font-weight: 600;
}

/* Stats Cards */
.stat-card {
    border-radius: 15px;
    padding: 20px;
    color: white;
    transition: 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.bg-blue { background: linear-gradient(45deg, #2196f3, #21cbf3); }
.bg-green { background: linear-gradient(45deg, #43a047, #66bb6a); }
.bg-orange { background: linear-gradient(45deg, #fb8c00, #ffa726); }
.bg-red { background: linear-gradient(45deg, #e53935, #ef5350); }

.stat-card i {
    font-size: 30px;
}

.stat-number {
    font-size: 24px;
    font-weight: bold;
}

/* Quick Links Grid */
.quick-links a {
    text-decoration: none;
}

.quick-links .card {
    border-radius: 15px;
    transition: 0.3s;
}

.quick-links .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <a href="emp_joining_form.php"><i class="bi bi-people"></i> New Employee Joining</a>
    <a href="employee_details.php"><i class="bi bi-people"></i> All Employees List</a>
    <a href="employee_details_tab.php"><i class="bi bi-people"></i> Employee Details</a>
    <hr>
    <a href="thrift_entry.php" style="color:yellow;"><i class="bi bi-calendar-check"></i> Thrift Entry</a>
    <a href="thrift_details.php" style="color:yellow;"><i class="bi bi-calendar-check"></i> Thrift Edit</a>
    <hr>
    <a href="loan_voucher.php" style="color:gold;"><i class="bi bi-cash-stack"></i> Loan Voucher</a>
    <a href="loan_application.php" style="color:gold;"><i class="bi bi-cash-stack"></i> Loan Entry</a>
    <a href="loan_generate.php" style="color:gold;"><i class="bi bi-cash-stack"></i> Loan Generate</a>
    <a href="view_month_records.php" style="color:gold;"><i class="bi bi-cash-stack"></i> EMI Skip</a>
    <a href="loan_foreclosure.php" style="color:gold;"><i class="bi bi-cash-stack"></i> Loan Foreclosure</a>
    <hr>
    <a href="calculator.php"><i class="bi bi-calculator"></i> Calculator</a>

</div>

<!-- Main Content -->
<div class="main-content">

    <!-- Topbar -->
    <div class="topbar">
        <h5>Metro Dairy Co-Operative Credit Society Ltd.</h5>
        <div>
            <span class="text-muted">Welcome, Admin</span>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row g-4 mb-4">
      

        <div class="col-md-3">
    <div class="stat-card bg-blue">
        <div class="d-flex justify-content-between">
            <div>
                <div class="fw-bold mb-2">Employee Summary</div>

                <div>Total: 
                    <span class="stat-number"><?= $totalEmployees ?></span>
                </div>

                <div>Active: 
                    <span class="stat-number"><?= $totalActive ?></span>
                </div>

                <div>Inactive: 
                    <span class="stat-number"><?= $totalInactive ?></span>
                </div>

            </div>
            <i class="bi bi-people-fill"></i>
        </div>
    </div>
</div>

        <div class="col-md-3">
    <div class="stat-card bg-purple">
        <div class="d-flex justify-content-between">
            <div>
                <div>Last Thrift Entry</div>
                <div class="stat-number">
                    <?= $lastThriftMonth ?: 'No Data' ?>
                </div>
            </div>
            <i class="bi bi-calendar-event"></i>
        </div>
    </div>
</div>

        <div class="col-md-3">
    <div class="stat-card bg-orange">
        <div class="d-flex justify-content-between">
            <div>
                <div>Latest Loan Month</div>

                <div class="fw-bold">
                    <?= $latestLoanMonth ?: 'No Data' ?>
                </div>

                <div>Active Loans: 
                    <span class="stat-number"><?= $activeLoansThisMonth ?></span>
                </div>
            </div>
            <i class="bi bi-cash-stack"></i>
        </div>
    </div>
</div>

        <div class="col-md-3">
            <div class="stat-card bg-red">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="stat-number"><a href="manual.php" target="_blank" style="text-decoration:none; color:white;">
                            <i class="bi bi-exclamation-circle"></i> User Manual</a></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="quick-links">
        <div class="row g-4">

            <div class="col-md-3">
                <a href="stg_ledger.php">
                    <div class="card p-4 text-center">
                        <i class="bi bi-book fs-2 text-primary"></i>
                        <h6 class="mt-3">STG Ledger All</h6>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="stg_ledger_ac.php">
                    <div class="card p-4 text-center">
                        <i class="bi bi-book fs-2 text-primary"></i>
                        <h6 class="mt-3">STG Ledger A/C wise</h6>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="loan_ledger.php">
                    <div class="card p-4 text-center">
                        <i class="bi bi-journal fs-2 text-success"></i>
                        <h6 class="mt-3">Loan Ledger All</h6>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="loan_ledger_ac.php">
                    <div class="card p-4 text-center">
                        <i class="bi bi-journal fs-2 text-success"></i>
                        <h6 class="mt-3">Loan Ledger A/C wise</h6>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="view_loans.php">
                    <div class="card p-4 text-center">
                        <i class="bi bi-file-earmark-text fs-2 text-danger"></i>
                        <h6 class="mt-3">Demand List</h6>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="passbook_v1.php">
                    <div class="card p-4 text-center">
                        <i class="bi bi-check-circle fs-2 text-warning"></i>
                        <h6 class="mt-3">Passbook All</h6>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="passbook.php">
                    <div class="card p-4 text-center">
                        <i class="bi bi-check-circle fs-2 text-warning"></i>
                        <h6 class="mt-3">Passbook A/C Wise</h6>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="dividend.php">
                    <div class="card p-4 text-center">
                        <i class="bi bi-graph-up fs-2 text-warning"></i>
                        <h6 class="mt-3">Dividend</h6>
                    </div>
                </a>
            </div>

        </div>
    </div>

</div>

</body>
</html>