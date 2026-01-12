<?php
session_start();
include '../php/config.php'; // Database connection

// Check if staff_id exists in session
if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login1.php"); // Redirect to login if staff_id is missing
    exit();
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

$staff_id = $_SESSION['staff_id']; // Get the logged-in staff ID

// Fetch staff details from database
$staffDetailsQuery = "SELECT first_name, last_name, image, role FROM staff WHERE staff_id = ?";
$staffDetailsStmt = $conn->prepare($staffDetailsQuery);
$staffDetailsStmt->bind_param('i', $staff_id);
$staffDetailsStmt->execute();
$staffDetailsResult = $staffDetailsStmt->get_result();
$staffDetails = $staffDetailsResult->fetch_assoc();
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_or_staff_number = $_POST['patient-name'];
    $appointment_date = $_POST['appointment-date'];
    $appointment_time = $_POST['appointment-time'];
    $comments = $_POST['comments'];
    
    // Get the staff_id from session
    $staff_id = $_SESSION['staff_id'];

    // Initialize patient ID
    $patient_id = null;

    // Search for student by student_number
    $query = "SELECT P.patient_id 
              FROM students S 
              JOIN patients P ON S.student_id = P.student_id 
              WHERE S.student_number = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $student_or_staff_number);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        // Student found as a patient
        $stmt->bind_result($patient_id);
        $stmt->fetch();
    } else {
        // Search for staff by staff_number
        $query = "SELECT P.patient_id 
                  FROM staff T 
                  JOIN patients P ON T.staff_id = P.staff_id 
                  WHERE T.staff_number = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $student_or_staff_number);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            // Staff found as a patient
            $stmt->bind_result($patient_id);
            $stmt->fetch();
        } else {
            // Neither student nor staff found as a patient
            $_SESSION['alertStyle'] = 'alert-danger';
            $_SESSION['statusMsg'] = 'The person is not registered as a patient. Please check the number and try again.';
            header("Location: scheduleAppointment.php"); // Redirect back to the form
            exit();
        }
    }

    // Insert appointment details into Appointments table if patient_id is found
    if ($patient_id) {
        $insert_appointment = "INSERT INTO appointments (patient_id, staff_id, appointment_date, appointment_time, reason) VALUES (?, ?, ?, ?, ?)";
        $stmt_appointment = $conn->prepare($insert_appointment);
        $stmt_appointment->bind_param("iisss", $patient_id, $staff_id, $appointment_date, $appointment_time, $comments);
        $stmt_appointment->execute();

        if ($stmt_appointment->affected_rows > 0) {
            $_SESSION['alertStyle'] = 'alert-success';
            $_SESSION['statusMsg'] = 'Appointment scheduled successfully.';
        } else {
            $_SESSION['alertStyle'] = 'alert-danger';
            $_SESSION['statusMsg'] = 'Failed to schedule appointment.';
        }

        // Redirect to the form to show message
        header("Location: scheduleAppointment.php");
        exit();
    }

    // Close connections
    $stmt->close();
    $stmt_appointment->close();
    $conn->close();
}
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
                <a href="scheduleAppointment.php" class="active">Schedule Appointments</a>
                <a href="appointment.php">View Appointments</a>
                <a href="appointmentRequests.php">Appointment Requests</a>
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
            <h1>Schedule an Appointment</h1>

            <!-- Recent patients Table -->
            <div class="treatment-form">
            <?php if (!empty($statusMsg)) { ?>
    <div class="alert <?php echo $alertStyle; ?>" role="alert">
        <?php echo $statusMsg; ?>
    </div>
<?php } ?>
            <form method="post" action="">
                    <div class="form-group">
                        <label for="patient-name">Patient Student/Staff No.</label>
                        <input type="text" id="patient-name" name="patient-name" placeholder="Enter Student/Staff Number" required>
                    </div>
        
                    <div class="form-group">
                        <label for="appointment-date">Appointment Date</label>
                        <input type="date" id="appointment-date" name="appointment-date" required>
                    </div>
        
                    <div class="form-group">
                        <label for="appointment-time">Appointment Time</label>
                        <input type="time" id="appointment-time" name="appointment-time" required>
                    </div>
        
                    <div class="form-group">
                        <label for="comments">Additional Comments</label>
                        <textarea id="comments" name="comments" placeholder="Provide any additional information/Reason (optional)"></textarea>
                    </div>
        
                    <button type="submit">Submit</button>
                </form>               
            </div>
            <!-- End of Recent patients -->
        </main>
        <!-- End of Main Content -->
    </div>

    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
    <script>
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
    </script>
</body>

</html>