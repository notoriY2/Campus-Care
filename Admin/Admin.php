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

$staff_id = $_SESSION['staff_id'];

// Query to get the logged-in staff details
$staffDetailsQuery = "SELECT first_name, last_name, image FROM staff WHERE staff_id = ?";
$staffDetailsStmt = mysqli_prepare($conn, $staffDetailsQuery);
mysqli_stmt_bind_param($staffDetailsStmt, 'i', $staff_id);
mysqli_stmt_execute($staffDetailsStmt);
$staffDetailsResult = mysqli_stmt_get_result($staffDetailsStmt);
$staffDetails = mysqli_fetch_assoc($staffDetailsResult);

// Query to get total number of users (students + staff)
$totalUsersQuery = "SELECT COUNT(*) as total FROM students UNION ALL SELECT COUNT(*) FROM staff";
$totalUsersResult = mysqli_query($conn, $totalUsersQuery);
$totalUsers = 0;
while ($row = mysqli_fetch_assoc($totalUsersResult)) {
    $totalUsers += $row['total'];
}

// Query to get the number of staff with role 'Staff'
$staffCountQuery = "SELECT COUNT(*) as staff_count FROM staff WHERE role = 'Staff'";
$staffCountResult = mysqli_query($conn, $staffCountQuery);
$staffCount = mysqli_fetch_assoc($staffCountResult)['staff_count'];

// Query to get the number of healthcare staff
$healthcareStaffQuery = "SELECT COUNT(*) as healthcare_count FROM staff WHERE role = 'Healthcare Staff'";
$healthcareStaffResult = mysqli_query($conn, $healthcareStaffQuery);
$healthcareStaffCount = mysqli_fetch_assoc($healthcareStaffResult)['healthcare_count'];

// Query to get the 4 most recent healthcare staff
$recentHealthcareStaffQuery = "SELECT * FROM staff WHERE role = 'Healthcare Staff' ORDER BY created_at DESC LIMIT 4";
$recentHealthcareStaffResult = mysqli_query($conn, $recentHealthcareStaffQuery);

// Query to get the 5 most recent users (students and staff)
$recentUsersQuery = "
    (SELECT student_id AS id, first_name, last_name, contact_number, created_at, 'Student' AS type FROM students)
    UNION
    (SELECT staff_id AS id, first_name, last_name, contact_number, created_at, 'Staff' AS type FROM staff)
    ORDER BY created_at DESC
    LIMIT 5";
$recentUsersResult = mysqli_query($conn, $recentUsersQuery);

// Fetch staff details from database
$staffDetailsQuery = "SELECT first_name, last_name, image, role FROM staff WHERE staff_id = ?";
$staffDetailsStmt = $conn->prepare($staffDetailsQuery);
$staffDetailsStmt->bind_param('i', $staff_id);
$staffDetailsStmt->execute();
$staffDetailsResult = $staffDetailsStmt->get_result();
$staffDetails = $staffDetailsResult->fetch_assoc();


// Query to get the 5 most recent healthcare staff
$recentHealthcareStaffQuery = "SELECT * FROM staff WHERE role = 'Healthcare Staff' ORDER BY created_at DESC LIMIT 5";
$recentHealthcareStaffResult = mysqli_query($conn, $recentHealthcareStaffQuery);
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
        <a href="Admin.php" class="active">
            <span class="material-icons-sharp">dashboard</span>
            <h3>Dashboard</h3>
        </a>

        <!-- Patient Management -->
        <div class="menu-item">
            <a href="#" class="menu-link">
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
            <h1>Analytics</h1>
            <!-- Analyses -->
            <div class="analyse">
                <div class="sales">
                    <div class="status">
                    <div class="info">
                            <h3>Total Users (Students + Staff)</h3>
                            <h1><?php echo $totalUsers; ?></h1>
                        </div>
                        <div class="progresss">
                            <svg>
                                <circle cx="38" cy="38" r="36"></circle>
                            </svg>
                            <div class="percentage">
                                <p><?php echo round(($totalUsers / $totalUsers) * 100); ?>%</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="visits">
                    <div class="status">
                        <div class="info">
                        <h3>Staff Members</h3>
                        <h1><?php echo $staffCount; ?></h1>
                        </div>
                        <div class="progresss">
                            <svg>
                                <circle cx="38" cy="38" r="36"></circle>
                            </svg>
                            <div class="percentage">
                                <p><?php echo round(($staffCount / $totalUsers) * 100); ?>%</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="searches">
                    <div class="status">
                        <div class="info">
                        <h3>Healthcare Staff</h3>
                        <h1><?php echo $healthcareStaffCount; ?></h1>
                        </div>
                        <div class="progresss">
                            <svg>
                                <circle cx="38" cy="38" r="36"></circle>
                            </svg>
                            <div class="percentage">
                                <p><?php echo round(( $healthcareStaffCount / $totalUsers) * 100); ?>%</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End of Analyses -->

            <!-- New Healthcare Staff Section -->
<div class="new-users">
    <h2>Recently Added Healthcare Staff</h2>
    <div class="user-list">
        <?php while ($row = mysqli_fetch_assoc($recentHealthcareStaffResult)) { ?>
            <div class="user">
                <!-- Check if image exists, otherwise provide a fallback -->
                <img src="../<?php echo !empty($row['image']) ? $row['image'] : 'path/to/default-image.jpg'; ?>" alt="Profile Image">
                <h2><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></h2>
            </div>
        <?php } ?>
    </div>
</div>
<!-- End of New Healthcare Staff Section -->


            <!-- Recent Users Section -->
            <div class="recent-orders">
                <h2>Recently Added Users</h2>
                <table>
                    <thead>
                        <tr>
                            <th>First Name</th>
                            <th>Last Name</th>
                            <th>Contact Number</th>
                            <th>Type</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($recentUsersResult)) { ?>
                            <tr>
                                <td><?php echo $row['first_name']; ?></td>
                                <td><?php echo $row['last_name']; ?></td>
                                <td><?php echo $row['contact_number']; ?></td>
                                <td><?php echo $row['type']; ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <!-- End of Recent Users Section -->

        </main>
        <!-- End of Main Content -->

        <!-- Right Section -->
        <div class="right-section">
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

            <!-- Staff Profile Section -->
            <div class="user-profile">
    <div class="logo">
        <img src="../<?php echo htmlspecialchars($staffDetails['image']); ?>" alt="Profile Image">
        <h2><?php echo htmlspecialchars($staffDetails['first_name']) . ' ' . htmlspecialchars($staffDetails['last_name']); ?></h2>
        <p><?php echo htmlspecialchars($staffDetails['role']); ?></p>
    </div>
</div>
            <!-- End of Staff Profile Section -->
        </div>
    </div>
    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
</body>

</html>