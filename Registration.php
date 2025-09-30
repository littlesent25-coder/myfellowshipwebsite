

<?php session_start(); ?>





<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register - Bethel Experience</title>
  <link rel="stylesheet" href="Landingpage.css">
  <link rel="stylesheet" href="register_process.php">
</head>

<style>
  .form-message {
    margin-top: 20px;
    padding: 12px 15px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    text-align: center;
    background: rgba(255, 255, 255, 0.1);
    color: white;
}
.form-message a {
    color: yellow;
    text-decoration: underline;
}

</style>
<body>

<!-- Navbar -->
<nav class="navbar">
  <div class="logo">Bethel Experience</div>
  <div class="hamburger">&#9776;</div>
  <ul class="navlinks">
    <li><a href="index.php" class="pages">Home</a></li>
    <li><a href="Registration.php" class="btn">New member</a></li>
    <li><a href="login.php" class="btn-outline">Login</a></li>
  </ul>
</nav>

<!-- Registration Form -->
<section class="register-section">
  <h2>Register</h2>
  <form action="register_process.php" method="POST" class="register-form">
    <input type="text" name="fullname" placeholder="Full Name" required>
    <input type="email" name="email" placeholder="Email Address" required>
    <input type="password" name="password" placeholder="Password" required>
    <input type="password" name="confirm_password" placeholder="Confirm Password" required>
    <button type="submit" class="btn">Register</button>
  </form>

  <?php
if (isset($_SESSION['message'])) {
    echo "<div class='form-message'>" . $_SESSION['message'] . "</div>";
    unset($_SESSION['message']); // clear after showing
}
?>



</section>

<footer>
  &copy; 2025 Bethel Experience. All rights reserved.
</footer>

<script>
  const hamburger = document.querySelector('.hamburger');
  const navLinks = document.querySelector('.navlinks');

  hamburger.addEventListener('click', () => {
    navLinks.classList.toggle('active');
  });
</script>

</body>
</html>