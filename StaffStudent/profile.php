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

// Fetch student details from the database
$studentDetailsQuery = "SELECT first_name, last_name, image, role, contact_number, student_number, date_of_birth FROM students WHERE student_id = ?";
$studentDetailsStmt = mysqli_prepare($conn, $studentDetailsQuery);
mysqli_stmt_bind_param($studentDetailsStmt, 'i', $student_id);
mysqli_stmt_execute($studentDetailsStmt);
$studentDetailsResult = mysqli_stmt_get_result($studentDetailsStmt);
$studentDetails = mysqli_fetch_assoc($studentDetailsResult);

// Fetch prescriptions for the patient
$prescription_query = "SELECT * FROM prescriptions WHERE patient_id = ? ORDER BY date DESC";
$prescription_stmt = mysqli_prepare($conn, $prescription_query);
mysqli_stmt_bind_param($prescription_stmt, 'i', $patient_id);
mysqli_stmt_execute($prescription_stmt);
$prescription_result = mysqli_stmt_get_result($prescription_stmt);

// Fetch vitals for the patient
$vital_query = "SELECT * FROM vitals WHERE patient_id = ? ORDER BY recorded_at DESC";
$vital_stmt = mysqli_prepare($conn, $vital_query);
mysqli_stmt_bind_param($vital_stmt, 'i', $patient_id);
mysqli_stmt_execute($vital_stmt);
$vital_result = mysqli_stmt_get_result($vital_stmt);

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
        h2 {
            text-align: center;
            color: #333;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: bold;
            color: #555;
        }
        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-top: 5px;
            font-size: 16px;
        }
        textarea {
            height: 100px;
        }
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
        .medical-history {
            margin-top: 30px;
        }
        .medical-history table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .medical-history th, .medical-history td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }
        .medical-history th {
            background-color: #f1f1f1;
        }
        .new-users {
            background-color: var(--color-white);
    width: 100%;
    padding: var(--card-padding);
    text-align: center;
    box-shadow: var(--box-shadow);
    border-radius: var(--card-border-radius);
    transition: all 0.3s ease;
    max-height: 600px;  /* Set maximum height */
    overflow-y: auto;    /* Enable vertical scrolling if content exceeds 600px */
        }
        .recent-orders {
            max-height: 300px;  /* Set maximum height */
    overflow-y: auto;    /* Enable vertical scrolling if content exceeds 600px */
        }

         /* Base styling for the user profile */
.user-profile {
    max-width: 400px;
    margin: 20px auto;
    padding: 20px;
    background-color: #f8f9fa;
    border-radius: 10px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    text-align: center;
    font-family: Arial, sans-serif;
    color: #333;
}

/* Styling for the logo section */
.user-profile .logo {
    margin-bottom: 20px;
    text-align: center; /* Center-aligns all content in the logo section */
}

/* Image styling */
.user-profile .logo img {
    width: 155px;
    height: 155px;
    border-radius: 50%;
    object-fit: cover;
    margin-bottom: 10px;
    display: block;
    margin-left: auto;
    margin-right: auto; /* Ensures the image is centered */
}

/* Name styling */
.user-profile .logo h2 {
    font-size: 24px;
    margin: 10px 0;
    color: var(--color-primary);
}

/* Paragraphs styling */
.user-profile p {
    margin: 5px 0;
    font-size: 16px;
    color: #555;
    margin-top: 15px;
}

/* Bold labels */
.user-profile p strong {
    color: #333;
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

        <a href="profile.php" class="active">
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
            <div class="recent-orders">
                <ul class="nav nav-pills navtab-bg nav-justified">
                    <li class="nav-item">
                        <a href="#aboutme" id="prescription-tab" class="nav-link active" onclick="showContent('prescription')">
                            Prescription
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#timeline" id="vitals-tab" class="nav-link" onclick="showContent('vitals')">
                            Vitals
                        </a>
                    </li>
                </ul>
                
                <!-- Medical History -->
                <!-- Prescription Section -->
<div class="tab-content">
    <div class="tab-pane show active" id="prescription">
        <h4>Prescriptions for Patient ID: <?php echo $patient_id; ?></h4>
        <ul class="list-unstyled timeline-sm">
            <?php while ($prescription = mysqli_fetch_assoc($prescription_result)) { ?>
                <li class="timeline-sm-item">
                    <span class="timeline-sm-date"><?php echo date('Y-m-d', strtotime($prescription['date'])); ?></span>
                    <h5 class="mt-0 mb-1" style="color:green;"><?php echo htmlspecialchars($prescription['type']); ?></h5>
                    <h4 class="mt-0 mb-1"><?php echo htmlspecialchars($prescription['medical_condition']); ?></h4>
                    <p class="text-muted mt-2"><?php echo htmlspecialchars($prescription['details']); ?></p>
                </li>
            <?php } ?>
        </ul>
    </div>

    <!-- Vitals Section -->
    <div class="tab-pane" id="vitals" style="display: none;">
        <h4>Vitals for Patient ID: <?php echo $patient_id; ?></h4>
        <div class="table-responsive">
            <table class="table table-borderless mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Height</th>
                        <th>Weight</th>
                        <th>Blood Pressure</th>
                        <th>Heart Rate/Pulse</th>
                        <th>Body Temperature</th>
                        <th>Date Recorded</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($vital = mysqli_fetch_assoc($vital_result)) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($vital['height']); ?> cm</td>
                            <td><?php echo htmlspecialchars($vital['weight']); ?> kg</td>
                            <td><?php echo htmlspecialchars($vital['blood_pressure']); ?> mmHg</td>
                            <td><?php echo htmlspecialchars($vital['heart_rate']); ?> BPM</td>
                            <td><?php echo htmlspecialchars($vital['temperature']); ?>°C</td>
                            <td><?php echo date('Y-m-d', strtotime($vital['recorded_at'])); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
                <!-- End of Recent Orders -->
            </div>                       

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

            <!-- Profile Information Section -->
<div class="user-profile">
    <div class="logo">
        <img src="../<?php echo htmlspecialchars($studentDetails['image']); ?>" alt="Profile Image" style="width:150px; height:150px;">
        <h2>Profile Information</h2>
        <p><strong>Full Name:</strong> <?php echo htmlspecialchars($studentDetails['first_name'] . ' ' . $studentDetails['last_name']); ?></p>
        <p><strong>Mobile:</strong> <?php echo htmlspecialchars($studentDetails['contact_number']); ?></p>
        <p><strong>Student Number:</strong> <?php echo htmlspecialchars($studentDetails['student_number']); ?></p>
        <p><strong>Date of Birth:</strong> <?php echo date('m/d/Y', strtotime($studentDetails['date_of_birth'])); ?></p>
        <p><strong>Role:</strong> <?php echo htmlspecialchars($studentDetails['role']); ?></p>
    </div>
</div>
        </div>
    </div>
    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
    <script>
    function showContent(tab) {
        // Hide all tab content
        document.getElementById('prescription').style.display = 'none';
        document.getElementById('vitals').style.display = 'none';

        // Remove active class from all nav links
        document.getElementById('prescription-tab').classList.remove('active');
        document.getElementById('vitals-tab').classList.remove('active');

        // Show the selected tab content and add active class to the corresponding nav link
        if (tab === 'prescription') {
            document.getElementById('prescription').style.display = 'block';
            document.getElementById('prescription-tab').classList.add('active');
        } else if (tab === 'vitals') {
            document.getElementById('vitals').style.display = 'block';
            document.getElementById('vitals-tab').classList.add('active');
        }

        // Hide forms when switching tabs
        hideForms();
    }

    function showForm(formId) {
        // Hide all forms
        hideForms();

        // Show the selected form
        document.getElementById(formId).style.display = 'block';
    }

    function hideForms() {
        // Hide all forms
        document.getElementById('prescriptionForm').style.display = 'none';
        document.getElementById('vitalsForm').style.display = 'none';
    }
    </script>
</body>

</html>