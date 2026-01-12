<?php 
  session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" type="Buddy-icon" href="images/12.png">
    <title>CampusCare</title>
    <link rel="shortcut icon" type="CampusCare-icon" href="images/1i.png">
    <link rel="stylesheet" href="styless.css">
</head>
<body>
    <section>
        <div class="circle"></div>
        <header>
            <a href="#"><img src="images/1i.png" class="logo"></a>
            <ul>
                <li><a href="index.php" class="active">Home</a></li>
                <li><a href="login2.php">Student</a></li>
                <li><a href="login1.php">Staff/Admin</a></li>
            </ul>
        </header>
        <div class="content">
            <div class="textBox">
                <h2>It's not just Healthcare<br>It's <span>Campus Care</span></h2>
                <p>Campus Care is your comprehensive solution for managing healthcare services on campus. Schedule appointments, track medical history, access health resources, and stay connected with healthcare providers—all in one place, for both students and staff.</p>
            </div>
            <div class="imgBox">
                <img src="images/1i.png" class="Starbucks">
            </div>
        </div>
        <ul class="thumb">
            <li><img src="images/1i.png" onclick="imgSlider('images/1i.png');changeCircleColor('#F27C6D')"></li>
        </ul>
    </section>

    <script type="text/javascript">
        function imgSlider(anything){
            document.querySelector('.Starbucks').src = anything;
        }
        function changeCircleColor(color){
            const circle = document.querySelector('.circle');
            circle.style.background = color;
        }
    </script>
</body>
</html><?php 
  session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" type="Buddy-icon" href="images/12.png">
    <title>CampusCare</title>
    <link rel="shortcut icon" type="CampusCare-icon" href="images/1i.png">
    <link rel="stylesheet" href="styless.css">
</head>
<body>
    <section>
        <div class="circle"></div>
        <header>
            <a href="#"><img src="images/1i.png" class="logo"></a>
            <ul>
                <li><a href="index.php" class="active">Home</a></li>
                <li><a href="login2.php">Student</a></li>
                <li><a href="login1.php">Staff/Admin</a></li>
            </ul>
        </header>
        <div class="content">
            <div class="textBox">
                <h2>It's not just Healthcare<br>It's <span>Campus Care</span></h2>
                <p>Campus Care is your comprehensive solution for managing healthcare services on campus. Schedule appointments, track medical history, access health resources, and stay connected with healthcare providers—all in one place, for both students and staff.</p>
            </div>
            <div class="imgBox">
                <img src="images/1i.png" class="Starbucks">
            </div>
        </div>
        <ul class="thumb">
            <li><img src="images/1i.png" onclick="imgSlider('images/1i.png');changeCircleColor('#F27C6D')"></li>
        </ul>
    </section>

    <script type="text/javascript">
        function imgSlider(anything){
            document.querySelector('.Starbucks').src = anything;
        }
        function changeCircleColor(color){
            const circle = document.querySelector('.circle');
            circle.style.background = color;
        }
    </script>
</body>
</html>