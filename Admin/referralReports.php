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

// Calculate total referrals
$totalReferralsQuery = "SELECT COUNT(*) AS total_referrals FROM referrals";
$totalReferralsResult = mysqli_query($conn, $totalReferralsQuery);
$totalReferrals = mysqli_fetch_assoc($totalReferralsResult)['total_referrals'];

// Calculate referrals this month
$currentMonth = date('Y-m'); // Format: YYYY-MM
$referralsThisMonthQuery = "SELECT COUNT(*) AS referrals_this_month FROM referrals WHERE DATE_FORMAT(referral_date, '%Y-%m') = '$currentMonth'";
$referralsThisMonthResult = mysqli_query($conn, $referralsThisMonthQuery);
$referralsThisMonth = mysqli_fetch_assoc($referralsThisMonthResult)['referrals_this_month'];

// Calculate pending referrals
$pendingReferralsQuery = "SELECT COUNT(*) AS pending_referrals FROM referrals WHERE status = 'Pending'";
$pendingReferralsResult = mysqli_query($conn, $pendingReferralsQuery);
$pendingReferrals = mysqli_fetch_assoc($pendingReferralsResult)['pending_referrals'];

// Fetch all referrals
$query = "SELECT R.referral_id, 
                 CASE 
                     WHEN P.student_id IS NOT NULL THEN CONCAT_WS(' ', S.first_name, S.last_name)
                     WHEN P.staff_id IS NOT NULL THEN CONCAT_WS(' ', ST.first_name, ST.last_name)
                     ELSE 'Unknown'
                 END AS patient_name, 
                 P.patientAilment AS ailment, 
                 ST2.first_name AS referred_by_first_name, 
                 ST2.last_name AS referred_by_last_name, 
                 R.referred_to, 
                 R.reason, 
                 R.status, 
                 R.referral_date 
          FROM referrals R
          JOIN patients P ON R.patient_id = P.patient_id
          LEFT JOIN students S ON P.student_id = S.student_id
          LEFT JOIN staff ST ON P.staff_id = ST.staff_id
          JOIN staff ST2 ON R.staff_id = ST2.staff_id"; // Fetching all referrals

$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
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
        .status-pending {
            color: orange;
            font-weight: bold;
        }
        .status-completed {
            color: green;
            font-weight: bold;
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
        <div class="menu-item active">
            <a href="#" class="menu-link active">
                <span class="material-icons-sharp">assessment</span>
                <h3>Reports</h3>
            </a>
            <div class="submenu">
                <a href="inventoryReports.php">Inventory Reports</a>
                <a href="referralReports.php" class="active">Referral Reports</a>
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
            <h1>Referral Reports</h1>
            <!-- Recent patients Table -->
            <div class="recent-patients">
            <div class="summary">
        <h3>Summary</h3>
        <p>Total Referrals: <span id="total-referrals"><?= $totalReferrals ?></span></p>
        <p>Referrals This Month: <span id="referrals-month"><?= $referralsThisMonth ?></span></p>
        <p>Pending Referrals: <span id="pending-referrals"><?= $pendingReferrals ?></span></p>
    </div>
                <table id="patientsTable" class="display">
                    <thead>
                        <tr>
                            <th>Referral ID</th>
                            <th>Patient Name</th>
                            <th>Ailment</th>
                            <th>Referred By</th>
                            <th>Referred To</th>
                            <th>Reason</th>
                            <th>Date of Referral</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['referral_id']) ?></td>
                            <td><?= htmlspecialchars($row['patient_name']) ?></td>
                            <td><?= htmlspecialchars($row['ailment']) ?></td>
                            <td><?= htmlspecialchars($row['referred_by_first_name'] . ' ' . $row['referred_by_last_name']) ?></td>
                            <td><?= htmlspecialchars($row['referred_to']) ?></td>
                            <td><?= htmlspecialchars($row['reason']) ?></td>
                            <td><?= htmlspecialchars($row['referral_date']) ?></td>
                            <td>
                                    <span class="<?php echo ($row['status'] == 'Pending') ? 'status-pending' : 'status-completed'; ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                        </tr>
                        <?php endwhile; ?>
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
    </script>
</body>

</html>