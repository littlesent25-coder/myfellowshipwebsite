<?php

session_start();

$host = 'localhost';
$db   = 'bethel_experience';
$user = 'root';
$pass = '';

// ✅ Create connection using MySQLi
$conn = new mysqli($host, $user, $pass, $db);

// ✅ Check connection
if ($conn->connect_error) {
    $_SESSION['message'] = "❌ Connection failed: " . $conn->connect_error;
    header("Location: Registration.php");
    exit();
}

function test_input($data) {
    $data = trim($data);
    $data = htmlspecialchars($data);
    $data = stripslashes($data);
    return $data;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = test_input($_POST['fullname']);
    $email = test_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // ✅ Basic validation
    if (empty($fullname) || empty($email) || empty($password) || empty($confirm_password)) {
        $_SESSION['message'] = "⚠️ All fields are required.";
        header("Location: Registration.php");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['message'] = "⚠️ Invalid email format.";
        header("Location: Registration.php");
        exit();
    }

    if ($password !== $confirm_password) {
        $_SESSION['message'] = "⚠️ Passwords do not match.";
        header("Location: Registration.php");
        exit();
    }

    // ✅ Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result(); // Needed for num_rows

    if ($stmt->num_rows > 0) {
        $_SESSION['message'] = "⚠️ This email is already registered.";
        header("Location: Registration.php");
        exit();
    }
    $stmt->close();

    // ✅ Hash the password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // ✅ Insert new user
    $stmt = $conn->prepare("INSERT INTO users (fullname, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $fullname, $email, $hashed_password);


    if ($stmt->execute()) {
        $_SESSION['message'] = "Registration successful! <a href='login.php'>Click here to login</a>";
    } else {
        $_SESSION['message'] = "Registration failed: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();

    header("Location: Registration.php");
    exit();
} else {
    $_SESSION['message'] = "⚠️ Invalid request.";
    header("Location: Registration.php");
    exit();
}

?>
