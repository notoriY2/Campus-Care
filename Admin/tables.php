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

// Initialize message variables
$message = '';
$message_class = '';

// Check for session message
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_class = (strpos($message, 'Error') !== false) ? 'error-message' : 'success-message';
    
    // Clear the message after displaying it
    unset($_SESSION['message']);
}

// Display message if set
if ($message) {
    echo "<p id='statusMessage' class='$message_class'>$message</p>";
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
    .success-message {
        color: green;
        background-color: #d4edda;
        padding: 10px;
        border: 1px solid #c3e6cb;
        border-radius: 5px;
    }

    .error-message {
        color: red;
        background-color: #f8d7da;
        padding: 10px;
        border: 1px solid #f5c6cb;
        border-radius: 5px;
    }
</style>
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
        <div class="menu-item active">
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
                <a href="systemSettings.php">System Settings</a>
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
                <a href="tables.php" class="active">Delete Table</a>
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
            <h1>Delete Table</h1>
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
                        <td><span class='material-icons-sharp delete-icon'>delete</span></td>
                      </tr>";
            }
        } else {
            echo "<tr><td colspan='7'>No tables found in the database.</td></tr>";
        }
        ?>
        </tbody>
    </table>                                               
            </div>
            <!-- End of Recent patients -->
        </main>
        <!-- End of Main Content -->
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>
    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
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
        

        document.addEventListener('DOMContentLoaded', function() {
        var messageElement = document.getElementById('statusMessage');
        
        if (messageElement) {
            // Set a timeout to remove the message and reload the page after 5 seconds (5000 milliseconds)
            setTimeout(function() {
                messageElement.style.display = 'none';
                
                // Remove the status parameter from the URL
                var newUrl = window.location.href.split('?')[0];
                window.history.replaceState({}, document.title, newUrl);
                
                // Reload the page
                window.location.reload();
            }, 5000);
        }
    });

        // Add event listener for all delete icons
document.querySelectorAll('.delete-icon').forEach(function(deleteIcon) {
    deleteIcon.addEventListener('click', function() {
        // Get the closest table row
        var tableRow = this.closest('tr');
        
        // Get the table name from the data attribute
        var tableName = tableRow.getAttribute('data-table-name');
        
        // Confirm the delete action
        if (confirm('Are you sure you want to delete the table ' + tableName + '?')) {
            // Redirect to deleteTable.php with the table name as a query parameter
            window.location.href = 'deleteTable.php?table_name=' + encodeURIComponent(tableName);
        }
    });
});

            </script>
</body>

</html>