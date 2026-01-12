<?php 
session_start(); // Start the session
require 'php/config.php'; // Include the database connection
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle sign-up form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signup'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $last_name = mysqli_real_escape_string($conn, $_POST['last_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Check if passwords match
    if ($password === $confirm_password) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT); // Hash the password

        // Insert user into the database
        $query = "INSERT INTO students (username, first_name, last_name, email, password_hash, role) 
                  VALUES ('$username', '$first_name', '$last_name', '$email', '$hashed_password', 'Student')";
        
        if (mysqli_query($conn, $query)) {
            // Successful sign-up
            $_SESSION['student_id'] = mysqli_insert_id($conn); // Store user ID in session
            $_SESSION['username'] = $username;

            // Redirect to login2.php after successful sign-up
            header('Location: login2.php');
            exit();
        } else {
            $signup_error = "Error: " . mysqli_error($conn); // Store error message if any
        }
    } else {
        $signup_error = "Passwords do not match!";
    }
}

// Handle sign-in form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signin'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    // Check if the user exists in the database
    $query = "SELECT * FROM students WHERE username='$username'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);

        // Verify the password
        if (password_verify($password, $user['password_hash'])) {
            // Password matches, set session variables
            $_SESSION['student_id'] = $user['student_id'];
            $_SESSION['username'] = $user['username'];

            // Check if profile setup is complete (profile = 1)
            if ($user['profile'] == 1) {
                header('Location: StaffStudent/StaffStudent.php'); // Redirect to dashboard if profile is set
            } else {
                header('Location: profile2.php'); // Redirect to profile setup if profile is not set
            }
            exit();
        } else {
            $signin_error = "Invalid password!";
        }
    } else {
        $signin_error = "User not found!";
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

    <style>
        @import url("https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700;800&display=swap");

*,
*::before,
*::after {
  padding: 0;
  margin: 0;
  box-sizing: border-box;
}

body,
input {
  font-family: "Poppins", sans-serif;
}

main {
  width: 100%;
  min-height: 100vh;
  overflow: hidden;
  background-color: #F9F6ED;
  padding: 2rem;
  display: flex;
  align-items: center;
  justify-content: center;
}

.box {
  position: relative;
  width: 100%;
  max-width: 1020px;
  height: 640px;
  background-color: #fff;
  border-radius: 3.3rem;
  box-shadow: 0 60px 40px -30px rgba(0, 0, 0, 0.27);
}

.inner-box {
  position: absolute;
  width: calc(100% - 4.1rem);
  height: calc(100% - 4.1rem);
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
}

.forms-wrap {
  position: absolute;
  height: 100%;
  width: 45%;
  top: 0;
  left: 0;
  display: grid;
  grid-template-columns: 1fr;
  grid-template-rows: 1fr;
  transition: 0.8s ease-in-out;
}

form {
  max-width: 260px;
  width: 100%;
  margin: 0 auto;
  height: 100%;
  display: flex;
  flex-direction: column;
  justify-content: space-evenly;
  grid-column: 1 / 2;
  grid-row: 1 / 2;
  transition: opacity 0.02s 0.4s;
}

form.sign-up-form {
  opacity: 0;
  pointer-events: none;
}

.logo {
  display: flex;
  align-items: center;
}

.logo img {
  width: 27px;
  margin-right: 0.3rem;
}

.logo h4 {
  font-size: 1.1rem;
  margin-top: -9px;
  letter-spacing: -0.5px;
  color: #151111;
}

.heading h2 {
  font-size: 2.1rem;
  font-weight: 600;
  color: #151111;
}

.heading h6 {
  color: #bababa;
  font-weight: 400;
  font-size: 0.75rem;
  display: inline;
}

.toggle {
  color: #151111;
  text-decoration: none;
  font-size: 0.75rem;
  font-weight: 500;
  transition: 0.3s;
}

.toggle:hover {
  color: #F27C6D;
}

.input-wrap {
  position: relative;
  height: 37px;
  margin-bottom: 2rem;
}

.input-field {
  position: absolute;
  width: 100%;
  height: 100%;
  background: none;
  border: none;
  outline: none;
  border-bottom: 1px solid #bbb;
  padding: 0;
  font-size: 0.95rem;
  color: #151111;
  transition: 0.4s;
}

label {
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  font-size: 0.95rem;
  color: #bbb;
  pointer-events: none;
  transition: 0.4s;
}

.input-field.active {
  border-bottom-color: #151111;
}

.input-field.active + label {
  font-size: 0.75rem;
  top: -2px;
}

.sign-btn {
  display: inline-block;
  width: 100%;
  height: 43px;
  background-color: #151111;
  color: #fff;
  border: none;
  cursor: pointer;
  border-radius: 0.8rem;
  font-size: 0.8rem;
  margin-bottom: 2rem;
  transition: 0.3s;
}

.sign-btn:hover {
  background-color: #F27C6D;
}

.text {
  color: #bbb;
  font-size: 0.7rem;
}

.text a {
  color: #bbb;
  transition: 0.3s;
}

.text a:hover {
  color: #F27C6D;
}

main.sign-up-mode form.sign-in-form {
  opacity: 0;
  pointer-events: none;
}

main.sign-up-mode form.sign-up-form {
  opacity: 1;
  pointer-events: all;
}

main.sign-up-mode .forms-wrap {
  left: 55%;
}

main.sign-up-mode .carousel {
  left: 0%;
}

.carousel {
  position: absolute;
  height: 100%;
  width: 55%;
  left: 45%;
  top: 0;
  background-color: #ffe0d2;
  border-radius: 2rem;
  display: grid;
  grid-template-rows: auto 1fr;
  padding-bottom: 2rem;
  overflow: hidden;
  transition: 0.8s ease-in-out;
}

.images-wrapper {
  display: grid;
  grid-template-columns: 1fr;
  grid-template-rows: 1fr;
}

.image {
  width: 380px; /* Set the width to 380px */
  height: 100%; /* Let the height adjust to fit the container */
  max-height: 450px; /* Ensure the image doesn't exceed 450px in height */
  object-fit: contain; /* Ensure the image is fully visible and not cropped */
  object-position: center; /* Center the image inside the container */
  display: block; /* Ensure it behaves like a block element for centering */
  margin: 0 auto; /* Center the image horizontally */
  grid-column: 1/2;
  grid-row: 1/2;
  opacity: 0;
  transition: opacity 0.3s, transform 0.5s;
}


.img-1 {
  transform: translate(0, -50px);
}

.img-2 {
  transform: scale(0.4, 0.5);
}

.img-3 {
  transform: scale(0.3) rotate(-20deg);
}

.image.show {
  opacity: 1;
  transform: none;
}

.text-slider {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-direction: column;
}

.text-wrap {
  max-height: 2.2rem;
  overflow: hidden;
  margin-bottom: 2.5rem;
}

.text-group {
  display: flex;
  flex-direction: column;
  text-align: center;
  transform: translateY(0);
  transition: 0.5s;
}

.text-group h2 {
  line-height: 2.2rem;
  font-weight: 600;
  font-size: 1.6rem;
}

.bullets {
  display: flex;
  align-items: center;
  justify-content: center;
}

.bullets span {
  display: block;
  width: 0.5rem;
  height: 0.5rem;
  background-color: #aaa;
  margin: 0 0.25rem;
  border-radius: 50%;
  cursor: pointer;
  transition: 0.3s;
}

.bullets span.active {
  width: 1.1rem;
  background-color: #151111;
  border-radius: 1rem;
}

@media (max-width: 850px) {
  .box {
    height: auto;
    max-width: 550px;
    overflow: hidden;
  }

  .inner-box {
    position: static;
    transform: none;
    width: revert;
    height: revert;
    padding: 2rem;
  }

  .forms-wrap {
    position: revert;
    width: 100%;
    height: auto;
  }

  form {
    max-width: revert;
    padding: 1.5rem 2.5rem 2rem;
    transition: transform 0.8s ease-in-out, opacity 0.45s linear;
  }

  .heading {
    margin: 2rem 0;
  }

  form.sign-up-form {
    transform: translateX(100%);
  }

  main.sign-up-mode form.sign-in-form {
    transform: translateX(-100%);
  }

  main.sign-up-mode form.sign-up-form {
    transform: translateX(0%);
  }

  .carousel {
    position: revert;
    height: auto;
    width: 100%;
    padding: 3rem 2rem;
    display: flex;
  }

  .images-wrapper {
    display: none;
  }

  .text-slider {
    width: 100%;
  }
}

@media (max-width: 530px) {
  main {
    padding: 1rem;
  }

  .box {
    border-radius: 2rem;
  }

  .inner-box {
    padding: 1rem;
  }

  .carousel {
    padding: 1.5rem 1rem;
    border-radius: 1.6rem;
  }

  .text-wrap {
    margin-bottom: 1rem;
  }

  .text-group h2 {
    font-size: 1.2rem;
  }

  form {
    padding: 1rem 2rem 1.5rem;
  }
}

    </style>
  </head>
  <body>
    <main>
      <div class="box">
        <div class="inner-box">
          <div class="forms-wrap">
          <form method="POST" action="" autocomplete="off" class="sign-in-form">
    <div class="logo">
        <img src="images/1i.png" alt="CampusCare" />
        <h4>CampusCare</h4>
    </div>

    <div class="heading">
        <h2>Welcome Back</h2>
        <h6>Not registered yet?</h6>
        <a href="#" class="toggle">Sign up</a>
    </div>

    <?php if (isset($signin_error)) echo "<p class='error'>$signin_error</p>"; ?>

    <div class="actual-form">
        <div class="input-wrap">
            <input
                type="text"
                name="username" 
                minlength="4"
                class="input-field"
                autocomplete="off"
                required
            />
            <label>Username</label>
        </div>

        <div class="input-wrap">
            <input
                type="password"
                name="password" 
                minlength="4"
                class="input-field"
                autocomplete="off"
                required
            />
            <label>Password</label>
        </div>

        <input type="submit" name="signin" value="Sign In" class="sign-btn" /> <!-- Add name="signin" -->
        
        <p class="text">
            Forgotten your password or your login details?
            <a href="#">Get help</a> signing in
        </p>
    </div>
</form>


            <form method="POST" action="" autocomplete="off" class="sign-up-form" onsubmit="return validatePasswords();">
    <div class="logo">
        <img src="images/1i.png" alt="CampusCare" />
        <h4>CampusCare</h4>
    </div>

    <div class="heading">
        <h2>Get Started</h2>
        <h6>Already have an account?</h6>
        <a href="#" class="toggle">Sign in</a>
    </div>

    <?php if (isset($signup_error)) echo "<p class='error'>$signup_error</p>"; ?>

    <div class="actual-form">
        <div class="input-wrap">
            <input type="text" name="username" minlength="4" class="input-field" required />
            <label>Username</label>
        </div>

        <div class="input-wrap">
            <input type="text" name="first_name" minlength="4" class="input-field" required />
            <label>First Name</label>
        </div>

        <div class="input-wrap">
            <input type="text" name="last_name" minlength="4" class="input-field" required />
            <label>Last Name</label>
        </div>

        <div class="input-wrap">
            <input type="email" name="email" class="input-field" required />
            <label>Email</label>
        </div>

        <div class="input-wrap">
            <input type="password" name="password" id="password" minlength="4" class="input-field" required />
            <label>Password</label>
        </div>

        <div class="input-wrap">
            <input type="password" name="confirm_password" id="confirm_password" minlength="4" class="input-field" required />
            <label>Confirm Password</label>
        </div>

        <input type="submit" name="signup" value="Sign Up" class="sign-btn" />
    </div>
</form>
          </div>

          <div class="carousel">
            <div class="images-wrapper">
              <img src="images/6o.png" class="image img-1 show" alt="" />
              <img src="images/11i.png" class="image img-2" alt="" />
              <img src="images/1i.png" class="image img-3" alt="" />
            </div>

            <div class="text-slider">
              <div class="text-wrap">
                <div class="text-group">
                  <h2>Check Your Medical Records</h2>
                  <h2>schedule Appointemnts</h2>
                  <h2>Be In Health</h2>
                </div>
              </div>

              <div class="bullets">
                <span class="active" data-value="1"></span>
                <span data-value="2"></span>
                <span data-value="3"></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>

    <!-- Javascript file -->

    <script src="javascripts/app.js"></script>
    <script>
function validatePasswords() {
    var password = document.getElementById("password").value;
    var confirmPassword = document.getElementById("confirm_password").value;

    if (password !== confirmPassword) {
        alert("Passwords do not match!");
        return false;
    }
    return true;
}
</script>
  </body>
</html>
<?php 
session_start(); // Start the session
require 'php/config.php'; // Include the database connection
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle sign-up form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signup'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $last_name = mysqli_real_escape_string($conn, $_POST['last_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Check if passwords match
    if ($password === $confirm_password) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT); // Hash the password

        // Insert user into the database
        $query = "INSERT INTO Students (username, first_name, last_name, email, password_hash, role) 
                  VALUES ('$username', '$first_name', '$last_name', '$email', '$hashed_password', 'Student')";
        
        if (mysqli_query($conn, $query)) {
            // Successful sign-up
            $_SESSION['student_id'] = mysqli_insert_id($conn); // Store user ID in session
            $_SESSION['username'] = $username;

            // Redirect to login2.php after successful sign-up
            header('Location: login2.php');
            exit();
        } else {
            $signup_error = "Error: " . mysqli_error($conn); // Store error message if any
        }
    } else {
        $signup_error = "Passwords do not match!";
    }
}

// Handle sign-in form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signin'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    // Check if the user exists in the database
    $query = "SELECT * FROM Students WHERE username='$username'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);

        // Verify the password
        if (password_verify($password, $user['password_hash'])) {
            // Password matches, set session variables
            $_SESSION['student_id'] = $user['student_id'];
            $_SESSION['username'] = $user['username'];

            // Check if profile setup is complete (profile = 1)
            if ($user['profile'] == 1) {
                header('Location: StaffStudent/StaffStudent.php'); // Redirect to dashboard if profile is set
            } else {
                header('Location: profile2.php'); // Redirect to profile setup if profile is not set
            }
            exit();
        } else {
            $signin_error = "Invalid password!";
        }
    } else {
        $signin_error = "User not found!";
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

    <style>
        @import url("https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700;800&display=swap");

*,
*::before,
*::after {
  padding: 0;
  margin: 0;
  box-sizing: border-box;
}

body,
input {
  font-family: "Poppins", sans-serif;
}

main {
  width: 100%;
  min-height: 100vh;
  overflow: hidden;
  background-color: #F9F6ED;
  padding: 2rem;
  display: flex;
  align-items: center;
  justify-content: center;
}

.box {
  position: relative;
  width: 100%;
  max-width: 1020px;
  height: 640px;
  background-color: #fff;
  border-radius: 3.3rem;
  box-shadow: 0 60px 40px -30px rgba(0, 0, 0, 0.27);
}

.inner-box {
  position: absolute;
  width: calc(100% - 4.1rem);
  height: calc(100% - 4.1rem);
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
}

.forms-wrap {
  position: absolute;
  height: 100%;
  width: 45%;
  top: 0;
  left: 0;
  display: grid;
  grid-template-columns: 1fr;
  grid-template-rows: 1fr;
  transition: 0.8s ease-in-out;
}

form {
  max-width: 260px;
  width: 100%;
  margin: 0 auto;
  height: 100%;
  display: flex;
  flex-direction: column;
  justify-content: space-evenly;
  grid-column: 1 / 2;
  grid-row: 1 / 2;
  transition: opacity 0.02s 0.4s;
}

form.sign-up-form {
  opacity: 0;
  pointer-events: none;
}

.logo {
  display: flex;
  align-items: center;
}

.logo img {
  width: 27px;
  margin-right: 0.3rem;
}

.logo h4 {
  font-size: 1.1rem;
  margin-top: -9px;
  letter-spacing: -0.5px;
  color: #151111;
}

.heading h2 {
  font-size: 2.1rem;
  font-weight: 600;
  color: #151111;
}

.heading h6 {
  color: #bababa;
  font-weight: 400;
  font-size: 0.75rem;
  display: inline;
}

.toggle {
  color: #151111;
  text-decoration: none;
  font-size: 0.75rem;
  font-weight: 500;
  transition: 0.3s;
}

.toggle:hover {
  color: #F27C6D;
}

.input-wrap {
  position: relative;
  height: 37px;
  margin-bottom: 2rem;
}

.input-field {
  position: absolute;
  width: 100%;
  height: 100%;
  background: none;
  border: none;
  outline: none;
  border-bottom: 1px solid #bbb;
  padding: 0;
  font-size: 0.95rem;
  color: #151111;
  transition: 0.4s;
}

label {
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  font-size: 0.95rem;
  color: #bbb;
  pointer-events: none;
  transition: 0.4s;
}

.input-field.active {
  border-bottom-color: #151111;
}

.input-field.active + label {
  font-size: 0.75rem;
  top: -2px;
}

.sign-btn {
  display: inline-block;
  width: 100%;
  height: 43px;
  background-color: #151111;
  color: #fff;
  border: none;
  cursor: pointer;
  border-radius: 0.8rem;
  font-size: 0.8rem;
  margin-bottom: 2rem;
  transition: 0.3s;
}

.sign-btn:hover {
  background-color: #F27C6D;
}

.text {
  color: #bbb;
  font-size: 0.7rem;
}

.text a {
  color: #bbb;
  transition: 0.3s;
}

.text a:hover {
  color: #F27C6D;
}

main.sign-up-mode form.sign-in-form {
  opacity: 0;
  pointer-events: none;
}

main.sign-up-mode form.sign-up-form {
  opacity: 1;
  pointer-events: all;
}

main.sign-up-mode .forms-wrap {
  left: 55%;
}

main.sign-up-mode .carousel {
  left: 0%;
}

.carousel {
  position: absolute;
  height: 100%;
  width: 55%;
  left: 45%;
  top: 0;
  background-color: #ffe0d2;
  border-radius: 2rem;
  display: grid;
  grid-template-rows: auto 1fr;
  padding-bottom: 2rem;
  overflow: hidden;
  transition: 0.8s ease-in-out;
}

.images-wrapper {
  display: grid;
  grid-template-columns: 1fr;
  grid-template-rows: 1fr;
}

.image {
  width: 380px; /* Set the width to 380px */
  height: 100%; /* Let the height adjust to fit the container */
  max-height: 450px; /* Ensure the image doesn't exceed 450px in height */
  object-fit: contain; /* Ensure the image is fully visible and not cropped */
  object-position: center; /* Center the image inside the container */
  display: block; /* Ensure it behaves like a block element for centering */
  margin: 0 auto; /* Center the image horizontally */
  grid-column: 1/2;
  grid-row: 1/2;
  opacity: 0;
  transition: opacity 0.3s, transform 0.5s;
}


.img-1 {
  transform: translate(0, -50px);
}

.img-2 {
  transform: scale(0.4, 0.5);
}

.img-3 {
  transform: scale(0.3) rotate(-20deg);
}

.image.show {
  opacity: 1;
  transform: none;
}

.text-slider {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-direction: column;
}

.text-wrap {
  max-height: 2.2rem;
  overflow: hidden;
  margin-bottom: 2.5rem;
}

.text-group {
  display: flex;
  flex-direction: column;
  text-align: center;
  transform: translateY(0);
  transition: 0.5s;
}

.text-group h2 {
  line-height: 2.2rem;
  font-weight: 600;
  font-size: 1.6rem;
}

.bullets {
  display: flex;
  align-items: center;
  justify-content: center;
}

.bullets span {
  display: block;
  width: 0.5rem;
  height: 0.5rem;
  background-color: #aaa;
  margin: 0 0.25rem;
  border-radius: 50%;
  cursor: pointer;
  transition: 0.3s;
}

.bullets span.active {
  width: 1.1rem;
  background-color: #151111;
  border-radius: 1rem;
}

@media (max-width: 850px) {
  .box {
    height: auto;
    max-width: 550px;
    overflow: hidden;
  }

  .inner-box {
    position: static;
    transform: none;
    width: revert;
    height: revert;
    padding: 2rem;
  }

  .forms-wrap {
    position: revert;
    width: 100%;
    height: auto;
  }

  form {
    max-width: revert;
    padding: 1.5rem 2.5rem 2rem;
    transition: transform 0.8s ease-in-out, opacity 0.45s linear;
  }

  .heading {
    margin: 2rem 0;
  }

  form.sign-up-form {
    transform: translateX(100%);
  }

  main.sign-up-mode form.sign-in-form {
    transform: translateX(-100%);
  }

  main.sign-up-mode form.sign-up-form {
    transform: translateX(0%);
  }

  .carousel {
    position: revert;
    height: auto;
    width: 100%;
    padding: 3rem 2rem;
    display: flex;
  }

  .images-wrapper {
    display: none;
  }

  .text-slider {
    width: 100%;
  }
}

@media (max-width: 530px) {
  main {
    padding: 1rem;
  }

  .box {
    border-radius: 2rem;
  }

  .inner-box {
    padding: 1rem;
  }

  .carousel {
    padding: 1.5rem 1rem;
    border-radius: 1.6rem;
  }

  .text-wrap {
    margin-bottom: 1rem;
  }

  .text-group h2 {
    font-size: 1.2rem;
  }

  form {
    padding: 1rem 2rem 1.5rem;
  }
}

    </style>
  </head>
  <body>
    <main>
      <div class="box">
        <div class="inner-box">
          <div class="forms-wrap">
          <form method="POST" action="" autocomplete="off" class="sign-in-form">
    <div class="logo">
        <img src="images/1i.png" alt="CampusCare" />
        <h4>CampusCare</h4>
    </div>

    <div class="heading">
        <h2>Welcome Back</h2>
        <h6>Not registered yet?</h6>
        <a href="#" class="toggle">Sign up</a>
    </div>

    <?php if (isset($signin_error)) echo "<p class='error'>$signin_error</p>"; ?>

    <div class="actual-form">
        <div class="input-wrap">
            <input
                type="text"
                name="username" 
                minlength="4"
                class="input-field"
                autocomplete="off"
                required
            />
            <label>Username</label>
        </div>

        <div class="input-wrap">
            <input
                type="password"
                name="password" 
                minlength="4"
                class="input-field"
                autocomplete="off"
                required
            />
            <label>Password</label>
        </div>

        <input type="submit" name="signin" value="Sign In" class="sign-btn" /> <!-- Add name="signin" -->
        
        <p class="text">
            Forgotten your password or your login details?
            <a href="#">Get help</a> signing in
        </p>
    </div>
</form>


            <form method="POST" action="" autocomplete="off" class="sign-up-form" onsubmit="return validatePasswords();">
    <div class="logo">
        <img src="images/1i.png" alt="CampusCare" />
        <h4>CampusCare</h4>
    </div>

    <div class="heading">
        <h2>Get Started</h2>
        <h6>Already have an account?</h6>
        <a href="#" class="toggle">Sign in</a>
    </div>

    <?php if (isset($signup_error)) echo "<p class='error'>$signup_error</p>"; ?>

    <div class="actual-form">
        <div class="input-wrap">
            <input type="text" name="username" minlength="4" class="input-field" required />
            <label>Username</label>
        </div>

        <div class="input-wrap">
            <input type="text" name="first_name" minlength="4" class="input-field" required />
            <label>First Name</label>
        </div>

        <div class="input-wrap">
            <input type="text" name="last_name" minlength="4" class="input-field" required />
            <label>Last Name</label>
        </div>

        <div class="input-wrap">
            <input type="email" name="email" class="input-field" required />
            <label>Email</label>
        </div>

        <div class="input-wrap">
            <input type="password" name="password" id="password" minlength="4" class="input-field" required />
            <label>Password</label>
        </div>

        <div class="input-wrap">
            <input type="password" name="confirm_password" id="confirm_password" minlength="4" class="input-field" required />
            <label>Confirm Password</label>
        </div>

        <input type="submit" name="signup" value="Sign Up" class="sign-btn" />
    </div>
</form>
          </div>

          <div class="carousel">
            <div class="images-wrapper">
              <img src="images/6o.png" class="image img-1 show" alt="" />
              <img src="images/11i.png" class="image img-2" alt="" />
              <img src="images/1i.png" class="image img-3" alt="" />
            </div>

            <div class="text-slider">
              <div class="text-wrap">
                <div class="text-group">
                  <h2>Check Your Medical Records</h2>
                  <h2>schedule Appointemnts</h2>
                  <h2>Be In Health</h2>
                </div>
              </div>

              <div class="bullets">
                <span class="active" data-value="1"></span>
                <span data-value="2"></span>
                <span data-value="3"></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>

    <!-- Javascript file -->

    <script src="javascripts/app.js"></script>
    <script>
function validatePasswords() {
    var password = document.getElementById("password").value;
    var confirmPassword = document.getElementById("confirm_password").value;

    if (password !== confirmPassword) {
        alert("Passwords do not match!");
        return false;
    }
    return true;
}
</script>
  </body>
</html>
