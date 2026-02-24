
<?php
$conn = new mysqli("localhost", "root", "", "barasat_icecream");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>