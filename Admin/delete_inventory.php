<?php
include '../php/config.php';  // Include the database connection
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['item_id'])) {
        $item_id = $_POST['item_id'];

        // Prepare the delete query
        $sql = "DELETE FROM inventory WHERE item_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $item_id);

        // Execute the query and check if successful
        if (mysqli_stmt_execute($stmt)) {
            echo 'Success';
        } else {
            echo 'Error';
        }

        mysqli_stmt_close($stmt);
    }
}

mysqli_close($conn);
?>