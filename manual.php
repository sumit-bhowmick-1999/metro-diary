<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Employee Society Management System</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Poppins',sans-serif;
}

body{
background:#f4f7fb;
color:#333;
}

header{
background:linear-gradient(135deg,#2c7be5,#00c6ff);
color:white;
padding:80px 20px;
text-align:center;
}

header h1{
font-size:40px;
margin-bottom:15px;
}

header p{
font-size:18px;
max-width:700px;
margin:auto;
opacity:0.9;
}

.container{
max-width:1200px;
margin:auto;
padding:40px 20px;
}

.section-title{
text-align:center;
margin-bottom:40px;
}

.section-title h2{
font-size:32px;
color:#2c7be5;
}

.features{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
gap:25px;
}

.card{
background:white;
padding:25px;
border-radius:10px;
box-shadow:0 5px 20px rgba(0,0,0,0.08);
transition:0.3s;
}

.card:hover{
transform:translateY(-6px);
box-shadow:0 10px 30px rgba(0,0,0,0.15);
}

.card h3{
color:#2c7be5;
margin-bottom:10px;
}

.card p{
font-size:14px;
line-height:1.6;
}

.workflow{
background:white;
border-radius:10px;
padding:30px;
box-shadow:0 5px 20px rgba(0,0,0,0.08);
}

.workflow ul{
list-style:none;
display:grid;
grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
gap:20px;
}

.workflow li{
background:#f4f7fb;
padding:15px;
border-radius:6px;
font-weight:500;
text-align:center;
}

footer{
background:#111;
color:white;
text-align:center;
padding:20px;
margin-top:40px;
font-size:14px;
}

</style>
</head>

<body>

<div class="container">

<div class="section-title">
<h2>Employee Co-Operative Society Management System</h2>
</div>

<div class="features">

<div class="card">
<h3>New Employee Joining</h3>
<p>
Add new employees easily. The system automatically generates Employee Account Number and Employee Code.
The employee code can be edited only once. Joining date is automatically set by the system.
</p>
</div>

<div class="card">
<h3>Edit Employee Details</h3>
<p>
Modify employee details anytime from the employee list. Account Number and Employee Code remain fixed.
</p>
</div>

<div class="card">
<h3>Employee Search</h3>
<p>
Find any employee instantly by entering the Employee Code and view complete details.
</p>
</div>

</div>

</div>


<div class="container">

<div class="section-title">
<h2>Thrift Management</h2>
</div>

<div class="features">

<div class="card">
<h3>Thrift Entry</h3>
<p>
Enter monthly thrift amount for all employees quickly in one process.
</p>
</div>

<div class="card">
<h3>Thrift Edit</h3>
<p>
Modify thrift amount for any employee for a specific month whenever required.
</p>
</div>

<div class="card">
<h3>STG Ledger</h3>
<p>
Detailed yearly report showing Share Value, Thrift Value, and GF Value for each employee.
</p>
</div>

</div>

</div>


<div class="container">

<div class="section-title">
<h2>Loan Management</h2>
</div>

<div class="features">

<div class="card">
<h3>Loan Voucher</h3>
<p>
Preview loan requests and generate loan report cards using Employee Account Number.
</p>
</div>

<div class="card">
<h3>Loan Entry</h3>
<p>
Enter new loan details. The system automatically verifies eligibility parameters before approving.
</p>
</div>

<div class="card">
<h3>Loan Generate</h3>
<p>
Generate monthly loan repayment reports showing principal and interest payable by employees.
</p>
</div>

<div class="card">
<h3>EMI Skip</h3>
<p>
Undo loan repayment details for a specific employee for a specific month when necessary.
</p>
</div>

<div class="card">
<h3>Loan Foreclosure</h3>
<p>
Close an employee loan by entering the Employee Account Number. Eligibility checks are applied automatically.
</p>
</div>

<div class="card">
<h3>Loan Ledger</h3>
<p>
Complete yearly report of employee loan repayments and outstanding balances.
</p>
</div>

</div>

</div>


<div class="container">

<div class="section-title">
<h2>Reports & Finance</h2>
</div>

<div class="features">

<div class="card">
<h3>Demand List</h3>
<p>
Monthly report showing all employee deductions payable to the society.
</p>
</div>

<div class="card">
<h3>Passbook</h3>
<p>
Annual account statement showing all financial transactions of employees.
</p>
</div>

<div class="card">
<h3>Dividend</h3>
<p>
Society profit is distributed among employees according to the number of shares they hold.
</p>
</div>

<div class="card">
<h3>Calculator</h3>
<p>
Check loan eligibility, repayment schedule, and calculation before approving loan requests.
</p>
</div>

</div>

</div>


<div class="container">

<div class="section-title">
<h2>Monthly Operating Workflow</h2>
</div>

<div class="workflow">

<ul>

<li>1. Thrift Entry</li>
<li>2. Loan Voucher</li>
<li>3. Loan Entry</li>
<li>4. Loan Generate</li>
<li>5. Demand List Output</li>

<li>Thrift Edit → STG Ledger</li>
<li>EMI Skip → Loan Ledger</li>

</ul>

</div>

</div>

<footer>

 Sumit Bhowmick - Comjoy Info

</footer>

</body>
</html>