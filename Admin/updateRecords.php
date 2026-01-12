<?php
session_start();
include '../php/config.php'; // Database connection
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if staff_id exists in session
if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login1.php"); // Redirect to login if staff_id is missing
    exit();
}

// Check if the table name is provided
if (!isset($_GET['table_name'])) {
    die("Table name not provided.");
}

$table_name = mysqli_real_escape_string($conn, $_GET['table_name']); // Sanitize table name

// Fetch the primary key column for the table dynamically
$primary_key_query = "
    SELECT column_name 
    FROM information_schema.columns 
    WHERE table_schema = '$dbname' 
    AND table_name = '$table_name' 
    AND column_key = 'PRI'";

$primary_key_result = mysqli_query($conn, $primary_key_query);

if ($primary_key_result && mysqli_num_rows($primary_key_result) > 0) {
    $primary_key_row = mysqli_fetch_assoc($primary_key_result);
    $primary_key = $primary_key_row['column_name']; // Primary key column

    // Check if the update request is submitted
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
        // Get the primary key value
        if (!isset($_POST['primary_key'])) {
            die("Primary key value not provided.");
        }
        $primary_key_value = mysqli_real_escape_string($conn, $_POST['primary_key']);

        // Fetch columns from the table to build the update query
        $columns_query = "SELECT column_name FROM information_schema.columns WHERE table_schema = '$dbname' AND table_name = '$table_name'";
        $columns_result = mysqli_query($conn, $columns_query);
        
        if ($columns_result && mysqli_num_rows($columns_result) > 0) {
            // Prepare the update query
            $update_query = "UPDATE $table_name SET ";
            $update_parts = [];
            
            // Build the update parts dynamically, but exclude the primary key
            while ($column = mysqli_fetch_assoc($columns_result)) {
                $column_name = $column['column_name'];

                // Skip the primary key to avoid updating it
                if ($column_name !== $primary_key && isset($_POST[$column_name])) {
                    $new_value = mysqli_real_escape_string($conn, $_POST[$column_name]); // Sanitize input
                    $update_parts[] = "$column_name = '$new_value'";
                }
            }

            // Complete the update query by adding WHERE clause with primary key
            if (!empty($update_parts)) {
                $update_query .= implode(', ', $update_parts) . " WHERE $primary_key = '$primary_key_value'";

                // Execute the update query
                try {
                    if (mysqli_query($conn, $update_query)) {
                        echo "Record updated successfully!";
                    } else {
                        throw new Exception("Error updating record: " . mysqli_error($conn));
                    }
                } catch (Exception $e) {
                    // Catch specific SQL errors
                    if (strpos($e->getMessage(), 'foreign key constraint fails') !== false) {
                        echo "Error: This update violates a foreign key constraint. Please check your data.";
                    } else {
                        echo $e->getMessage();
                    }
                }
            } else {
                echo "No fields to update.";
            }
        } else {
            echo "Error fetching columns: " . mysqli_error($conn);
        }

        // Redirect back to the display table page
        header("Location: displayTable.php?table_name=$table_name");
        exit();
    } else {
        echo "Invalid request.";
    }
} else {
    die("Primary key not found for the table '$table_name'.");
}
?>