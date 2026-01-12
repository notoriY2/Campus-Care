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
// Handle form submission to add a new patient
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_patient'])) {
    $pat_number = $_POST['pat_fname']; // Student/Staff number from form
    $pat_ailment = $_POST['pat_ailment'];

    $student_id = null;
    $staff_id = null;

    // Check if the patient is a student
    $stmt = $conn->prepare("SELECT student_id FROM students WHERE student_number = ?");
    $stmt->bind_param('s', $pat_number);
    $stmt->execute();
    $result = $stmt->get_result();
    $studentRecord = $result->fetch_assoc();

    if ($studentRecord) {
        $student_id = $studentRecord['student_id']; // Get student_id if found
    } else {
        // If not a student, check if the patient is a staff member
        $stmt = $conn->prepare("SELECT staff_id FROM staff WHERE staff_number = ?");
        $stmt->bind_param('s', $pat_number);
        $stmt->execute();
        $result = $stmt->get_result();
        $staffRecord = $result->fetch_assoc();

        if ($staffRecord) {
            $staff_id = $staffRecord['staff_id']; // Get staff_id if found
        } else {
            $_SESSION['alertStyle'] = "alert-danger";
            $_SESSION['statusMsg'] = "No student or staff found with the given number.";
            header("Location: patient.php");
            exit();
        }
    }

    // Insert the new patient into the Patients table
    $stmt = $conn->prepare("INSERT INTO patients (student_id, staff_id, patientAilment) VALUES (?, ?, ?)");
    $stmt->bind_param('iis', $student_id, $staff_id, $pat_ailment);

    if ($stmt->execute()) {
        $_SESSION['alertStyle'] = "alert-success";
        $_SESSION['statusMsg'] = "Patient added successfully!";
    } else {
        $_SESSION['alertStyle'] = "alert-danger";
        $_SESSION['statusMsg'] = "Error adding patient: " . $conn->error;
    }

    header("Location: patient.php"); // Redirect after form submission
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
<div class="menu-item active">
    <a href="" class="menu-link active">
        <span class="material-icons-sharp">person_outline</span>
        <h3>Patient Management</h3>
    </a>
    <div class="submenu">
        <a href="managePatient.php">View Patients</a>
        <a href="patient.php" class="active">Add New Patient</a>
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
            <h1>New Patient</h1>
            <!-- Middle Section -->
            <div class="middle">
                <!-- Form row -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="header-title">Fill all fields</h4>
                <?php if (!empty($statusMsg)) { ?>
    <div class="alert <?php echo $alertStyle; ?>" role="alert">
        <?php echo $statusMsg; ?>
    </div>
<?php } ?>
                <!--Add Patient Form-->
                <form method="post">
                                    <div class="form-row">
                                        <div class="form-group col-md-6">
                                            <label for="pat_fname" class="col-form-label">Student/Staff Number</label>
                                            <input type="text" required="required" name="pat_fname" class="form-control" placeholder="Patient's Student/Staff Number">
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label for="pat_ailment" class="col-form-label">Patient Ailment</label>
                                            <input required="required" type="text" name="pat_ailment" class="form-control">
                                        </div>
                                    </div>
                                    <button type="submit" name="add_patient" class="btn btn-primary">Add Patient</button>
                                </form>
                <!--End Patient Form-->
            </div> <!-- end card-body -->
        </div> <!-- end card-->
    </div> <!-- end col -->
</div>
<!-- end row -->
            </div>
            <!-- End of Middle Section -->
        </main>
        <!-- End of Main Content -->
    </div>
    <script src="../javascripts/orders.js"></script>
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