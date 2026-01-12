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

// Fetch patients and related information
$query = "
    SELECT 
        p.patient_id,
        p.patientAilment,
        p.created_at,
        CASE
            WHEN p.student_id IS NOT NULL THEN s.first_name
            ELSE sf.first_name
        END AS first_name,
        CASE
            WHEN p.student_id IS NOT NULL THEN s.last_name
            ELSE sf.last_name
        END AS last_name,
        CASE
            WHEN p.student_id IS NOT NULL THEN s.date_of_birth
            ELSE sf.date_of_birth
        END AS date_of_birth,
        CASE
            WHEN p.student_id IS NOT NULL THEN 'Student'
            ELSE 'Staff'
        END AS type,
        CASE
            WHEN p.student_id IS NOT NULL THEN s.student_number
            ELSE sf.staff_number
        END AS identifier,
        CASE
            WHEN p.student_id IS NOT NULL THEN s.contact_number
            ELSE sf.contact_number
        END AS contact_number
    FROM patients p
    LEFT JOIN students s ON p.student_id = s.student_id
    LEFT JOIN staff sf ON p.staff_id = sf.staff_id
";

// Execute the query
$result = mysqli_query($conn, $query);
if (!$result) {
    die('Error: ' . mysqli_error($conn));
}

$patients = mysqli_fetch_all($result, MYSQLI_ASSOC);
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
<div class="menu-item active">
    <a href="" class="menu-link active">
        <span class="material-icons-sharp">person_outline</span>
        <h3>Patient Management</h3>
    </a>
    <div class="submenu">
        <a href="managePatient.php" class="active">View Patients</a>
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
            <h1>Patient Details</h1>
            <!-- Recent patients Table -->
            <div class="recent-patients">
            <table id="patientsTable" class="display">
                    <thead>
                        <tr>
                            <th>First Name</th>
                            <th>Last Name</th>
                            <th>Identifier</th>
                            <th>Contact Number</th>
                            <th>Age</th>
                            <th>Ailment</th>
                            <th>Type</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($patients as $row): 
                            $date_of_birth = new DateTime($row['date_of_birth']);
                            $today = new DateTime();
                            $age = $today->diff($date_of_birth)->y;
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['first_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['identifier']); ?></td>
                                <td><?php echo htmlspecialchars($row['contact_number']); ?></td>
                                <td><?php echo htmlspecialchars($age); ?></td>
                                <td><?php echo htmlspecialchars($row['patientAilment']); ?></td>
                                <td><?php echo htmlspecialchars($row['type']); ?></td>
                                <td>
                                    <span class="material-icons-sharp delete-icon" data-id="<?php echo htmlspecialchars($row['patient_id']); ?>">delete</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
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
    $('.delete-icon').click(function() {
        var patientId = $(this).data('id');
        if (confirm('Are you sure you want to delete this patient?')) {
            $.ajax({
                url: 'delete_patient.php',
                type: 'POST',
                data: { patient_id: patientId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('Patient deleted successfully.');
                        location.reload(); // Refresh the page to update the list
                    } else {
                        alert('Failed to delete patient: ' + (response.message || 'Unknown error'));
                    }
                },
                error: function(xhr, status, error) {
                    alert('An error occurred: ' + error);
                }
            });
        }
    });
});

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