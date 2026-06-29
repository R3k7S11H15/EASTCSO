<?php
require_once '../php/config.php';
requireAdmin();
$conn = getConnection();

$action = $_GET['sub'] ?? 'list';
$message = '';

$uploadDir = dirname(__DIR__) . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_leader'])) {
    $id = intval($_POST['id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $position = sanitize($_POST['position'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $term_start = $_POST['term_start'] ?? '';
    $term_end = $_POST['term_end'] ?? '';
    $photo = $_POST['existing_photo'] ?? '';

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['photo']['tmp_name']);
        finfo_close($finfo);

        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5242880;

        if (in_array($mimeType, $allowedTypes) && $_FILES['photo']['size'] <= $maxSize) {
            $ext = [
                'image/jpeg' => '.jpg',
                'image/png' => '.png',
                'image/gif' => '.gif',
                'image/webp' => '.webp'
            ][$mimeType] ?? '.bin';

            $filename = uniqid() . $ext;

            if ($id > 0 && $photo && file_exists(dirname(__DIR__) . '/' . $photo)) {
                @unlink(dirname(__DIR__) . '/' . $photo);
            }

            if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $filename)) {
                $photo = 'uploads/' . $filename;
            }
        }
    }

    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE leaders SET name=?, position=?, email=?, phone=?, photo=?, term_start=?, term_end=? WHERE id=?");
        $stmt->bind_param("sssssssi", $name, $position, $email, $phone, $photo, $term_start, $term_end, $id);
        $message = $stmt->execute() ? 'Leader updated successfully' : 'Error updating leader';
    } else {
        $stmt = $conn->prepare("INSERT INTO leaders (name, position, email, phone, photo, term_start, term_end) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $name, $position, $email, $phone, $photo, $term_start, $term_end);
        $message = $stmt->execute() ? 'Leader added successfully' : 'Error adding leader';
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("SELECT photo FROM leaders WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $stmt = $conn->prepare("DELETE FROM leaders WHERE id=?");
    $stmt->bind_param("i", $id);
    $message = $stmt->execute() ? 'Leader deleted successfully' : 'Error deleting leader';

    if ($row && $row['photo'] && file_exists(dirname(__DIR__) . '/' . $row['photo'])) {
        @unlink(dirname(__DIR__) . '/' . $row['photo']);
    }
}

$leaders = $conn->query("SELECT * FROM leaders ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Leaders - EASTCSO Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
    <?php echo '<meta name="csrf-token" content="' . htmlspecialchars(csrf_token()) . '">'; ?>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <main class="admin-content">
        <h1>Manage Leaders</h1>
        <?php if($message): ?>
            <div class="alert alert-<?php echo strpos($message, 'Error') === false ? 'success' : 'danger'; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="admin-section">
            <h2><?php echo isset($_GET['edit']) ? 'Edit Leader' : 'Add New Leader'; ?></h2>
            <form method="POST" action="" enctype="multipart/form-data">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="id" id="leaderId" value="<?php echo $_GET['edit'] ?? ''; ?>">
                <input type="hidden" name="existing_photo" id="existingPhoto" value="<?php echo $_GET['edit_photo'] ?? ''; ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="position">Position *</label>
                        <input type="text" id="position" name="position" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone">
                    </div>
                    <div class="form-group">
                        <label for="term_start">Term Start</label>
                        <input type="date" id="term_start" name="term_start">
                    </div>
                    <div class="form-group">
                        <label for="term_end">Term End</label>
                        <input type="date" id="term_end" name="term_end">
                    </div>
                    <div class="form-group full-width">
                        <label for="photo">Leader Photo</label>
                        <input type="file" id="photo" name="photo" accept="image/*">
                        <?php if(isset($_GET['edit']) && isset($_GET['edit_photo']) && $_GET['edit_photo']): ?>
                        <div style="margin-top:10px;">
                            <img src="<?php echo htmlspecialchars($_GET['edit_photo']); ?>" alt="Current photo" style="max-width:120px;max-height:120px;border-radius:50%;object-fit:cover;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <button type="submit" name="save_leader" class="btn btn-primary">Save Leader</button>
                <?php if(isset($_GET['edit'])): ?>
                    <a href="leaders.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="admin-section">
            <h2>All Leaders</h2>
            <table class="data-table">
                <tr><th>Photo</th><th>Name</th><th>Position</th><th>Email</th><th>Phone</th><th>Term</th><th>Actions</th></tr>
                <?php foreach($leaders as $leader): ?>
                <tr>
                    <td>
                        <?php if($leader['photo']): ?>
                            <img src="<?php echo htmlspecialchars($leader['photo']); ?>" alt="<?php echo htmlspecialchars($leader['name']); ?>" style="width:50px;height:50px;border-radius:50%;object-fit:cover;" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2250%22 height=%2250%22><rect fill=%22%23ddd%22 width=%2250%22 height=%2250%22 rx=%2225%22/></svg>'">
                        <?php else: ?>
                            <div style="width:50px;height:50px;border-radius:50%;background:#007BFF;color:white;display:flex;align-items:center;justify-content:center;font-weight:bold;"><?php echo strtoupper(substr($leader['name'], 0, 1)); ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($leader['name']); ?></td>
                    <td><?php echo htmlspecialchars($leader['position']); ?></td>
                    <td><?php echo htmlspecialchars($leader['email'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($leader['phone'] ?? 'N/A'); ?></td>
                    <td><?php echo ($leader['term_start'] ?? '') . ' - ' . ($leader['term_end'] ?? ''); ?></td>
                    <td>
                        <a href="?edit=<?php echo $leader['id']; ?>&edit_photo=<?php echo urlencode($leader['photo'] ?? ''); ?>" class="btn btn-sm btn-primary">Edit</a>
                        <a href="?delete=<?php echo $leader['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this leader?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </main>
    <script>
        <?php if(isset($_GET['edit'])): 
            $editId = intval($_GET['edit']);
            $editLeader = array_filter($leaders, fn($l) => $l['id'] == $editId);
            if($editLeader): 
                $editLeader = array_values($editLeader)[0];
        ?>
        document.getElementById('name').value = '<?php echo htmlspecialchars($editLeader['name']); ?>';
        document.getElementById('position').value = '<?php echo htmlspecialchars($editLeader['position']); ?>';
        document.getElementById('email').value = '<?php echo htmlspecialchars($editLeader['email'] ?? ''); ?>';
        document.getElementById('phone').value = '<?php echo htmlspecialchars($editLeader['phone'] ?? ''); ?>';
        document.getElementById('term_start').value = '<?php echo $editLeader['term_start'] ?? ''; ?>';
        document.getElementById('term_end').value = '<?php echo $editLeader['term_end'] ?? ''; ?>';
        document.getElementById('existingPhoto').value = '<?php echo htmlspecialchars($editLeader['photo'] ?? ''); ?>';
        <?php endif; endif; ?>
    </script>
</body>
</html>
