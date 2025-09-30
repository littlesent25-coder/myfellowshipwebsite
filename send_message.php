<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['message'])) {
    $userId = $_SESSION['user_id'];
    $msg = $conn->real_escape_string($_POST['message']);

    $conn->query("INSERT INTO messages (user_id, message, created_at) VALUES ($userId, '$msg', NOW())");
}

header("Location: dashboard.php");
exit();
