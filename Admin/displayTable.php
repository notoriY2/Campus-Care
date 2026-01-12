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
  // Get the table name from the URL
  if (isset($_GET['table_name'])) {
      $table_name = mysqli_real_escape_string($conn, $_GET['table_name']);
  } else {
      die("Table name not provided.");
  }

  // Fetch column details
  $columns_query = "SELECT column_name, data_type, character_maximum_length, is_nullable, column_key, extra
                    FROM information_schema.columns 
                    WHERE table_schema = '$dbname' AND table_name = '$table_name'";
  $columns_result = mysqli_query($conn, $columns_query);

  // Fetch foreign key relationships
  $foreign_keys_query = "SELECT column_name, referenced_table_name, referenced_column_name 
                         FROM information_schema.key_column_usage 
                         WHERE table_schema = '$dbname' AND table_name = '$table_name' 
                         AND referenced_table_name IS NOT NULL";
  $foreign_keys_result = mysqli_query($conn, $foreign_keys_query);

 // Fetch records from the table
$records_query = "SELECT * FROM $table_name";
$records_result = mysqli_query($conn, $records_query);

// Identify the primary key column
$primary_key_query = "SELECT column_name 
                      FROM information_schema.columns 
                      WHERE table_schema = '$dbname' AND table_name = '$table_name' AND column_key = 'PRI'";
$primary_key_result = mysqli_query($conn, $primary_key_query);
$primary_key = mysqli_fetch_assoc($primary_key_result)['column_name'];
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
        h1 {
            text-align: center;
            margin-bottom: 20px;
        }

        .table-info {
            margin-bottom: 30px;
        }

        .table-info h2 {
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        th, td {
            padding: 10px;
            border: 1px solid var(--color-white);
            text-align: left;
        }

        th {
            background-color: var(--color-white);
        }

        .relationship-info {
            margin-top: 20px;
        }

        .relationship-info h3 {
            margin-bottom: 10px;
        }

        .btn {
            display: inline-block;
            background-color: var(--color-primary);
            color: var(--color-white);
            padding: 10px 20px;
            border-radius: 4px;
            text-align: center;
            text-decoration: none;
        }

        .btn:hover {
            background-color: #F27C6D;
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
            <h1>View Table</h1>
            <!-- Recent patients Table -->
            <div class="form-container">
                <!-- Table Information -->
        <div class="table-info">
        <h2>Table: <?php echo $table_name; ?></h2>
        <table>
            <thead>
                <tr>
                    <th>Column Name</th>
                    <th>Data Type</th>
                    <th>Size</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($columns_result && mysqli_num_rows($columns_result) > 0) {
                    while ($column = mysqli_fetch_assoc($columns_result)) {
                        $size = $column['character_maximum_length'] ? $column['character_maximum_length'] : '-';
                        $details = [];
                        
                        if ($column['column_key'] === 'PRI') {
                            $details[] = 'Primary Key';
                        }
                        if ($column['extra'] === 'auto_increment') {
                            $details[] = 'Auto Increment';
                        }

                        echo "<tr>
                                <td>{$column['column_name']}</td>
                                <td>{$column['data_type']}</td>
                                <td>$size</td>
                                <td>" . implode(', ', $details) . "</td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No columns found for this table.</td></tr>";
                }
                ?>
            </tbody>
        </table>
        </div>

        <!-- Relationship Information -->
        <div class="relationship-info">
            <h3>Relationships</h3>
            <table>
            <thead>
                <tr>
                    <th>Foreign Key Column</th>
                    <th>References Table</th>
                    <th>References Column</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($foreign_keys_result && mysqli_num_rows($foreign_keys_result) > 0) {
                    while ($foreign_key = mysqli_fetch_assoc($foreign_keys_result)) {
                        echo "<tr>
                                <td>{$foreign_key['column_name']}</td>
                                <td>{$foreign_key['referenced_table_name']}</td>
                                <td>{$foreign_key['referenced_column_name']}</td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='3'>No foreign keys found for this table.</td></tr>";
                }
                ?>
            </tbody>
        </table>
        </div>

        <!-- Display table records -->
<div class="record-info">
    <h3>Records</h3>
    <table>
        <thead>
            <tr>
                <?php
                // Display column names as table headers
                if ($columns_result && mysqli_num_rows($columns_result) > 0) {
                    mysqli_data_seek($columns_result, 0); // Reset column query result to display headers
                    while ($column = mysqli_fetch_assoc($columns_result)) {
                        echo "<th>{$column['column_name']}</th>";
                    }
                    echo "<th>Action</th>";
                }
                ?>
            </tr>
        </thead>
        <tbody>
            <?php
            // Display records from the table
            if ($records_result && mysqli_num_rows($records_result) > 0) {
                while ($record = mysqli_fetch_assoc($records_result)) {
                    echo "<tr>";
                    // Create a form for each record
                    echo "<form method='POST' action='updateRecords.php?table_name=$table_name'>";
                    foreach ($record as $field => $value) {
                        // Display input fields for each column
                        echo "<td><input type='text' name='{$field}' value='" . htmlspecialchars($value) . "'></td>";
                    }
                    // Include primary key as a hidden input
                    echo "<input type='hidden' name='primary_key' value='" . htmlspecialchars($record[$primary_key]) . "'>";
                    echo "<td>
                            <button type='submit' name='update'>Update</button>
                          </td>";
                    echo "</form>"; // Close the form
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='100%'>No records found.</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>


        <a href="createTable.php" class="btn">Create Another Table</a>
            </div>

    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
</body>

</html>