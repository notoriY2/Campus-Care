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
                 A.status,
                 A.reason
          FROM appointments A
          JOIN patients P ON A.patient_id = P.patient_id
          LEFT JOIN students S ON P.student_id = S.student_id
          LEFT JOIN staff ST ON P.staff_id = ST.staff_id
          WHERE A.staff_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();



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
if ($scheduledAppointmentsStmt) mysqli_stmt_close($scheduledAppointmentsStmt);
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
    <style>
        .icon {
            cursor: pointer;
            transition: color 0.3s ease;
        }
    
        .check-icon:hover {
            color: darkgreen;
            transform: translatey(10%);
        }
    
        .times-icon:hover {
            color: darkred;
            transform: translatey(10%);
        }
    </style>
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
        <a href="HealthCareStuff.php">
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
        <div class="menu-item active">
            <a href="#" class="menu-link active">
                <span class="material-icons-sharp">calendar_today</span>
                <h3>Appointments</h3>
                <span class="message-count"><?php echo $scheduledAppointments; ?></span>
            </a>
            <div class="submenu">
                <a href="scheduleAppointment.php">Schedule Appointments</a>
                <a href="appointment.php">View Appointments</a>
                <a href="appointmentRequests.php" class="active">Appointment Requests</a>
            </div>
        </div>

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
            <h1>Appointments Requests</h1>
            <!-- Recent patients Table -->
            <div class="recent-patients">
                <table id="patientsTable" class="display">
                    <thead>
                        <tr>
                        <th>Appointment ID</th>
                            <th>Patient Name</th>
                            <th>Reason</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>
                                        <td>{$row['appointment_id']}</td>
                                        <td>{$row['patient_name']}</td>
                                        <td>{$row['reason']}</td>
                                        <td>{$row['appointment_date']}</td>
                                        <td>{$row['appointment_time']}</td>
                                        <td class='status-{$row['status']}'>{$row['status']}</td>
                                        <td>
                            <span class='material-icons-sharp check-icon icon' 
                                  data-id='{$row['appointment_id']}' 
                                  style='margin-right: 10px; color: green; cursor: pointer;'>check</span>
                            <span class='material-icons-sharp times-icon icon' 
                                  data-id='{$row['appointment_id']}' 
                                  style='color: red; cursor: pointer;'>close</span>
                        </td>
                                      </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7'>No appointments found.</td></tr>";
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
    $('.check-icon').click(function() {
        var appointmentId = $(this).data('id');
        $.ajax({
            url: 'update_appointment.php',
            type: 'POST',
            data: { id: appointmentId, action: 'complete' },
            success: function(response) {
                location.reload(); // Reload the page to reflect the changes
            }
        });
    });

    $('.times-icon').click(function() {
        var appointmentId = $(this).data('id');
        $.ajax({
            url: 'delete_appointment.php',
            type: 'POST',
            data: { id: appointmentId },
            success: function(response) {
                location.reload(); // Reload the page to reflect the changes
            }
        });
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

</html><?php  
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
$staffDetailsQuery = "SELECT first_name, last_name, image, role FROM Staff WHERE staff_id = ?";
$staffDetailsStmt = $conn->prepare($staffDetailsQuery);
$staffDetailsStmt->bind_param('i', $staff_id);
$staffDetailsStmt->execute();
$staffDetailsResult = $staffDetailsStmt->get_result();
$staffDetails = $staffDetailsResult->fetch_assoc();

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
                 A.status,
                 A.reason
          FROM Appointments A
          JOIN Patients P ON A.patient_id = P.patient_id
          LEFT JOIN Students S ON P.student_id = S.student_id
          LEFT JOIN Staff ST ON P.staff_id = ST.staff_id
          WHERE A.staff_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();



// Query to get the number of scheduled appointments for the logged-in staff
$scheduledAppointmentsQuery = "SELECT COUNT(*) as total FROM Appointments WHERE staff_id = ? AND status = 'Scheduled'";
$scheduledAppointmentsStmt = mysqli_prepare($conn, $scheduledAppointmentsQuery);
if (!$scheduledAppointmentsStmt) {
    die('Error preparing statement: ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($scheduledAppointmentsStmt, 'i', $staff_id);
mysqli_stmt_execute($scheduledAppointmentsStmt);
$scheduledAppointmentsResult = mysqli_stmt_get_result($scheduledAppointmentsStmt);
$scheduledAppointments = mysqli_fetch_assoc($scheduledAppointmentsResult)['total'];
if ($scheduledAppointmentsStmt) mysqli_stmt_close($scheduledAppointmentsStmt);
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
    <style>
        .icon {
            cursor: pointer;
            transition: color 0.3s ease;
        }
    
        .check-icon:hover {
            color: darkgreen;
            transform: translatey(10%);
        }
    
        .times-icon:hover {
            color: darkred;
            transform: translatey(10%);
        }
    </style>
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
        <a href="HealthCareStuff.php">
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
        <div class="menu-item active">
            <a href="#" class="menu-link active">
                <span class="material-icons-sharp">calendar_today</span>
                <h3>Appointments</h3>
                <span class="message-count"><?php echo $scheduledAppointments; ?></span>
            </a>
            <div class="submenu">
                <a href="scheduleAppointment.php">Schedule Appointments</a>
                <a href="appointment.php">View Appointments</a>
                <a href="appointmentRequests.php" class="active">Appointment Requests</a>
            </div>
        </div>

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
            <h1>Appointments Requests</h1>
            <!-- Recent patients Table -->
            <div class="recent-patients">
                <table id="patientsTable" class="display">
                    <thead>
                        <tr>
                        <th>Appointment ID</th>
                            <th>Patient Name</th>
                            <th>Reason</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>
                                        <td>{$row['appointment_id']}</td>
                                        <td>{$row['patient_name']}</td>
                                        <td>{$row['reason']}</td>
                                        <td>{$row['appointment_date']}</td>
                                        <td>{$row['appointment_time']}</td>
                                        <td class='status-{$row['status']}'>{$row['status']}</td>
                                        <td>
                            <span class='material-icons-sharp check-icon icon' 
                                  data-id='{$row['appointment_id']}' 
                                  style='margin-right: 10px; color: green; cursor: pointer;'>check</span>
                            <span class='material-icons-sharp times-icon icon' 
                                  data-id='{$row['appointment_id']}' 
                                  style='color: red; cursor: pointer;'>close</span>
                        </td>
                                      </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7'>No appointments found.</td></tr>";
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
    $('.check-icon').click(function() {
        var appointmentId = $(this).data('id');
        $.ajax({
            url: 'update_appointment.php',
            type: 'POST',
            data: { id: appointmentId, action: 'complete' },
            success: function(response) {
                location.reload(); // Reload the page to reflect the changes
            }
        });
    });

    $('.times-icon').click(function() {
        var appointmentId = $(this).data('id');
        $.ajax({
            url: 'delete_appointment.php',
            type: 'POST',
            data: { id: appointmentId },
            success: function(response) {
                location.reload(); // Reload the page to reflect the changes
            }
        });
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

</html><?php  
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
$staffDetailsQuery = "SELECT first_name, last_name, image, role FROM Staff WHERE staff_id = ?";
$staffDetailsStmt = $conn->prepare($staffDetailsQuery);
$staffDetailsStmt->bind_param('i', $staff_id);
$staffDetailsStmt->execute();
$staffDetailsResult = $staffDetailsStmt->get_result();
$staffDetails = $staffDetailsResult->fetch_assoc();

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
                 A.status,
                 A.reason
          FROM Appointments A
          JOIN Patients P ON A.patient_id = P.patient_id
          LEFT JOIN Students S ON P.student_id = S.student_id
          LEFT JOIN Staff ST ON P.staff_id = ST.staff_id
          WHERE A.staff_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();



// Query to get the number of scheduled appointments for the logged-in staff
$scheduledAppointmentsQuery = "SELECT COUNT(*) as total FROM Appointments WHERE staff_id = ? AND status = 'Scheduled'";
$scheduledAppointmentsStmt = mysqli_prepare($conn, $scheduledAppointmentsQuery);
if (!$scheduledAppointmentsStmt) {
    die('Error preparing statement: ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($scheduledAppointmentsStmt, 'i', $staff_id);
mysqli_stmt_execute($scheduledAppointmentsStmt);
$scheduledAppointmentsResult = mysqli_stmt_get_result($scheduledAppointmentsStmt);
$scheduledAppointments = mysqli_fetch_assoc($scheduledAppointmentsResult)['total'];
if ($scheduledAppointmentsStmt) mysqli_stmt_close($scheduledAppointmentsStmt);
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
    <style>
        .icon {
            cursor: pointer;
            transition: color 0.3s ease;
        }
    
        .check-icon:hover {
            color: darkgreen;
            transform: translatey(10%);
        }
    
        .times-icon:hover {
            color: darkred;
            transform: translatey(10%);
        }
    </style>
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
        <a href="HealthCareStuff.php">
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
        <div class="menu-item active">
            <a href="#" class="menu-link active">
                <span class="material-icons-sharp">calendar_today</span>
                <h3>Appointments</h3>
                <span class="message-count"><?php echo $scheduledAppointments; ?></span>
            </a>
            <div class="submenu">
                <a href="scheduleAppointment.php">Schedule Appointments</a>
                <a href="appointment.php">View Appointments</a>
                <a href="appointmentRequests.php" class="active">Appointment Requests</a>
            </div>
        </div>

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
            <h1>Appointments Requests</h1>
            <!-- Recent patients Table -->
            <div class="recent-patients">
                <table id="patientsTable" class="display">
                    <thead>
                        <tr>
                        <th>Appointment ID</th>
                            <th>Patient Name</th>
                            <th>Reason</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>
                                        <td>{$row['appointment_id']}</td>
                                        <td>{$row['patient_name']}</td>
                                        <td>{$row['reason']}</td>
                                        <td>{$row['appointment_date']}</td>
                                        <td>{$row['appointment_time']}</td>
                                        <td class='status-{$row['status']}'>{$row['status']}</td>
                                        <td>
                            <span class='material-icons-sharp check-icon icon' 
                                  data-id='{$row['appointment_id']}' 
                                  style='margin-right: 10px; color: green; cursor: pointer;'>check</span>
                            <span class='material-icons-sharp times-icon icon' 
                                  data-id='{$row['appointment_id']}' 
                                  style='color: red; cursor: pointer;'>close</span>
                        </td>
                                      </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7'>No appointments found.</td></tr>";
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
    $('.check-icon').click(function() {
        var appointmentId = $(this).data('id');
        $.ajax({
            url: 'update_appointment.php',
            type: 'POST',
            data: { id: appointmentId, action: 'complete' },
            success: function(response) {
                location.reload(); // Reload the page to reflect the changes
            }
        });
    });

    $('.times-icon').click(function() {
        var appointmentId = $(this).data('id');
        $.ajax({
            url: 'delete_appointment.php',
            type: 'POST',
            data: { id: appointmentId },
            success: function(response) {
                location.reload(); // Reload the page to reflect the changes
            }
        });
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