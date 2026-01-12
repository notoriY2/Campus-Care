<?php
session_start();
include '../php/config.php';

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login1.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointmentId = $_POST['id'];

    $query = "DELETE FROM appointments WHERE appointment_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $appointmentId);
    if ($stmt->execute()) {
        echo 'Appointment deleted.';
    } else {
        echo 'Error deleting appointment.';
    }
    $stmt->close();
    $conn->close();
}
?>