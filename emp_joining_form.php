<!DOCTYPE html>
<html>
<head>
    <title>Add Employee | Metro Dairy</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    background: linear-gradient(135deg, #1e3c72, #2a5298);
    min-height: 100vh;
    font-family: 'Segoe UI', sans-serif;
}

/* Glass Card */
.glass-card {
    background: rgba(255, 255, 255, 0.12);
    backdrop-filter: blur(15px);
    border-radius: 20px;
    padding: 40px;
    box-shadow: 0 15px 35px rgba(0,0,0,0.2);
    color: white;
}

/* Title */
.page-title {
    font-weight: 700;
    letter-spacing: 1px;
}

/* Section Divider */
.section-title {
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-top: 25px;
    margin-bottom: 15px;
    color: #ffd369;
}

/* Inputs */
.form-control, .form-select {
    background: rgba(255,255,255,0.2);
    border: none;
    color: white;
    border-radius: 10px;
}

.form-control:focus, .form-select:focus {
    background: rgba(255,255,255,0.3);
    box-shadow: 0 0 0 2px #ffd369;
    color: white;
}

.form-label {
    font-size: 13px;
    margin-bottom: 5px;
}

/* Button */
.btn-submit {
    background: linear-gradient(45deg, #ff9800, #ff5722);
    border: none;
    padding: 10px 30px;
    border-radius: 30px;
    font-weight: 600;
    transition: 0.3s;
}

.btn-submit:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.3);
}

/* Back Button */
.btn-back {
    background: rgba(255,255,255,0.2);
    border: none;
    color: white;
    border-radius: 30px;
}

.btn-back:hover {
    background: rgba(255,255,255,0.3);
}

/* Responsive */
@media(max-width:768px){
    .glass-card{
        padding:20px;
    }
}
</style>
</head>

<body>

<div class="container py-5">
    <div class="glass-card">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="page-title"><i class="bi bi-person-plus-fill"></i> Add Employee Details</h3>
            <a href="index.php" class="btn btn-back px-4">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>

        <form id="empForm">

            <div class="section-title">Basic Information</div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Select Prefix</label>
                    <select  style="background-color:#1e1e2f; color:white; border:1px solid #444;"  class="form-select" id="prefix" required>
                        <option value="">Choose...</option>
                        <option value="A">A</option>
                        <option value="B">B</option>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Account Number</label>
                    <input type="text" class="form-control" id="emp_ac" name="emp_ac" readonly>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Employee Code</label>
                    <input type="text" class="form-control" id="emp_code" name="emp_code">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Employee Name</label>
                <input type="text" class="form-control" id="emp_name" name="emp_name" required>
            </div>

            <div class="section-title">Share Details</div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">No. of Shares</label>
                    <input type="number" class="form-control" id="share_no" name="share_no" value="10" readonly>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Share Value</label>
                    <input type="number" step="0.01" class="form-control" value="100" name="share_value" readonly>
                </div>
            </div>

            <div class="section-title">Salary & Nominee</div>

            <div class="mb-3">
                <label class="form-label">Salary</label>
                <input type="number" class="form-control" name="salary" step="0.01" required>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nominee Name</label>
                    <input type="text" class="form-control" name="nominee_name" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Nominee Relation</label>
                    <input type="text" class="form-control" name="nominee_relation" required>
                </div>
            </div>

            <div class="section-title">Retirement</div>

            <div class="mb-3">
                <label class="form-label">Office Retirement Date</label>
                <input type="date" class="form-control" name="retirement_date" required>
            </div>

            <input type="hidden" name="joining_date" id="joining_date">

            <div class="text-center mt-4">
                <button type="submit" class="btn btn-submit">
                    <i class="bi bi-check-circle"></i> Submit Employee
                </button>
            </div>

            <div id="response" class="mt-4 text-center"></div>

        </form>

    </div>
</div>

<!-- Scripts -->
<script>
document.getElementById("prefix").addEventListener("change", function() {
    const prefix = this.value;
    if (!prefix) return;

    fetch('get_latest_emp.php?prefix=' + prefix)
        .then(res => res.json())
        .then(data => {
            document.getElementById("emp_ac").value = data.emp_ac;
            document.getElementById("emp_code").value = data.emp_code;
        });
});

document.addEventListener("DOMContentLoaded", () => {
    const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
    document.getElementById("joining_date").value = now;
});

document.getElementById("empForm").addEventListener("submit", function(e){
    e.preventDefault();
    const formData = new FormData(this);

    fetch('insert_emp.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(response => {
        document.getElementById("response").innerHTML =
            `<div class="alert alert-success">${response}</div>`;
        this.reset();
    })
    .catch(err => {
        document.getElementById("response").innerHTML =
            `<div class="alert alert-danger">Error: ${err}</div>`;
    });
});
</script>

</body>
</html>