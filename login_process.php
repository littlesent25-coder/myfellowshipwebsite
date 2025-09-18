<?php
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        die("Both fields are required.");
    }

    $stmt = $conn->prepare("SELECT id, fullname, password, is_admin FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->bind_result($id, $fullname, $hashed_password, $is_admin);

    if ($stmt->fetch()) {
        if (password_verify($password, $hashed_password)) {
            // ✅ Store session data
            $_SESSION['user_id']   = $id;
            $_SESSION['fullname']  = $fullname;
            $_SESSION['is_admin']  = $is_admin ? 1 : 0;

            if ($is_admin == 1) {
                header("Location: admin.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        } else {
            echo "Incorrect password.";
        }
    } else {
        echo "No user found with that email.";
    }
    $stmt->close();
}
$conn->close();
?>
