<?php
include 'db.php';

$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $month = $_POST['thrift_month'];

    if (!empty($month)) {

        // Check if month already exists
        $check = $conn->query("SELECT COUNT(*) as total FROM emp_thrift WHERE thrift_month='$month'");
        $row = $check->fetch_assoc();

        if ($row['total'] > 0) {
            $error = "Entries for this month already exist.";
        } else {

            $emp_result = $conn->query("SELECT emp_code FROM emp_details WHERE status = 1");

            while ($emp = $emp_result->fetch_assoc()) {
                $emp_code = $emp['emp_code'];
                $conn->query("INSERT INTO emp_thrift (emp_code, thrift_value, thrift_month) 
                              VALUES ('$emp_code', 500, '$month')");
            }

           $formattedMonth = date("F Y", strtotime($month));
           $success = "₹500 thrift value successfully inserted for all active employees for $formattedMonth.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Monthly Thrift Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 550px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.1);
            color: #fff;
            animation: fadeIn 0.8s ease-in-out;
        }

        .title-icon {
            font-size: 40px;
            background: linear-gradient(45deg, #00f5a0, #00d9f5);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .form-control {
            background: rgba(255,255,255,0.15);
            border: none;
            color: #fff;
            border-radius: 10px;
            padding: 12px;
        }

        .form-control:focus {
            box-shadow: 0 0 0 3px rgba(0, 245, 160, 0.4);
            background: rgba(255,255,255,0.2);
            color: #fff;
        }

        .btn-custom {
            background: linear-gradient(45deg, #00f5a0, #00d9f5);
            border: none;
            border-radius: 30px;
            padding: 12px;
            font-weight: 600;
            transition: 0.3s ease;
            color: #000;
        }

        .btn-custom:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 20px rgba(0, 245, 160, 0.6);
        }

        .btn-back {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.2);
            color: #fff;
            border-radius: 30px;
        }

        .btn-back:hover {
            background: rgba(255,255,255,0.3);
        }

        #monthMsg {
            font-weight: 500;
        }

        @keyframes fadeIn {
            from {opacity: 0; transform: translateY(20px);}
            to {opacity: 1; transform: translateY(0);}
        }

        .info-box {
            background: rgba(255,255,255,0.08);
            border-radius: 12px;
            padding: 15px;
            margin-top: 20px;
            font-size: 14px;
        }
    </style>
</head>

<body>

<div class="glass-card">

    <div class="text-center mb-4">
        <div class="title-icon mb-2">
            <i class="fa-solid fa-coins"></i>
        </div>
        <h3 class="fw-bold">Monthly Thrift Processing</h3>
        <p class="text-light small">Automatically insert ₹500 thrift value for all active employees</p>
    </div>

    <a href="index.php" class="btn btn-back btn-sm mb-3">
        <i class="fa fa-arrow-left"></i> Back to Dashboard
    </a>

    <?php if (!empty($success)) { ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fa fa-check-circle"></i> <?= $success ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php } ?>

<?php if (!empty($error)) { ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fa fa-times-circle"></i> <?= $error ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php } ?>

    <form method="POST" id="thriftForm">

        <div class="mb-3">
            <label class="form-label">Select Month</label>
         <input type="month" name="thrift_month" id="thrift_month"
       value="<?= !empty($success) ? '' : ($_POST['thrift_month'] ?? '') ?>"
       class="form-control" required>
            <div id="monthMsg" class="mt-2"></div>
        </div>

        <button type="submit" id="submitBtn" class="btn btn-custom w-100 mt-3">
            <i class="fa-solid fa-database"></i> Insert ₹500 For All Employees
        </button>

    </form>

    <div class="info-box mt-4">
        <i class="fa-solid fa-circle-info"></i>
        System will check if the selected month already exists before insertion.
    </div>

</div>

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
                    msg.innerHTML = '<span class="text-danger"><i class="fa fa-times-circle"></i> Entries for this month already exist.</span>';
                    submitBtn.disabled = true;
                } else {
                    msg.innerHTML = '<span class="text-success"><i class="fa fa-check-circle"></i> Month is valid. You can proceed.</span>';
                    submitBtn.disabled = false;
                }
            })
            .catch(() => {
                msg.innerHTML = '<span class="text-warning"><i class="fa fa-exclamation-triangle"></i> Error checking month.</span>';
                submitBtn.disabled = true;
            });
    }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>