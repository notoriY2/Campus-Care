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

$message = ""; // Initialize an empty message variable

$staff_id = $_SESSION['staff_id']; // Get the logged-in staff ID

// Fetch staff details from database
$staffDetailsQuery = "SELECT first_name, last_name, image, role FROM staff WHERE staff_id = ?";
$staffDetailsStmt = $conn->prepare($staffDetailsQuery);
$staffDetailsStmt->bind_param('i', $staff_id);
$staffDetailsStmt->execute();
$staffDetailsResult = $staffDetailsStmt->get_result();
$staffDetails = $staffDetailsResult->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $table_name = mysqli_real_escape_string($conn, $_POST['table_name']);
    $columns = $_POST['columns'];
    $relationships = $_POST['relationships'] ?? []; // Handle relationships as optional

    // Start building the SQL query
    $create_table_query = "CREATE TABLE `$table_name` (";

    // Add columns to the query
    $column_definitions = [];
    foreach ($columns as $index => $column) {
        $name = mysqli_real_escape_string($conn, $column['name']);
        $type = mysqli_real_escape_string($conn, $column['type']);
        $size = isset($column['size']) && $column['size'] ? "({$column['size']})" : "";
        
        $auto_increment = isset($column['auto_increment']) && $column['auto_increment'] ? " AUTO_INCREMENT" : "";
        $primary_key = isset($column['primary_key']) && $column['primary_key'] ? " PRIMARY KEY" : "";
        $not_null = isset($column['not_null']) && $column['not_null'] ? " NOT NULL" : "";
        $unique = isset($column['unique']) && $column['unique'] ? " UNIQUE" : "";
        $default_value = isset($column['default']) && !empty($column['default']) ? " DEFAULT '" . mysqli_real_escape_string($conn, $column['default']) . "'" : "";
        $current_timestamp = isset($column['current_timestamp']) && $column['current_timestamp'] ? " DEFAULT CURRENT_TIMESTAMP" : "";

        // Build column definition
        $column_def = "`$name` $type$size$auto_increment$not_null$unique$default_value$current_timestamp$primary_key";
        
        // Append to column definitions
        $column_definitions[] = $column_def;
    }    
    $create_table_query .= implode(", ", $column_definitions);

    // Add relationships (foreign keys) to the query
    if (!empty($relationships)) {
        foreach ($relationships as $index => $relationship) {
            if (!empty($relationship['fk_column']) && !empty($relationship['ref_table']) && !empty($relationship['ref_column'])) {
                $fk_column = mysqli_real_escape_string($conn, $relationship['fk_column']);
                $ref_table = mysqli_real_escape_string($conn, $relationship['ref_table']);
                $ref_column = mysqli_real_escape_string($conn, $relationship['ref_column']);
                
                // Check if reference table and column exist
                $check_ref_table_query = "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '$ref_table'";
                $result = mysqli_query($conn, $check_ref_table_query);
                if (mysqli_fetch_row($result)[0] == 0) {
                    $message .= "Reference table '$ref_table' does not exist.<br>";
                    continue;
                }

                $check_ref_column_query = "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = '$ref_table' AND column_name = '$ref_column'";
                $result = mysqli_query($conn, $check_ref_column_query);
                if (mysqli_fetch_row($result)[0] == 0) {
                    $message .= "Reference column '$ref_column' in table '$ref_table' does not exist.<br>";
                    continue;
                }

                $on_delete = mysqli_real_escape_string($conn, $relationship['on_delete']);
                $create_table_query .= ", FOREIGN KEY (`$fk_column`) REFERENCES `$ref_table`(`$ref_column`) ON DELETE $on_delete";
            }
        }
    }

    // Close the query
    $create_table_query .= ");";

    // Execute the query
    try {
        if (mysqli_query($conn, $create_table_query)) {
            $message = "Table '$table_name' created successfully.";
        } else {
            throw new Exception("Error creating table: " . mysqli_error($conn));
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
    }
}

// Fetch all tables from the current database
$tables_query = "SELECT table_name FROM information_schema.tables WHERE table_schema = '$dbname'";
$tables_result = mysqli_query($conn, $tables_query);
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

    <style>
        h1, h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input[type="text"], input[type="number"], select {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        button {
            cursor: pointer;
            font-size: 16px;
            color: var(--color-white);
            border: none;
            border-radius: 4px;
            padding: 10px 20px;
            margin-top: 10px;
        }

        #add-column-btn, .remove-column, .submit-btn {
            display: inline-block;
            background-color: var(--color-success);
            text-align: center;
        }

        .remove-column {
            background-color: var(--color-primary);
        }

        #add-column-btn:hover, .remove-column:hover, .submit-btn:hover {
            opacity: 0.9;
        }

        .column-entry, .relationship-entry {
            border: 1px solid #e1e1e1;
            padding: 15px;
            margin-bottom: 20px;
            background-color: var(--color-white);
            border-radius: 5px;
            position: relative;
        }

        #relationships-container {
            margin-top: 30px;
        }

        #add-relationship-btn {
            background-color: rgba(210, 223, 61, 0.733);
        }

        .remove-relationship {
            background-color: var(--color-primary);
        }

        #add-relationship-btn:hover, .remove-relationship:hover {
            opacity: 0.9;
        }
    </style>
</head>

<body onload="hideMessage()">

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
                <a href="createTable.php" class="active">Create Table</a>
                <a href="tables.php">Delete Table</a>
                <a href="tables2.php">Modify Table</a>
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
            <h1>Create a New Table</h1>
            <!-- Recent patients Table -->
            <div class="form-container">
            <?php if (!empty($message)) : ?>
        <div id="message" style="background-color: lightblue; padding: 10px; border: 1px solid blue;">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
            <form action="createTable.php" method="post" id="create-table-form">
        
        <!-- Table Name Section -->
        <div class="form-group">
            <label for="table-name">Table Name:</label>
            <input type="text" id="table-name" name="table_name" required placeholder="Enter table name">
        </div>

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

        <!-- Relationships Section -->
        <div id="relationships-container">
            <h2>Define Relationships</h2>
            <div class="relationship-entry">
                <label for="foreign-key-column-1">Foreign Key Column:</label>
                <input type="text" id="foreign-key-column-1" name="relationships[1][fk_column]" placeholder="Foreign key column">

                <label for="reference-table-1">References Table:</label>
                <input type="text" id="reference-table-1" name="relationships[1][ref_table]" placeholder="Foreign key table">

                <label for="reference-column-1">References Column:</label>
                <input type="text" id="reference-column-1" name="relationships[1][ref_column]" placeholder="Foreign key column">

                <label for="on-delete-1">On Delete Action:</label>
    <select id="on-delete-1" name="relationships[1][on_delete]" required>
            <option value="CASCADE">CASCADE</option>
            <option value="SET NULL">SET NULL</option>
            <option value="RESTRICT">RESTRICT</option>
            <option value="NO ACTION">NO ACTION</option>
    </select>
            </div>
        </div>

        <!-- Add Column and Relationship Buttons -->
        <button type="button" id="add-column-btn">Add Column</button>
        <button type="button" id="add-relationship-btn">Add Relationship</button>

        <!-- Submit Button -->
        <div class="form-group">
            <button type="submit" class="submit-btn">Create Table</button>
        </div>
    </form>
            </div>

            <h1 style="margin-top: 5px;">System Tables</h1>
            <!-- Recent patients Table -->
            <div class="recent-patients">
            <table id="patientsTable" class="display">
        <thead>
            <tr>
                <th>Table Name</th>
                <th>Number of Columns</th>
                <th>Primary Key</th>
                <th>Foreign Keys</th>
                <th>Indexes</th>
                <th>Row Count</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php
        if ($tables_result && mysqli_num_rows($tables_result) > 0) {
            while ($table_row = mysqli_fetch_assoc($tables_result)) {
                $table_name = $table_row['table_name'];

                // Fetch number of columns
                $columns_query = "SELECT COUNT(*) as column_count FROM information_schema.columns WHERE table_schema = '$dbname' AND table_name = '$table_name'";
                $columns_result = mysqli_query($conn, $columns_query);
                $column_count = mysqli_fetch_assoc($columns_result)['column_count'];

                // Fetch primary key
                $primary_key_query = "SELECT column_name FROM information_schema.key_column_usage 
                                      WHERE table_schema = '$dbname' AND table_name = '$table_name' 
                                      AND constraint_name = 'PRIMARY'";
                $primary_key_result = mysqli_query($conn, $primary_key_query);
                $primary_key = mysqli_num_rows($primary_key_result) > 0 ? mysqli_fetch_assoc($primary_key_result)['column_name'] : 'None';

                // Fetch foreign keys
                $foreign_keys_query = "SELECT column_name, referenced_table_name, referenced_column_name 
                                       FROM information_schema.key_column_usage 
                                       WHERE table_schema = '$dbname' AND table_name = '$table_name' 
                                       AND referenced_table_name IS NOT NULL";
                $foreign_keys_result = mysqli_query($conn, $foreign_keys_query);
                $foreign_keys = [];
                while ($fk_row = mysqli_fetch_assoc($foreign_keys_result)) {
                    $foreign_keys[] = "`{$fk_row['column_name']}` references `{$fk_row['referenced_table_name']}({$fk_row['referenced_column_name']})`";
                }
                $foreign_keys = empty($foreign_keys) ? 'None' : implode('<br>', $foreign_keys);

                // Fetch indexes
                $indexes_query = "SELECT index_name, column_name FROM information_schema.statistics 
                                  WHERE table_schema = '$dbname' AND table_name = '$table_name' 
                                  AND index_name != 'PRIMARY'";
                $indexes_result = mysqli_query($conn, $indexes_query);
                $indexes = [];
                while ($index_row = mysqli_fetch_assoc($indexes_result)) {
                    $indexes[] = "index on `{$index_row['column_name']}`";
                }
                $indexes = empty($indexes) ? 'None' : implode('<br>', $indexes);

                // Fetch row count
                $row_count_query = "SELECT COUNT(*) as row_count FROM `$table_name`";
                $row_count_result = mysqli_query($conn, $row_count_query);
                $row_count = mysqli_fetch_assoc($row_count_result)['row_count'];

                // Display table information in the HTML table
                echo "<tr data-table-name='$table_name'>
                        <td>$table_name</td>
                        <td>$column_count</td>
                        <td>$primary_key</td>
                        <td>$foreign_keys</td>
                        <td>$indexes</td>
                        <td>$row_count</td>
                        <td><span class='material-icons-sharp view-icon'>visibility</span></td>
                      </tr>";
            }
        } else {
            echo "<tr><td colspan='7'>No tables found in the database.</td></tr>";
        }
        ?>
        </tbody>
    </table>                 
            </div>
        
            <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>
            <script>
                $(document).ready(function() {
            $('#patientsTable').DataTable({
    "pagingType": "full_numbers",
    "pageLength": 5,
    "lengthMenu": [5, 10, 20],
    "searching": true,
    "ordering": true,
    "order": [[1, 'asc']], // Sort by the second column (Last Name) in ascending order
    "info": true
});
        });
                // Function to hide the message after 5 seconds
        function hideMessage() {
            setTimeout(function() {
                var messageDiv = document.getElementById('message');
                if (messageDiv) {
                    messageDiv.style.display = 'none';
                }
            }, 5000); // 5000 milliseconds = 5 seconds
        }
                document.addEventListener('DOMContentLoaded', function() {
    // Add event listener for all view icons
    // Add event listener for all view icons
document.querySelectorAll('.view-icon').forEach(function(viewIcon) {
    viewIcon.addEventListener('click', function() {
        // Get the closest table row
        var tableRow = this.closest('tr');
        
        // Get the table name from the data attribute
        var tableName = tableRow.getAttribute('data-table-name');
        
        // Redirect to the displayTable.php page with the table name as a query parameter
        window.location.href = 'displayTable.php?table_name=' + encodeURIComponent(tableName);
    });
});
});
let columnCounter = 1;

document.getElementById('add-column-btn').addEventListener('click', function() {
    columnCounter++;

    // Create a new div for the column
    const newColumnDiv = document.createElement('div');
    newColumnDiv.classList.add('column-entry');
    newColumnDiv.id = `column-entry-${columnCounter}`;

    // Set the inner HTML for the new column div with incremented IDs and names
    newColumnDiv.innerHTML = `
        <label for="column-name-${columnCounter}">Column Name:</label>
        <input type="text" id="column-name-${columnCounter}" name="columns[${columnCounter}][name]" placeholder="Column name" required>

        <label for="column-type-${columnCounter}">Data Type:</label>
        <select id="column-type-${columnCounter}" name="columns[${columnCounter}][type]" required>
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

        <label for="column-size-${columnCounter}">Size (Optional):</label>
        <input type="number" id="column-size-${columnCounter}" name="columns[${columnCounter}][size]" placeholder="Size (e.g. 255)">

        <label for="auto-increment-${columnCounter}">Auto Increment:</label>
        <input type="checkbox" id="auto-increment-${columnCounter}" name="columns[${columnCounter}][auto_increment]" value="1">

        <label for="primary-key-${columnCounter}">Primary Key:</label>
        <input type="checkbox" id="primary-key-${columnCounter}" name="columns[${columnCounter}][primary_key]" value="1">

        <label for="not-null-${columnCounter}">Not Null:</label>
        <input type="checkbox" id="not-null-${columnCounter}" name="columns[${columnCounter}][not_null]" value="1">

        <label for="unique-${columnCounter}">Unique:</label>
        <input type="checkbox" id="unique-${columnCounter}" name="columns[${columnCounter}][unique]" value="1">

        <label for="default-value-${columnCounter}">Default Value:</label>
        <input type="text" id="default-value-${columnCounter}" name="columns[${columnCounter}][default]" placeholder="Default value (optional)">

        <label for="current-timestamp-${columnCounter}">Use Current Timestamp:</label>
        <input type="checkbox" id="current-timestamp-${columnCounter}" name="columns[${columnCounter}][current_timestamp]" value="1">
    `;

    // Append the new column div to the columns container
    document.getElementById('columns-container').appendChild(newColumnDiv);
});
        
                function removeColumn(button) {
                    let columnEntry = button.closest('.column-entry');
                    columnEntry.remove();
                }
        
                document.getElementById('add-relationship-btn').addEventListener('click', function () {
    let relationshipsContainer = document.getElementById('relationships-container');
    let relationshipCount = document.querySelectorAll('.relationship-entry').length + 1;

    let relationshipEntry = document.createElement('div');
    relationshipEntry.classList.add('relationship-entry');
    
    relationshipEntry.innerHTML = `
        <label for="foreign-key-column-${relationshipCount}">Foreign Key Column:</label>
        <input type="text" id="foreign-key-column-${relationshipCount}" name="relationships[${relationshipCount}][fk_column]" placeholder="Foreign key column">

        <label for="reference-table-${relationshipCount}">References Table:</label>
        <input type="text" id="reference-table-${relationshipCount}" name="relationships[${relationshipCount}][ref_table]" placeholder="Foreign key table">

        <label for="reference-column-${relationshipCount}">References Column:</label>
        <input type="text" id="reference-column-${relationshipCount}" name="relationships[${relationshipCount}][ref_column]" placeholder="Foreign key column">
        
        <label for="on-delete-${relationshipCount}">On Delete Action:</label>
        <select id="on-delete-${relationshipCount}" name="relationships[${relationshipCount}][on_delete]" required>
            <option value="CASCADE">CASCADE</option>
            <option value="SET NULL">SET NULL</option>
            <option value="RESTRICT">RESTRICT</option>
            <option value="NO ACTION">NO ACTION</option>
        </select>

        <button type="button" class="remove-relationship" onclick="removeRelationship(this)">Remove</button>
    `;

    relationshipsContainer.appendChild(relationshipEntry);
});

        
                function removeRelationship(button) {
                    let relationshipEntry = button.closest('.relationship-entry');
                    relationshipEntry.remove();
                }
            </script>        

    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
</body>

</html>