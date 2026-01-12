<?php
session_start();
include '../php/config.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login1.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = $_POST['patient_id'];
    $type = $_POST['type'];
    $medical_condition = $_POST['medical_condition'];
    $details = $_POST['details'];
    $date = $_POST['date'];
    
    $query = "INSERT INTO prescriptions (type, medical_condition, details, date, patient_id, provider_id) VALUES ('$type', '$medical_condition', '$details', '$date', '$patient_id', '{$_SESSION['staff_id']}')";
    if (mysqli_query($conn, $query)) {
        header("Location: viewPatientHistory.php?type=Student&id=$patient_id");
    } else {
        echo 'Error: ' . mysqli_error($conn);
    }
}
?>
<form method="POST" action="addPrescription.php">
    <input type="hidden" name="patient_id" value="<?php echo $_GET['id']; ?>">
    Type: <input type="text" name="type"><br>
    Medical Condition: <input type="text" name="medical_condition"><br>
    Details: <textarea name="details"></textarea><br>
    Date: <input type="date" name="date"><br>
    <input type="submit" value="Add Prescription">
</form>