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
        * { 
            margin:0; 
            padding:0; 
            box-sizing:border-box; 
            font-family: Arial, sans-serif; 
        }
        body { 
            background: linear-gradient(to right, rgb(99, 2, 2), rgb(141, 20, 20), rgb(192, 6, 6)); 
            color:white; 
        }
        
        .navbar { 
            display:flex; 
            justify-content:space-between; 
            align-items:center; 
            padding:15px 40px; 
            background: linear-gradient(to right, rgb(99, 2, 2), rgb(141, 20, 20), rgb(192, 6, 6)); 
        }
        .logo { 
            font-size:18px; 
            font-weight:bold; 
        }
        .navlinks { 
            list-style:none; 
            display:flex; 
            gap:20px; 
        }
        .navlinks a { 
            color:white; 
            text-decoration:none; 
        }
        .btn-outline { 
            border:2px solid white; 
            padding:6px 14px; 
            border-radius:5px; 
        }
        .btn-outline:hover { 
            background:white; 
            color:rgb(99,2,2); 
        }

        .hero { 
            text-align:center; 
            padding:40px; 
        }
        
        
        #profilePicInput {
            display: none;
        }
        .profile-pic {
            width: 220px;          /* Bigger size */
            height: 220px;         /* Equal width & height = circle */
            border-radius: 50%;    /* Makes it a circle */
            border: 5px solid white; /* Clean border */
            object-fit: cover;     /* Keeps image proportions */
            margin-bottom: 20px;
            display: block;
            margin-left: auto;
            margin-right: auto;    /* Centers it */
        }


        .upload-form {
            position: absolute;
            bottom: 350px;   /* adjust positioning */
            right: 570px;
        }

        .upload-btn {
            background-color: white;
            color: rgb(141, 20, 20) ;
            font-size: 20px;
            font-weight: bold;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: 2px solid rgb(141, 20, 20);
            transition: background 0.3s ease;
        }

        .upload-btn:hover {
            background-color: rgb(141, 20, 20);
            color: white;
        }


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

        .ask-btn {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: #c20606;
    color: white;
    border: none;
    border-radius: 50%;
    width: 60px;
    height: 60px;
    font-size: 22px;
    cursor: pointer;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.modal {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal-content {
    background: #fff;
    padding: 20px;
    width: 400px;
    max-width: 90%;
    border-radius: 10px;
    text-align: center;
    position: relative;
    animation: fadeIn 0.3s ease-in-out;
}

/* Close button (X) */
.close {
    position: absolute;
    top: 10px;
    right: 15px;
    font-size: 24px;
    font-weight: bold;
    color: #333;
    cursor: pointer;
}

.modal textarea {
    width: 100%;
    padding: 10px;
    border-radius: 5px;
    margin: 10px 0;
    border: 1px solid #ccc;
    resize: none;
}

.modal button {
    background: #c20606;
    color: white;
    border: none;
    padding: 10px 15px;
    border-radius: 5px;
    cursor: pointer;
    transition: background 0.3s ease;
}

.modal button:hover {
    background: #a00505;
}

/* Animation */
@keyframes fadeIn {
    from {opacity: 0; transform: translateY(-20px);}
    to {opacity: 1; transform: translateY(0);}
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
        <li>
  <a href="#" onclick="document.getElementById('askModal').style.display='block'" style="position:relative;">
    Ask Admin
    <?php
    require 'db_connect.php';
    $userId = $_SESSION['user_id'];

    // Count unread replies
    $notify = $conn->query("SELECT COUNT(*) AS unread 
                            FROM messages 
                            WHERE user_id = $userId AND reply IS NOT NULL AND seen = 0");
    $count = $notify->fetch_assoc()['unread'];

    if ($count > 0): ?>
      <span style="
        background:red;
        color:white;
        border-radius:50%;
        padding:3px 7px;
        font-size:12px;
        position:absolute;
        top:-8px;
        right:-10px;
      ">
        <?= $count ?>
      </span>
    <?php endif; ?>
  </a>
</li>

    </ul>
</div>

<!-- Hero / Profile -->
<div class="hero">
    <img src="<?= htmlspecialchars($profilePic); ?>" alt="" class="profile-pic">
    
    <!-- Upload Button at bottom-right -->
    <form method="POST" enctype="multipart/form-data" class="upload-form">
        <label for="profilePicInput" class="upload-btn">+</label>
        <input type="file" id="profilePicInput" name="profile_pic" accept="image/*" required onchange="this.form.submit()">
    </form>
    <h1>Welcome, <?= htmlspecialchars($userData['fullname']); ?> 👋</h1>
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
                <a href="<?= htmlspecialchars($b['file_path']); ?>" class="btn" download>Download</a>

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

<!-- Ask Button -->
<!-- Ask Button -->
<button class="ask-btn" onclick="document.getElementById('askModal').style.display='flex'">Ask</button>


<!-- Ask Modal -->
<div id="askModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="document.getElementById('askModal').style.display='none'">&times;</span>
    <h2>Ask Admin</h2>

    <!-- Send New Message -->
    <form method="POST" action="send_message.php">
      <textarea name="message" rows="4" placeholder="Type your message..." required></textarea>
      <button type="submit">Send</button>
    </form>

    <hr style="margin:20px 0;">

    <!-- Show Previous Messages with Replies -->
    <h3>Your Messages</h3>
    <div style="max-height:200px; overflow-y:auto; text-align:left;">
      <?php
      require 'db_connect.php';
      $userId = $_SESSION['user_id'];
      $res = $conn->query("SELECT message, reply, created_at, replied_at 
                           FROM messages 
                           WHERE user_id = $userId 
                           ORDER BY created_at DESC");

      if ($res->num_rows > 0):
          while ($m = $res->fetch_assoc()):
      ?>
          <div style="border:1px solid #ccc; padding:10px; margin-bottom:10px; border-radius:5px; background:#fafafa; color:#000;">
              <p><b>You:</b> <?= nl2br(htmlspecialchars($m['message'])) ?></p>
              <small>📅 <?= date("F j, Y, g:i a", strtotime($m['created_at'])) ?></small>

              <?php if (!empty($m['reply'])): ?>
                  <p style="margin-top:8px; color:green;"><b>Admin:</b> <?= nl2br(htmlspecialchars($m['reply'])) ?></p>
                  <small>🕒 <?= date("F j, Y, g:i a", strtotime($m['replied_at'])) ?></small>
              <?php else: ?>
                  <p style="margin-top:8px; color:gray;"><i>⏳ Awaiting reply...</i></p>
              <?php endif; ?>
          </div>
      <?php endwhile;
      else: ?>
          <p>No messages yet.</p>
      <?php endif; ?>

      <?php
            // Mark replies as seen once modal is opened
            $conn->query("UPDATE messages SET seen = 1 WHERE user_id = $userId AND reply IS NOT NULL");
        ?>

    </div>
  </div>
</div>





<!-- Footer -->
<footer>
    <p>&copy; <?= date("Y"); ?> Fellowship Portal. All rights reserved.</p>
</footer>

</body>
</html>
