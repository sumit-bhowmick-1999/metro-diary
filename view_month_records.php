<?php
include 'db.php';

$records = [];
$selected_month = '';

if (isset($_POST['submit'])) {
    $selected_month = $_POST['month'];

    $sql = "SELECT l.*, e.emp_ac, e.emp_name 
            FROM loan_details l 
            LEFT JOIN existing_loan e ON l.emp_code = e.emp_code 
            WHERE l.month = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $selected_month);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }
}

function monthToWords($monthStr) {
    return date("F Y", strtotime($monthStr . "-01"));
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Loan Records by Month</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Poppins',sans-serif;
}

body{
background:linear-gradient(135deg,#1e3c72,#2a5298,#6dd5ed);
background-size:400% 400%;
animation:bgMove 12s infinite alternate;
min-height:100vh;
padding:30px;
}

@keyframes bgMove{
0%{background-position:left}
100%{background-position:right}
}

.card-box{
background:rgba(255,255,255,0.12);
backdrop-filter:blur(14px);
border-radius:16px;
padding:30px;
box-shadow:0 20px 60px rgba(0,0,0,0.35);
color:white;
}

h2{
font-weight:600;
margin-bottom:20px;
}

.form-control{
border-radius:8px;
}

.btn-custom{
background:linear-gradient(45deg,#ff9966,#ff5e62);
border:none;
color:white;
padding:10px 20px;
border-radius:8px;
font-weight:500;
transition:0.3s;
}

.btn-custom:hover{
transform:translateY(-2px);
box-shadow:0 10px 20px rgba(0,0,0,0.4);
}

.backBtn{
background:white;
color:#333;
padding:8px 18px;
border-radius:8px;
text-decoration:none;
font-weight:500;
box-shadow:0 5px 15px rgba(0,0,0,0.3);
}

.table-container{
overflow-x:auto;
margin-top:20px;
}

table{
width:100%;
border-collapse:collapse;
background:white;
color:#333;
border-radius:10px;
overflow:hidden;
}

th{
background:#2a5298;
color:white;
padding:10px;
text-align:left;
font-size:14px;
}

td{
padding:8px;
border-bottom:1px solid #eee;
font-size:13px;
}

tr:hover{
background:#f8f8f8;
}

.checkbox-cell{
text-align:center;
}

.month-header{
font-size:20px;
font-weight:600;
margin-top:20px;
margin-bottom:10px;
}

.no-data{
background:white;
padding:20px;
border-radius:10px;
color:#333;
margin-top:20px;
}

</style>
</head>

<body>

<a href="index.php" class="backBtn">⬅ Back</a>

<br><br>

<div class="card-box">

<h2>📊 View Loan Records by Month</h2>

<form method="POST" class="row g-3">

<div class="col-md-4">
<input type="month" class="form-control" name="month" required value="<?= htmlspecialchars($selected_month) ?>">
</div>

<div class="col-md-2">
<button type="submit" name="submit" class="btn btn-custom">Show Records</button>
</div>

</form>

<?php if (!empty($records)): ?>

<div class="month-header">
Records for: <?= monthToWords($selected_month) ?>
</div>

<div class="table-container">

<table>

<tr>

<?php
foreach ($records[0] as $col => $val) {
    if (!in_array($col, ['id', 'pending_loan', 'interest', 'month'])) {
        echo "<th>" . htmlspecialchars($col) . "</th>";
    }
}
echo "<th>Zero Principal</th>";
echo "<th>Zero Principal + Interest</th>";
?>

</tr>

<?php foreach ($records as $row): ?>

<tr>

<?php
foreach ($row as $key => $value) {
    if (!in_array($key, ['id', 'pending_loan', 'interest', 'month'])) {
        echo "<td>" . htmlspecialchars($value) . "</td>";
    }
}
?>

<td class="checkbox-cell">
<?php if ($row['principal'] != 0): ?>
<input type="checkbox" class="zeroPrincipal" data-id="<?= $row['id'] ?>">
<?php else: ?>
—
<?php endif; ?>
</td>

<td class="checkbox-cell">
<?php if ($row['principal'] != 0 || $row['interest'] != 0): ?>
<input type="checkbox" class="zeroBoth" data-id="<?= $row['id'] ?>">
<?php else: ?>
—
<?php endif; ?>
</td>

</tr>

<?php endforeach; ?>

</table>

</div>

<?php elseif (isset($_POST['submit'])): ?>

<div class="no-data">
No records found for <?= htmlspecialchars($selected_month) ?>
</div>

<?php endif; ?>

</div>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>

$('.zeroPrincipal').change(function() {

const id = $(this).data('id');

if (this.checked) {

if (confirm("Are you sure you want to skip emi?")) {

$.ajax({
url: 'update_principal.php',
type: 'POST',
data: { id: id },
success: function(response) {

alert(response);
location.reload();

}
});

} else {

this.checked = false;

}

}

});


$('.zeroBoth').change(function() {

const id = $(this).data('id');

if (this.checked) {

if (confirm("Are you sure you want to skip EMI (Principal + Interest)?")) {

$.ajax({
url: 'update_principal.php',
type: 'POST',
data: { id: id, both: true },
success: function(response) {

alert(response);
location.reload();

}
});

} else {

this.checked = false;

}

}

});

</script>

</body>
</html>