<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';

// Prevent admins from using user dashboard
if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1) {
    header("Location: admin.php");
    exit();
}

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['profile_pic'])) {
    $userId = $_SESSION['user_id'];
    $uploadDir = "uploads/profile_pics/";

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = time() . "_" . basename($_FILES['profile_pic']['name']);
    $targetFile = $uploadDir . $fileName;

    $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
    $allowedTypes = ["jpg", "jpeg", "png", "gif"];

    if (in_array($imageFileType, $allowedTypes)) {
        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $targetFile)) {
            // Save path to DB
            $stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
            $stmt->bind_param("si", $targetFile, $userId);
            $stmt->execute();
            $stmt->close();

            $_SESSION['profile_pic'] = $targetFile; // update session
        }
    }
}

// Fetch user details (with profile pic)
$userId = $_SESSION['user_id'];
$resUser = $conn->query("SELECT fullname, profile_pic FROM users WHERE id = $userId");
$userData = $resUser->fetch_assoc();
$profilePic = !empty($userData['profile_pic']) ? $userData['profile_pic'] : "uploads/default.png";

// Fetch announcements
$announcement = [];
$res = $conn->query("SELECT title, content, created_at FROM announcement ORDER BY created_at DESC");
while ($row = $res->fetch_assoc()) {
    $announcement[] = $row;
}

// Fetch books
$books = [];
$res2 = $conn->query("SELECT id, title, file_path, uploaded_at FROM books ORDER BY uploaded_at DESC");
while ($row = $res2->fetch_assoc()) {
    $books[] = $row;
}

// Fetch videos
$videos = [];
$res3 = $conn->query("SELECT id, title, video_path, thumbnail_path, created_at FROM videos ORDER BY created_at DESC");
while ($row = $res3->fetch_assoc()) {
    $videos[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Dashboard</title>
    <style>
        html {
            scroll-behavior: smooth;
        }
        * { margin:0; padding:0; box-sizing:border-box; font-family: Arial, sans-serif; }
        body { background: linear-gradient(to right, rgb(99, 2, 2), rgb(141, 20, 20), rgb(192, 6, 6)); color:white; }
        
        .navbar { display:flex; justify-content:space-between; align-items:center; padding:15px 40px; background: linear-gradient(to right, rgb(99, 2, 2), rgb(141, 20, 20), rgb(192, 6, 6)); }
        .logo { font-size:18px; font-weight:bold; }
        .navlinks { list-style:none; display:flex; gap:20px; }
        .navlinks a { color:white; text-decoration:none; }
        .btn-outline { border:2px solid white; padding:6px 14px; border-radius:5px; }
        .btn-outline:hover { background:white; color:rgb(99,2,2); }

        .hero { text-align:center; padding:40px; }
        .profile-pic { width:120px; height:120px; border-radius:50%; border:3px solid white; object-fit:cover; margin-bottom:10px; }
        .upload-form { margin-top:15px; }
        .upload-form input[type="file"] { margin:10px 0; }
        .btn { background:white; color:black; padding:6px 12px; border:none; border-radius:5px; cursor:pointer; }
        .btn:hover { background:black; color:white; }

        section { padding:40px 20px; }
        .book-grid, .video-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:20px; }
        .book-item, .video-item { background:rgba(255,255,255,0.05); padding:15px; border-radius:10px; }

        /* Announcements */
        .announcement-list {
        display: grid;
        gap: 15px;
        margin: 20px 0;
        }

        .announcement-item {
        background: rgba(255, 255, 255, 0.05);
        padding: 15px;
        border-radius: 8px;
        text-align: left;
        }

        .announcement-item b {
        color: #ffd700;
        }

        /* Improve book & video cards */
        .book-item, .video-item {
        margin-bottom: 10px;
        transition: transform 0.2s ease-in-out;
        }

        .book-item:hover, .video-item:hover {
        transform: translateY(-4px);
        }

    </style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <div class="logo">Bethel Experience</div>
    <ul class="navlinks">
        <li><a href="index.php">Home</a></li>
        <li><a href="#books">Books</a></li>
        <li><a href="#videos">Videos</a></li>
        <li><a href="logout.php" class="btn-outline">Logout</a></li>
    </ul>
</div>

<!-- Hero / Profile -->
<div class="hero">
    <img src="<?= htmlspecialchars($profilePic); ?>" alt="Profile Picture" class="profile-pic">
    <h1>Welcome, <?= htmlspecialchars($userData['fullname']); ?> 👋</h1>
    <form method="POST" enctype="multipart/form-data" class="upload-form">
        <input type="file" name="profile_pic" accept="image/*" required>
        <button type="submit" class="btn">Upload Picture</button>
    </form>
</div>

<!-- Announcements -->

<section id="announcements">
    <h2>📢 Announcements</h2>
    <div class="announcement-list">
        <?php if ($announcement): ?>
            <?php foreach ($announcement as $a): ?>
                <div class="announcement-item">
                    <b><?= htmlspecialchars($a['title']); ?></b>
                    <p><?= htmlspecialchars($a['content']); ?></p>
                    <small>📅 <?= date("F j, Y", strtotime($a['created_at'])); ?></small>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No announcements yet.</p>
        <?php endif; ?>
    </div>
</section>


<!-- Books -->
<section id="books">
    <h2>📚 Books</h2>
    <div class="book-grid">
        <?php if ($books): foreach ($books as $b): ?>
            <div class="book-item">
                <h3><?= htmlspecialchars($b['title']); ?></h3>
                <a href="<?= htmlspecialchars($b['file_path']); ?>" target="_blank" class="btn">Download</a>
            </div>
        <?php endforeach; else: ?>
            <p>No books available.</p>
        <?php endif; ?>
    </div>
</section>

<!-- Videos -->
<section id="videos">
    <h2>🎬 Videos</h2>
    <div class="video-grid">
        <?php if ($videos): foreach ($videos as $v): ?>
            <div class="video-item">
                <h3><?= htmlspecialchars($v['title']); ?></h3>
                <?php
                $videoPath = htmlspecialchars($v['video_path']);
                if (preg_match('/(youtube\.com|youtu\.be)/i', $videoPath)) {
                    if (preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $videoPath, $matches)) {
                        $youtubeId = $matches[1];
                        echo '<iframe width="100%" height="200" src="https://www.youtube.com/embed/' . $youtubeId . '" frameborder="0" allowfullscreen></iframe>';
                    }
                } else {
                    echo '<video width="100%" height="200" controls>
                            <source src="' . $videoPath . '" type="video/mp4">
                          </video>';
                }
                ?>
            </div>
        <?php endforeach; else: ?>
            <p>No videos available.</p>
        <?php endif; ?>
    </div>
</section>

<!-- Footer -->
<footer>
    <p>&copy; <?= date("Y"); ?> Fellowship Portal. All rights reserved.</p>
</footer>

</body>
</html>
