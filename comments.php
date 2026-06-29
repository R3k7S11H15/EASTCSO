<?php
require_once '../php/config.php';
requireAdmin();
$conn = getConnection();

$message = '';

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM comments WHERE id=?");
    $stmt->bind_param("i", $id);
    $message = $stmt->execute() ? 'Comment deleted successfully' : 'Error deleting comment';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_reply'])) {
    $id = intval($_POST['id'] ?? 0);
    $reply = sanitize($_POST['reply'] ?? '');

    if (empty($reply)) {
        $message = '<div class="alert alert-danger">Reply cannot be empty</div>';
    } else {
        $stmt = $conn->prepare("UPDATE comments SET reply=?, replied_at=NOW() WHERE id=?");
        $stmt->bind_param("si", $reply, $id);
        $message = $stmt->execute() ? '<div class="alert alert-success">Reply posted successfully</div>' : '<div class="alert alert-danger">Error posting reply</div>';
    }
}

$search_announcement = $_GET['announcement'] ?? '';
$search_student = $_GET['student'] ?? '';

$query = "SELECT c.*, s.full_name, s.student_id, s.email, a.title as announcement_title FROM comments c JOIN students s ON c.student_id = s.id JOIN announcements a ON c.announcement_id = a.id WHERE 1=1";
$params = [];
$types = '';

if (!empty($search_announcement)) {
    $query .= " AND a.title LIKE ?";
    $search_param = '%' . $conn->real_escape_string($search_announcement) . '%';
    $params[] = $search_param;
    $types .= 's';
}

if (!empty($search_student)) {
    $query .= " AND (s.full_name LIKE ? OR s.student_id LIKE ? OR s.email LIKE ?)";
    $student_param = '%' . $conn->real_escape_string($search_student) . '%';
    $params[] = $student_param;
    $params[] = $student_param;
    $params[] = $student_param;
    $types .= 'sss';
}

$query .= " ORDER BY c.created_at DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $comments = [];
    while($row = $result->fetch_assoc()) {
        $comments[] = $row;
    }
} else {
    $result = $conn->query($query);
    $comments = [];
    while($row = $result->fetch_assoc()) {
        $comments[] = $row;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Comments - EASTCSO Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
    <?php echo '<meta name="csrf-token" content="' . htmlspecialchars(csrf_token()) . '">'; ?>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <main class="admin-content">
        <h1>Manage Comments</h1>
        <?php if($message && strpos($message, 'alert-') === false): ?>
            <div class="alert alert-<?php echo strpos($message, 'Error') === false ? 'success' : 'danger'; ?>"><?php echo $message; ?></div>
        <?php elseif($message): ?>
            <?php echo $message; ?>
        <?php endif; ?>

        <div class="admin-section">
            <h2>Filter Comments</h2>
            <form method="GET" action="" style="display:flex;gap:15px;flex-wrap:wrap;align-items:flex-end;">
                <div class="form-group" style="margin-bottom:0;">
                    <label for="announcement">Announcement</label>
                    <input type="text" id="announcement" name="announcement" placeholder="Search announcement..." value="<?php echo htmlspecialchars($search_announcement); ?>">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label for="student">Student (Name/ID/Email)</label>
                    <input type="text" id="student" name="student" placeholder="Search student..." value="<?php echo htmlspecialchars($search_student); ?>">
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="comments.php" class="btn btn-secondary">Clear</a>
            </form>
        </div>

        <div class="admin-section">
            <h2>All Comments (<?php echo count($comments); ?>)</h2>
            <div class="data-table-wrapper">
                <table class="data-table">
                    <tr><th>Date</th><th>Student</th><th>Announcement</th><th>Comment</th><th>Reply</th><th>Actions</th></tr>
                    <?php foreach($comments as $c): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($c['created_at'])); ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($c['full_name']); ?></strong><br>
                            <small style="color:#666;"><?php echo htmlspecialchars($c['student_id'] ?? 'N/A'); ?></small><br>
                            <small style="color:#666;"><?php echo htmlspecialchars($c['email']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($c['announcement_title']); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($c['comment'])); ?></td>
                        <td>
                            <?php if($c['reply']): ?>
                                <div style="background:#e8f5e9;padding:8px 10px;border-radius:6px;border-left:3px solid #28a745;max-width:250px;">
                                    <?php echo nl2br(htmlspecialchars($c['reply'])); ?>
                                    <br><small style="color:#155724;"><?php echo date('M d, Y', strtotime($c['replied_at'])); ?></small>
                                </div>
                            <?php else: ?>
                                <span style="color:#999;">No reply</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-primary reply-btn" data-id="<?php echo $c['id']; ?>" data-comment="<?php echo htmlspecialchars($c['comment']); ?>">Reply</button>
                            <a href="?delete=<?php echo $c['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this comment?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <?php if(count($comments) === 0): ?>
                <p style="color:#999;padding:20px;">No comments found.</p>
            <?php endif; ?>
        </div>
    </main>

    <div id="replyModal" class="modal" style="display:none;">
        <div class="modal-content">
            <span class="modal-close">&times;</span>
            <h2>Post Reply</h2>
            <p id="replyCommentText" style="background:#f0f0f0;padding:10px;border-radius:6px;margin:10px 0;font-size:0.9rem;color:#555;"></p>
            <form method="POST" action="">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="id" id="replyId">
                <div class="form-group full-width">
                    <label for="reply">Your Reply *</label>
                    <textarea id="reply" name="reply" rows="4" required></textarea>
                </div>
                <button type="submit" name="save_reply" class="btn btn-primary">Post Reply</button>
                <button type="button" class="btn btn-secondary modal-cancel">Cancel</button>
            </form>
        </div>
    </div>

    <style>
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 12px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        .modal-close {
            float: right;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }
        .modal-close:hover { color: #000; }
        .modal-cancel { margin-left: 10px; }
        .reply-btn { cursor: pointer; }
    </style>

    <script>
        document.querySelectorAll('.reply-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const commentId = this.dataset.id;
                const commentText = this.dataset.comment;
                document.getElementById('replyId').value = commentId;
                document.getElementById('replyCommentText').textContent = 'Replying to: ' + commentText.substring(0, 100) + (commentText.length > 100 ? '...' : '');
                document.getElementById('reply').value = '';
                document.getElementById('replyModal').style.display = 'flex';
            });
        });

        document.querySelector('.modal-close').addEventListener('click', function() {
            document.getElementById('replyModal').style.display = 'none';
        });

        document.querySelector('.modal-cancel').addEventListener('click', function() {
            document.getElementById('replyModal').style.display = 'none';
        });

        window.addEventListener('click', function(e) {
            if (e.target === document.getElementById('replyModal')) {
                document.getElementById('replyModal').style.display = 'none';
            }
        });
    </script>
</body>
</html>
