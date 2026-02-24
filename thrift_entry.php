<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $month = $_POST['thrift_month'];

    $emp_result = $conn->query("SELECT emp_code FROM emp_details");
    while ($row = $emp_result->fetch_assoc()) {
        $emp_code = $row['emp_code'];
        $conn->query("INSERT INTO emp_thrift (emp_code, thrift_value, thrift_month) VALUES ('$emp_code', 500, '$month')");
    }

    //  Redirect to index page (change filename as needed)
    header("Location: index.php");
    exit(); // Stop further execution
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Insert Monthly Thrift</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-4">
    <a href="index.php" class="btn btn-primary">Back</a> <br><br>
    <h3 class="mb-4 text-center">Add Monthly Thrift Values</h3>
    <form method="POST" id="thriftForm" class="p-4 border rounded shadow-sm bg-light">
        <div class="mb-3">
            <label for="thrift_month" class="form-label">Select Month (YYYY-MM)</label>
            <input type="month" name="thrift_month" id="thrift_month" class="form-control" required>
            <div id="monthMsg" class="mt-2"></div>
        </div>
        <button type="submit" id="submitBtn" class="btn btn-primary">Insert ₹500 for All Employees</button>
    </form>

    <script>
    document.getElementById('thrift_month').addEventListener('change', function () {
        const month = this.value;
        const msg = document.getElementById('monthMsg');
        const submitBtn = document.getElementById('submitBtn');

        if (month) {
            fetch(`check_month.php?month=${month}`)
                .then(res => res.json())
                .then(data => {
                    if (data.exists) {
                        msg.innerHTML = '<span class="text-danger">Entries for this month already exist.</span>';
                        submitBtn.disabled = true;
                    } else {
                        msg.innerHTML = '<span class="text-success">Month is valid. You can proceed.</span>';
                        submitBtn.disabled = false;
                    }
                })
                .catch(() => {
                    msg.innerHTML = '<span class="text-danger">Error checking month.</span>';
                    submitBtn.disabled = true;
                });
        }
    });
    </script>
</body>
</html>
