<?php  
session_start();
include '../php/config.php'; // Database connection
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

// Fetch student details from database
$studentDetailsQuery = "SELECT first_name, last_name, image, role FROM students WHERE student_id = ?";
$studentDetailsStmt = $conn->prepare($studentDetailsQuery);
$studentDetailsStmt->bind_param('i', $student_id);
$studentDetailsStmt->execute();
$studentDetailsResult = $studentDetailsStmt->get_result();
$studentDetails = $studentDetailsResult->fetch_assoc();


// Query to get the total number of appointments for the logged-in student
$totalAppointmentsQuery = "SELECT COUNT(*) as total FROM appointments WHERE patient_id = ?";
$totalAppointmentsStmt = mysqli_prepare($conn, $totalAppointmentsQuery);
mysqli_stmt_bind_param($totalAppointmentsStmt, 'i', $student_id);
mysqli_stmt_execute($totalAppointmentsStmt);
$totalAppointmentsResult = mysqli_stmt_get_result($totalAppointmentsStmt);
$totalAppointments = mysqli_fetch_assoc($totalAppointmentsResult)['total'];

// Fetch appointments for the logged-in patient's patient_id
$appointments_query = "
    SELECT A.appointment_date, A.appointment_time, A.reason, A.status, 
           S.first_name AS staff_first_name, S.last_name AS staff_last_name 
    FROM appointments A
    JOIN staff S ON A.staff_id = S.staff_id
    WHERE A.patient_id = ?
    ORDER BY A.appointment_date DESC LIMIT 5 ";
    
$appointments_stmt = mysqli_prepare($conn, $appointments_query);
mysqli_stmt_bind_param($appointments_stmt, 'i', $patient_id);
mysqli_stmt_execute($appointments_stmt);
$appointments_result = mysqli_stmt_get_result($appointments_stmt);

// Fetch referral records
$referrals_query = "
    SELECT R.referral_date, R.referred_to, R.reason, 
           S.first_name AS staff_first_name, S.last_name AS staff_last_name
    FROM referrals R
    JOIN staff S ON R.staff_id = S.staff_id
    WHERE R.patient_id = ?
    ORDER BY R.referral_date DESC";

$referrals_stmt = mysqli_prepare($conn, $referrals_query);
mysqli_stmt_bind_param($referrals_stmt, 'i', $patient_id);
mysqli_stmt_execute($referrals_stmt);
$referrals_result = mysqli_stmt_get_result($referrals_stmt);


// Fetch treatments
$treatments_query = "
    SELECT T.treatment_date, T.treatment_details, 
           S.first_name AS staff_first_name, S.last_name AS staff_last_name, 
           A.appointment_date, A.appointment_time
    FROM treatments T
    JOIN staff S ON T.provider_id = S.staff_id
    JOIN appointments A ON T.appointment_id = A.appointment_id
    WHERE T.patient_id = ?
    ORDER BY T.treatment_date DESC";

$treatments_stmt = mysqli_prepare($conn, $treatments_query);
mysqli_stmt_bind_param($treatments_stmt, 'i', $patient_id);
mysqli_stmt_execute($treatments_stmt);
$treatments_result = mysqli_stmt_get_result($treatments_stmt);

// Query to get the total number of appointments for the logged-in student
$totalAppointmentsQuery = "SELECT COUNT(*) as total FROM appointments WHERE patient_id = ?";
$totalAppointmentsStmt = mysqli_prepare($conn, $totalAppointmentsQuery);
mysqli_stmt_bind_param($totalAppointmentsStmt, 'i', $patient_id);  // Use patient_id instead of student_id
mysqli_stmt_execute($totalAppointmentsStmt);
$totalAppointmentsResult = mysqli_stmt_get_result($totalAppointmentsStmt);
$totalAppointments = mysqli_fetch_assoc($totalAppointmentsResult)['total'];

// Query to get the total number of treatments for the logged-in student
$totalTreatmentsQuery = "SELECT COUNT(*) as total FROM treatments WHERE patient_id = ?";
$totalTreatmentsStmt = mysqli_prepare($conn, $totalTreatmentsQuery);
mysqli_stmt_bind_param($totalTreatmentsStmt, 'i', $patient_id);
mysqli_stmt_execute($totalTreatmentsStmt);
$totalTreatmentsResult = mysqli_stmt_get_result($totalTreatmentsStmt);
$totalTreatments = mysqli_fetch_assoc($totalTreatmentsResult)['total'];

// Query to get the total number of referrals for the logged-in student
$totalReferralsQuery = "SELECT COUNT(*) as total FROM referrals WHERE patient_id = ?";
$totalReferralsStmt = mysqli_prepare($conn, $totalReferralsQuery);
mysqli_stmt_bind_param($totalReferralsStmt, 'i', $patient_id);
mysqli_stmt_execute($totalReferralsStmt);
$totalReferralsResult = mysqli_stmt_get_result($totalReferralsStmt);
$totalReferrals = mysqli_fetch_assoc($totalReferralsResult)['total'];

// Query to get the total number of treatments
$totalTreatmentQuery = "SELECT COUNT(*) as total FROM treatments";
$totalTreatmentStmt = mysqli_prepare($conn, $totalTreatmentQuery);
if (!$totalTreatmentStmt) {
    die('Error preparing statement: ' . mysqli_error($conn));
}
mysqli_stmt_execute($totalTreatmentStmt);
$totalTreatmentResult = mysqli_stmt_get_result($totalTreatmentStmt);
$totalTreatment = mysqli_fetch_assoc($totalTreatmentResult)['total'];

// Query to get the total number of appointments
$totalAppointmentQuery = "SELECT COUNT(*) as total FROM appointments";
$totalAppointmentResult = mysqli_query($conn, $totalAppointmentQuery);
if (!$totalAppointmentResult) {
    die('Error executing query: ' . mysqli_error($conn));
}
$totalAppointment = mysqli_fetch_assoc($totalAppointmentResult)['total'];

// Query to get the total number of appointments
$totalReferralQuery = "SELECT COUNT(*) as total FROM referrals";
$totalReferralResult = mysqli_query($conn, $totalReferralQuery);
if (!$totalReferralResult) {
    die('Error executing query: ' . mysqli_error($conn));
}
$totalReferral = mysqli_fetch_assoc($totalReferralResult)['total'];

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
        <a href="StaffStudent.php" class="active">
            <span class="material-icons-sharp">dashboard</span>
            <h3>Dashboard</h3>
        </a>

        <a href="profile.php">
            <span class="material-icons-sharp">account_circle</span>
            <h3>My Health Profile</h3>
        </a>

        <!-- Appointments -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">calendar_today</span>
                <h3>Appointments</h3>
                <span class="message-count"><?php echo $scheduledAppointments; ?></span>
            </a>
            <div class="submenu">
                <a href="scheduleAppointemnts.php">Schedule Appointments</a>
                <a href="myAppointments.php">View My Appointments</a>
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
            <h1>Analytics</h1>
            <!-- Analyses -->
            <div class="analyse">
                <div class="sales">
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
                <div class="visits">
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
                <div class="searches">
                    <div class="status">
                        <div class="info">
                            <h3>Total Referrals</h3>
                            <h1><?php echo $totalReferrals; ?></h1>
                        </div>
                        <div class="progresss">
                            <svg>
                                <circle cx="38" cy="38" r="36"></circle>
                            </svg>
                            <div class="percentage">
                                <p><?php echo round(($totalReferrals / $totalReferral) * 100); ?>%</p>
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
                        <p>Hey, <b><?php echo htmlspecialchars($studentDetails['first_name'] . ' ' . $studentDetails['last_name']); ?></b></p>
                        <small class="text-muted"><?php echo htmlspecialchars($studentDetails['role']); ?></small>
                    </div>
                    <div class="profile-photo">
                    <img src="../<?php echo htmlspecialchars($studentDetails['image']); ?>" alt="Profile Image">
                    </div>
                </div>

            </div>
            <!-- End of Nav -->

            <div class="user-profile">
    <div class="logo">
        <img src="../<?php echo htmlspecialchars($studentDetails['image']); ?>" alt="Profile Picture">
        <h2><?php echo htmlspecialchars($studentDetails['first_name']) . ' ' . htmlspecialchars($studentDetails['last_name']); ?></h2>
        <p><?php echo htmlspecialchars($studentDetails['role']); ?></p>
    </div>
</div>

            <div class="reminders">
                <div class="header">
                    <h2>Reminders</h2>
                    <span class="material-icons-sharp">
                        notifications_none
                    </span>
                </div>

                <?php
// Fetch appointments for the logged-in patient on the current day
$query = "
    SELECT A.appointment_id, 
           A.appointment_date, 
           A.appointment_time 
    FROM appointments A
    WHERE A.patient_id = ? AND A.appointment_date = CURDATE()
    ORDER BY A.appointment_time
    LIMIT 2
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $patient_id);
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

                <div class="notification add-reminder" onclick="window.location.href='scheduleAppointemnts.php';">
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