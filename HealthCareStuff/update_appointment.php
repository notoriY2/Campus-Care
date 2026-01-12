<?php
session_start();
include '../php/config.php';

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login1.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointmentId = $_POST['id'];
    $action = $_POST['action'];

    if ($action === 'complete') {
        $query = "UPDATE appointments SET status = 'Completed' WHERE appointment_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $appointmentId);
        if ($stmt->execute()) {
            echo 'Appointment status updated to Completed.';
        } else {
            echo 'Error updating appointment status.';
        }
        $stmt->close();
    }
    $conn->close();
}
?>