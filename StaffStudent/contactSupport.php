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

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);

    // Insert support request into the database
    $sql = "INSERT INTO support_requests (name, email, subject, message) VALUES ('$name', '$email', '$subject', '$message')";

    if (mysqli_query($conn, $sql)) {
        // Store success message in session
        $_SESSION['alertStyle'] = 'success';
        $_SESSION['statusMsg'] = 'Your support request has been successfully submitted. We will get back to you shortly.';
    } else {
        // Store error message in session
        $_SESSION['alertStyle'] = 'danger';
        $_SESSION['statusMsg'] = 'Error submitting your request. Please try again later.';
    }

    // Redirect back to the contact support page to show the status message
    header("Location: contactSupport.php");
    exit();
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
        h1 {
    color: var(--color-primary) !important;
}

p {
    line-height: 1.6 !important;
}

.form-group {
    margin-bottom: 20px !important;
}

label {
    display: block !important;
    margin-top: 10px !important;
    font-weight: bold !important;
}

input[type="text"], input[type="email"], textarea {
    width: 100% !important;
    padding: 10px !important;
    margin-top: 10px !important;
    border: 1px solid #ccc !important;
    border-radius: 4px !important;
}

textarea {
    height: 150px !important;
    resize: vertical !important;
}

button {
    background-color: var(--color-primary) !important;
    color: var(--color-white) !important;
    border: none !important;
    padding: 10px 20px !important;
    border-radius: 4px !important;
    cursor: pointer !important;
    font-size: 16px !important;
}

button:hover {
    background-color: #F27C6D !important;
}

.contact-info {
    margin-top: 20px !important;
}

.contact-info h2 {
    margin-bottom: 10px !important;
}

.contact-info p {
    margin-bottom: 10px !important;
}

/* Styling for success and error messages */
.success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }

        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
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
                        <a href="userGuide.php">User Guide</a>
                        <a href="contactSupport.php" class="active">Contact Support</a>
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
            <h1>Contact Support</h1>
            <!-- Recent patients Table -->
            <div class="form-container">
                <!-- Status Message -->
            <?php if (isset($_SESSION['statusMsg'])): ?>
                <div id="message-box" class="<?php echo $_SESSION['alertStyle'] === 'success' ? 'success-message' : 'error-message'; ?>">
                    <?php 
                        echo $_SESSION['statusMsg']; 
                        unset($_SESSION['statusMsg'], $_SESSION['alertStyle']); // Clear the message after displaying it
                    ?>
                </div>
            <?php endif; ?>
                    <p>If you need assistance or have any questions regarding the application, please use the contact form below to reach out to our support team. We'll get back to you as soon as possible.</p>
            
                    <form action="contactSupport.php" method="post">
                        <div class="form-group">
                            <label for="name">Name:</label>
                            <input type="text" id="name" name="name" required placeholder="Your name">
                        </div>
            
                        <div class="form-group">
                            <label for="email">Email:</label>
                            <input type="email" id="email" name="email" required placeholder="Your email address">
                        </div>
            
                        <div class="form-group">
                            <label for="subject">Subject:</label>
                            <input type="text" id="subject" name="subject" required placeholder="Subject of your request">
                        </div>
            
                        <div class="form-group">
                            <label for="message">Message:</label>
                            <textarea id="message" name="message" required placeholder="Describe your issue or request"></textarea>
                        </div>
            
                        <button type="submit">Submit Request</button>
                    </form>
            
                    <div class="contact-info">
                        <h2>Additional Contact Information</h2>
                        <p>If you prefer to contact us directly, you can use the following methods:</p>
                        <p><strong>Email:</strong> support@example.com</p>
                        <p><strong>Phone:</strong> +1-800-123-4567</p>
                        <p><strong>Address:</strong> 123 Support Street, Help City, HC 12345</p>
                    </div>
                </div>
            <!-- End of Recent patients -->
        </main>
        <!-- End of Main Content -->
    </div>

    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
    <script>
        // JavaScript to make message disappear after 5 seconds
        setTimeout(function() {
            var messageBox = document.getElementById('message-box');
            if (messageBox) {
                messageBox.style.display = 'none';
            }
        }, 5000);
    </script>
</body>

</html>