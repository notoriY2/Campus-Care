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

// Define the essential tables that should not be deleted
$protected_tables = ['appointments', 'common_treatments', 'inventory', 'patients', 'prescriptions', 'referrals', 'staff', 'students', 'support_requests', 'treatments', 'vitals'];

// Check if table_name parameter is provided
if (isset($_GET['table_name'])) {
    $table_name = mysqli_real_escape_string($conn, $_GET['table_name']);

    // Check if the table is protected
    if (in_array($table_name, $protected_tables)) {
        // Set an error message for protected tables
        $_SESSION['message'] = "The table '$table_name' is essential to the functionality of the system and is protected. It cannot be deleted.";
        header("Location: tables.php?status=protected_error");
        exit();
    }

    // Start a transaction
    mysqli_begin_transaction($conn);

    try {
        // Remove foreign key constraints
        $constraints_query = "SELECT constraint_name FROM information_schema.key_column_usage 
                              WHERE table_schema = '$dbname' AND table_name = '$table_name' 
                              AND referenced_table_name IS NOT NULL";
        $constraints_result = mysqli_query($conn, $constraints_query);
        
        while ($constraint_row = mysqli_fetch_assoc($constraints_result)) {
            $constraint_name = $constraint_row['constraint_name'];
            $drop_fk_query = "ALTER TABLE `$table_name` DROP FOREIGN KEY `$constraint_name`";
            mysqli_query($conn, $drop_fk_query);
        }

        // Drop all indexes
        $indexes_query = "SHOW INDEX FROM `$table_name` WHERE Key_name != 'PRIMARY'";
        $indexes_result = mysqli_query($conn, $indexes_query);
        
        while ($index_row = mysqli_fetch_assoc($indexes_result)) {
            $index_name = $index_row['Key_name'];
            $drop_index_query = "ALTER TABLE `$table_name` DROP INDEX `$index_name`";
            mysqli_query($conn, $drop_index_query);
        }

        // Delete all data from the table
        $delete_data_query = "DELETE FROM `$table_name`";
        mysqli_query($conn, $delete_data_query);

        // Drop the table
        $drop_table_query = "DROP TABLE `$table_name`";
        mysqli_query($conn, $drop_table_query);

        // Commit the transaction
        mysqli_commit($conn);

        // Redirect with success message
        $_SESSION['message'] = 'Table deleted successfully.';
        header("Location: tables.php?status=success");
        exit();
    } catch (Exception $e) {
        // Rollback the transaction on error
        mysqli_rollback($conn);
        $_SESSION['message'] = 'Error occurred. Table not deleted.';
        header("Location: tables.php?status=error");
        exit();
    }
} else {
    // Redirect if no table_name parameter is provided
    $_SESSION['message'] = 'No table specified for deletion.';
    header("Location: tables.php?status=error");
    exit();
}
?>
