<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_pic'])) {
    $userId = $_SESSION['user_id'];
    $uploadDir = "uploads/profile_pics/";

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = basename($_FILES['profile_pic']['name']);
    $targetFile = $uploadDir . time() . "_" . $fileName;

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($_FILES['profile_pic']['type'], $allowedTypes)) {
        die("Only JPG, PNG, and GIF files are allowed.");
    }

    if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $targetFile)) {
        $stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
        $stmt->bind_param("si", $targetFile, $userId);
        $stmt->execute();
        $stmt->close();

        header("Location: dashboard.php");
        exit();
    } else {
        echo "Error uploading file.";
    }
}
?>
