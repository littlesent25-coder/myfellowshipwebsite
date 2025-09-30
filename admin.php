<?php
session_start();
require_once 'db_connect.php';

// ✅ Only allow logged-in admins
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] != 1) {
    header("Location: login.php");
    exit();
}

$message = "";

// === File Upload Directories ===
$uploadDirBooks  = "uploads/books/";
$uploadDirVideos = "uploads/videos/";
$uploadDirThumbs = "uploads/thumbs/";

// Ensure upload folders exist
if (!is_dir($uploadDirBooks)) mkdir($uploadDirBooks, 0777, true);
if (!is_dir($uploadDirVideos)) mkdir($uploadDirVideos, 0777, true);
if (!is_dir($uploadDirThumbs)) mkdir($uploadDirThumbs, 0777, true);

// === FORM HANDLING ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 📌 Add Announcement
    if (isset($_POST['add_announcement'])) {
        $title   = $conn->real_escape_string($_POST['ann_title']);
        $content = $conn->real_escape_string($_POST['ann_content']);
        $conn->query("INSERT INTO announcement (title, content, created_at) VALUES ('$title', '$content', NOW())");
        $message = "Announcement added successfully!";
    }

    // 📌 Delete Announcement
    if (isset($_POST['delete_announcement'])) {
        $id = intval($_POST['announcement_id']);
        $conn->query("DELETE FROM announcement WHERE id=$id");
        $message = "Announcement deleted!";
    }

    // 📌 Add Testimony
    if (isset($_POST['add_testimony'])) {
        $user    = $conn->real_escape_string($_POST['test_user']);
        $messageText = $conn->real_escape_string($_POST['test_message']);
        $conn->query("INSERT INTO testimonies (user_name, message, created_at) VALUES ('$user', '$messageText', NOW())");
        $message = "Testimony added!";
    }

    // 📌 Delete Testimony
    if (isset($_POST['delete_testimony'])) {
        $id = intval($_POST['testimony_id']);
        $conn->query("DELETE FROM testimonies WHERE id=$id");
        $message = "Testimony deleted!";
    }

    // 📌 Add Book
    if (isset($_POST['add_book']) && isset($_FILES['book_file'])) {
        $title = $conn->real_escape_string($_POST['book_title']);
        $fileName = time() . "_" . basename($_FILES["book_file"]["name"]);
        $targetFile = $uploadDirBooks . $fileName;

        if (move_uploaded_file($_FILES["book_file"]["tmp_name"], $targetFile)) {
            $conn->query("INSERT INTO books (title, file_path, uploaded_at) VALUES ('$title', '$targetFile', NOW())");
            $message = "Book uploaded successfully!";
        } else {
            $message = "Error uploading book.";
        }
    }

    // 📌 Delete Book
    if (isset($_POST['delete_book'])) {
        $id = intval($_POST['book_id']);
        $conn->query("DELETE FROM books WHERE id=$id");
        $message = "Book deleted!";
    }

    // 📌 Add Video
    if (isset($_POST['add_video']) && isset($_FILES['video_file'])) {
        $title = $conn->real_escape_string($_POST['video_title']);

        $videoFileName = time() . "_" . basename($_FILES["video_file"]["name"]);
        $videoTarget = $uploadDirVideos . $videoFileName;

        $thumbTarget = "";
        if (!empty($_FILES['video_thumb']['name'])) {
            $thumbFileName = time() . "_" . basename($_FILES["video_thumb"]["name"]);
            $thumbTarget = $uploadDirThumbs . $thumbFileName;
            move_uploaded_file($_FILES["video_thumb"]["tmp_name"], $thumbTarget);
        }

        if (move_uploaded_file($_FILES["video_file"]["tmp_name"], $videoTarget)) {
            $conn->query("INSERT INTO videos (title, video_path, thumbnail_path, created_at) 
                          VALUES ('$title', '$videoTarget', '$thumbTarget', NOW())");
            $message = "Video uploaded successfully!";
        } else {
            $message = "Error uploading video.";
        }
    }

    // 📌 Delete Video
    if (isset($_POST['delete_video'])) {
        $id = intval($_POST['video_id']);
        $conn->query("DELETE FROM videos WHERE id=$id");
        $message = "Video deleted!";
    }

    // 📌 Handle Reply to Messages
    if (isset($_POST['reply'], $_POST['message_id'])) {
        $reply = trim($_POST['reply']);
        $messageId = intval($_POST['message_id']);

        if (!empty($reply)) {
            $stmt = $conn->prepare("UPDATE messages SET reply = ?, replied_at = NOW() WHERE id = ?");
            $stmt->bind_param("si", $reply, $messageId);
            $stmt->execute();
            $stmt->close();

            header("Location: admin.php?success=1");
            exit();
        }
    }
}

// if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'], $_POST['message_id'])) {
//     $messageId = intval($_POST['message_id']);
//     $reply = $conn->real_escape_string($_POST['reply']);

//     $conn->query("UPDATE messages SET reply = '$reply' WHERE id = $messageId");
// }


// === FETCH DATA ===
$announcement = $conn->query("SELECT id, title, content, created_at FROM announcement ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$books        = $conn->query("SELECT id, title, file_path, uploaded_at FROM books ORDER BY uploaded_at DESC")->fetch_all(MYSQLI_ASSOC);
$videos       = $conn->query("SELECT id, title, video_path, thumbnail_path, created_at FROM videos ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$testimonies  = $conn->query("SELECT id, user_name, message, created_at FROM testimonies ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$messages1    = $conn->query("SELECT m.id, u.fullname, m.message, m.reply, m.created_at 
                              FROM messages m 
                              JOIN users u ON m.user_id = u.id 
                              ORDER BY m.created_at DESC")->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="Landingpage.css">
     <style>
    *{margin:0;padding:0;box-sizing:border-box;font-family:Arial,Helvetica,sans-serif;}
    body{background:#f4f4f4;color:#333;}

    /* Navbar */
    .navbar{
        display:flex;
        justify-content:space-between;
        align-items:center;
        padding:15px 40px;
        background:linear-gradient(to right, rgb(99,2,2), rgb(141,20,20), rgb(192,6,6));
        color:white;
    }

    .navbar .logo{
        font-size:18px;
        font-weight:bold;
    }
    .navlinks{
        list-style:none;
        display:flex;
        gap:20px;
    }
    .navlinks a{
        text-decoration:none;
        color:white;
        transition:0.3s;
        padding:6px 10px;
        border-radius:5px;
    }
    .navlinks a.active, .navlinks a:hover{
        background:white;
        color:rgb(99,2,2);
    }
    .btn-outline{
        border:2px solid white;
        padding:6px 14px;
        border-radius:5px;
    }
    .btn-outline:hover{
        background:white;
        color:rgb(99,2,2);
    }
    .hamburger{
        display:none;
        font-size:24px;
        cursor:pointer;
    }

    /* Container */
    .container{
        width:95%;
        max-width:1200px;
        margin:20px auto;
        background:white;
        padding:20px;
        border-radius:10px;
        box-shadow:0 4px 10px rgba(0,0,0,0.1);
    }
    h1{
        margin-bottom:20px;
    }

    /* Tabs */
    .tab{ display:none; }
    .tab.active{ display:block; }
    .tab h2{ margin:15px 0; }

    /* Forms */
    form{
        margin:10px 0;
        padding:15px;
        background:#fafafa;
        border:1px solid #ddd;
        border-radius:8px;
    }
    input[type="text"], input[type="file"], textarea{
        width:100%;
        margin:5px 0;
        padding:8px;
        border:1px solid #ccc;
        border-radius:5px;
    }
    input[type="submit"], button{
        padding:8px 16px;
        background:rgb(141,20,20);
        color:white;
        border:none;
        border-radius:5px;
        cursor:pointer;
    }
    input[type="submit"]:hover, button:hover{
        background:black;
    }

    /* Tables */
    table{
        width:100%;
        border-collapse:collapse;
        margin-top:15px;
    }
    th, td{
        border:1px solid #ccc;
        padding:10px;
        text-align:left;
    }
    th{ background:#eee; }
    tr:nth-child(even){ background:#f9f9f9; }

    /* Message */
    .message{
        padding:10px;
        background:#dff0d8;
        color:#3c763d;
        margin-bottom:20px;
        border-radius:5px;
    }
    
    footer{
        margin-top:40px;
        text-align:center;
        font-size:14px;
        color:#666;
    }
  </style>
    <script>
        function showTab(tab) {
            document.querySelectorAll('.tab').forEach(sec => sec.classList.remove('active'));
            document.querySelectorAll('.nav a').forEach(a => a.classList.remove('active'));
            document.getElementById(tab).classList.add('active');
            document.querySelector('a[data-tab="'+tab+'"]').classList.add('active');
        }
        window.onload = () => showTab('announcements');
    </script>
</head>
<body>
<div class="container">
    <div class="navbar">
        <div class="logo">Bethel Experience</div>
        <ul class="navlinks">
            <li><a href="index.php" class="pages active">Home</a></li>
            <li><a href="logout.php" class="btn-outline">Logout</a></li>
        </ul>
        <div class="hamburger">☰</div>
    </div>

    <h1>Admin Dashboard</h1>
    <?php if ($message): ?><div class="message"><?= htmlspecialchars($message) ?></div><?php endif; ?>

    <div class="nav">
        <a href="javascript:void(0)" data-tab="announcements" onclick="showTab('announcements')">Announcements</a>
        <a href="javascript:void(0)" data-tab="testimonies" onclick="showTab('testimonies')">Testimonies</a>
        <a href="javascript:void(0)" data-tab="videos" onclick="showTab('videos')">Videos</a>
        <a href="javascript:void(0)" data-tab="books" onclick="showTab('books')">Books</a>
        <a href="javascript:void(0)" data-tab="messages" onclick="showTab('messages')">Messages</a>
        <a href="logout.php">Logout</a>
    </div>

    <!-- Announcements --> 
     <section id="announcements" class="tab"> 
        <h2>📢 Manage Announcements</h2> 
        <form method="post"> 
            <input type="hidden" name="add_announcement" value="1"> 
            <label>Title</label>
            <input type="text" name="ann_title" required> 
            <label>Content</label>
            <textarea name="ann_content" rows="4" required></textarea> <input type="submit" value="Add Announcement"> 
        </form> <?php if (!$announcement): ?><p>No announcements yet.</p> <?php else: ?> 
            <table>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Content</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr> <?php foreach ($announcement as $a): ?> 
                    <tr> 
                        <td><?= $a['id'] ?></td> 
                        <td><?= htmlspecialchars($a['title']) ?></td> 
                        <td><?= htmlspecialchars($a['content']) ?></td> 
                        <td><?= $a['created_at'] ?></td> 
                        <td> 
                            <form method="post" style="display:inline"> 
                                <input type="hidden" name="delete_announcement" value="1"> 
                                <input type="hidden" name="announcement_id" value="<?= $a['id'] ?>"> 
                                <input type="submit" value="Delete"> 
                            </form> 
                        </td> 
                    </tr><?php endforeach; ?> 
                </table>
                <?php endif; ?> 
            </section> 
            <!-- Testimonies --> 
             <section id="testimonies" class="tab"> 
                <h2>💬 Manage Testimonies</h2> 
                <form method="post"> 
                    <input type="hidden" name="add_testimony" value="1"> 
                    <label>User Name</label>
                    <input type="text" name="test_user" required> 
                    <label>Message</label>
                    <textarea name="test_message" rows="4" required></textarea> 
                    <input type="submit" value="Add Testimony"> 
                </form> 
                <?php if (!$testimonies): ?>
                    <p>No testimonies yet.</p> 
                    <?php else: ?> 

                        <table>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Message</th>
                                <th>Created</th>
                                <th>Action</th>
                            </tr> 
                            <?php foreach ($testimonies as $t): ?> 
                                <tr> 
                                    <td><?= $t['id'] ?></td> 
                                    <td><?= htmlspecialchars($t['user_name']) ?></td> 
                                    <td><?= htmlspecialchars($t['message']) ?></td> 
                                    <td><?= $t['created_at'] ?></td> 
                                    <td> 
                                        <form method="post" style="display:inline"> 
                                            <input type="hidden" name="delete_testimony" value="1"> 
                                            <input type="hidden" name="testimony_id" value="<?= $t['id'] ?>"> 
                                            <input type="submit" value="Delete"> 
                                        </form> 
                                    </td> 
                                </tr>
                                <?php endforeach; ?> 
                            </table>
                            <?php endif; ?> 
                        </section> 
                        <!-- Videos --> 
                         <section id="videos" class="tab"> 
                            <h2>🎬 Manage Videos</h2> 
                            <form method="post" enctype="multipart/form-data"> 
                                <input type="hidden" name="add_video" value="1"> 
                                <label>Title</label>
                                <input type="text" name="video_title" required> 
                                <label>Upload Video</label>
                                <input type="file" name="video_file" accept="video/mp4" required> 
                                <label>Thumbnail (optional)</label>
                                <input type="file" name="video_thumb" accept="image/*"> 
                                <input type="submit" value="Upload Video"> 
                            </form> 
                            <?php if (!$videos): ?>
                                <p>No videos yet.</p> 
                                <?php else: ?> 
                                    <table>
                                        <tr>
                                            <th>ID</th>
                                            <th>Title</th>
                                            <th>Video</th>
                                            <th>Thumb</th>
                                            <th>Created</th>
                                            <th>Action</th>
                                        </tr> 
                                        <?php foreach ($videos as $v): ?> 
                                            <tr> 
                                                <td><?= $v['id'] ?></td> 
                                                <td><?= htmlspecialchars($v['title']) ?></td> 
                                                <td><a href="<?= $v['video_path'] ?>" target="_blank">View</a></td> 
                                                <td><?php if ($v['thumbnail_path']): ?><img src="<?= $v['thumbnail_path'] ?>" width="80"><?php endif; ?></td> 
                                                <td><?= $v['created_at'] ?></td> 
                                                <td> 
                                                    <form method="post" style="display:inline"> 
                                                        <input type="hidden" name="delete_video" value="1"> 
                                                        <input type="hidden" name="video_id" value="<?= $v['id'] ?>"> 
                                                        <input type="submit" value="Delete"> 
                                                    </form> 
                                                </td> 
                                            </tr>
                                        <?php endforeach; ?> 
                                    </table>
                                    <?php endif; ?> 
                                </section> 
                                <!-- Books --> 
                                 <section id="books" class="tab"> 
                                    <h2>📚 Manage Books</h2> 
                                    <form method="post" enctype="multipart/form-data"> 
                                        <input type="hidden" name="add_book" value="1"> 
                                        <label>Title</label>
                                        <input type="text" name="book_title" required> 
                                        <label>Upload Book (PDF)</label>
                                        <input type="file" name="book_file" accept="application/pdf" required> 
                                        <input type="submit" value="Upload Book"> 
                                    </form> 
                                    <?php if (!$books): ?>
                                        <p>No books yet.</p> 
                                        <?php else: ?> 
                                            <table>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Title</th>
                                                    <th>File</th>
                                                    <th>Uploaded</th>
                                                    <th>Action</th>
                                                </tr> 
                                            <?php foreach ($books as $b): ?> 
                                                <tr> 
                                                    <td><?= $b['id'] ?></td> 
                                                    <td><?= htmlspecialchars($b['title']) ?></td> 
                                                    <td><a href="<?= $b['file_path'] ?>" target="_blank">Download</a></td> 
                                                    <td><?= $b['uploaded_at'] ?></td> 
                                                    <td> 
                                                        <form method="post" style="display:inline"> 
                                                            <input type="hidden" name="delete_book" value="1"> 
                                                            <input type="hidden" name="book_id" value="<?= $b['id'] ?>"> 
                                                            <input type="submit" value="Delete"> 
                                                        </form> 
                                                    </td> 
                                                </tr>
                                                <?php endforeach; ?> 
                                            </table>
                                            <?php endif; ?> 
                                        </section>
    <!-- ✅ Messages (with replies built-in) -->
    <section id="messages" class="tab">
        <h2>📩 User Messages</h2>
        <?php if ($messages1): ?>
            <?php foreach ($messages1 as $msg): ?>
                <div style="border:1px solid #ccc; padding:15px; margin:15px 0; border-radius:8px; background:#f9f9f9; color:#000;">
                    <p><b><?= htmlspecialchars($msg['fullname']) ?></b> 
                       <small>(<?= $msg['created_at'] ?>)</small></p>
                    <p><i>User:</i> <?= nl2br(htmlspecialchars($msg['message'])) ?></p>

                    <?php if ($msg['reply']): ?>
                        <p style="color:green;"><b>✅ Admin Reply:</b> <?= nl2br(htmlspecialchars($msg['reply'])) ?></p>
                    <?php else: ?>
                        <form method="POST" style="margin-top:10px;">
                            <input type="hidden" name="message_id" value="<?= $msg['id'] ?>">
                            <textarea name="reply" rows="3" placeholder="Type reply..." required style="width:100%; padding:8px; border-radius:5px;"></textarea>
                            <button type="submit">Reply</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No messages yet.</p>
        <?php endif; ?>

        
    </section>

</div>
</body>
</html>
