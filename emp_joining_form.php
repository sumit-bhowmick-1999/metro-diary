<!DOCTYPE html>
<html>
<head>
    <title>Insert Employee Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <a href="index.php" class="btn btn-primary">Back</a> <br><br>
    <h2 class="mb-4">Add Employee Details</h2>

    <form id="empForm">
      <!-- Add inside form -->
<div class="mb-3">
    <label for="prefix" class="form-label">Select Prefix</label>
    <select class="form-select" id="prefix" required>
        <option value="">Choose...</option>
        <option value="A">A</option>
        <option value="B">B</option>
    </select>
</div>

<div class="mb-3">
    <label for="emp_ac" class="form-label">Account Number (Auto)</label>
    <input type="text" class="form-control" id="emp_ac" name="emp_ac" readonly>
</div>

<div class="mb-3">
    <label for="emp_code" class="form-label">Employee Code (use your own)</label>
    <input type="text" class="form-control" id="emp_code" name="emp_code" >
</div>

        <div class="mb-3">
            <label for="emp_name" class="form-label">Employee Name</label>
            <input type="text" class="form-control" id="emp_name" name="emp_name" required>
        </div>

        <div class="mb-3">
            <label for="share_no" class="form-label">No. of Shares</label>
            <input type="number" class="form-control" id="share_no" name="share_no" value=10 readonly required>
        </div>

        <div class="mb-3">
            <label for="share_value" class="form-label">Share Value</label>
            <input type="number" step="0.01" class="form-control" id="share_value" value=100 readonly name="share_value" required>
        </div>

        <div class="mb-3">
            <label for="salary" class="form-label">Salary</label>
            <input type="number" class="form-control" name="salary" id="salary" step="0.01" required>
        </div>

        <div>
            <label for="nominee_name" class="form-label">Nominee Name</label>
            <input type="text" class="form-control" name="nominee_name" id="nominee_name" required>
        </div>

        <div>
            <label for="nominee_relation" class="form-label">Nominee Relation</label>
            <input type="text" class="form-control" name="nominee_relation" id="nominee_relation" required>
        </div>

        <div>
            <label for="retirement_date" class="form-label">Office Retirement Date</label>
            <input type="date" class="form-control" name="retirement_date" id="retirement_date" required>
        </div>
<br>
        <!-- Hidden joining date input (optional) -->
        <input type="hidden" name="joining_date" id="joining_date">

        <button type="submit" class="btn btn-primary">Submit</button>
        <div id="response" class="mt-3"></div>
    </form>
</div>

<script>
document.getElementById("prefix").addEventListener("change", function() {
    const prefix = this.value;
    if (!prefix) return;

    fetch('get_latest_emp.php?prefix=' + prefix)
        .then(res => res.json())
        .then(data => {
            document.getElementById("emp_ac").value = data.emp_ac;
            document.getElementById("emp_code").value = data.emp_code;
        })
        .catch(err => {
            console.error("Error:", err);
        });
});
</script>
<script>
// Set joining date on form load
document.addEventListener("DOMContentLoaded", () => {
    const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
    document.getElementById("joining_date").value = now;
});
</script>
<script>
document.getElementById("empForm").addEventListener("submit", function(e){
    e.preventDefault();

    const formData = new FormData(this);

    fetch('insert_emp.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(response => {
        document.getElementById("response").innerHTML = `<div class="alert alert-success">${response}</div>`;
        document.getElementById("empForm").reset();
    })
    .catch(err => {
        document.getElementById("response").innerHTML = `<div class="alert alert-danger">Error: ${err}</div>`;
    });
});
</script>
</body>
</html>
