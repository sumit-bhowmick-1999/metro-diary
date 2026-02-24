<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>METRO DAIRY CO-OPERATIVE SOCIETY</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background: linear-gradient(to right, #a0d0ff, #2b475a);
      min-height: 100vh;
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      color: #333;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .dashboard {
      background: white;
      border-radius: 20px;
      padding: 30px 40px;
      max-width: 1200px;
      width: 100%;
      box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
    }

    .dashboard h1 {
      text-align: center;
      margin-bottom: 30px;
      font-size: 2.2rem;
      color: #2b475a;
      font-weight: 700;
    }

    .dashboard-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 20px;
    }

    .dashboard-grid a {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 18px;
      background: #42a5f5;
      color: white;
      text-decoration: none;
      font-size: 1rem;
      border-radius: 10px;
      transition: all 0.3s ease;
      font-weight: 500;
      text-align: center;
    }

    .dashboard-grid a:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }

    /* Color Variants */
    .btn-pink { background-color: #f06292; }
    .btn-blue { background-color: #42a5f5; }
    .btn-green { background-color: #66bb6a; }
    .btn-orange { background-color: #ffa726; }
    .btn-purple { background-color: #ab47bc; }
    .btn-red { background-color: #ef5350; }

    @media (max-width: 768px) {
      .dashboard {
        padding: 20px;
      }
    }
  </style>
</head>
<body>

  <div class="dashboard">
    <h1>METRO DAIRY CO-OPERATIVE CREDIT SOCIETY LTD.</h1>
    <div class="dashboard-grid">
      <a href="stg_ledger.php" class="btn-pink">STG LEDGER</a>
      <a href="passbook.php" class="btn-pink">PASSBOOK</a>
      <a href="employee_details.php" class="btn-blue">ALL EMPLOYEE LIST </a>
      <a href="employee_details_tab.php" class="btn-purple">EMPLOYEE DETAILS TAB</a>
      <a href="thrift_entry.php" class="btn-green">THRIFT ENTRY/ MONTH</a>
      <a href="thrift_details.php" class="btn-green">THRIFT VIEW-EDIT/ MONTH</a>
      <a href="view_loans.php" class="btn-orange">AUTO DEMAND LIST/ MONTH</a>
      <a href="loan_generate.php" class="btn-red">LOAN LEDGER GENERATE/ MONTH</a>
      <a href="view_month_records.php" class="btn-red">EMI SKIP/ MONTH</a>
      <a href="loan_ledger.php" class="btn-red">LOAN LEDGER VIEW</a>
      <a href="emp_joining_form.php" class="btn-purple">NEW JOINING</a>
      <a href="calculator.php" class="btn-purple">CALCULATOR</a>
      <a href="loan_voucher.php" class="btn-purple">LOAN VOUCHER</a>
      <a href="loan_application.php" class="btn-purple">LOAN ENTRY</a>
      <a href="loan_foreclosure.php" class="btn-purple">LOAN FORECLOSURE</a>
      <a href="dividend.php" class="btn-purple">DIVIDEND</a>
    </div>
  </div>

</body>
</html>
