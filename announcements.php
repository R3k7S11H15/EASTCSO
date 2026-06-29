<?php
require_once '../php/config.php';
requireStudent();
$conn = getConnection();

$announcements = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Student Dashboard</title>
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
            <a href="dashboard.php">Dashboard</a>
            <a href="announcements.php" class="active">Announcements</a>
            <a href="../events.html">Events</a>
            <a href="#" id="logoutBtn" style="margin-top:20px;border-top:1px solid rgba(255,255,255,0.2);padding-top:20px;">Logout</a>
            <a href="../index.html" style="margin-top:10px;">View Site</a>
        </nav>
    </aside>

    <main class="student-content">
        <h1>Announcements</h1>
        <p style="color:#666;margin-bottom:25px;">Browse announcements and participate in discussions</p>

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
                        <textarea name="comment" placeholder="Write a comment..." required></textarea>
                        <button type="submit" class="btn btn-primary">Post Comment</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#666;">No announcements available at the moment.</p>
        <?php endif; ?>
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