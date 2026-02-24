<?php
include 'db.php';

if (isset($_POST['id'])) {
    $id = $_POST['id'];
    $skipBoth = isset($_POST['both']); // true if skipping both principal and interest

    // Get current principal, interest, and ins_no
    $stmt = $conn->prepare("SELECT principal, interest, ins_no FROM loan_details WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($principal, $interest, $ins_no);

    if ($stmt->fetch()) {
        $stmt->close();

        if ($ins_no > 0) {
            $new_ins_no = $ins_no - 1;

            if ($skipBoth) {
                $update = $conn->prepare("UPDATE loan_details SET principal = 0, interest = 0, ins_no = ? WHERE id = ?");
                $update->bind_param("ii", $new_ins_no, $id);
                $success_msg = "Skipped EMI (Principal + Interest) successfully";
            } else {
                $update = $conn->prepare("UPDATE loan_details SET principal = 0, ins_no = ? WHERE id = ?");
                $update->bind_param("ii", $new_ins_no, $id);
                $success_msg = "Skipped EMI (Principal only) successfully";
            }

            if ($update->execute()) {
                echo $success_msg;
            } else {
                echo "Update failed.";
            }
        } else {
            echo "Invalid update (Installment number too low)";
        }
    } else {
        echo "Record not found.";
    }
}
?>
