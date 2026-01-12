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

$staff_id = $_SESSION['staff_id']; // Get the logged-in staff ID
// Fetch staff details from database
$staffDetailsQuery = "SELECT first_name, last_name, image, role FROM staff WHERE staff_id = ?";
$staffDetailsStmt = $conn->prepare($staffDetailsQuery);
$staffDetailsStmt->bind_param('i', $staff_id);
$staffDetailsStmt->execute();
$staffDetailsResult = $staffDetailsStmt->get_result();
$staffDetails = $staffDetailsResult->fetch_assoc();
// Retrieve alert messages from the session
if (isset($_SESSION['alertStyle']) && isset($_SESSION['statusMsg'])) {
    $alertStyle = $_SESSION['alertStyle'];
    $statusMsg = $_SESSION['statusMsg'];

    // Clear alert messages from the session
    unset($_SESSION['alertStyle']);
    unset($_SESSION['statusMsg']);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_number = $_POST['patient-name'];
    $referral_date = $_POST['referral-date'];
    $referred_to = $_POST['referred_to'];
    $reason = $_POST['reason'];

    // Get the staff_id from session (logged-in staff who is referring the patient)
    $logged_in_staff_id = $_SESSION['staff_id'];

    // Initialize patient ID
    $patient_id = null;

    // Search for patient by student_number or staff_number
    $query = "SELECT P.patient_id 
              FROM patients P 
              JOIN students S ON S.student_id = P.student_id
              WHERE S.student_number = ?
              UNION
              SELECT P.patient_id 
              FROM patients P 
              JOIN staff T ON T.staff_id = P.staff_id 
              WHERE T.staff_number = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $patient_number, $patient_number);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        // Patient found
        $stmt->bind_result($patient_id);
        $stmt->fetch();
        
        // Insert referral details into Referrals table (including the logged-in staff's ID)
        $insert_referral = "INSERT INTO referrals (patient_id, staff_id, referral_date, referred_to, reason, status) 
                            VALUES (?, ?, ?, ?, ?, 'Pending')";
        $stmt_referral = $conn->prepare($insert_referral);
        $stmt_referral->bind_param("iisss", $patient_id, $logged_in_staff_id, $referral_date, $referred_to, $reason);
        $stmt_referral->execute();

        if ($stmt_referral->affected_rows > 0) {
            $_SESSION['alertStyle'] = 'alert-success';
            $_SESSION['statusMsg'] = 'Referral added successfully.';
        } else {
            $_SESSION['alertStyle'] = 'alert-danger';
            $_SESSION['statusMsg'] = 'Failed to add referral.';
        }

    } else {
        // Neither student nor staff found as a patient
        $_SESSION['alertStyle'] = 'alert-danger';
        $_SESSION['statusMsg'] = 'The person is not registered as a patient. Please check the number and try again.';
    }

    // Close connections before redirect
    $stmt->close();
    $stmt_referral->close();
    $conn->close();

    // Redirect to the form to show message
    header("Location: newReferral.php");
    exit();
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
        <div class="menu-item active">
            <a href="#" class="menu-link active">
                <span class="material-icons-sharp">swap_horiz</span>
                <h3>Referrals</h3>
            </a>
            <div class="submenu">
                <a href="newReferral.php" class="active">New Referral</a>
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
        <a href="#../php/logout.php">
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
            <h1>Add New Referral</h1>
            <!-- Recent patients Table -->
            <div class="treatment-form">
            <?php if (!empty($statusMsg)) { ?>
    <div class="alert <?php echo $alertStyle; ?>" role="alert">
        <?php echo $statusMsg; ?>
    </div>
<?php } ?>
            <form action="newReferral.php" method="POST">
        <div class="form-group">
            <label for="patient-name">Patient Student/Staff No.</label>
            <input type="text" id="patient-name" name="patient-name" placeholder="Enter Student/Staff Number" required>
        </div>
    
        <div class="form-group">
            <label for="referral-date">Referral Date</label>
            <input type="date" id="referral-date" name="referral-date" required>
        </div>
        <div class="form-group">
            <label for="referred_to">Referral To</label>
            <input type="text" id="referred_to" name="referred_to" placeholder="Where to refer" required>
        </div>
        <div class="form-group">
            <label for="reason">Reason</label>
            <textarea id="reason" name="reason" rows="4" placeholder="Enter a reason" required></textarea>
        </div>
        <div class="form-group">
            <button type="submit">Add Referral</button>
        </div>
    </form>
            </div>                            
        </main>
        <!-- End of Main Content -->
    </div>

    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
    <script>
    window.onload = function() {
        // Auto-hide alert message with fade-out effect
        const alertElement = document.querySelector('.alert');
        if (alertElement) {
            // Set the timeout to start fading the alert after 5 seconds
            setTimeout(function () {
                alertElement.style.transition = 'opacity 0.6s'; // Smooth opacity transition
                alertElement.style.opacity = '0'; // Fade out effect

                // Wait for the transition to complete before hiding the element
                setTimeout(function () {
                    alertElement.style.display = 'none';
                }, 600); // Time matches the transition duration
            }, 5000); // Wait 5 seconds before starting the fade-out
        }
    }
</script>
</body>

</html>