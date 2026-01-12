<?php
  $hostname = "sql202.infinityfree.com";
  $username = "if0_37545218";
  $password = "yXp8ae1yCWL9SX";
  $dbname = "if0_37545218_campuscare";

  $conn = mysqli_connect($hostname, $username, $password, $dbname);
  if(!$conn){
    die("Database connection error: " . mysqli_connect_error());
  }
?>