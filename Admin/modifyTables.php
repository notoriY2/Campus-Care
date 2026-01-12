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

$staff_id = $_SESSION['staff_id']; // Get the logged-in staff ID

// Fetch staff details from database
$staffDetailsQuery = "SELECT first_name, last_name, image, role FROM staff WHERE staff_id = ?";
$staffDetailsStmt = $conn->prepare($staffDetailsQuery);
$staffDetailsStmt->bind_param('i', $staff_id);
$staffDetailsStmt->execute();
$staffDetailsResult = $staffDetailsStmt->get_result();
$staffDetails = $staffDetailsResult->fetch_assoc();
$message = ""; // Initialize an empty message variable

// Function to fetch table details
function fetchTableDetails($conn, $table_name) {
    // Query to get column information
    $columns_query = "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY, EXTRA 
                      FROM information_schema.columns 
                      WHERE table_schema = DATABASE() AND table_name = ?";
    
    $stmt = mysqli_prepare($conn, $columns_query);
    mysqli_stmt_bind_param($stmt, 's', $table_name);
    mysqli_stmt_execute($stmt);
    $columns_result = mysqli_stmt_get_result($stmt);

    // Query to get foreign key relationships
    $fk_query = "SELECT kcu.CONSTRAINT_NAME, kcu.COLUMN_NAME, kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME, rc.DELETE_RULE 
                 FROM information_schema.key_column_usage kcu
                 JOIN information_schema.referential_constraints rc
                 ON kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
                 WHERE kcu.table_schema = DATABASE() AND kcu.table_name = ? AND kcu.REFERENCED_TABLE_NAME IS NOT NULL";
    
    $stmt_fk = mysqli_prepare($conn, $fk_query);
    mysqli_stmt_bind_param($stmt_fk, 's', $table_name);
    mysqli_stmt_execute($stmt_fk);
    $fk_result = mysqli_stmt_get_result($stmt_fk);

    // Collect column and relationship data
    $columns = [];
    while ($row = mysqli_fetch_assoc($columns_result)) {
        $columns[] = $row;
    }

    $relationships = [];
    while ($row = mysqli_fetch_assoc($fk_result)) {
        $relationships[] = $row;
    }

    return ['columns' => $columns, 'relationships' => $relationships];
}

$alertStyle = "";
$statusMsg = "";

// Retrieve alert messages from the session
if (isset($_SESSION['alertStyle']) && isset($_SESSION['statusMsg'])) {
    $alertStyle = $_SESSION['alertStyle'];
    $statusMsg = $_SESSION['statusMsg'];

    // Clear alert messages from the session
    unset($_SESSION['alertStyle']);
    unset($_SESSION['statusMsg']);
}

// Handle drop column request
if (isset($_POST['drop_column'])) {
    $column_name = $_POST['column_name'];
    $table_name = $_POST['table_name']; // Fetch the table name from POST data

    // Define protected columns for each table
    $protected_columns = [
        'appointments' => ['appointment_id', 'patient_id', 'appointment_date', 'appointment_time', 'reason', 'status', 'created_at', 'staff_id'],
        'common_treatments' => ['id', 'treatment_name', 'symptoms', 'recommended_action', 'notes'],
        'inventory' => ['item_id', 'item_name', 'quantity', 'reorder_level', 'created_at', 'supplier', 'category'],
        'patients' => ['patient_id', 'student_id', 'staff_id', 'patientAilment', 'created_at'],
        'prescriptions' => ['id', 'patient_id', 'provider_id', 'type', 'medical_condition', 'details', 'date'],
        'referrals' => ['referral_id', 'patient_id', 'referral_date', 'referred_to', 'reason', 'status', 'created_at', 'staff_id'],
        'staff' => ['staff_id', 'staff_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'contact_number', 'email', 'emergency_contact_name', 'emergency_contact_number', 'allergies', 'medical_history', 'username', 'password_hash', 'role', 'image', 'created_at', 'profile'],
        'students' => ['student_id', 'student_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'contact_number', 'email', 'emergency_contact_name', 'emergency_contact_number', 'allergies', 'medical_history', 'username', 'password_hash', 'role', 'image', 'created_at', 'profile'],
        'support_requests' => ['id', 'name', 'email', 'subject', 'message', 'created_at'],
        'treatments' => ['treatment_id', 'appointment_id', 'treatment_date', 'treatment_details', 'provider_id', 'created_at', 'patient_id'],
        'vitals' => ['vital_id', 'patient_id', 'height', 'weight', 'blood_pressure', 'heart_rate', 'temperature', 'recorded_at']
    ];

    try {
        // Check if both table name and column name are provided
        if (empty($table_name) || empty($column_name)) {
            throw new Exception("Both table name and column name must be provided.");
        }

        // Check if the column is protected
        if (isset($protected_columns[$table_name]) && in_array($column_name, $protected_columns[$table_name])) {
            $_SESSION['message'] = "The column '$column_name' in table '$table_name' is essential to the functionality of the system and is protected. It cannot be deleted.";
            header("Location: tables.php?status=protected_error");
            exit();
        }

        // Check if the column exists in the table
        $column_exists_query = "SELECT COUNT(*) as count FROM information_schema.columns WHERE table_name = ? AND column_name = ? AND table_schema = DATABASE()";
        $stmt = $conn->prepare($column_exists_query);
        if (!$stmt) {
            throw new Exception("Failed to prepare statement for checking column existence: " . $conn->error);
        }

        $stmt->bind_param('ss', $table_name, $column_name);
        $stmt->execute();
        $result = $stmt->get_result();
        $column_exists = $result->fetch_assoc()['count'];

        // Inform the user if the column does not exist
        if ($column_exists == 0) {
            $_SESSION['alertStyle'] = "error";
            $_SESSION['statusMsg'] = "Column '$column_name' does not exist in table '$table_name'. Please check the column name.";
            throw new Exception($_SESSION['statusMsg']);
        }

        // Check if the column is part of a foreign key constraint
        $fk_check_query = "SELECT constraint_name FROM information_schema.key_column_usage WHERE table_name = ? AND column_name = ? AND table_schema = DATABASE() AND referenced_table_name IS NOT NULL";
        $stmt = $conn->prepare($fk_check_query);
        if (!$stmt) {
            throw new Exception("Failed to prepare FK check statement: " . $conn->error);
        }

        $stmt->bind_param('ss', $table_name, $column_name);
        $stmt->execute();
        $result = $stmt->get_result();
        $foreign_key = $result->fetch_assoc();

        // Drop the foreign key if it exists
        if ($foreign_key) {
            $constraint_name = $foreign_key['constraint_name'];
            $drop_fk_query = "ALTER TABLE `$table_name` DROP FOREIGN KEY `$constraint_name`";
            if (!mysqli_query($conn, $drop_fk_query)) {
                throw new Exception("Error dropping foreign key '$constraint_name': " . mysqli_error($conn));
            } else {
                $_SESSION['alertStyle'] = "success";
                $_SESSION['statusMsg'] = "Foreign key '$constraint_name' dropped successfully.";
            }
        }

        // Check the current number of columns in the table
        $column_count_query = "SELECT COUNT(*) as count FROM information_schema.columns WHERE table_name = ? AND table_schema = DATABASE()";
        $stmt = $conn->prepare($column_count_query);
        if (!$stmt) {
            throw new Exception("Failed to prepare column count statement: " . $conn->error);
        }

        $stmt->bind_param('s', $table_name);
        $stmt->execute();
        $result = $stmt->get_result();
        $column_count = $result->fetch_assoc()['count'];

        // Drop the entire table if it has only one column left
        if ($column_count <= 1) {
            $drop_table_query = "DROP TABLE `$table_name`";
            if (!mysqli_query($conn, $drop_table_query)) {
                throw new Exception("Error dropping table '$table_name': " . mysqli_error($conn));
            } else {
                $_SESSION['alertStyle'] = "success";
                $_SESSION['statusMsg'] = "Table '$table_name' dropped successfully because it had only one column left.";
            }
        } else {
            // Drop the column if it exists
            $drop_query = "ALTER TABLE `$table_name` DROP COLUMN `$column_name`";
            if (!mysqli_query($conn, $drop_query)) {
                throw new Exception("Error dropping column '$column_name': " . mysqli_error($conn));
            } else {
                $_SESSION['alertStyle'] = "success";
                $_SESSION['statusMsg'] = "Column '$column_name' dropped successfully from table '$table_name'.";
            }
        }
    } catch (Exception $e) {
        // Catch any exception and set error message
        $_SESSION['alertStyle'] = "error";
        $_SESSION['statusMsg'] = "An error occurred: " . $e->getMessage();
    }

    // Display the alert message on the current page
if (isset($_SESSION['statusMsg'])) {
    echo "<p class='{$_SESSION['alertStyle']}'>{$_SESSION['statusMsg']}</p>";
    unset($_SESSION['statusMsg']); // Clear the message after displaying
}
}



// Handle drop foreign key request
if (isset($_POST['drop_fk'])) {
    $constraint_name = mysqli_real_escape_string($conn, $_POST['constraint_name']);
    $table_name = mysqli_real_escape_string($conn, $_POST['table_name']); // Fetch the table name from POST data

    // Define protected tables and their columns
    $protected_columns = [
        'appointments' => ['appointment_id', 'patient_id', 'appointment_date', 'appointment_time', 'reason', 'status', 'created_at', 'staff_id'],
        'common_treatments' => ['id', 'treatment_name', 'symptoms', 'recommended_action', 'notes'],
        'inventory' => ['item_id', 'item_name', 'quantity', 'reorder_level', 'created_at', 'supplier', 'category'],
        'patients' => ['patient_id', 'student_id', 'staff_id', 'patientAilment', 'created_at'],
        'prescriptions' => ['id', 'patient_id', 'provider_id', 'type', 'medical_condition', 'details', 'date'],
        'referrals' => ['referral_id', 'patient_id', 'referral_date', 'referred_to', 'reason', 'status', 'created_at', 'staff_id'],
        'staff' => ['staff_id', 'staff_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'contact_number', 'email', 'emergency_contact_name', 'emergency_contact_number', 'allergies', 'medical_history', 'username', 'password_hash', 'role', 'image', 'created_at', 'profile'],
        'students' => ['student_id', 'student_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'contact_number', 'email', 'emergency_contact_name', 'emergency_contact_number', 'allergies', 'medical_history', 'username', 'password_hash', 'role', 'image', 'created_at', 'profile'],
        'support_requests' => ['id', 'name', 'email', 'subject', 'message', 'created_at'],
        'treatments' => ['treatment_id', 'appointment_id', 'treatment_date', 'treatment_details', 'provider_id', 'created_at', 'patient_id'],
        'vitals' => ['vital_id', 'patient_id', 'height', 'weight', 'blood_pressure', 'heart_rate', 'temperature', 'recorded_at']
    ];

    try {
        if (!empty($table_name) && !empty($constraint_name)) {
            // Check if the foreign key exists in the table
            $constraint_exists_query = "SELECT COUNT(*) as count 
                FROM information_schema.table_constraints 
                WHERE constraint_name = ? AND table_name = ? AND constraint_type = 'FOREIGN KEY' AND table_schema = DATABASE()";
            $stmt = $conn->prepare($constraint_exists_query);

            if (!$stmt) {
                throw new Exception("Failed to prepare the foreign key existence check query: " . $conn->error);
            }

            $stmt->bind_param('ss', $constraint_name, $table_name);
            if (!$stmt->execute()) {
                throw new Exception("Failed to execute the foreign key existence check query: " . $stmt->error);
            }

            $result = $stmt->get_result();
            if (!$result) {
                throw new Exception("Failed to fetch the result of the foreign key existence check: " . $stmt->error);
            }

            $constraint_exists = $result->fetch_assoc()['count'];

            if ($constraint_exists == 0) {
                // Foreign key doesn't exist
                $_SESSION['alertStyle'] = "error";
                $_SESSION['statusMsg'] = "Foreign key '$constraint_name' does not exist in table '$table_name'. Please verify the foreign key name.";
            } else {
                // Check if the foreign key is in a protected table
                if (array_key_exists($table_name, $protected_columns)) {
                    $_SESSION['alertStyle'] = "error";
                    $_SESSION['statusMsg'] = "Cannot drop foreign key '$constraint_name' from protected table '$table_name'.";
                } else {
                    // Drop the foreign key
                    $drop_fk_query = "ALTER TABLE `$table_name` DROP FOREIGN KEY `$constraint_name`";
                    if (mysqli_query($conn, $drop_fk_query)) {
                        // Success
                        $_SESSION['alertStyle'] = "success";
                        $_SESSION['statusMsg'] = "Foreign key '$constraint_name' was dropped successfully from table '$table_name'.";
                    } else {
                        // Foreign key drop error
                        throw new Exception("Error dropping foreign key '$constraint_name' from table '$table_name': " . mysqli_error($conn));
                    }
                }
            }
        } else {
            // Missing table or constraint name
            $_SESSION['alertStyle'] = "error";
            $_SESSION['statusMsg'] = "Table name or constraint name is missing. Please provide both values.";
        }
    } catch (Exception $e) {
        // Detailed exception handling
        $_SESSION['alertStyle'] = "error";
        $_SESSION['statusMsg'] = "An error occurred: " . $e->getMessage();
    }

    // Redirect back to the modifyTables.php page with the table name
    header("Location: modifyTables.php?table=" . urlencode($table_name));
    exit();
}


// Handle adding a new column
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['columns'])) {
    $table_name = mysqli_real_escape_string($conn, $_POST['table_name']);
    $column = $_POST['columns'][1]; // Access the first column directly

    try {
        // Check if required attributes are present
        if (empty($column['name']) || empty($column['type'])) {
            throw new Exception("Column name and type are required.");
        }

        $column_name = mysqli_real_escape_string($conn, $column['name']);
        $column_type = mysqli_real_escape_string($conn, $column['type']);
        $column_size = isset($column['size']) && !empty($column['size']) ? "({$column['size']})" : "";

        // Access other attributes with correct variable names
        $auto_increment = isset($column['auto_increment']) && $column['auto_increment'] ? " AUTO_INCREMENT" : "";
        $primary_key = isset($column['primary_key']) && $column['primary_key'] ? " PRIMARY KEY" : "";
        $not_null = isset($column['not_null']) && $column['not_null'] ? " NOT NULL" : "";
        $unique = isset($column['unique']) && $column['unique'] ? " UNIQUE" : "";
        $default_value = isset($column['default']) && !empty($column['default']) ? " DEFAULT '" . mysqli_real_escape_string($conn, $column['default']) . "'" : "";
        $current_timestamp = isset($column['current_timestamp']) && $column['current_timestamp'] ? " DEFAULT CURRENT_TIMESTAMP" : "";

        // Construct the ALTER TABLE query with all attributes
        $add_column_query = "ALTER TABLE `$table_name` ADD COLUMN `$column_name` $column_type$column_size$auto_increment$primary_key$not_null$unique$default_value$current_timestamp";

        // Execute the query to add the column
        if (mysqli_query($conn, $add_column_query)) {
            // Set success message
            $_SESSION['alertStyle'] = "success";
            $_SESSION['statusMsg'] = "Column '$column_name' added successfully to '$table_name'.";
        } else {
            // Set error message with specific details
            throw new Exception("Error adding column: " . mysqli_error($conn));
        }
    } catch (Exception $e) {
        // Catch any exception and set error message
        $_SESSION['alertStyle'] = "error";
        $_SESSION['statusMsg'] = "An error occurred: " . $e->getMessage();
    }

    // Redirect back to the modifyTables.php page with the table name
    header("Location: modifyTables.php?table=" . urlencode($table_name));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['relationships'])) {
    $table_name = mysqli_real_escape_string($conn, $_POST['table_name']);
    $message = "";
    $success_count = 0; // To count successful foreign key additions

    foreach ($_POST['relationships'] as $index => $relationship) {
        // Check if required fields are provided
        if (!empty($relationship['fk_column']) && !empty($relationship['ref_table']) && !empty($relationship['ref_column'])) {
            $fk_column = mysqli_real_escape_string($conn, $relationship['fk_column']);
            $ref_table = mysqli_real_escape_string($conn, $relationship['ref_table']);
            $ref_column = mysqli_real_escape_string($conn, $relationship['ref_column']);
            $on_delete = isset($relationship['on_delete']) ? "ON DELETE " . mysqli_real_escape_string($conn, $relationship['on_delete']) : "";

            try {
                // Check if reference table exists
                $check_ref_table_query = "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '$ref_table'";
                $result = mysqli_query($conn, $check_ref_table_query);
                if (!$result || mysqli_fetch_row($result)[0] == 0) {
                    $message .= "Reference table '$ref_table' does not exist.<br>";
                    continue;
                }

                // Check if reference column exists
                $check_ref_column_query = "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = '$ref_table' AND column_name = '$ref_column'";
                $result = mysqli_query($conn, $check_ref_column_query);
                if (!$result || mysqli_fetch_row($result)[0] == 0) {
                    $message .= "Reference column '$ref_column' in table '$ref_table' does not exist.<br>";
                    continue;
                }

                // Add the foreign key
                $add_fk_query = "ALTER TABLE `$table_name` ADD FOREIGN KEY (`$fk_column`) REFERENCES `$ref_table`(`$ref_column`) $on_delete";
                if (!mysqli_query($conn, $add_fk_query)) {
                    throw new Exception("Error adding foreign key on column '$fk_column': " . mysqli_error($conn));
                } else {
                    $message .= "Foreign key added on column '$fk_column'.<br>";
                    $success_count++;
                }
            } catch (Exception $e) {
                $message .= $e->getMessage() . "<br>";
            }
        } else {
            $message .= "Foreign key column, reference table, and reference column must not be empty.<br>";
        }
    }

    // Set session messages for redirect
    if ($success_count > 0) {
        $_SESSION['alertStyle'] = "success";
        $_SESSION['statusMsg'] = $message;
    } else {
        $_SESSION['alertStyle'] = "error";
        $_SESSION['statusMsg'] = "No foreign keys were added. " . $message;
    }

    // Redirect back to modifyTables.php with the table name
    header("Location: modifyTables.php?table=" . urlencode($table_name));
    exit();
}


// Define protected columns for the specific tables
$protected_columns = [
    'appointments' => ['appointment_id', 'patient_id', 'appointment_date', 'appointment_time', 'reason', 'status', 'created_at', 'staff_id'],
    'common_treatments' => ['id', 'treatment_name', 'symptoms', 'recommended_action', 'notes'],
    'inventory' => ['item_id', 'item_name', 'quantity', 'reorder_level', 'created_at', 'supplier', 'category'],
    'patients' => ['patient_id', 'student_id', 'staff_id', 'patientAilment', 'created_at'],
    'prescriptions' => ['id', 'patient_id', 'provider_id', 'type', 'medical_condition', 'details', 'date'],
    'referrals' => ['referral_id', 'patient_id', 'referral_date', 'referred_to', 'reason', 'status', 'created_at', 'staff_id'],
    'staff' => ['staff_id', 'staff_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'contact_number', 'email', 'emergency_contact_name', 'emergency_contact_number', 'allergies', 'medical_history', 'username', 'password_hash', 'role', 'image', 'created_at', 'profile'],
    'students' => ['student_id', 'student_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'contact_number', 'email', 'emergency_contact_name', 'emergency_contact_number', 'allergies', 'medical_history', 'username', 'password_hash', 'role', 'image', 'created_at', 'profile'],
    'support_requests' => ['id', 'name', 'email', 'subject', 'message', 'created_at'],
    'treatments' => ['treatment_id', 'appointment_id', 'treatment_date', 'treatment_details', 'provider_id', 'created_at', 'patient_id'],
    'vitals' => ['vital_id', 'patient_id', 'height', 'weight', 'blood_pressure', 'heart_rate', 'temperature', 'recorded_at']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['column_name'], $_POST['column_type'])) {
    // Fetch the table name and old column name from POST data
    $table_name = mysqli_real_escape_string($conn, $_POST['table_name']);
    $old_column_name = mysqli_real_escape_string($conn, $_POST['old_column_name']);
    $column_name = mysqli_real_escape_string($conn, $_POST['column_name']);
    $column_type = mysqli_real_escape_string($conn, $_POST['column_type']);
    $is_nullable = $_POST['is_nullable'] === 'YES' ? 'NULL' : 'NOT NULL';
    $column_default = !empty($_POST['column_default']) ? "DEFAULT '" . mysqli_real_escape_string($conn, $_POST['column_default']) . "'" : "";
    $column_key = mysqli_real_escape_string($conn, $_POST['column_key']);
    $extra = mysqli_real_escape_string($conn, $_POST['extra']);

    // Validate inputs
    if (empty($table_name) || empty($old_column_name) || empty($column_name) || empty($column_type)) {
        $_SESSION['alertStyle'] = "error";
        $_SESSION['statusMsg'] = "Error: Table name, old column name, new column name, and column type are required.";
        header("Location: modifyTables.php?table=" . urlencode($table_name));
        exit();
    }

    // Check if the column is protected
    if (array_key_exists($table_name, $protected_columns) && in_array($old_column_name, $protected_columns[$table_name])) {
        $_SESSION['alertStyle'] = "error";
        $_SESSION['statusMsg'] = "Error: Column '$old_column_name' in table '$table_name' cannot be edited as it is protected.";
        header("Location: modifyTables.php?table=" . urlencode($table_name));
        exit();
    }

    try {
        // Check if the table exists
        $check_table_query = "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '$table_name'";
        $table_exists_result = mysqli_query($conn, $check_table_query);
        
        if (!$table_exists_result || mysqli_fetch_row($table_exists_result)[0] == 0) {
            throw new Exception("Table '$table_name' does not exist.");
        }

        // Check if the old column exists
        $check_column_query = "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = '$table_name' AND column_name = '$old_column_name'";
        $column_exists_result = mysqli_query($conn, $check_column_query);
        
        if (!$column_exists_result || mysqli_fetch_row($column_exists_result)[0] == 0) {
            throw new Exception("Column '$old_column_name' does not exist in table '$table_name'.");
        }

        // Construct the ALTER TABLE query
        $alter_query = "ALTER TABLE `$table_name` CHANGE `$old_column_name` `$column_name` $column_type $is_nullable $column_default $extra";

        // Execute the query
        if (mysqli_query($conn, $alter_query)) {
            // Set success message in session
            $_SESSION['alertStyle'] = "success";
            $_SESSION['statusMsg'] = "Column '$old_column_name' updated successfully to '$column_name' in table '$table_name'.";
        } else {
            throw new Exception("Error updating column: " . mysqli_error($conn));
        }
    } catch (Exception $e) {
        // Set error message in session with exception message
        $_SESSION['alertStyle'] = "error";
        $_SESSION['statusMsg'] = "An error occurred: " . $e->getMessage();
    }

    // Redirect back to the modifyTables.php page with the table name
    header("Location: modifyTables.php?table=" . urlencode($table_name));
    exit();
}

// Fetch all tables from the current database
$tables_query = "SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()";
$tables_result = mysqli_query($conn, $tables_query);

if (!$tables_result) {
    // Handle query error
    echo "Error fetching tables: " . mysqli_error($conn);
    exit();
}

// Check if the table name is passed via GET or POST
if (isset($_GET['table'])) {
    $table_name = mysqli_real_escape_string($conn, $_GET['table']);
    $table_details = fetchTableDetails($conn, $table_name);
} else {
    $table_name = ""; // Default value
    $table_details = ['columns' => [], 'relationships' => []];
}

// Get the table name from the query parameter
$table_name = isset($_GET['table']) ? mysqli_real_escape_string($conn, $_GET['table']) : '';

if ($table_name) {
    $table_details = fetchTableDetails($conn, $table_name);
    $columns = $table_details['columns'];
    $relationships = $table_details['relationships'];
} else {
    // Handle the case where no table is selected
    $columns = [];
    $relationships = [];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" type="CampusCare-icon" href="../images/2.png">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <title>CampusCare</title>
  
</head>

<body>

    <div class="container">
        <!-- Sidebar Section -->
<aside>
    <div class="toggle">
        <div class="logo">
            <img src="../images/2.png">
            <h2>Campus<span class="danger">Care</span></h2>
        </div>
        <div class="close" id="close-btn">
            <span class="material-icons-sharp">close</span>
        </div>
    </div>

    <div class="sidebar">
        <!-- Dashboard -->
        <a href="Admin.php">
            <span class="material-icons-sharp">dashboard</span>
            <h3>Dashboard</h3>
        </a>

        <!-- Patient Management -->
<div class="menu-item">
    <a href="" class="menu-link">
        <span class="material-icons-sharp">person_outline</span>
        <h3>Patient Management</h3>
    </a>
    <div class="submenu">
        <a href="managePatient.php">View Patients</a>
        <a href="patient.php">Add New Patient</a>
    </div>
</div>

        <!-- Appointments -->
<a href="appointment.php">
    <span class="material-icons-sharp">calendar_today</span>
    <h3>Appointments</h3>
</a>

        <!-- Medical Records -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">folder_shared</span>
                <h3>Medical Records</h3>
            </a>
            <div class="submenu">
                <a href="viewPatientHistory.php">Patient History</a>
                <a href="viewTreatmentLogs.php">Treatment Logs</a>
            </div>
        </div>

        <!-- Treatment & Services -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">healing</span>
                <h3>Treatment & Services</h3>
            </a>
            <div class="submenu">
                <a href="newTreatment.php">New Treatment</a>
                <a href="commonTreatments.php">Common Treatments</a>
            </div>
        </div>

        <!-- Referrals -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">swap_horiz</span>
                <h3>Referrals</h3>
            </a>
            <div class="submenu">
                <a href="newReferral.php">New Referral</a>
                <a href="referralsHistory.php">Referral History</a>
            </div>
        </div>

        <!-- Reports -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">assessment</span>
                <h3>Reports</h3>
            </a>
            <div class="submenu">
                <a href="inventoryReports.php">Inventory Reports</a>
                <a href="referralReports.php">Referral Reports</a>
            </div>
        </div>

        <!-- Inventory Management -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">inventory</span>
                <h3>Inventory Management</h3>
            </a>
            <div class="submenu">
                <a href="viewInventory.php">View Inventory</a>
                <a href="updateInventory.php">Update Inventory</a>
            </div>
        </div>

        <!-- Settings -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">settings</span>
                <h3>Settings</h3>
            </a>
            <div class="submenu">
                <a href="userManagement.php">User Management</a>
                <a href="dataBackup.php">Data Backup</a>
            </div>
        </div>

        <!-- Database Management -->
        <div class="menu-item active">
            <a href="#" class="menu-link active">
                <span class="material-icons-sharp">storage</span>
                <h3>Database Management</h3>
            </a>
            <div class="submenu">
                <a href="createTable.php">Create Table</a>
                <a href="tables.php">Delete Table</a>
                <a href="tables2.php" class="active">Modify Table</a>
            </div>
        </div>

        <!-- Help & Support -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">help_outline</span>
                <h3>Help & Support</h3>
            </a>
            <div class="submenu">
                <a href="userGuide.php">User Guide</a>
                <a href="contactSupport.php">Contact Support</a>
            </div>
        </div>

        <!-- Logout -->
        <a href="../php/logout.php">
            <span class="material-icons-sharp">logout</span>
            <h3>Logout</h3>
        </a>
    </div>
</aside>
<!-- End of Sidebar Section -->

        <!-- Main Content -->
        <main>
            <div class="nav">
                <button id="menu-btn">
                    <span class="material-icons-sharp">
                        menu
                    </span>
                </button>
                <div class="dark-mode"  id="darkModeToggle">
                    <span class="material-icons-sharp light-icon active">
                        light_mode
                    </span>
                    <span class="material-icons-sharp dark-icon">
                        dark_mode
                    </span>
                </div>

                <div class="profile">
                    <div class="info">
                        <p>Hey, <b><?php echo htmlspecialchars($staffDetails['first_name']) . ' ' . htmlspecialchars($staffDetails['last_name']); ?></b></p>
                        <small class="text-muted"><?php echo htmlspecialchars($staffDetails['role']); ?></small>
                    </div>
                    <div class="profile-photo">
                    <img src="../<?php echo htmlspecialchars($staffDetails['image']); ?>" alt="Profile Image">
                    </div>
                </div>

            </div>
            <!-- End of Nav --> 
<h1>Modify Table: <?php echo htmlspecialchars($table_name); ?></h1>

<!-- Column Display and Drop -->
<div class="recent-patients">
<!-- Alert message display --> 
<?php if (!empty($statusMsg)) : ?>
    <div class="alert <?= $alertStyle; ?>">
        <?= $statusMsg; ?>
    </div>
<?php endif; ?>
    <table id="columnsTable" class="display">
    <thead>
        <tr>
            <th>#</th>
            <th>Column Name</th>
            <th>Type</th>
            <th>Nullable</th>
            <th>Default</th>
            <th>Key</th>
            <th>Extra</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php
    if (!empty($table_details['columns'])) {
        $counter = 1;
        foreach ($table_details['columns'] as $column) {
            echo "<tr>
                <td>{$counter}</td>
                <td>" . htmlspecialchars($column['COLUMN_NAME'] ?? '') . "</td>
                <td>" . htmlspecialchars($column['COLUMN_TYPE'] ?? '') . "</td>
                <td>" . htmlspecialchars($column['IS_NULLABLE'] ?? '') . "</td>
                <td>" . htmlspecialchars($column['COLUMN_DEFAULT'] ?? '') . "</td>
                <td>" . htmlspecialchars($column['COLUMN_KEY'] ?? '') . "</td>
                <td>" . htmlspecialchars($column['EXTRA'] ?? '') . "</td>
                <td>
                    <form method='POST' style='display: inline;'>
                        <input type='hidden' name='table_name' value='" . htmlspecialchars($table_name) . "'> <!-- Pass the table name -->
                        <input type='hidden' name='column_name' value='" . htmlspecialchars($column['COLUMN_NAME'] ?? '') . "'>

                        <!-- Button to trigger edit, passing column details -->
                        <button type='button' name='edit_column' style='background: none; border: none; cursor: pointer;' 
                            onclick='updateColumn(event)' 
                            data-column-name='" . htmlspecialchars($column['COLUMN_NAME'] ?? '') . "'
                            data-column-type='" . htmlspecialchars($column['COLUMN_TYPE'] ?? '') . "'
                            data-is-nullable='" . htmlspecialchars($column['IS_NULLABLE'] ?? '') . "'
                            data-column-default='" . htmlspecialchars($column['COLUMN_DEFAULT'] ?? '') . "'
                            data-column-key='" . htmlspecialchars($column['COLUMN_KEY'] ?? '') . "'
                            data-extra='" . htmlspecialchars($column['EXTRA'] ?? '') . "'
                        >
                            <span class='material-icons-sharp edit-icon' style='color: green;'>edit</span>
                        </button>
                    </form>

                    <form method='POST' style='display: inline;'>
                        <input type='hidden' name='table_name' value='" . htmlspecialchars($table_name) . "'> <!-- Pass the table name -->
                        <input type='hidden' name='column_name' value='" . htmlspecialchars($column['COLUMN_NAME'] ?? '') . "'>
                        <button type='submit' name='drop_column' style='background: none; border: none; cursor: pointer;'>
                            <span class='material-icons-sharp delete-icon' style='color: red;'>delete</span>
                        </button>
                    </form>
                </td>
            </tr>";
            $counter++;
        }
    } else {
        echo "<tr><td colspan='8'>No columns found for the selected table.</td></tr>"; // Adjusted colspan to match the number of columns
    }
    ?>
    </tbody> 
</table>

  
    <div class="form-container" id="updateColumnForm" style="display:none; padding: var(--card-padding); box-shadow: var(--box-shadow); border-radius: var(--card-border-radius);">
    <!-- Add id="updateColumnForm" to the form to target it in JavaScript -->
<form method="POST">
    <input type="hidden" name="table_name" value="<?php echo htmlspecialchars($table_name); ?>">
    <input type="hidden" name="old_column_name" id="old_column_name"> <!-- Old column name -->

    <!-- Fields for editing the column -->
    <label for="column-name">Column Name:</label>
    <input type="text" id="column-name" name="column_name" required>
    
    <label for="column-type">Data Type:</label>
    <input type="text" id="column-type" name="column_type" required>
    
    <label for="is-nullable">Is Nullable:</label>
    <select id="is-nullable" name="is_nullable">
        <option value="YES">Yes</option>
        <option value="NO">No</option>
    </select>
    
    <label for="column-default">Default Value:</label>
    <input type="text" id="column-default" name="column_default">
    
    <label for="column-key">Key:</label>
    <input type="text" id="column-key" name="column_key">

    <label for="extra">Extra:</label>
    <input type="text" id="extra" name="extra">

    <button type="submit" class="submit-btn" style="background-color: green; color: white;">Save Changes</button>
</form>

            </div>

    <div class="form-container"  id="addColumnForm" style="display:none; padding: var(--card-padding); box-shadow: var(--box-shadow); border-radius: var(--card-border-radius);">
            <form action="modifyTables.php" method="post" id="add-column-form">
            <input type="hidden" name="table_name" value="<?php echo htmlspecialchars($table_name); ?>"> <!-- Pass the table name -->
        <!-- Columns Section -->
    <div id="columns-container">
        <h2>Define Columns</h2>
        <div class="column-entry" id="column-entry-1">
            <label for="column-name-1">Column Name:</label>
            <input type="text" id="column-name-1" name="columns[1][name]" placeholder="Column name" required>

            <label for="column-type-1">Data Type:</label>
            <select id="column-type-1" name="columns[1][type]" required>
                <!-- Most common data types -->
    <option value="INT">INT</option>
    <option value="VARCHAR">VARCHAR</option>
    <option value="TEXT">TEXT</option>
    <option value="DATE">DATE</option>
    <option value="DATETIME">DATETIME</option>
    <option value="DECIMAL">DECIMAL</option>
    <option value="BOOLEAN">BOOLEAN</option>
    <option value="TIMESTAMP">TIMESTAMP</option>
    
    <!-- Date and Time Data Types -->
    <option value="TIME">TIME</option>
    <option value="YEAR">YEAR</option>
    
    <!-- Numeric Data Types -->
    <option value="TINYINT">TINYINT</option>
    <option value="SMALLINT">SMALLINT</option>
    <option value="MEDIUMINT">MEDIUMINT</option>
    <option value="BIGINT">BIGINT</option>
    <option value="FLOAT">FLOAT</option>
    <option value="DOUBLE">DOUBLE</option>
    <option value="BIT">BIT</option>
    
    <!-- String (Character) Data Types -->
    <option value="CHAR">CHAR</option>
    <option value="TINYTEXT">TINYTEXT</option>
    <option value="MEDIUMTEXT">MEDIUMTEXT</option>
    <option value="LONGTEXT">LONGTEXT</option>
    <option value="BINARY">BINARY</option>
    <option value="VARBINARY">VARBINARY</option>
    <option value="BLOB">BLOB</option>
    <option value="TINYBLOB">TINYBLOB</option>
    <option value="MEDIUMBLOB">MEDIUMBLOB</option>
    <option value="LONGBLOB">LONGBLOB</option>
    <option value="ENUM">ENUM</option>
    <option value="SET">SET</option>

    <!-- Other Data Types -->
    <option value="JSON">JSON</option>
    <option value="GEOMETRY">GEOMETRY</option>
    <option value="POINT">POINT</option>
    <option value="LINESTRING">LINESTRING</option>
    <option value="POLYGON">POLYGON</option>
    <option value="UUID">UUID</option>
            </select>

            <label for="column-size-1">Size (Optional):</label>
            <input type="number" id="column-size-1" name="columns[1][size]" placeholder="Size (e.g. 255)">

            <label for="auto-increment-1">Auto Increment:</label>
            <input type="checkbox" id="auto-increment-1" name="columns[1][auto_increment]" value="1">

            <label for="primary-key-1">Primary Key:</label>
            <input type="checkbox" id="primary-key-1" name="columns[1][primary_key]" value="1">

            <label for="not-null-1">Not Null:</label>
            <input type="checkbox" id="not-null-1" name="columns[1][not_null]" value="1">

            <label for="unique-1">Unique:</label>
            <input type="checkbox" id="unique-1" name="columns[1][unique]" value="1">

            <label for="default-value-1">Default Value:</label>
            <input type="text" id="default-value-1" name="columns[1][default]" placeholder="Default value (optional)">

            <label for="current-timestamp-1">Use Current Timestamp:</label>
            <input type="checkbox" id="current-timestamp-1" name="columns[1][current_timestamp]" value="1">
        </div>
    </div>

        <!-- Submit Button -->
        <div class="form-group">
            <button type="submit" class="submit-btn" style="background-color: green; color: white;">Save</button>
        </div>
    </form>
            </div>
    <button class="add-button" onclick="addColumn()">+ Add Column</button>
</div>

<!-- Foreign Key Constraints Display and Drop -->
<h1>Foreign Key Constraints</h1>
<div class="recent-patients">
    <table>
        <thead>
            <tr>
                <th>Actions</th>
                <th>Constraint Name</th>
                <th>Column</th>
                <th>Referenced Table</th>
                <th>Referenced Column</th>
                <th>On Delete</th>
            </tr>
        </thead>
        <tbody>
        <?php
        if (!empty($table_details['relationships'])) {
            foreach ($table_details['relationships'] as $fk) {
                echo "<tr>
                        <td>
                            <form method='POST'>
                                <input type='hidden' name='table_name' value='" . htmlspecialchars($table_name) . "'> <!-- Pass the table name -->
                                <input type='hidden' name='constraint_name' value='" . htmlspecialchars($fk['CONSTRAINT_NAME']) . "'>
                                <button type='submit' name='drop_fk' style='background: none; border: none; cursor: pointer;'>
            <span class='material-icons-sharp delete-icon' style='color: red;'>delete</span>
        </button>
                            </form>
                        </td>
                        <td>" . htmlspecialchars($fk['CONSTRAINT_NAME']) . "</td>
                        <td>" . htmlspecialchars($fk['COLUMN_NAME']) . "</td>
                        <td>" . htmlspecialchars($fk['REFERENCED_TABLE_NAME']) . "</td>
                        <td>" . htmlspecialchars($fk['REFERENCED_COLUMN_NAME']) . "</td>
                        <td>" . htmlspecialchars($fk['DELETE_RULE']) . "</td>
                    </tr>";
            }
        } else {
            echo "<tr><td colspan='6'>No foreign keys found for the selected table.</td></tr>";
        }
        ?>
        </tbody>
    </table>
    <div class="form-container"  id="addForeignKey" style="display:none; padding: var(--card-padding); box-shadow: var(--box-shadow); border-radius: var(--card-border-radius);">
            <form action="modifyTables.php" method="post" id="add-foreign-key">
            <input type="hidden" name="table_name" value="<?php echo htmlspecialchars($table_name); ?>"> <!-- Pass the table name -->

        <!-- Relationships Section -->
        <div id="relationships-container">
            <h2>Define Relationships</h2>
            <div class="relationship-entry">
            <input type="hidden" name="table_name" value="<?php echo htmlspecialchars($table_name); ?>"> <!-- Pass the table name -->

            <label for="foreign-key-column">Select Foreign Key Column:</label>
<select name="relationships[1][fk_column]" id="foreign-key-column" required>
    <option value="">Select a column</option>
    <?php foreach ($columns as $column): ?>
        <option value="<?php echo htmlspecialchars($column['COLUMN_NAME']); ?>">
            <?php echo htmlspecialchars($column['COLUMN_NAME']); ?> 
        </option>
    <?php endforeach; ?>
</select>

<label for="reference-table-1">References Table:</label>
<select id="reference-table-1" name="relationships[1][ref_table]" onchange="fetchColumns()">
    <option value="">Select a table</option>
    <?php
    // Fetch all tables from the current database
    $tables_query = "SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()";
    $tables_result = mysqli_query($conn, $tables_query);

    while ($row = mysqli_fetch_assoc($tables_result)) {
        $table_name = htmlspecialchars($row['table_name']);
        echo "<option value=\"$table_name\">$table_name</option>";
    }
    ?>
</select>

<label for="reference-column-1">References Column:</label>
<select id="reference-column-1" name="relationships[1][ref_column]" disabled>
    <option value="">Select a column</option>
</select>

                <label for="on-delete-1">On Delete Action:</label>
    <select id="on-delete-1" name="relationships[1][on_delete]" required>
            <option value="CASCADE">CASCADE</option>
            <option value="SET NULL">SET NULL</option>
            <option value="RESTRICT">RESTRICT</option>
            <option value="NO ACTION">NO ACTION</option>
    </select>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="form-group">
            <button type="submit" class="submit-btn" style="background-color: green; color: white;">Save</button>
        </div>
    </form>
            </div>
    <button class="add-button" onclick="addConstraint()">+ Add Constraint</button>
</div>
                      
            </div>
            <script>
                function updateColumn(event) {
    event.preventDefault();  // Prevent default button behavior

    // Get the clicked button and its data attributes
    const button = event.currentTarget;

    // Get the hidden form fields or any form element by its ID
    const form = document.getElementById('updateColumnForm');

    // Set form values based on the data attributes of the button
    form.querySelector('#old_column_name').value = button.getAttribute('data-column-name');
    form.querySelector('#column-name').value = button.getAttribute('data-column-name');
    form.querySelector('#column-type').value = button.getAttribute('data-column-type');
    form.querySelector('#is-nullable').value = button.getAttribute('data-is-nullable');
    form.querySelector('#column-default').value = button.getAttribute('data-column-default');
    form.querySelector('#column-key').value = button.getAttribute('data-column-key');
    form.querySelector('#extra').value = button.getAttribute('data-extra');

    // Show the form (if it's hidden)
    form.style.display = 'block';
}
                function addColumn() {
    const form = document.getElementById('addColumnForm');
    form.style.display = 'block'; // Show the form
}


function addConstraint() {
    const form = document.getElementById('addForeignKey');
    form.style.display = 'block'; // Show the form
}

document.addEventListener('DOMContentLoaded', function () {
        const alertElement = document.querySelector('.alert');

        if (alertElement) {
            setTimeout(function () {
                alertElement.style.opacity = '0';
                setTimeout(function () {
                    alertElement.style.display = 'none';
                }, 600);
            }, 5000);
        }
    });

    function fetchColumns() {
    var tableName = document.getElementById('reference-table-1').value;
    var columnDropdown = document.getElementById('reference-column-1');
    
    // Clear previous options
    columnDropdown.innerHTML = '<option value="">Select a column</option>';
    columnDropdown.disabled = true; // Disable until we fetch columns

    if (tableName) {
        // Create an AJAX request
        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'fetch_columns.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                // Parse the response
                var columns = JSON.parse(xhr.responseText);
                
                // Populate the column dropdown
                columns.forEach(function(column) {
                    var option = document.createElement('option');
                    option.value = column;
                    option.textContent = column;
                    columnDropdown.appendChild(option);
                });
                columnDropdown.disabled = false; // Enable the dropdown
            }
        };
        xhr.send('table_name=' + encodeURIComponent(tableName));
    }
}

</script>
    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
</body>

</html>