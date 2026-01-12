<?php
// Start session
session_start();

require 'php/config.php';

// Handle Sign In form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signin'])) {
  $username = $_POST['username'];
  $password = $_POST['password'];

  // Prepare statement to fetch the user by username
  $stmt = $conn->prepare("SELECT * FROM staff WHERE username = ?");
  $stmt->bind_param('s', $username);
  $stmt->execute();
  $result = $stmt->get_result();
  $userRecord = $result->fetch_assoc();

  // Verify if the user exists and the password is correct
  if ($userRecord && password_verify($password, $userRecord['password_hash'])) {
      // Store the staff_id in session
      $_SESSION['staff_id'] = $userRecord['staff_id'];

      // Check if profile setup is complete
      if ($userRecord['profile'] == 0) {
          header("Location: profile.php"); // Redirect to profile setup if incomplete
      } else {
        // Check the user's role and redirect accordingly
        if ($userRecord['role'] === 'Admin') {
            header("Location: Admin/Admin.php"); // Redirect to Admin dashboard if role is Admin
        } else if ($userRecord['role'] === 'Healthcare Staff') {
            header("Location: HealthCareStuff/HealthCareStuff.php"); // Redirect to HealthCare Staff dashboard
        } else if ($userRecord['role'] === 'Staff') {
          header("Location: StaffStudent/StaffStudent.php"); // Redirect to HealthCare Staff dashboard
      }else {
            header("Location: login1.php"); // Redirect to login page for other roles
        }
    }
      exit();
  } else {
      // Set error message for invalid login
      $loginError = "Invalid username or password!";
  }
}

// Handle Sign Up form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signup'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $role = 'Staff'; // Default role for new users

    // Check if the username or email already exists
    $stmt = $conn->prepare("SELECT * FROM staff WHERE username = ? OR email = ?");
    $stmt->bind_param('ss', $username, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $signupError = "Username or email already exists!";
    } else {
        try {
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO staff (username, password_hash, email, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssss', $username, $password, $email, $role);
            $stmt->execute();

            $signupSuccess = "Account created successfully! You can log in now.";
        } catch (mysqli_sql_exception $e) {
            $signupError = "Error: " . $e->getMessage();
        }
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
          <!-- Sign In Form -->
          <form action="" method="POST" class="sign-in-form">
            <h2 class="title">Sign in</h2>
            <?php if (isset($loginError)): ?>
                <p class="error"><?php echo $loginError; ?></p>
            <?php endif; ?>
            <div class="input-field">
              <i class="fas fa-user"></i>
              <input type="text" name="username" placeholder="Username" required />
            </div>
            <div class="input-field">
              <i class="fas fa-lock"></i>
              <input type="password" name="password" placeholder="Password" required />
            </div>
            <input type="submit" name="signin" value="Login" class="btn solid" />
          </form>

          <!-- Sign Up Form -->
          <form action="" method="POST" class="sign-up-form">
            <h2 class="title">Sign up</h2>
            <?php if (isset($signupSuccess)): ?>
                <p class="success"><?php echo $signupSuccess; ?></p>
            <?php elseif (isset($signupError)): ?>
                <p class="error"><?php echo $signupError; ?></p>
            <?php endif; ?>
            <div class="input-field">
              <i class="fas fa-user"></i>
              <input type="text" name="username" placeholder="Username" required />
            </div>
            <div class="input-field">
              <i class="fas fa-envelope"></i>
              <input type="email" name="email" placeholder="Email" required />
            </div>
            <div class="input-field">
              <i class="fas fa-lock"></i>
              <input type="password" name="password" placeholder="Password" required />
            </div>
            <div class="input-field">
              <i class="fas fa-lock"></i>
              <input type="password" name="cpassword" placeholder="Confirm Password" required />
            </div>
            <input type="submit" name="signup" class="btn" value="Sign up" />
          </form>
        </div>
      </div>

      <div class="panels-container">
        <div class="panel left-panel">
          <div class="content">
            <h3>New here?</h3>
            <p>
              Welcome to CampusCare! Sign up to join our healthcare team and gain access to tools that help you manage patient care, appointments, and medical records with ease.
            </p>
            <button class="btn transparent" id="sign-up-btn">
              Sign up
            </button>
          </div>
          <img src="images/4.png" class="image" alt="" />
        </div>
        <div class="panel right-panel">
          <div class="content">
            <h3>One of us?</h3>
            <p>
              Welcome back! Log in to manage patient records, schedule appointments, update medical histories, and ensure efficient healthcare services.
            </p>
            <button class="btn transparent" id="sign-in-btn">
              Sign in
            </button>
          </div>
          <img src="images/1i.png" class="image" alt="" />
        </div>
      </div>
    </div>

    <script>
      const sign_in_btn = document.querySelector("#sign-in-btn");
      const sign_up_btn = document.querySelector("#sign-up-btn");
      const container = document.querySelector(".container");

      sign_up_btn.addEventListener("click", () => {
        container.classList.add("sign-up-mode");
      });

      sign_in_btn.addEventListener("click", () => {
        container.classList.remove("sign-up-mode");
      });
    </script>
  </body>
</html>