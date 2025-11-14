<?php
session_start();
if (isset($_SESSION['user_id'])) {
    // If logged in, redirect to dashboard
    if ($_SESSION['is_admin'] == 1) {
        header("Location: admin.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | Bethel Experience</title>
  <link rel="stylesheet" href="Landingpage.css">
  <style>
    body {
      /* background: linear-gradient(to right, rgb(99,2,2), rgb(141,20,20), rgb(192,6,6)); */
      font-family: Arial, Helvetica, sans-serif;
      color: white;
      margin: 0;
      background: url(fellow.jpg) no-repeat center center/cover;
      animation: changeAg 30s infinite ease-in-out;
    }

    /* Navbar */
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 15px 40px;
      background: linear-gradient(to right, rgb(99,2,2), rgb(141,20,20), rgb(192,6,6));
      color: white;
    }
    .navbar .logo {
      font-size: 18px;
      font-weight: bold;
    }
    .navlinks {
      list-style: none;
      display: flex;
      gap: 20px;
    }
    .navlinks a {
      text-decoration: none;
      color: white;
      transition: 0.3s;
    }
    .navlinks a:hover {
      opacity: 0.7;
    }
    .btn-outline {
      border: 2px solid white;
      padding: 6px 14px;
      border-radius: 5px;
      transition: 0.3s ease;
    }
    .btn-outline:hover {
      background: white;
      color: rgb(99,2,2);
    }

    /* Login Section */
    .login-section {
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 40px 20px;
    }

    .login-box {
      background: rgba(255,255,255,0.1);
      padding: 30px;
      border-radius: 10px;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.3);
      backdrop-filter: blur(6px);
    }

    .login-box h2 {
      margin-bottom: 20px;
      text-align: center;
    }

    .login-form {
      display: flex;
      flex-direction: column;
      gap: 15px;
    }

    .login-form input {
      padding: 12px;
      border: none;
      border-radius: 5px;
      font-size: 16px;
      outline: none;
    }

    .login-form button {
      padding: 12px;
      border: none;
      border-radius: 5px;
      background: white;
      color: black;
      font-weight: bold;
      cursor: pointer;
      transition: 0.3s;
    }

    .login-form button:hover {
      background: black;
      color: white;
    }

    .extra-links {
      text-align: center;
      margin-top: 15px;
    }
    .extra-links a {
      color: white;
      text-decoration: underline;
      font-size: 14px;
    }

    footer {
      text-align: center;
      padding: 20px;
      background: linear-gradient(to right, rgb(99,2,2), rgb(141,20,20), rgb(192,6,6));
      font-size: 14px;
    }

    @keyframes changeAg {
      0% { background-image: url(fellow.jpg); }
      33% { background-image: url(worship.jpg); }
      66% { background-image: url(steve.jpg); }
      100% { background-image: url(rrr.jpg); }
}
  </style>
</head>
<body>

<!-- Navbar -->
<header>
  <nav class="navbar">
    <div class="logo">Bethel Experience</div>
    <ul class="navlinks">
      <li><a href="index.php">Home</a></li>
      <li><a href="registration.php" class="btn-outline">Register</a></li>
    </ul>
  </nav>
</header>

<!-- Login Form -->
<section class="login-section">
  <div class="login-box">
    <h2>Login</h2>
    <form action="login_process.php" method="POST" class="login-form">
      <input type="email" name="email" placeholder="Enter your email" required>
      <input type="password" name="password" placeholder="Enter your password" required>
      <button type="submit">Login</button>
    </form>
    <div class="extra-links">
      <p>Don’t have an account? <a href="registration.php">Register here</a></p>
    </div>
  </div>
</section>

<footer>
  <p>&copy; <?= date("Y"); ?> Bethel Experience. All rights reserved.</p>
</footer>

</body>
</html>
