<?php 
session_start();
include 'php/config.php'; // Database connection

// Check if student_id exists in session
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php"); // Redirect to login if student_id is missing
    exit();
}

$student_id = $_SESSION['student_id'];

// Retrieve the current step from session or default to 1
$step = isset($_SESSION['step']) ? intval($_SESSION['step']) : 1;

// Fetch current student data to check what is already filled
$fetchstudentQuery = "SELECT student_number, date_of_birth, gender, contact_number, image, emergency_contact_name, emergency_contact_number, allergies, medical_history FROM students WHERE student_id = ?";
$stmt = $conn->prepare($fetchstudentQuery);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$stmt->bind_result($db_student_number, $db_dob, $db_gender, $db_contact_number, $db_image, $db_emergency_contact_name, $db_emergency_contact_number, $db_allergies, $db_medical_history);
$stmt->fetch();
$stmt->close();

// Step 1: Profile Information Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['submit_profile']) && $step == 1) {
        // Sanitize input
        $student_number = htmlspecialchars(trim($_POST['student_number']));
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

        // Update student's profile
        $updateProfileQuery = "UPDATE students SET student_number = ?, date_of_birth = ?, gender = ?, contact_number = ?, image = ? WHERE student_id = ?";
        $stmt = $conn->prepare($updateProfileQuery);
        $stmt->bind_param("sssssi", $student_number, $dob, $gender, $contact_number, $image, $student_id);

        if ($stmt->execute()) {
            $step = 2; // Move to step 2 (Emergency Contact)
            $_SESSION['step'] = $step; // Store step in session
        } else {
            error_log("Error updating profile: " . $stmt->error);
        }
        $stmt->close();
    }

    // Step 2: Emergency Contact and Medical Info Submission
    elseif (isset($_POST['submit_emergency']) && $step == 2) {
        $emergency_name = htmlspecialchars(trim($_POST['emergency_name']));
        $emergency_contact = htmlspecialchars(trim($_POST['emergency_contact']));
        $allergies = htmlspecialchars(trim($_POST['allergies']));
        $medical_history = htmlspecialchars(trim($_POST['medical_history']));

        // Update emergency and medical info
        $updateEmergencyQuery = "UPDATE students SET emergency_contact_name = ?, emergency_contact_number = ?, allergies = ?, medical_history = ? WHERE student_id = ?";
        $stmt = $conn->prepare($updateEmergencyQuery);
        $stmt->bind_param("ssssi", $emergency_name, $emergency_contact, $allergies, $medical_history, $student_id);

        if ($stmt->execute()) {
            // Update the profile column to 1 after completing all steps
            $updateProfileStatusQuery = "UPDATE students SET profile = 1 WHERE student_id = ?";
            $stmt = $conn->prepare($updateProfileStatusQuery);
            $stmt->bind_param("i", $student_id);
            $stmt->execute();
            
            // Profile update completed, remove step from session
            unset($_SESSION['step']);
            
            // Redirect to another page (e.g., profile completion page)
            header("Location: StaffStudent/StaffStudent.php");
            exit();
        } else {
            error_log("Error updating emergency info: " . $stmt->error);
        }
        $stmt->close();
    }
}
?>


<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" type="CampusCare-icon" href="images/1i.png">
    <title>CampusCare</title>
    <link rel="stylesheet" href="javascripts/style.css" />
  </head>
  <body>
    <main>
      <div class="box">
        <div class="inner-box">
          <div class="forms-wrap">
          <!-- HTML FORM STRUCTURE -->
<?php if ($step == 1): ?>
<form method="POST" action="" enctype="multipart/form-data" autocomplete="off" class="profile-form">
    <div class="logo">
        <img src="images/1i.png" alt="CampusCare" />
        <h4>CampusCare</h4>
    </div>

    <div class="heading">
        <h2>Profile Information</h2>
    </div>

    <div class="actual-form">
        <div class="input-wrap">
            <input type="text" name="student_number" minlength="4" class="input-field" autocomplete="off" required />
            <label>Student Number</label>
        </div>

        <div class="input-wrap">
            <input type="date" name="dob" class="input-field" required />
            <label>Date Of Birth</label>
        </div>

        <div class="input-wrap">
            <select name="gender" class="input-field" required>
                <option value="">Select Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
            </select>
        </div>

        <div class="input-wrap">
            <input type="text" name="contact_number" class="input-field" required />
            <label>Contact Number</label>
        </div>

        <div class="input-wrap">
            <input type="file" name="image" class="input-field" accept="image/*" />
            <label>Upload Profile Image</label>
        </div>

        <input type="submit" name="submit_profile" value="Update Profile" class="sign-btn" />
    </div>
</form>

<?php elseif ($step == 2): ?>
<form method="POST" action="" autocomplete="off" class="contact-form">
    <div class="logo">
        <img src="images/1i.png" alt="CampusCare" />
        <h4>CampusCare</h4>
    </div>

    <div class="heading">
        <h2>Emergency Contact & Medical Info</h2>
    </div>

    <div class="actual-form">
        <div class="input-wrap">
            <input type="text" name="emergency_name" minlength="4" class="input-field" autocomplete="off" required />
            <label>Emergency Full Name</label>
        </div>

        <div class="input-wrap">
            <input type="text" name="emergency_contact" minlength="4" class="input-field" autocomplete="off" required />
            <label>Emergency Contact Number</label>
        </div>

        <div class="input-wrap">
            <input type="text" name="allergies" class="input-field" />
            <label>Allergies (if any)</label>
        </div>

        <div class="input-wrap">
            <input type="text" name="medical_history" class="input-field" />
            <label>Medical History (if any)</label>
        </div>

        <input type="submit" name="submit_emergency" value="Submit Info" class="sign-btn" />
    </div>
</form>
<?php endif; ?>
          </div>

          <div class="carousel">
            <div class="images-wrapper">
              <img src="images/1i.png" class="image img-1 show" alt="" />
            </div>

            <div class="text-slider">
              <div class="text-wrap">
                <div class="text-group">
                  <h2>Update your profile</h2>
                </div>
              </div>

              <div class="bullets">
                <span class="active" data-value="1"></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>

    <!-- Javascript file -->

    <script src="javascripts/app.js"></script>
  </body>
</html>
