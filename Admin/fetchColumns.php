<?php
include '../php/config.php'; // Include your database connection

header('Content-Type: application/json');

if (isset($_POST['table_name'])) {
    $tableName = mysqli_real_escape_string($conn, $_POST['table_name']);

    $query = "SHOW COLUMNS FROM `$tableName`";
    $result = mysqli_query($conn, $query);

    if ($result) {
        $columns = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $columns[] = $row;
        }
        echo json_encode($columns);
    } else {
        echo json_encode([]);
    }
}
?>