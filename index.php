<?php


ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db_connect.php';

$is_logged_in = isset($_SESSION['user_id']);

// Fetch Books
$books = [];
$resBooks = $conn->query("SELECT id, title, file_path FROM books ORDER BY uploaded_at DESC");
while ($row = $resBooks->fetch_assoc()) {
    $books[] = $row;
}

// Fetch Videos
$videos = [];
$resVideos = $conn->query("SELECT id, title, video_path, thumbnail_path FROM videos ORDER BY created_at DESC");
while ($row = $resVideos->fetch_assoc()) {
    $videos[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fellowship Website</title>
    <link rel="stylesheet" href="Landingpage.css">
</head>
<body>
    <!-- Navigation -->
    <header>
        <nav class="navbar">
            <div class="logo">Bethel Experience</div>
            <div class="hamburger">&#9776;</div>
            <ul class="navlinks">
                <li><a href="index.php" class="pages" onclick="showSection('home')">Home</a></li>
                <li><a href="#" class="pages" onclick="showSection('videos')">Videos</a></li>
                <li><a href="#" class="pages" onclick="showSection('books')">Books</a></li>
                <li><a href="Registration.php" class="btn">New member</a></li>
                <?php if ($is_logged_in): ?>
                    <li><a href="dashboard.php" class="btn-outline">Dashboard</a></li>
                    <li><a href="logout.php" class="btn-outline">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn-outline">Login</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <!-- Hero -->
    <section class="hero" id="home-section">
        <div class="herocontent">
            <h1><span>Welcome</span> to Bethel Experience</h1>
            <p>Join us as we grow in faith, love and community</p>
            <a href="Registration.php" class="btn">New member</a>
        </div>
    </section>

    <!-- Videos -->
    <section id="videos-section" style="display: none;" class="videos">
        <?php if ($is_logged_in): ?>
        <h2>Our Videos</h2>
        <div class="video-grid">
            <?php if ($videos): foreach ($videos as $v): ?>
                <div class="video-item">
                    <h3><?= htmlspecialchars($v['title']); ?></h3>
                    <?php
                    $videoPath = htmlspecialchars($v['video_path']);
                    if (preg_match('/(?:youtube\.com\/.*v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $videoPath, $matches)) {
                        $youtubeId = $matches[1];
                        echo '<iframe width="100%" height="200" src="https://www.youtube.com/embed/' . $youtubeId . '" frameborder="0" allowfullscreen></iframe>';
                        } else {
                        $poster = !empty($v['thumbnail_path']) 
                            ? ' poster="' . htmlspecialchars($v['thumbnail_path']) . '"' 
                            : '';

                            echo '<video controls' . $poster . '>
                            <source src="' . $videoPath . '" type="video/mp4">
                            </video>';
                        }
                    ?>
                </div>
            <?php endforeach; else: ?>
                <p>No videos available.</p>
            <?php endif; ?>
        </div>
        <?php else: ?>
            <p style="color: yellow; text-align:center;">
                Please <a href="Registration.php" style="color:white;text-decoration:underline;">register</a> 
                or <a href="login.php" style="color:white;text-decoration:underline;">log in</a> to access videos.
            </p>
        <?php endif; ?>
    </section>

    <!-- Books -->
    <section id="books-section" style="display: none;" class="books">
        <?php if ($is_logged_in): ?>
        <h2>Our Books</h2>
        <div class="book-grid">
            <?php if ($books): foreach ($books as $b): ?>
                <div class="book-item">
                    <h3><?= htmlspecialchars($b['title']); ?></h3>
                    <a href="<?= htmlspecialchars($b['file_path']); ?>" class="btn-outline" download>Download</a>
                </div>
            <?php endforeach; else: ?>
                <p>No books available.</p>
            <?php endif; ?>
        </div>
        <?php else: ?>
            <p style="color: yellow; text-align:center;">
                Please <a href="Registration.php" style="color:white;text-decoration:underline;">register</a> 
                or <a href="login.php" style="color:white;text-decoration:underline;">log in</a> to access books.
            </p>
        <?php endif; ?>
    </section>

    <!-- About -->
    <section class="about">
        <h2>About Bethel Experience</h2>
        <p>
            Bethel Experience is a place where people come together to share in faith, 
            strengthen one another, and grow in understanding of God's word.
        </p>
    </section>

    <!-- Footer -->
    <footer>
        <p>&copy; <?= date("Y"); ?> Bethel Experience Website. All rights reserved.</p>
    </footer>

    <!-- Scripts -->
    <script>
        // function showSection(section) {
        //     document.getElementById('home-section').style.display = 'none';
        //     document.getElementById('videos-section').style.display = 'none';
        //     document.getElementById('books-section').style.display = 'none';
        //     document.getElementById(section + '-section').style.display = 'block';
        // }
       
        function showSection(section) {
        document.getElementById('home-section').style.display = 'none';
        document.getElementById('videos-section').style.display = 'none';
        document.getElementById('books-section').style.display = 'none';
        document.getElementById(section + '-section').style.display = 'block';
    
        // highlight active nav link
        document.querySelectorAll('.navlinks a').forEach(link => link.classList.remove('active'));
        document.querySelector('.navlinks a[onclick="showSection(\''+section+'\')"]').classList.add('active');
    }
        const hamburger = document.querySelector('.hamburger');
        const navLinks = document.querySelector('.navlinks');
        hamburger.addEventListener('click', () => {
            navLinks.classList.toggle('active');
        });



    </script>
</body>
</html>
