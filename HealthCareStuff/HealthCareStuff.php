<?php  
session_start();
include '../php/config.php'; // Database connection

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

// Query to get the total number of patients
$totalPatientsQuery = "SELECT COUNT(*) as total FROM patients";
$totalPatientsResult = mysqli_query($conn, $totalPatientsQuery);
if (!$totalPatientsResult) {
    die('Error executing query: ' . mysqli_error($conn));
}
$totalPatients = mysqli_fetch_assoc($totalPatientsResult)['total'];

// Query to get total number of users (students + staff)
$totalUsersQuery = "SELECT COUNT(*) as total FROM students UNION ALL SELECT COUNT(*) FROM staff";
$totalUsersResult = mysqli_query($conn, $totalUsersQuery);
$totalUsers = 0;
while ($row = mysqli_fetch_assoc($totalUsersResult)) {
    $totalUsers += $row['total'];
}

// Query to get the total number of appointments for the logged-in staff
$totalAppointmentsQuery = "SELECT COUNT(*) as total FROM appointments WHERE staff_id = ?";
$totalAppointmentsStmt = mysqli_prepare($conn, $totalAppointmentsQuery);
if (!$totalAppointmentsStmt) {
    die('Error preparing statement: ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($totalAppointmentsStmt, 'i', $staff_id);
mysqli_stmt_execute($totalAppointmentsStmt);
$totalAppointmentsResult = mysqli_stmt_get_result($totalAppointmentsStmt);
$totalAppointments = mysqli_fetch_assoc($totalAppointmentsResult)['total'];

// Query to get the total number of treatments
$totalTreatmentsQuery = "SELECT COUNT(*) as total FROM treatments WHERE provider_id = ?";
$totalTreatmentsStmt = mysqli_prepare($conn, $totalTreatmentsQuery);
if (!$totalTreatmentsStmt) {
    die('Error preparing statement: ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($totalTreatmentsStmt, 'i', $staff_id);
mysqli_stmt_execute($totalTreatmentsStmt);
$totalTreatmentsResult = mysqli_stmt_get_result($totalTreatmentsStmt);
$totalTreatments = mysqli_fetch_assoc($totalTreatmentsResult)['total'];

// Query to get the total number of treatments
$totalTreatmentQuery = "SELECT COUNT(*) as total FROM treatments";
$totalTreatmentStmt = mysqli_prepare($conn, $totalTreatmentQuery);
if (!$totalTreatmentStmt) {
    die('Error preparing statement: ' . mysqli_error($conn));
}
mysqli_stmt_execute($totalTreatmentStmt);
$totalTreatmentResult = mysqli_stmt_get_result($totalTreatmentStmt);
$totalTreatment = mysqli_fetch_assoc($totalTreatmentResult)['total'];

// Query to get the number of scheduled appointments for the logged-in staff
$scheduledAppointmentsQuery = "SELECT COUNT(*) as total FROM appointments WHERE staff_id = ? AND status = 'Scheduled'";
$scheduledAppointmentsStmt = mysqli_prepare($conn, $scheduledAppointmentsQuery);
if (!$scheduledAppointmentsStmt) {
    die('Error preparing statement: ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($scheduledAppointmentsStmt, 'i', $staff_id);
mysqli_stmt_execute($scheduledAppointmentsStmt);
$scheduledAppointmentsResult = mysqli_stmt_get_result($scheduledAppointmentsStmt);
$scheduledAppointments = mysqli_fetch_assoc($scheduledAppointmentsResult)['total'];

// Query to get the total number of appointments
$totalAppointmentQuery = "SELECT COUNT(*) as total FROM appointments";
$totalAppointmentResult = mysqli_query($conn, $totalAppointmentQuery);
if (!$totalAppointmentResult) {
    die('Error executing query: ' . mysqli_error($conn));
}
$totalAppointment = mysqli_fetch_assoc($totalAppointmentResult)['total'];

// Close statements and connection
mysqli_stmt_close($staffDetailsStmt);
mysqli_stmt_close($scheduledAppointmentsStmt);


// Fetch appointments for the logged-in staff
$query = "SELECT A.appointment_id, 
                 CASE 
                     WHEN P.student_id IS NOT NULL THEN CONCAT_WS(' ', S.first_name, S.last_name)
                     WHEN P.staff_id IS NOT NULL THEN CONCAT_WS(' ', ST.first_name, ST.last_name)
                     ELSE 'Unknown'
                 END AS patient_name, 
                 P.patientAilment AS ailment, 
                 CASE 
                     WHEN P.student_id IS NOT NULL THEN 'Student'
                     WHEN P.staff_id IS NOT NULL THEN 'Staff'
                     ELSE 'Unknown'
                 END AS patient_type, 
                 A.appointment_date, 
                 A.appointment_time, 
                 CONCAT_WS(' ', ST.first_name, ST.last_name) AS doctor_name, 
                 A.status 
          FROM appointments A
          JOIN patients P ON A.patient_id = P.patient_id
          LEFT JOIN students S ON P.student_id = S.student_id
          LEFT JOIN staff ST ON P.staff_id = ST.staff_id
          WHERE A.staff_id = ?
          LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result(); 
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" type="CampusCare-icon" href="../images/1.png">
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
            <img src="../images/1.png">
            <h2>Campus<span class="danger">Care</span></h2>
        </div>
        <div class="close" id="close-btn">
            <span class="material-icons-sharp">close</span>
        </div>
    </div>

    <div class="sidebar">
        <!-- Dashboard -->
        <a href="HealthCareStuff.php" class="active">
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
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">calendar_today</span>
                <h3>Appointments</h3>
                <span class="message-count"><?php echo $scheduledAppointments; ?></span>
            </a>
            <div class="submenu">
                <a href="scheduleAppointment.php">Schedule Appointments</a>
                <a href="appointment.php">View Appointments</a>
                <a href="appointmentRequests.php">Appointment Requests</a>
            </div>
        </div>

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
                            <h3>Total Patients</h3>
                            <h1><?php echo $totalPatients; ?></h1>
                        </div>
                        <div class="progresss">
                            <svg>
                                <circle cx="38" cy="38" r="36"></circle>
                            </svg>
                            <div class="percentage">
                            <p><?php echo round(($totalPatients / $totalUsers) * 100); ?>%</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="visits">
                    <div class="status">
                        <div class="info">
                            <h3>Total Appointments</h3>
                            <h1><?php echo $totalAppointments; ?></h1>
                        </div>
                        <div class="progresss">
                            <svg>
                                <circle cx="38" cy="38" r="36"></circle>
                            </svg>
                            <div class="percentage">
                            <p><?php echo round(($totalAppointments / $totalAppointment) * 100); ?>%</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="searches">
                    <div class="status">
                        <div class="info">
                        <h3>Total Treatments</h3>
                        <h1><?php echo $totalTreatments; ?></h1>
                        </div>
                        <div class="progresss">
                            <svg>
                                <circle cx="38" cy="38" r="36"></circle>
                            </svg>
                            <div class="percentage">
                            <p><?php echo round(($totalTreatments / $totalTreatment) * 100); ?>%</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End of Analyses -->

            <!-- New Users Section -->
            <div class="new-users">
                <div class="user-list">
                <img src="../images/1u.png">
                </div>
            </div>
            <!-- End of New Users Section -->

            <!-- Recent Orders Table -->
            <div class="recent-orders">
                <h2>Recent Appointments</h2>
                <table>
                <thead>
                        <tr>
                            <th>Appointment ID</th>
                            <th>Patient Name</th>
                            <th>Ailment</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>
                                        <td>{$row['appointment_id']}</td>
                                        <td>{$row['patient_name']}</td>
                                        <td>{$row['ailment']}</td>
                                        <td>{$row['appointment_date']}</td>
                                        <td>{$row['appointment_time']}</td>
                                        <td class='status-{$row['status']}'>{$row['status']}</td>
                                      </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7'>No appointments found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <!-- End of Recent Orders -->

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

            <div class="user-profile">
    <div class="logo">
        <img src="../<?php echo htmlspecialchars($staffDetails['image']); ?>" alt="Profile Image">
        <h2><?php echo htmlspecialchars($staffDetails['first_name']) . ' ' . htmlspecialchars($staffDetails['last_name']); ?></h2>
        <p><?php echo htmlspecialchars($staffDetails['role']); ?></p>
    </div>
</div>


            <div class="reminders">
                <div class="header">
                    <h2>Appointments</h2>
                    <span class="material-icons-sharp">
                        notifications_none
                    </span>
                </div>

                <?php
// Fetch appointments for the logged-in staff on the current day
$query = "
    SELECT A.appointment_id, 
           A.appointment_date, 
           A.appointment_time 
    FROM appointments A
    WHERE A.staff_id = ? AND A.appointment_date = CURDATE()
    ORDER BY A.appointment_time
    LIMIT 2
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();
$appointments = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
}
mysqli_close($conn); 
?>

<!-- HTML Notifications -->
<?php if (isset($appointments[0])): ?>
    <div class="notification">
        <div class="icon">
            <span class="material-icons-sharp">edit</span>
        </div>
        <div class="content">
            <div class="info">
                <h3>Upcoming</h3>
                <small class="text_muted"> 
                    <?php echo isset($appointments[1]) ? date('h:i A', strtotime($appointments[1]['appointment_time'])) : 'N/A'; ?> - Unknown
                </small>
            </div>
            <span class="material-icons-sharp">more_vert</span>
        </div>
    </div>
<?php else: ?>
    <div class="notification">
        <div class="icon">
            <span class="material-icons-sharp">edit</span>
        </div>
        <div class="content">
            <div class="info">
                <h3>No Upcoming Appointments</h3>
                <small class="text_muted">No appointments scheduled for today.</small>
            </div>
            <span class="material-icons-sharp">more_vert</span>
        </div>
    </div>
<?php endif; ?>


<div class="notification add-reminder" onclick="window.location.href='scheduleAppointment.php';">
    <div>
        <span class="material-icons-sharp">add</span>
        <h3>Add Reminder</h3>
    </div>
</div>

            </div>

        </div>


    </div>
    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
</body>

</html>