<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee Thrift Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            min-height: 100vh;
            font-family: 'Segoe UI', sans-serif;
        }

        .main-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
            padding: 40px;
            animation: fadeIn 0.6s ease-in-out;
        }

        h2 {
            font-weight: 700;
            color: #2a5298;
        }

        .form-control {
            border-radius: 12px;
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            transition: 0.3s;
        }

        .form-control:focus {
            border-color: #2a5298;
            box-shadow: 0 0 10px rgba(42,82,152,0.3);
        }

        .btn-premium {
            background: linear-gradient(45deg, #2a5298, #1e3c72);
            border: none;
            border-radius: 12px;
            padding: 10px 25px;
            font-weight: 600;
            color: white;
            transition: 0.3s;
        }

        .btn-premium:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        .editable {
            cursor: pointer;
            transition: 0.2s;
        }

        .editable:hover {
            background-color: #f0f4ff;
            border-radius: 5px;
            padding: 3px 6px;
        }

        #thriftTable table {
            border-radius: 15px;
            overflow: hidden;
        }

        #thriftTable th {
            background: linear-gradient(45deg, #1e3c72, #2a5298);
            color: white;
            text-align: center;
        }

        #thriftTable td {
            vertical-align: middle;
            text-align: center;
        }

        @keyframes fadeIn {
            from {opacity: 0; transform: translateY(15px);}
            to {opacity: 1; transform: translateY(0);}
        }
        /* Last column background color */
#thriftTable table td:last-child {
    background: linear-gradient(45deg, #fff3cd, #ffe69c);
    font-weight: 600;
}

#thriftTable table th:last-child {
    background: linear-gradient(45deg, #ffb703, #fb8500);
    color: white;
}
    </style>
</head>

<body class="d-flex align-items-center justify-content-center">

<div class="container">
    <div class="main-card">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Employee Thrift Management</h2>
            <a href="index.php" class="btn btn-premium">⬅ Back</a>
        </div>

        <div class="row align-items-end mb-4">
            <div class="col-md-4">
                <label for="thriftMonth" class="form-label fw-semibold">Select Month</label>
                <input type="month" id="thriftMonth" class="form-control">
            </div>
        </div>

        <div id="thriftTable"></div>

    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    $('#thriftMonth').on('change', function () {
        const month = $(this).val();
        if (month) {
            $.ajax({
                url: 'fetch_thrift.php',
                type: 'POST',
                data: {thrift_month: month},
                beforeSend: function () {
                    $('#thriftTable').html(`
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary"></div>
                            <p class="mt-2">Loading data...</p>
                        </div>
                    `);
                },
                success: function (data) {
                    $('#thriftTable').html(data);
                }
            });
        }
    });

    // Inline editing handler
    $(document).on('blur', '.editable', function () {
        const emp_code = $(this).data('id');
        const value = $(this).text();
        const month = $('#thriftMonth').val();

        $.ajax({
            url: 'update_thrift.php',
            type: 'POST',
            data: {
                emp_code: emp_code,
                thrift_value: value,
                thrift_month: month
            },
            success: function () {
                console.log("Updated successfully");
            }
        });
    });
</script>

</body>
</html>