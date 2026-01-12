<?php
session_start();
include '../php/config.php'; // Database connection
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

    // Query based on the type (Student or Staff)
    if ($type === 'Student') {
        // Fetch patient_id from Patients table using student_id
        $patient_query = "SELECT patient_id FROM patients WHERE student_id = '$id'";
    } elseif ($type === 'Staff') {
        // Fetch patient_id from Patients table using staff_id
        $patient_query = "SELECT patient_id FROM patients WHERE staff_id = '$id'";
    }
    
    $patient_result = mysqli_query($conn, $patient_query);
    if (!$patient_result || mysqli_num_rows($patient_result) === 0) {
        die('Error: Patient not found for the given ID.');
    }
    
    $patient = mysqli_fetch_assoc($patient_result);
    $patient_id = $patient['patient_id']; // Now you have the patient_id    
} else {
    echo "Invalid request.";
    exit();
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
        END AS image, -- Select the image based on student or staff
        p.student_id, -- Select student_id explicitly
        p.staff_id -- Select staff_id explicitly
    FROM patients p
    LEFT JOIN students s ON p.student_id = s.student_id
    LEFT JOIN staff sf ON p.staff_id = sf.staff_id
    WHERE p.patient_id = '$patient_id'
";

$result = mysqli_query($conn, $query);
if (!$result) {
    die('Error: ' . mysqli_error($conn));
}

// Fetch the patient data into $person
$person = mysqli_fetch_assoc($result);

// Define image path (handle empty images)
$imagePath = !empty($person['image']) ? "../images/" . $person['image'] : "../images/default.png";


$patients = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Check if the image exists in the fetched data
$imagePath = !empty($person['image']) ? "../" . $person['image'] : "../images/default.png";

// Handle Prescription Form Submission
if (isset($_POST['add_prescription'])) {
    $medicine_name = mysqli_real_escape_string($conn, $_POST['medicine_name']);
    $condition = mysqli_real_escape_string($conn, $_POST['medical_condition']);
    $instructions = mysqli_real_escape_string($conn, $_POST['instructions']);
    
    // Use the fetched patient_id here
    $prescription_query = "INSERT INTO prescriptions (patient_id, provider_id, type, medical_condition, details, date)
                           VALUES ('$patient_id', '$staff_id', '$medicine_name', '$condition', '$instructions', NOW())";
    
    if (mysqli_query($conn, $prescription_query)) {
        $successMessage = "Prescription added successfully.";
    } else {
        $error_code = mysqli_errno($conn);
        $error_message = mysqli_error($conn);
        if ($error_code === 1452) { // Foreign key constraint fails
            echo "Error: The specified patient ID does not exist.";
        } else {
            echo "Error: " . $error_message;
        }
    }
}

// Handle Vitals Form Submission
if (isset($_POST['add_vital'])) {
    $height = mysqli_real_escape_string($conn, $_POST['height']);
    $weight = mysqli_real_escape_string($conn, $_POST['weight']);
    $blood_pressure = mysqli_real_escape_string($conn, $_POST['blood_pressure']);
    $heart_rate = mysqli_real_escape_string($conn, $_POST['heart_rate']);
    $temperature = mysqli_real_escape_string($conn, $_POST['temperature']);

    // Use the fetched patient_id here
    $vital_query = "INSERT INTO vitals (patient_id, height, weight, blood_pressure, heart_rate, temperature, recorded_at)
                    VALUES ('$patient_id', '$height', '$weight', '$blood_pressure', '$heart_rate', '$temperature', NOW())";
    
    if (mysqli_query($conn, $vital_query)) {
        $successMessage = "Vitals added successfully.";
    } else {
        $error_code = mysqli_errno($conn);
        $error_message = mysqli_error($conn);
        if ($error_code === 1452) { // Foreign key constraint fails
            echo "Error: The specified patient ID does not exist. Please check the patient details.";
        } else {
            echo "Error: " . $error_message;
        }
    }
}

// Fetch prescriptions for the patient
$prescription_query = "SELECT * FROM prescriptions WHERE patient_id = '$patient_id' ORDER BY date DESC";
$prescription_result = mysqli_query($conn, $prescription_query);
if (!$prescription_result) {
    die('Error: ' . mysqli_error($conn));
}

// Fetch vitals for the patient
$vital_query = "SELECT * FROM vitals WHERE patient_id = '$patient_id' ORDER BY recorded_at DESC";
$vital_result = mysqli_query($conn, $vital_query);
if (!$vital_result) {
    die('Error: ' . mysqli_error($conn));
}

// JavaScript to hide message and reload page
echo "
    <script>
    window.onload = function() {
        var messageDiv = document.getElementById('message');
        if (messageDiv) {
            setTimeout(function() {
                messageDiv.style.display = 'none';
            }, 5000);
        }
    }
    </script>
";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" type="CampusCare-icon" href="../images/2.png">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <title>CampusCare</title>

    <style>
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
            <img src="../images/2.png">
            <h2>Campus<span class="danger">Care</span></h2>
        </div>
        <div class="close" id="close-btn">
            <span class="material-icons-sharp">close</span>
        </div>
    </div>

    <div class="sidebar">
        <!-- Dashboard -->
        <a href="Admin.php">
            <span class="material-icons-sharp">dashboard</span>
            <h3>Dashboard</h3>
        </a>

        <!-- Patient Management -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">person_outline</span>
                <h3>Patient Management</h3>
            </a>
            <div class="submenu">
                <a href="managePatient.php">View Patients</a>
                <a href="patient.php">Add New Patient</a>
            </div>
        </div>

        <!-- Appointments -->
<a href="appointment.php">
    <span class="material-icons-sharp">calendar_today</span>
    <h3>Appointments</h3>
</a>

        <!-- Medical Records -->
        <div class="menu-item active">
            <a href="#" class="menu-link active">
                <span class="material-icons-sharp">folder_shared</span>
                <h3>Medical Records</h3>
            </a>
            <div class="submenu">
                <a href="viewPatientHistory.php" class="active">Patient History</a>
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

        <!-- Reports -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">assessment</span>
                <h3>Reports</h3>
            </a>
            <div class="submenu">
                <a href="inventoryReports.php">Inventory Reports</a>
                <a href="referralReports.php">Referral Reports</a>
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

        <!-- Settings -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">settings</span>
                <h3>Settings</h3>
            </a>
            <div class="submenu">
                <a href="userManagement.php">User Management</a>
                <a href="dataBackup.php">Data Backup</a>
            </div>
        </div>

        <!-- Database Management -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">storage</span>
                <h3>Database Management</h3>
            </a>
            <div class="submenu">
                <a href="createTable.php">Create Table</a>
                <a href="tables.php">Delete Table</a>
                <a href="tables2.php">Modify Table</a>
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
    <h1>Analytics</h1>
    <div class="recent-orders">
        <ul class="nav nav-pills navtab-bg nav-justified">
            <li class="nav-item">
                <a href="#prescription" id="prescription-tab" class="nav-link active" onclick="showContent('prescription')">
                    Prescription
                </a>
            </li>
            <li class="nav-item">
                <a href="#vitals" id="vitals-tab" class="nav-link" onclick="showContent('vitals')">
                    Vitals
                </a>
            </li>
        </ul>

        <!-- Medical History -->
        <div class="tab-content">
                    <!-- Display success message -->
<?php if (!empty($successMessage)): ?>
    <div id="message" style="background-color: #d4edda; padding: 10px; margin: 10px 0; color: #155724;">
        <?php echo $successMessage; ?>
    </div>
<?php endif; ?>
            <!-- Prescription section -->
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
                <button onclick="showForm('prescriptionForm')">Add Prescription</button>
                
                <!-- Add Prescription Form -->
                <form id="prescriptionForm" class="add-item-form" method="POST" style="display:none; margin-top: 15px;">
                    <h4>Add Prescription</h4>
                    <input type="hidden" name="patient_id" value="<?php echo $id; ?>">
                    <input type="text" name="medicine_name" placeholder="Medicine Name" required>
                    <input type="text" name="medical_condition" placeholder="Medical Condition" required>
                    <textarea name="instructions" placeholder="Instructions" required></textarea>
                    <button type="submit" name="add_prescription">Update Prescription</button>
                </form>
            </div>

            <!-- Vitals section -->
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
                <button onclick="showForm('vitalsForm')">Add Vitals</button>

                <!-- Add Vitals Form -->
    <form id="vitalsForm" class="add-item-form" method="POST" style="display:none; margin-top:15px;">
        <h4>Add Vitals</h4>
        <input type="hidden" name="patient_id" value="<?php echo $patient_id; ?>">
        <input type="text" name="height" placeholder="Height (cm)" required>
        <input type="text" name="weight" placeholder="Weight (kg)" required>
        <input type="text" name="blood_pressure" placeholder="Blood Pressure (mmHg)" required>
        <input type="text" name="heart_rate" placeholder="Heart Rate (BPM)" required>
        <input type="text" name="temperature" placeholder="Body Temperature (°C)" required>
        <button type="submit" name="add_vital">Update Vitals</button>
    </form>
            </div>
        </div>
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
                        <p>Hey, <b><?php echo htmlspecialchars($staffDetails['first_name']) . ' ' . htmlspecialchars($staffDetails['last_name']); ?></b></p>
                        <small class="text-muted"><?php echo htmlspecialchars($staffDetails['role']); ?></small>
                    </div>
                    <div class="profile-photo">
                    <img src="../<?php echo htmlspecialchars($staffDetails['image']); ?>" alt="Profile Image">
                    </div>
                </div>

            </div>
            <!-- End of Nav -->

            <div class="user-profile"> 
    <div class="logo">
        <img src="<?php echo $imagePath; ?>" alt="Profile Image" style="width:150px; height:150px;">
        <h2>Profile Information</h2>
        <?php if ($person): ?>
            <p><strong>Full Name:</strong> <?php echo $person['first_name'] . ' ' . $person['last_name']; ?></p>
            <p><strong>Mobile:</strong> <?php echo $person['contact_number']; ?></p>
            <p><strong>Staff/Student Number:</strong> <?php echo $person['identifier']; ?></p>
            <p><strong>Date of Birth:</strong> <?php echo date('m/d/Y', strtotime($person['date_of_birth'])); ?></p>
            <p><strong>Role:</strong> <?php echo $person['role']; ?></p>
        <?php else: ?>
            <p>No person found with the given ID.</p>
        <?php endif; ?>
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