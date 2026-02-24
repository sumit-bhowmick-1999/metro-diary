<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee Thrift</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        input[type="month"] {
            max-width: 200px;
        }
        .editable {
            cursor: pointer;
        }
    </style>
</head>
<body class="p-4">

<div class="container">
    <a href="index.php" class="btn btn-primary">Back</a> <br><br>
    <h2 class="mb-4">Employee Thrift Management</h2>
    <label for="thriftMonth" class="form-label">Select Month:</label>
    <input type="month" id="thriftMonth" class="form-control mb-4">

    <div id="thriftTable"></div>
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
            success: function (res) {
                console.log(res);
            }
        });
    });
</script>

</body>
</html>
