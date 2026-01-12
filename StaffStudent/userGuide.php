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
        h1, h2 {
            color: var(--color-primary);
        }

        p {
            line-height: 1.6;
        }

        ul {
            list-style-type: disc;
            margin-left: 20px;
        }

        ol {
            margin-left: 20px;
        }

        code {
            background-color: var(--color-primary);
            border: 1px solid #e1e1e1;
            padding: 2px 4px;
            border-radius: 4px;
        }

        .step {
            margin-bottom: 20px;
        }

        .step p {
            margin: 10px 0;
        }

        .example {
            background-color: #f4f4f4;
            padding: 10px;
            border-left: 4px solid var(--color-primary);
            margin: 10px 0;
        }

        .button-container {
            display: flex;
            justify-content: space-between;
        }

        .button-container button, .button-container a {
            padding: 10px 20px;
            border: none;
            background-color: var(--color-primary);
            color: var(--color-white);
            border-radius: 4px;
            text-decoration: none;
            cursor: pointer;
        }

        .button-container a {
            background-color: #6c757d;
        }

        .roles-container, .settings-section, .treatment-form {
            margin-top: 20px;
        }

        .roles-table, .settings-section, .treatment-form {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
        }

        .roles-table th, .roles-table td, .settings-section div, .treatment-form label {
            padding: 10px;
            border: 1px solid #ddd;
        }

        .roles-table th {
            background-color: var(--color-primary);
            color: #fff;
        }

        .roles-table td, .settings-section div, .treatment-form label {
            text-align: left;
        }

        .action-buttons button {
            padding: 5px 10px;
            margin-right: 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .save-button {
            background-color: var(--color-success);
            color: var(--color-white);
        }

        .delete-button {
            background-color: var(--color-danger);
            color: var(--color-white);
        }

        .backup-button {
            background-color: var(--color-primary);
            color: var(--color-white);
        }

        .save-button, .cancel-button {
            background-color: var(--color-primary);
            color: var(--color-white);
        }

        .cancel-button {
            background-color: #6c757d;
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
                <div class="menu-item active">
                    <a href="#" class="menu-link active">
                        <span class="material-icons-sharp">help_outline</span>
                        <h3>Help & Support</h3>
                    </a>
                    <div class="submenu">
                        <a href="userGuide.php" class="active">User Guide</a>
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
            <h1>User Guide</h1>
            <!-- Recent patients Table -->
            <div class="form-container">
                <h2>1. Dashboard</h2>
                <div class="step">
                    <p>The dashboard provides an overview of upcoming appointments and any health alerts you need to be aware of. It is the first screen you will see when you log in, showing your next appointment and any urgent notifications.</p>
                </div>

                <h2>2. My Health Profile</h2>
                <div class="step">
                    <p>In this section, you can:</p>
                    <ol>
                        <li><strong>View Personal Health Information:</strong> Check your basic health details and medical history.</li>
                        <li><strong>Update Health Information:</strong> Modify personal health information such as allergies, current medications, or emergency contacts.</li>
                    </ol>
                </div>

                <h2>3. How to Update Your Health Profile</h2>
                <div class="step">
                    <p>Keep your personal health information up-to-date by following these steps:</p>
                    <ol>
                        <li>Click on <strong>"My Health Profile"</strong> in the sidebar.</li>
                        <li>Update your information, such as allergies or chronic conditions.</li>
                        <li>Click <strong>"Save"</strong> to ensure the changes are recorded.</li>
                    </ol>
                </div>

                <h2>4. Appointments</h2>
                <div class="step">
                    <p>This section allows you to manage your appointments:</p>
                    <ol>
                        <li><strong>Schedule Appointment:</strong> Request an appointment with a healthcare professional for minor health issues like headaches, small cuts, or pregnancy tests.</li>
                        <li><strong>View My Appointments:</strong> Review upcoming and past appointments, including appointment details such as date, time, and attending doctor.</li>
                    </ol>
                </div>

                <h2>5. How to Schedule Appointments</h2>
                <div class="step">
                    <p>Follow these steps to schedule an appointment::</p>
                    <ol>
                        <li>Navigate to the <strong>"Appointments"</strong> section in the sidebar.</li>
                        <li>Click on <strong>"Schedule Appointment"</strong></li>
                        <li>Select the healthcare staff member and preferred date.</li>
                        <li>Submit your appointment request and wait for confirmation.</li>
                    </ol>
                </div>

                <h2>6. My Treatments</h2>
                <div class="step">
                    <p>Here you can view the details of treatments you’ve received:</p>
                    <ol>
                        <li><strong>View Past Treatments:</strong> Access records of past treatments provided by the healthcare staff, including diagnosis, medication, and follow-up instructions.</li>
                    </ol>
                </div>
        
                <h2>7. How to View Your Medical Records</h2>
                <div class="step">
                    <p>To access your personal medical history:</p>
                    <ol>
                        <li>Navigate to the <strong>"Medical Records"</strong> section in the sidebar.</li>
                        <li>Click on <strong>"Patient History"</strong> to view past treatments and diagnoses.</li>
                        <li>You can also view recent treatments under <strong>"Treatment Logs."</strong></li>
                    </ol>
                </div>
        
                <h2>8. Referrals</h2>
                <div class="step">
                    <p>In case you were referred to an external hospital, you can:</p>
                    <ol>
                        <li><strong>View Referrals:</strong> Check details about any referrals made, including the reason for referral and the hospital or specialist you were referred to.</li>
                    </ol>
                </div>

                <h2>9. Help & Support</h2>
                <div class="step">
                    <p>If you need assistance with the system:</p>
                    <ol>
                        <li><strong>User Guide:</strong> Access this guide anytime for instructions on using the healthcare system.</li>
                        <li><strong>Contact Support:</strong> Reach out to the healthcare staff or system administrator if you need further help with managing your profile or appointments.</li>
                    </ol>
                </div>
                
        
                <h2>10. How to Contact Support</h2>
                <div class="step">
                    <p>If you encounter any issues or need assistance:</p>
                    <ol>
                        <li>Navigate to the <strong>"Help & Support"</strong> section in the sidebar.</li>
                        <li>Click the <strong>"Contact Support"</strong> and fill out the form with your query.</li>
                        <li>Our support team will get back to you within 24 hours.</li>
                    </ol>
                </div>
                </div>
            <!-- End of Recent patients -->
        </main>
        <!-- End of Main Content -->
    </div>

    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
</body>

</html>