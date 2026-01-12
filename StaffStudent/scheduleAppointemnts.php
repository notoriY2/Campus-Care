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

// Fetch Healthcare Staff for Provider Dropdown
$providers = [];
$query = "SELECT staff_id, first_name, last_name FROM staff WHERE role = 'Healthcare Staff'";
$result = $conn->query($query);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $providers[] = $row; // Add each staff to the providers array
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $healthcare_staff = $_POST['healthcare_staff'];
    $appointment_reason = $_POST['appointment_reason'];

    // Insert appointment details into the database
    $insert_query = "INSERT INTO appointments (patient_id, staff_id, appointment_date, appointment_time, reason, status) VALUES (?, ?, ?, ?, ?, 'Scheduled')";
    $stmt = mysqli_prepare($conn, $insert_query);
    mysqli_stmt_bind_param($stmt, 'iisss', $patient_id, $healthcare_staff, $appointment_date, $appointment_time, $appointment_reason);
    
    if (mysqli_stmt_execute($stmt)) {
        // Set a success message
        $_SESSION['success_message'] = "Appointment scheduled successfully!";
        header("Location: scheduleAppointemnts.php");
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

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
        .form-actions {
            display: flex;
            justify-content: space-between;
        }
        .form-actions button {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            background-color: #28a745;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
        }
        .form-actions button.reset {
            background-color: #dc3545;
        }
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border: 1px solid #c3e6cb;
            margin-bottom: 10px;
            display: none; /* Initially hidden */
        }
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
                        <a href="scheduleAppointemnts.php" class="active">Schedule Appointments</a>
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
            <h1>Schedule an Appointment</h1>
            <!-- Recent patients Table -->
            <div class="treatment-form">
            <?php if (isset($_SESSION['success_message'])): ?>
    <div class="success-message">
        <?php echo $_SESSION['success_message']; ?>
    </div>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

                <!-- Appointment Form -->
        <form action="scheduleAppointemnts.php" method="POST">
            <div class="form-group">
                <label for="appointment-date">Appointment Date</label>
                <input type="date" id="appointment-date" name="appointment_date" required>
            </div>

            <div class="form-group">
                <label for="appointment-time">Appointment Time</label>
                <input type="time" id="appointment-time" name="appointment_time" required>
            </div>

            <div class="form-group">
                <label for="healthcare-staff">Healthcare Staff</label>
                <select id="healthcare-staff" name="healthcare_staff" required>
                    <option value="" disabled selected>Select healthcare staff</option>
                    <?php
        // Dynamically generate provider options
        foreach ($providers as $provider) {
            echo '<option value="' . $provider['staff_id'] . '">' . $provider['first_name'] . ' ' . $provider['last_name'] . '</option>';
        }
        ?>
                </select>
            </div>

            <div class="form-group">
                <label for="appointment-reason">Reason for Appointment</label>
                <textarea id="appointment-reason" name="appointment_reason" placeholder="Describe the reason for your visit" required></textarea>
            </div>

            <div class="form-actions">
                <button type="submit">Submit Appointment</button>
            </div>
        </form>              
            </div>
            <!-- End of Recent patients -->
        </main>
        <!-- End of Main Content -->
    </div>

    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
    <script>
        window.onload = function() {
            // Show success message if it exists
            const successMessage = document.querySelector('.success-message');
            if (successMessage) {
                successMessage.style.display = 'block';
                // Hide message after 5 seconds
                setTimeout(function() {
                    successMessage.style.display = 'none';
                }, 5000);
            }
        };
    </script>
</body>

</html>