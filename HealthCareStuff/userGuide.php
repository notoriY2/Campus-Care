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
                        <p>Hey, <b><?php echo htmlspecialchars($staffDetails['first_name']) . ' ' . htmlspecialchars($staffDetails['last_name']); ?></b></p>
                        <small class="text-muted"><?php echo htmlspecialchars($staffDetails['role']); ?></small>
                    </div>
                    <div class="profile-photo">
                    <img src="../<?php echo htmlspecialchars($staffDetails['image']); ?>" alt="Profile Image">
                    </div>
                </div>

            </div>
            <!-- End of Nav -->
            <h1>User Guide: Navigating Forms and Features</h1>
            <!-- Recent patients Table -->
            <div class="form-container">
                <h2>1. Dashboard</h2>
                <div class="step">
                    <p>The dashboard provides an overview of key activities, including daily appointments, patient alerts, and recent activities. You can view scheduled appointments and any patient issues that need immediate attention.</p>
                </div>

                <h2>2. Patient Management</h2>
                <div class="step">
                    <p>From this section, healthcare staff can:</p>
                    <ol>
                        <li><strong>View Patients:</strong> Access a list of all patients and their basic details.</li>
                        <li><strong>Add New Patient:</strong> Register a new patient into the system by entering their personal and health-related information.</li>
                    </ol>
                </div>

                <h2>3. Appointments</h2>
                <div class="step">
                    <p>In the appointments section, you can:</p>
                    <ol>
                        <li><strong>Schedule Appointment:</strong> Set up appointments with healthcare staff, specifying date, time, and type of treatment.</li>
                        <li><strong>View Appointments:</strong> View upcoming and past appointments for both staff and students.</li>
                        <li><strong>Appointment Requests:</strong> Review and approve or deny appointment requests made by patients.</li>
                    </ol>
                </div>
        
                <h2>4. Medical Records</h2>
                <div class="step">
                    <p>In this section, staff can:</p>
                    <ol>
                        <li><strong>Patient History:</strong> View a patient’s previous health records, treatments, and diagnoses.</li>
                        <li><strong>Treatment Logs:</strong> Log treatments provided to each patient, including notes on medications, tests, and outcomes.</li>
                    </ol>
                </div>

                <h2>5. Treatment & Services</h2>
                <div class="step">
                    <p>Staff can use this section to:</p>
                    <ol>
                        <li><strong>New Treatment:</strong> Provide treatment to a patient and record the details in the system.</li>
                        <li><strong>Common Treatments:</strong> Access frequently administered treatments for quick and easy logging.</li>
                    </ol>
                </div>
        
                <h2>6. Referrals</h2>
                <div class="step">
                    <p>If a patient requires more specialized care, you can:</p>
                    <ol>
                        <li><strong>New Referral:</strong> Refer a patient to an external hospital or specialist for further treatment.</li>
                        <li><strong>Referral History:</strong> View past referrals for any given patient and the outcome of those referrals.</li>
                    </ol>
                </div>
        
                <h2>7. Inventory Management</h2>
                <div class="step">
                    <p>This section allows staff to manage medical supplies. You can:</p>
                    <ol>
                        <li><strong>View Inventory:</strong> See a list of available medical supplies.</li>
                        <li><strong>Update Inventory:</strong> Add or remove supplies, and update current stock levels.</li>
                    </ol>
                </div>
        
                <h2>8. Reports</h2>
                <div class="step">
                    <p>Generate reports based on patient data and treatments:</p>
                    <ol>
                        <li><strong>Patient Reports:</strong> Generate detailed reports on patient treatments, history, and outcomes.</li>
                    </ol>
                </div>
        
                <h2>9. Help & Support</h2>
                <div class="step">
                    <p>If you need further assistance, this section includes:</p>
                    <ol>
                        <li><strong>User Guide:</strong> Access this guide to help you navigate the system.</li>
                        <li><strong>Contact Support:</strong> Reach out to the system administrator for additional support.</li>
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