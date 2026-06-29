<?php
require_once '../php/config.php';
requireStudent();
$conn = getConnection();

$student_name = $_SESSION['student_name'] ?? 'Student';
$student_email = $_SESSION['student_email'] ?? '';

// Get student's comments count
$comments_count = $conn->query("SELECT COUNT(*) as count FROM comments WHERE student_id = " . intval($_SESSION['student_id']))->fetch_assoc()['count'];

// Get recent comments by this student
$my_comments = $conn->query("SELECT c.*, a.title as announcement_title FROM comments c JOIN announcements a ON c.announcement_id = a.id WHERE c.student_id = " . intval($_SESSION['student_id']) . " ORDER BY c.created_at DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

// Get all announcements for commenting
$announcements = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - EASTCSO</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .student-sidebar {
            width: 260px;
            background: #003366;
            color: white;
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            padding: 20px 0;
            z-index: 100;
        }
        .student-sidebar h2 {
            padding: 0 20px 25px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            font-size: 1.4rem;
        }
        .student-sidebar nav a {
            display: block;
            padding: 14px 25px;
            color: rgba(255,255,255,0.85);
            text-decoration: none;
            transition: all 0.3s;
            font-size: 0.95rem;
        }
        .student-sidebar nav a:hover, .student-sidebar nav a.active {
            background: #007BFF;
            color: white;
            border-left: 4px solid #FFC107;
        }
        .student-content {
            margin-left: 260px;
            padding: 30px;
            min-height: 100vh;
        }
        .student-content h1 {
            color: #003366;
            margin-bottom: 20px;
        }
        .student-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .student-stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            text-align: center;
            border-top: 4px solid #007BFF;
        }
        .student-stat-card h3 {
            color: #003366;
            font-size: 2.2rem;
            margin-bottom: 8px;
        }
        .student-stat-card p {
            color: #666;
            font-size: 0.9rem;
        }
        .data-table-wrapper { overflow-x: auto; }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .data-table th {
            background: #003366;
            color: white;
            padding: 14px 16px;
            text-align: left;
            font-weight: 600;
        }
        .data-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #e0e0e0;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
            transition: all 0.3s;
            font-size: 0.9rem;
        }
        .btn-primary { background: #007BFF; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-sm { padding: 6px 14px; font-size: 0.85rem; }
        .announcement-item {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            border-left: 4px solid #007BFF;
        }
        .announcement-item h3 {
            color: #003366;
            margin-bottom: 10px;
            font-size: 1.2rem;
        }
        .announcement-item p {
            color: #4a5568;
            margin-bottom: 15px;
            line-height: 1.6;
        }
        .comments-section {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e0e0e0;
        }
        .comment-item {
            background: #f7fafc;
            padding: 10px 12px;
            border-radius: 8px;
            margin-bottom: 8px;
            border-left: 3px solid #007BFF;
        }
        .comment-item strong {
            color: #003366;
            font-size: 0.9rem;
        }
        .comment-item p {
            margin: 5px 0 0 0;
            color: #4a5568;
            font-size: 0.95rem;
        }
        .comment-form {
            margin-top: 15px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .comment-form textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            resize: vertical;
            min-height: 80px;
        }
        .announcement-comments-link {
            font-size: 0.85rem;
            color: #007BFF;
            cursor: pointer;
            display: inline-block;
            margin-top: 5px;
        }
        @media (max-width: 768px) {
            .student-sidebar { width: 100%; min-height: auto; position: relative; }
            .student-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <aside class="student-sidebar">
        <h2>EASTCSO Student</h2>
        <nav>
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="announcements.php">Announcements</a>
            <a href="../events.html">Events</a>
            <a href="#" id="logoutBtn" style="margin-top:20px;border-top:1px solid rgba(255,255,255,0.2);padding-top:20px;">Logout</a>
            <a href="../index.html" style="margin-top:10px;">View Site</a>
        </nav>
    </aside>

    <main class="student-content">
        <h1>Welcome, <?php echo htmlspecialchars($student_name); ?>!</h1>
        <p style="color:#666;margin-bottom:30px;">Student Dashboard</p>

        <div class="student-stats">
            <div class="student-stat-card">
                <h3><?php echo $comments_count; ?></h3>
                <p>My Comments</p>
            </div>
        </div>

        <div class="admin-section" style="background:white;padding:25px;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,0.08);margin-bottom:25px;">
            <h2 style="color:#003366;margin-bottom:15px;">My Profile</h2>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($student_name); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($student_email); ?></p>
            <p><strong>Student ID:</strong> <?php echo htmlspecialchars($_SESSION['student_id'] ?? 'N/A'); ?></p>
        </div>

        <div class="admin-section" style="background:white;padding:25px;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,0.08);margin-bottom:25px;">
            <h2 style="color:#003366;margin-bottom:15px;">Announcements & Comments</h2>
            <p style="color:#666;margin-bottom:20px;">Browse announcements and add your comments below.</p>
            <?php if (count($announcements) > 0): ?>
                <?php foreach($announcements as $ann): ?>
                <div class="announcement-item" id="ann-<?php echo $ann['id']; ?>">
                    <h3><?php echo htmlspecialchars($ann['title']); ?></h3>
                    <p><?php echo htmlspecialchars($ann['content']); ?></p>
                    <small style="color:#718096;">Posted: <?php echo date('M d, Y', strtotime($ann['created_at'])); ?></small>
                    
                    <div class="comments-section">
                        <h4 style="color:#003366;font-size:1rem;margin-bottom:10px;">Comments</h4>
                        <div id="comments-<?php echo $ann['id']; ?>" class="comments-list">
                            <p style="color:#666;">Loading comments...</p>
                        </div>
                        
                        <form class="comment-form" data-announcement="<?php echo $ann['id']; ?>">
                            <textarea name="comment" placeholder="Write a comment..." required style="width:100%;padding:12px;border:2px solid #e2e8f0;border-radius:8px;resize:vertical;min-height:80px;"></textarea>
                            <button type="submit" class="btn btn-primary">Post Comment</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color:#666;">No announcements available at the moment.</p>
            <?php endif; ?>
        </div>

        <div class="admin-section" style="background:white;padding:25px;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,0.08);">
            <h2 style="color:#003366;margin-bottom:15px;">My Recent Comments</h2>
            <?php if (count($my_comments) > 0): ?>
            <table class="data-table">
                <tr><th>Announcement</th><th>Comment</th><th>Date</th><th>Actions</th></tr>
                <?php foreach($my_comments as $c): ?>
                <tr>
                    <td><?php echo htmlspecialchars($c['announcement_title']); ?></td>
                    <td><?php echo htmlspecialchars($c['comment']); ?></td>
                    <td><?php echo date('M d, Y', strtotime($c['created_at'])); ?></td>
                    <td><a href="dashboard.php#ann-<?php echo $c['announcement_id']; ?>" class="btn btn-sm btn-primary">View</a></td>
                </tr>
                <?php endforeach; ?>
            </table>
            <?php else: ?>
            <p style="color:#666;">You haven't made any comments yet. Browse announcements above to participate!</p>
            <?php endif; ?>
        </div>
    </main>

    <script src="../js/script.js"></script>
    <script>
        async function fetchCsrfToken() {
            try {
                const res = await fetch('../php/csrf.php');
                const data = await res.json();
                if (data.csrf_token) return data.csrf_token;
                return '';
            } catch (e) { return ''; }
        }

        document.getElementById('logoutBtn').addEventListener('click', function(e) {
            e.preventDefault();
            fetchData('../php/crud.php?action=studentLogout', 'POST')
                .then(res => {
                    if (res.redirect) window.location.href = res.redirect;
                });
        });

        function loadAnnouncementComments(announcementId) {
            fetch('../php/crud.php?action=getComments&announcement_id=' + announcementId)
                .then(res => res.json())
                .then(data => {
                    const container = document.getElementById('comments-' + announcementId);
                    if (data && data.status === 'success' && data.data && data.data.length > 0) {
                        container.innerHTML = data.data.map(c => `
                            <div class="comment-item">
                                <strong>${escapeHtml(c.full_name)}${c.student_id ? ` (${escapeHtml(c.student_id)})` : ''}</strong>
                                <p>${escapeHtml(c.comment)}</p>
                                <small style="color:#718096;font-size:0.8rem;">${new Date(c.created_at).toLocaleString()}</small>
                            </div>
                        `).join('');
                    } else {
                        container.innerHTML = '<p style="color:#666;">No comments yet. Be the first to comment!</p>';
                    }
                }).catch(() => {
                    const container = document.getElementById('comments-' + announcementId);
                    if (container) container.innerHTML = '<p style="color:#666;">No comments yet. Be the first to comment!</p>';
                });
        }

        document.addEventListener('DOMContentLoaded', function() {
            <?php foreach($announcements as $ann): ?>
            loadAnnouncementComments(<?php echo $ann['id']; ?>);
            <?php endforeach; ?>

            document.querySelectorAll('.comment-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const announcementId = this.dataset.announcement;
                    const textarea = this.querySelector('textarea');
                    const comment = textarea.value.trim();

                    if (!comment) return;

                    fetchCsrfToken().then(token => {
                        const formData = new FormData();
                        formData.append('announcement_id', announcementId);
                        formData.append('comment', comment);
                        if (token) formData.append('csrf_token', token);

                        fetch('../php/crud.php?action=addComment', { method: 'POST', body: formData })
                            .then(res => res.json())
                            .then(result => {
                                if (result && result.status === 'success') {
                                    const newCount = parseInt(document.querySelector('.student-stat-card h3').textContent) + 1;
                                    document.querySelector('.student-stat-card h3').textContent = newCount;
                                    textarea.value = '';
                                    loadAnnouncementComments(announcementId);
                                } else {
                                    showAlert((result && result.message) || 'Failed to add comment', 'danger');
                                }
                            });
                    });
                });
            });
        });
    </script>
</body>
</html>
