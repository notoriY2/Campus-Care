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

// Fetch staff details from database
$staffDetailsQuery = "SELECT first_name, last_name, image, role FROM staff WHERE staff_id = ?";
$staffDetailsStmt = $conn->prepare($staffDetailsQuery);
$staffDetailsStmt->bind_param('i', $staff_id);
$staffDetailsStmt->execute();
$staffDetailsResult = $staffDetailsStmt->get_result();
$staffDetails = $staffDetailsResult->fetch_assoc();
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
            color: var(--color-primary);
        }

        p {
            line-height: 1.6;
        }

        ul {
            list-style-type: disc;
            margin-left: 20px;
        }

        ol {
            margin-left: 20px;
        }

        code {
            background-color: var(--color-primary);
            border: 1px solid #e1e1e1;
            padding: 2px 4px;
            border-radius: 4px;
        }

        .step {
            margin-bottom: 20px;
        }

        .step p {
            margin: 10px 0;
        }

        .example {
            background-color: #f4f4f4;
            padding: 10px;
            border-left: 4px solid var(--color-primary);
            margin: 10px 0;
        }

        .button-container {
            display: flex;
            justify-content: space-between;
        }

        .button-container button, .button-container a {
            padding: 10px 20px;
            border: none;
            background-color: var(--color-primary);
            color: var(--color-white);
            border-radius: 4px;
            text-decoration: none;
            cursor: pointer;
        }

        .button-container a {
            background-color: #6c757d;
        }

        .roles-container, .settings-section, .treatment-form {
            margin-top: 20px;
        }

        .roles-table, .settings-section, .treatment-form {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
        }

        .roles-table th, .roles-table td, .settings-section div, .treatment-form label {
            padding: 10px;
            border: 1px solid #ddd;
        }

        .roles-table th {
            background-color: var(--color-primary);
            color: #fff;
        }

        .roles-table td, .settings-section div, .treatment-form label {
            text-align: left;
        }

        .action-buttons button {
            padding: 5px 10px;
            margin-right: 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .save-button {
            background-color: var(--color-success);
            color: var(--color-white);
        }

        .delete-button {
            background-color: var(--color-danger);
            color: var(--color-white);
        }

        .backup-button {
            background-color: var(--color-primary);
            color: var(--color-white);
        }

        .save-button, .cancel-button {
            background-color: var(--color-primary);
            color: var(--color-white);
        }

        .cancel-button {
            background-color: #6c757d;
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
    <span class="message-count">27</span>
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
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">storage</span>
                <h3>Database Management</h3>
            </a>
            <div class="submenu">
                <a href="createTable.php">Create Table</a>
                <a href="tables.php">Delete Table</a>
                <a href="tables2.php">Modify Table</a>
            </div>
        </div>

        <!-- Help & Support -->
        <div class="menu-item active">
            <a href="#" class="menu-link active">
                <span class="material-icons-sharp">help_outline</span>
                <h3>Help & Support</h3>
            </a>
            <div class="submenu">
                <a href="userGuide.php" class="active">User Guide</a>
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
            <h1>User Guide: Navigating Forms and Features</h1>
            <!-- Recent patients Table -->
            <div class="form-container">
                <h2>1. Dashboard</h2>
                <div class="step">
                    <p>The dashboard provides an overview of key activities, such as appointments, recent patient treatments, and system alerts. This is your main overview page, giving a snapshot of the healthcare center's status.</p>
                </div>

                <h2>2. Patient Management</h2>
                <div class="step">
                    <p>In this section, you can:</p>
                    <ol>
                        <li><strong>View Patients:</strong> View the list of all registered patients (students and staff), including their health profiles and history.</li>
                        <li><strong>Add New Patient:</strong> Register new patients into the system with their personal and health information.</li>
                    </ol>
                </div>

                <h2>3. Appointments</h2>
                <div class="step">
                    <p>Manage healthcare appointments, including:</p>
                    <ol>
                        <li><strong>Schedule Appointment:</strong> Create new appointments for patients.</li>
                        <li><strong>View Appointments:</strong> Track upcoming and past appointments, including their status and attending healthcare professional.</li>
                        <li><strong>Appointment Requests:</strong> View and manage patient requests for new appointments.</li>
                    </ol>
                </div>

                <h2>4. Medical Records</h2>
                <div class="step">
                    <p>This section contains patient medical records:</p>
                    <ol>
                        <li><strong>Patient History:</strong> View the medical history of each patient, including past diagnoses and treatments.</li>
                        <li><strong>Treatment Logs:</strong> Log new treatments and review previous ones.</li>
                    </ol>
                </div>

                <h2>5. Treatment & Services</h2>
                <div class="step">
                    <p>Here, you can manage treatments and services offered:</p>
                    <ol>
                        <li><strong>New Treatment:</strong> Record treatments provided to patients for minor health issues.</li>
                        <li><strong>Common Treatments:</strong> List and manage commonly provided treatments, such as pregnancy tests, minor wound care, etc.</li>
                    </ol>
                </div>

                <h2>6. Referrals</h2>
                <div class="step">
                    <p>If a patient needs to be referred to an external hospital:</p>
                    <ol>
                        <li><strong>New Referral:</strong> Create new referrals for patients needing specialist care.</li>
                        <li><strong>Referral History:</strong> View and track past referrals.</li>
                    </ol>
                </div>

                <h2>7. Inventory Management</h2>
                <div class="step">
                    <p>Manage healthcare supplies inventory:</p>
                    <ol>
                        <li><strong>View Inventory:</strong> Check current stock levels of medical supplies.</li>
                        <li><strong>Update Inventory:</strong> Adjust inventory quantities based on usage.</li>
                        <li><strong>Order Supplies:</strong> Create and manage orders for restocking supplies.</li>
                    </ol>
                </div>

                <h2>8. Ordering Supplies</h2>
                <div class="step">
                    <p>To order supplies:</p>
                    <ol>
                        <li>Navigate to the <strong>"Order Supplies"</strong> page from the main menu.</li>
                        <li>Select the item you wish to order from the <code>Select Item</code> dropdown menu.</li>
                        <li>Enter the quantity of the item in the <code>Quantity</code> field.</li>
                        <li>Click the <strong>"Submit Order"</strong> button to place your order.</li>
                        <li>To view your orders, click the <strong>"View Orders"</strong> link.</li>
                    </ol>
                </div>

                <h2>9. Reports</h2>
                <div class="step">
                    <p>Generate reports on:</p>
                    <ol>
                        <li><strong>Patient Reports:</strong> Get detailed reports on patient visits, treatments, and outcomes.</li>
                        <li><strong>Inventory Reports:</strong> Monitor the use of medical supplies over time.</li>
                        <li><strong>Referral Reports:</strong> Track referrals to external hospitals and their outcomes.</li>
                    </ol>
                </div>

                <h2>10. Settings</h2>
                <div class="step">
                    <p>Manage system settings:</p>
                    <ol>
                        <li><strong>User Management:</strong> Add, remove, or modify user accounts for staff and administrators.</li>
                        <li><strong>System Settings:</strong> Adjust general system settings, such as access permissions and notifications.</li>
                        <li><strong>Data Backup:</strong> Manage system backups to prevent data loss.</li>
                    </ol>
                </div>

                <h2>11. Managing User Accounts</h2>
                <div class="step">
                    <p>To manage user accounts:</p>
                    <ol>
                        <li>Navigate to the <strong>"Manage User Accounts"</strong> page from the main menu.</li>
                        <li>Enter the <code>User ID</code> of the user you wish to update.</li>
                        <li>Update the username, email, and role as needed.</li>
                        <li>Click the <strong>"Update User"</strong> button to save your changes.</li>
                        <li>To reset the form, click the <strong>"Reset"</strong> button.</li>
                    </ol>
                </div>

                <h2>12. Managing User Roles</h2>
                <div class="step">
                    <p>To manage user roles:</p>
                    <ol>
                        <li>Navigate to the <strong>"Manage Roles"</strong> page from the main menu.</li>
                        <li>View the list of roles and their permissions in the table provided.</li>
                        <li>To edit a role, click the <strong>"Edit"</strong> button next to the role you wish to modify.</li>
                        <li>To delete a role, click the <strong>"Delete"</strong> button next to the role you wish to remove.</li>
                    </ol>
                </div>

                
        
                <h2>13. Viewing and Editing Settings</h2>
                <div class="step">
                    <p>To view and edit settings:</p>
                    <ol>
                        <li>Navigate to the <strong>"Settings"</strong> page from the main menu.</li>
                        <li>Update the application name in the <code>Application Name</code> field if needed.</li>
                        <li>Select the default language from the <code>Default Language</code> dropdown menu.</li>
                        <li>Click the <strong>"Save Settings"</strong> button to apply your changes.</li>
                    </ol>
                </div>

                
        
                <h2>14. Managing Backup Settings</h2>
                <div class="step">
                    <p>To manage backup settings:</p>
                    <ol>
                        <li>Navigate to the <strong>"Backup Settings"</strong> page from the main menu.</li>
                        <li>To perform a manual backup, click the <strong>"Backup Now"</strong> button.</li>
                        <li>To set automatic backup frequency, select the desired option (Daily, Weekly, Monthly) from the <code>Backup Frequency</code> dropdown menu.</li>
                        <li>Specify the backup storage location in the <code>Backup Storage Location</code> field.</li>
                        <li>Enter the data retention period (in months) in the <code>Data Retention Period</code> field.</li>
                        <li>Click the <strong>"Save Backup Settings"</strong> button to apply your changes.</li>
                    </ol>
                </div>

                <h2>15. Database Management</h2>
                <div class="step">
                    <p>Admins can directly manage the database:</p>
                    <ol>
                        <li><strong>Create Table:</strong> Create new tables in the system database for storing additional information.</li>
                        <li><strong>Delete Table:</strong> Remove existing tables from the database, with necessary warnings to prevent data loss.</li>
                        <li><strong>Modify Table:</strong> (Optional) Modify existing tables to add or remove columns, or change data types.</li>
                    </ol>
                </div>

                <h2>16. Creating a New Table</h2>
                <div class="step">
                    <p>To create a new table:</p>
                    <ol>
                        <li>Navigate to the <strong>"Create Table"</strong> page from the main menu.</li>
                        <li>Enter the table name in the <code>Table Name</code> field.</li>
                        <li>Add columns by specifying the column name, data type, and size. Click the <strong>"Add Column"</strong> button to add each column.</li>
                        <li>Once all columns are added, click the <strong>"Create Table"</strong> button to finalize the table creation.</li>
                    </ol>
                </div>
        
                <h2>17. Modifying an Existing Table</h2>
                <div class="step">
                    <p>To modify an existing table:</p>
                    <ol>
                        <li>Navigate to the <strong>"Modify Table"</strong> page from the main menu.</li>
                        <li>Select the table you want to modify from the dropdown menu.</li>
                        <li>To add a new column, fill in the details and click the <strong>"Add Column"</strong> button.</li>
                        <li>To remove a column, click the <strong>"Remove"</strong> button next to the column you want to delete.</li>
                        <li>To add a relationship, fill in the foreign key details and click the <strong>"Add Relationship"</strong> button.</li>
                        <li>To remove a relationship, click the <strong>"Remove"</strong> button next to the relationship you want to delete.</li>
                        <li>Click the <strong>"Update Table"</strong> button to save your changes.</li>
                    </ol>
                </div>
        
                <h2>18. Example of Table Creation</h2>
                <div class="example">
                    <p><strong>Table Name:</strong> Employee</p>
                    <p><strong>Columns:</strong></p>
                    <ul>
                        <li><code>employee_id</code> (INT, Size: 11)</li>
                        <li><code>name</code> (VARCHAR, Size: 100)</li>
                        <li><code>hire_date</code> (DATE)</li>
                    </ul>
                </div>
        
                <h2>19. Example of Relationship Management</h2>
                <div class="example">
                    <p><strong>Foreign Key Column:</strong> department_id</p>
                    <p><strong>References Table:</strong> Department</p>
                    <p><strong>References Column:</strong> department_id</p>
                </div>

                <h2>20. Help & Support</h2>
                <div class="step">
                    <p>If you need assistance:</p>
                    <ol>
                        <li><strong>User Guide:</strong> Access this guide for instructions on using the system.</li>
                        <li><strong>Contact Support:</strong> Reach out to technical support for any issues you encounter with the system.</li>
                    </ol>
                </div>

                
            </div>
            <!-- End of Recent patients -->
        </main>
        <!-- End of Main Content -->
    </div>

    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
</body>

</html>