<?php
session_start();
include '../php/config.php'; // Database connection

// Check if staff_id exists in session
if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login1.php"); // Redirect to login if staff_id is missing
    exit();
}

$staff_id = $_SESSION['staff_id']; // Get the logged-in staff ID
$successMessage = ""; // Initialize success message

// Fetch staff details from database
$staffDetailsQuery = "SELECT first_name, last_name, image, role FROM staff WHERE staff_id = ?";
$staffDetailsStmt = $conn->prepare($staffDetailsQuery);
$staffDetailsStmt->bind_param('i', $staff_id);
$staffDetailsStmt->execute();
$staffDetailsResult = $staffDetailsStmt->get_result();
$staffDetails = $staffDetailsResult->fetch_assoc();
// Check if the request is valid (type and id in URL)
if (isset($_GET['type']) && isset($_GET['id'])) {
    $type = $_GET['type']; // Expect 'Student' or 'Staff'
    $id = $_GET['id'];

    // Initialize patient_id
    $patient_id = null;

    // Query based on the type (Student or Staff)
    if ($type === 'Student') {
        // Fetch patient_id from Patients table using student_id
        $patient_query = "SELECT patient_id FROM patients WHERE student_id = ?";
    } elseif ($type === 'Staff') {
        // Fetch patient_id from Patients table using staff_id
        $patient_query = "SELECT patient_id FROM patients WHERE staff_id = ?";
    }
    
    $stmt = $conn->prepare($patient_query);
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $stmt->bind_result($patient_id);
    $stmt->fetch();
    $stmt->close();
    
    if (empty($patient_id)) {
        die('Error: Patient not found for the given ID.');
    }    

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
        END AS role,
        CASE
            WHEN p.student_id IS NOT NULL THEN s.student_number
            ELSE sf.staff_number
        END AS identifier,
        CASE
            WHEN p.student_id IS NOT NULL THEN s.contact_number
            ELSE sf.contact_number
        END AS contact_number,
        CASE
            WHEN p.student_id IS NOT NULL THEN s.image
            ELSE sf.image
        END AS image,
        p.student_id,
        p.staff_id
    FROM patients p
    LEFT JOIN students s ON p.student_id = s.student_id
    LEFT JOIN staff sf ON p.staff_id = sf.staff_id
    WHERE p.patient_id = ?
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if (!$result) {
        die('Error: ' . mysqli_error($conn));
    }
    
    $person = $result->fetch_assoc();
    $stmt->close();
    
    // Fetch treatments for the patient
    $treatment_query = "
        SELECT 
            t.treatment_date,
            t.appointment_id,
            t.treatment_details,
            CONCAT(s.first_name, ' ', s.last_name) AS provider_name
        FROM treatments t
        LEFT JOIN staff s ON t.provider_id = s.staff_id
        WHERE t.patient_id = ?
        ORDER BY t.treatment_date DESC
    ";

    $stmt = $conn->prepare($treatment_query);
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $treatment_result = $stmt->get_result();

    if (!$treatment_result) {
        die('Error: ' . mysqli_error($conn));
    }

    $treatments = $treatment_result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $conn->close();
} else {
    echo "Invalid request.";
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
                <span class="message-count">27<?php echo $scheduledAppointments; ?>
            <div class="submenu">
                <a href="scheduleAppointment.php">Schedule Appointments</a>
                <a href="appointment.php">View Appointments</a>
                <a href="appointmentRequests.php">Appointment Requests</a>
            </div>
        </div>

        <!-- Medical Records -->
        <div class="menu-item active">
            <a href="#" class="menu-link active">
                <span class="material-icons-sharp">folder_shared</span>
                <h3>Medical Records</h3>
            </a>
            <div class="submenu">
                <a href="viewPatientHistory.php">Patient History</a>
                <a href="viewTreatmentLogs.php" class="active">Treatment Logs</a>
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
            <h1>Treatment Logs</h1>
            <!-- Recent patients Table -->
            <div class="recent-patients">
            <table id="patientsTable" class="display">
    <thead>
        <tr>
            <th>Date</th>
            <th>Appointment ID</th>
            <th>Treatment Details</th>
            <th>Administered By</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($treatments)): ?>
        <tr>
            <td colspan="4">No treatments found.</td>
        </tr>
    <?php else: ?>
        <?php foreach ($treatments as $treatment): ?>
            <tr>
                <td><?php echo htmlspecialchars($treatment['treatment_date']); ?></td>
                <td><?php echo htmlspecialchars($treatment['appointment_id']); ?></td>
                <td><?php echo htmlspecialchars($treatment['treatment_details']); ?></td>
                <td><?php echo htmlspecialchars($treatment['provider_name']); ?></td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</tbody>
</table>
            </div>            
        </main>
        <!-- End of Main Content -->
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>
    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
    <script>
        window.onload = function() {
        // Auto-hide alert message with fade-out effect
        const alertElement = document.querySelector('.alert');
        if (alertElement) {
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