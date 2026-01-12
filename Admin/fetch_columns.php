<?php
// fetch_columns.php
include '../php/config.php'; // Database connection

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['table_name'])) {
    $table_name = mysqli_real_escape_string($conn, $_POST['table_name']);
    
    // Query to fetch columns for the selected table
    $columns_query = "SELECT column_name FROM information_schema.columns WHERE table_name = '$table_name' AND table_schema = DATABASE()";
    $columns_result = mysqli_query($conn, $columns_query);
    
    $columns = [];
    while ($row = mysqli_fetch_assoc($columns_result)) {
        $columns[] = $row['column_name'];
    }

    // Return the columns as a JSON response
    echo json_encode($columns);
}
?>