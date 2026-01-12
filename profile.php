<?php
session_start();
include 'php/config.php'; // Database connection

// Check if staff_id exists in session
if (!isset($_SESSION['staff_id'])) {
    header("Location: login.php"); // Redirect to login if staff_id is missing
    exit();
}

$staff_id = $_SESSION['staff_id'];

// Retrieve the current step from session or default to 1
$step = isset($_SESSION['step']) ? intval($_SESSION['step']) : 1;

// Fetch current staff data to check what is already filled
$fetchStaffQuery = "SELECT first_name, last_name, staff_number, date_of_birth, gender, contact_number, image, emergency_contact_name, emergency_contact_number, allergies, medical_history FROM Staff WHERE staff_id = ?";
$stmt = $conn->prepare($fetchStaffQuery);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$stmt->bind_result($db_first_name, $db_last_name, $db_staff_number, $db_dob, $db_gender, $db_contact_number, $db_image, $db_emergency_contact_name, $db_emergency_contact_number, $db_allergies, $db_medical_history);
$stmt->fetch();
$stmt->close();

// Step 1: Profile Information Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['submit_profile']) && $step == 1) {
        // Sanitize input
        $first_name = htmlspecialchars(trim($_POST['first_name']));
        $last_name = htmlspecialchars(trim($_POST['last_name']));
        $staff_number = htmlspecialchars(trim($_POST['staff_number']));
        $dob = $_POST['dob'];
        $gender = $_POST['gender'];
        $contact_number = htmlspecialchars(trim($_POST['contact_number']));

        // Image upload handling
        if (!empty($_FILES['image']['name'])) {
            $target_dir = "images/";
            $target_file = $target_dir . basename($_FILES["image"]["name"]);
            move_uploaded_file($_FILES["image"]["tmp_name"], $target_file);
            $image = $target_file;
        } else {
            // If no new image is uploaded, keep the existing image
            $image = !empty($db_image) ? $db_image : "images/default.png";
        }

        // Update staff profile
        $updateProfileQuery = "UPDATE Staff SET first_name = ?, last_name = ?, staff_number = ?, date_of_birth = ?, gender = ?, contact_number = ?, image = ? WHERE staff_id = ?";
        $stmt = $conn->prepare($updateProfileQuery);
        $stmt->bind_param("sssssssi", $first_name, $last_name, $staff_number, $dob, $gender, $contact_number, $image, $staff_id);

        if ($stmt->execute()) {
            $step = 2; // Move to step 2
            $_SESSION['step'] = $step; // Store step in session
        } else {
            error_log("Error updating profile: " . $stmt->error);
        }
        $stmt->close();
    }

    // Step 2: Emergency Contact Submission
    elseif (isset($_POST['submit_emergency']) && $step == 2) {
        $emergency_name = htmlspecialchars(trim($_POST['emergency_name']));
        $emergency_contact = htmlspecialchars(trim($_POST['emergency_contact']));

        $updateEmergencyQuery = "UPDATE Staff SET emergency_contact_name = ?, emergency_contact_number = ? WHERE staff_id = ?";
        $stmt = $conn->prepare($updateEmergencyQuery);
        $stmt->bind_param("ssi", $emergency_name, $emergency_contact, $staff_id);

        if ($stmt->execute()) {
            $step = 3; // Move to step 3
            $_SESSION['step'] = $step; // Store step in session
        } else {
            error_log("Error updating emergency contact: " . $stmt->error);
        }
        $stmt->close();
    }

    // Step 3: Medical Information Submission
    elseif (isset($_POST['submit_medical']) && $step == 3) {
        $allergies = htmlspecialchars(trim($_POST['allergies']));
        $medical_history = htmlspecialchars(trim($_POST['medical_history']));

        $updateMedicalQuery = "UPDATE Staff SET allergies = ?, medical_history = ? WHERE staff_id = ?";
        $stmt = $conn->prepare($updateMedicalQuery);
        $stmt->bind_param("ssi", $allergies, $medical_history, $staff_id);

        if ($stmt->execute()) {
            // Update the profile column to 1 after completing the setup
            $updateProfileStatusQuery = "UPDATE Staff SET profile = 1 WHERE staff_id = ?";
            $stmt = $conn->prepare($updateProfileStatusQuery);
            $stmt->bind_param("i", $staff_id);
            $stmt->execute();
            $stmt->close();

            // Clear the step from session and redirect to dashboard
            unset($_SESSION['step']);
            header("Location: HealthCareStuff/HealthCareStuff.php");
            exit();
        } else {
            error_log("Error updating medical info: " . $stmt->error);
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://kit.fontawesome.com/64d58efce2.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="styles.css" />
    <link rel="shortcut icon" type="CampusCare-icon" href="images/1i.png">
    <title>CampusCare</title>
</head>
<body>
    <div class="container">
        <div class="forms-container">
            <div class="signin-signup">
                <!-- Profile Form -->
                <?php if ($step == 1): ?>
                <form action="" method="POST" class="profile-form" enctype="multipart/form-data">
                    <h2 class="title">Profile</h2>
                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" name="first_name" placeholder="First Name" required />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" name="last_name" placeholder="Last Name" required />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-id-badge"></i>
                        <input type="text" name="staff_number" placeholder="Staff Number" required />
                    </div>
                    <h5>Date of birth</h5>
                    <div class="input-field">
                        <i class="fas fa-calendar"></i>
                        <input type="date" name="dob" placeholder="Date of Birth" required />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-venus-mars"></i>
                        <select name="gender" required>
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="input-field">
                        <i class="fas fa-phone"></i>
                        <input type="text" name="contact_number" placeholder="Contact Number" required />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-image"></i>
                        <input type="file" name="image" />
                    </div>
                    <input type="submit" name="submit_profile" value="Save Profile" class="btn solid" />
                </form>
                <?php endif; ?>

                <!-- Emergency Form -->
                <?php if ($step == 2): ?>
                <form action="" method="POST" class="emergency-form">
                    <h2 class="title">Emergency Contact</h2>
                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" name="emergency_name" placeholder="Emergency Full Name" required />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-phone"></i>
                        <input type="text" name="emergency_contact" placeholder="Emergency Contact Number" required />
                    </div>
                    <input type="submit" name="submit_emergency" value="Save Emergency Contact" class="btn solid" />
                </form>
                <?php endif; ?>

                <!-- Medical Form -->
                <?php if ($step == 3): ?>
                <form action="" method="POST" class="medical-form">
                    <h2 class="title">Medical Record</h2>
                    <div class="input-field">
                        <i class="fas fa-notes-medical"></i>
                        <input type="text" name="allergies" placeholder="Allergies" />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-history"></i>
                        <textarea name="medical_history" placeholder="Medical History"></textarea>
                    </div>
                    <input type="submit" name="submit_medical" value="Save Medical Info" class="btn solid" />
                </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="panels-container">
            <div class="panel left-panel">
                <?php if ($step == 1): ?>
                    <img src="images/4.png" class="image" alt="Profile Image" />
                <?php elseif ($step == 2): ?>
                    <img src="images/5.png" class="image" alt="Emergency Contact Image" />
                <?php elseif ($step == 3): ?>
                    <img src="images/6.png" class="image" alt="Medical Record Image" />
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>