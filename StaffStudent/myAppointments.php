<?php  
session_start();
include '../php/config.php'; // Database connection

// Check if student_id exists in session
if (!isset($_SESSION['student_id'])) {
    header("Location: ../login2.php"); // Redirect to login if student_id is missing
    exit();
}

$student_id = $_SESSION['student_id']; 

// Fetch the patient_id for the logged-in student
$patient_query = "SELECT patient_id FROM patients WHERE student_id = ?";
$patient_stmt = mysqli_prepare($conn, $patient_query);
mysqli_stmt_bind_param($patient_stmt, 'i', $student_id);
mysqli_stmt_execute($patient_stmt);
$patient_result = mysqli_stmt_get_result($patient_stmt);
$patient_data = mysqli_fetch_assoc($patient_result);
$patient_id = @$patient_data['patient_id'];

// Fetch student details from the database
$studentDetailsQuery = "SELECT first_name, last_name, image, role, contact_number, student_number, date_of_birth FROM students WHERE student_id = ?";
$studentDetailsStmt = mysqli_prepare($conn, $studentDetailsQuery);
mysqli_stmt_bind_param($studentDetailsStmt, 'i', $student_id);
mysqli_stmt_execute($studentDetailsStmt);
$studentDetailsResult = mysqli_stmt_get_result($studentDetailsStmt);
$studentDetails = mysqli_fetch_assoc($studentDetailsResult);

// Fetch appointments for the logged-in patient's patient_id
$appointments_query = "
    SELECT A.appointment_date, A.appointment_time, A.reason, A.status, 
           S.first_name AS staff_first_name, S.last_name AS staff_last_name 
    FROM appointments A
    JOIN staff S ON A.staff_id = S.staff_id
    WHERE A.patient_id = ?
    ORDER BY A.appointment_date DESC";
    
$appointments_stmt = mysqli_prepare($conn, $appointments_query);
mysqli_stmt_bind_param($appointments_stmt, 'i', $patient_id);
mysqli_stmt_execute($appointments_stmt);
$appointments_result = mysqli_stmt_get_result($appointments_stmt);

// Query to get the number of scheduled appointments for the logged-in patient
$scheduledAppointmentsQuery = "SELECT COUNT(*) as total FROM appointments WHERE patient_id = ? AND status = 'Scheduled'";
$scheduledAppointmentsStmt = mysqli_prepare($conn, $scheduledAppointmentsQuery);
if (!$scheduledAppointmentsStmt) {
    die('Error preparing statement: ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($scheduledAppointmentsStmt, 'i', $patient_id);
mysqli_stmt_execute($scheduledAppointmentsStmt);
$scheduledAppointmentsResult = mysqli_stmt_get_result($scheduledAppointmentsStmt);
$scheduledAppointments = mysqli_fetch_assoc($scheduledAppointmentsResult)['total'];
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" type="CampusCare-icon" href="../images/3.png">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <title>CampusCare</title>
    <style>
        .status-scheduled { color: blue; }
        .status-completed { color: green; }
        .status-cancelled { color: red; }
    </style>
</head>

<body>

    <div class="container">
        <!-- Sidebar Section -->
        <aside>
            <div class="toggle">
                <div class="logo">
                    <img src="../images/3.png">
                    <h2>Campus<span class="danger">Care</span></h2>
                </div>
                <div class="close" id="close-btn">
                    <span class="material-icons-sharp">close</span>
                </div>
            </div>
        
            <div class="sidebar">
                <!-- Dashboard -->
                <a href="StaffStudent.php">
                    <span class="material-icons-sharp">dashboard</span>
                    <h3>Dashboard</h3>
                </a>
        
                <a href="profile.php">
                    <span class="material-icons-sharp">account_circle</span>
                    <h3>My Health Profile</h3>
                </a>
        
                <!-- Appointments -->
                <div class="menu-item active">
                    <a href="#" class="menu-link active">
                        <span class="material-icons-sharp">calendar_today</span>
                        <h3>Appointments</h3>
                        <span class="message-count"><?php echo $scheduledAppointments; ?></span>
                    </a>
                    <div class="submenu">
                        <a href="scheduleAppointemnts.php">Schedule Appointments</a>
                        <a href="myAppointments.php" class="active">View My Appointments</a>
                    </div>
                </div>
        
                <a href="myTreatments.php">
                    <span class="material-icons-sharp">healing</span>
                    <h3>My Treatments</h3>
                </a>
        
                <!-- Referrals -->
                <a href="myReferrals.php">
                    <span class="material-icons-sharp">swap_horiz</span>
                    <h3>Referrals</h3>
                </a>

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
                        <p>Hey, <b><?php echo htmlspecialchars($studentDetails['first_name'] . ' ' . $studentDetails['last_name']); ?></b></p>
                        <small class="text-muted"><?php echo htmlspecialchars($studentDetails['role']); ?></small>
                    </div>
                    <div class="profile-photo">
                    <img src="../<?php echo htmlspecialchars($studentDetails['image']); ?>" alt="Profile Image">
                    </div>
                </div>

            </div>
            <!-- End of Nav -->
            <h1>My Appointments</h1>
            <!-- Recent patients Table -->
            <div class="recent-patients">
            <table id="patientsTable" class="display">
    <thead>
        <tr>
            <th>Appointment Date</th>
            <th>Appointment Time</th>
            <th>Healthcare Staff</th>
            <th>Status</th>
            <th>Reason</th>
        </tr>
    </thead>
    <tbody>
        <?php
        // Assuming the result is stored in $appointments_result
        if (mysqli_num_rows($appointments_result) > 0) {
            while ($appointment = mysqli_fetch_assoc($appointments_result)) {
                // Format the appointment status class based on its value
                $status_class = '';
                switch ($appointment['status']) {
                    case 'Scheduled':
                        $status_class = 'status-scheduled';
                        break;
                    case 'Completed':
                        $status_class = 'status-completed';
                        break;
                    case 'Cancelled':
                        $status_class = 'status-cancelled';
                        break;
                }
                echo '<tr>';
                echo '<td>' . $appointment['appointment_date'] . '</td>';
                echo '<td>' . $appointment['appointment_time'] . '</td>';
                echo '<td>' . $appointment['staff_first_name'] . ' ' . $appointment['staff_last_name'] . '</td>';
                echo '<td class="' . $status_class . '">' . $appointment['status'] . '</td>';
                echo '<td>' . $appointment['reason'] . '</td>';
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="5">No appointments found.</td></tr>';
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