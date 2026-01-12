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

// Check if item_id is passed in the URL
if (isset($_GET['item_id'])) {
    $item_id = $_GET['item_id'];

    // Fetch item details from the database
    $sql = "SELECT * FROM inventory WHERE item_id = $item_id";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $item = mysqli_fetch_assoc($result);
    } else {
        $_SESSION['alertStyle'] = "error";
        $_SESSION['statusMsg'] = "Item not found!";
        header("Location: updateInventory.php");
        exit();
    }
}

// Handle form submission for updating an inventory item
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_item'])) {
    // Retrieve form data
    $item_name = mysqli_real_escape_string($conn, $_POST['item_name']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $quantity = (int) $_POST['quantity'];
    $supplier = mysqli_real_escape_string($conn, $_POST['supplier']);
    $reorder_level = (int) $_POST['reorder_level'];

    // Update the item in the Inventory table
    $sql = "UPDATE Inventory SET 
            item_name = '$item_name', 
            category = '$category', 
            quantity = $quantity, 
            supplier = '$supplier', 
            reorder_level = $reorder_level 
            WHERE item_id = $item_id";

    if (mysqli_query($conn, $sql)) {
        $_SESSION['alertStyle'] = "success";
        $_SESSION['statusMsg'] = "Item updated successfully!";
        header("Location: updateInventory.php");
        exit();
    } else {
        $alertStyle = "error";
        $statusMsg = "Error updating item: " . mysqli_error($conn);
    }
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
        <div class="menu-item active">
            <a href="#" class="menu-link active">
                <span class="material-icons-sharp">inventory</span>
                <h3>Inventory Management</h3>
            </a>
            <div class="submenu">
                <a href="viewInventory.php">View Inventory</a>
                <a href="updateInventory.php" class="active">Update Inventory</a>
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
            <h1>Update Inventory Item</h1>
            <!-- Recent patients Table -->
            <div class="form-container">
            <form method="post" action="">
                    <div class="form-group">
                        <label for="item_name">Item Name</label>
                        <input type="text" id="item_name" name="item_name" value="<?= $item['item_name']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category" required>
                            <option value="Medication" <?= ($item['category'] == 'Medication') ? 'selected' : ''; ?>>Medication</option>
                            <option value="Supplies" <?= ($item['category'] == 'Supplies') ? 'selected' : ''; ?>>Supplies</option>
                            <option value="Equipment" <?= ($item['category'] == 'Equipment') ? 'selected' : ''; ?>>Equipment</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="quantity">Quantity</label>
                        <input type="number" id="quantity" name="quantity" value="<?= $item['quantity']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="supplier">Supplier</label>
                        <input type="text" id="supplier" name="supplier" value="<?= $item['supplier']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="reorder_level">Reorder Level</label>
                        <input type="number" id="reorder_level" name="reorder_level" value="<?= $item['reorder_level']; ?>" required>
                    </div>

                    <div class="button-container">
                        <button type="submit" name="update_item">Update Item</button>
                        <button type="button" class="cancel-button" onclick="location.href='updateInventory.php'">Back</button>
                    </div>
                </form>
            </div>
            <!-- End of Recent patients -->
        </main>
        <!-- End of Main Content -->
    </div>

    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
</body>

</html>