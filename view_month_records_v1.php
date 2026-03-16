<?php
include 'db.php'; // your DB connection

$records = [];
$selected_month = '';

if (isset($_POST['submit'])) {
    $selected_month = $_POST['month']; // format: YYYY-MM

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
    return date("F Y", strtotime($monthStr . "-01")); // "May 2025"
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Loan Records by Month</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        form { margin-bottom: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: 8px; border: 1px solid #ccc; text-align: left; }
        th { background-color: #f2f2f2; }
        .month-header { font-size: 18px; margin-bottom: 10px; font-weight: bold; }
        .checkbox-cell { text-align: center; }
    </style>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<a href="index.php" class="btn btn-primary">Back</a> <br><br>
<h2>View Records by Month</h2>

<form method="POST">
    <label>Select Month: </label>
    <input type="month" name="month" required value="<?= htmlspecialchars($selected_month) ?>">
    <button type="submit" name="submit">Show Records</button>
</form>

<?php if (!empty($records)): ?>
    <div class="month-header">Records for: <?= monthToWords($selected_month) ?></div>

   <!-- Inside your <table> generation block -->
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


<?php elseif (isset($_POST['submit'])): ?>
    <p>No records found for <?= htmlspecialchars($selected_month) ?>.</p>
<?php endif; ?>

<!-- jQuery for AJAX -->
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
                    location.reload(); // refresh to show updated values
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
