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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_event'])) {
    $id = intval($_POST['id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $event_date = $_POST['event_date'] ?? '';
    $venue = sanitize($_POST['venue'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $organizer = sanitize($_POST['organizer'] ?? '');
    $status = $_POST['status'] ?? 'upcoming';
    $image = $_POST['existing_image'] ?? '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['image']['tmp_name']);
        finfo_close($finfo);

        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5242880;

        if (in_array($mimeType, $allowedTypes) && $_FILES['image']['size'] <= $maxSize) {
            $ext = [
                'image/jpeg' => '.jpg',
                'image/png' => '.png',
                'image/gif' => '.gif',
                'image/webp' => '.webp'
            ][$mimeType] ?? '.bin';

            $filename = uniqid() . $ext;

            if ($id > 0 && $image && file_exists(dirname(__DIR__) . '/' . $image)) {
                @unlink(dirname(__DIR__) . '/' . $image);
            }

            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                $image = 'uploads/' . $filename;
            }
        }
    } elseif (!empty($_POST['image_url'])) {
        $image = sanitize($_POST['image_url']);
    }
    
    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE events SET title=?, event_date=?, venue=?, description=?, organizer=?, image=?, status=? WHERE id=?");
        $stmt->bind_param("sssssssi", $title, $event_date, $venue, $description, $organizer, $image, $status, $id);
        $message = $stmt->execute() ? 'Event updated successfully' : 'Error updating event';
    } else {
        $stmt = $conn->prepare("INSERT INTO events (title, event_date, venue, description, organizer, image, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $title, $event_date, $venue, $description, $organizer, $image, $status);
        $message = $stmt->execute() ? 'Event added successfully' : 'Error adding event';
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("SELECT image FROM events WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $stmt = $conn->prepare("DELETE FROM events WHERE id=?");
    $stmt->bind_param("i", $id);
    $message = $stmt->execute() ? 'Event deleted successfully' : 'Error deleting event';

    if ($row && $row['image'] && file_exists(dirname(__DIR__) . '/' . $row['image'])) {
        @unlink(dirname(__DIR__) . '/' . $row['image']);
    }
}

$events = $conn->query("SELECT * FROM events ORDER BY event_date DESC")->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - EASTCSO Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
    <?php echo '<meta name="csrf-token" content="' . htmlspecialchars(csrf_token()) . '">'; ?>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <main class="admin-content">
        <h1>Manage Events</h1>
        <?php if($message): ?>
            <div class="alert alert-<?php echo strpos($message, 'Error') === false ? 'success' : 'danger'; ?>"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="admin-section">
            <h2><?php echo isset($_GET['edit']) ? 'Edit Event' : 'Add New Event'; ?></h2>
            <form method="POST" action="" enctype="multipart/form-data">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="id" id="eventId" value="<?php echo $_GET['edit'] ?? ''; ?>">
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label for="title">Event Title *</label>
                        <input type="text" id="title" name="title" required>
                    </div>
                    <div class="form-group">
                        <label for="event_date">Event Date *</label>
                        <input type="date" id="event_date" name="event_date" required>
                    </div>
                    <div class="form-group">
                        <label for="venue">Venue *</label>
                        <input type="text" id="venue" name="venue" required>
                    </div>
                    <div class="form-group">
                        <label for="organizer">Organizer</label>
                        <input type="text" id="organizer" name="organizer">
                    </div>
                    <div class="form-group">
                        <label for="image">Event Image</label>
                        <input type="file" id="image" name="image" accept="image/*">
                        <?php if(isset($_GET['edit']) && isset($_GET['edit_image']) && $_GET['edit_image']): ?>
                        <div style="margin-top:10px;">
                            <img src="<?php echo htmlspecialchars($_GET['edit_image']); ?>" alt="Current image" style="max-width:200px;max-height:150px;border-radius:8px;object-fit:cover;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                            <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($_GET['edit_image']); ?>">
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="upcoming">Upcoming</option>
                            <option value="past">Past</option>
                        </select>
                    </div>
                    <div class="form-group full-width">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="4"></textarea>
                    </div>
                </div>
                <button type="submit" name="save_event" class="btn btn-primary">Save Event</button>
                <?php if(isset($_GET['edit'])): ?>
                    <a href="events.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="admin-section">
            <h2>All Events</h2>
            <table class="data-table">
                <tr><th>Image</th><th>Title</th><th>Date</th><th>Venue</th><th>Organizer</th><th>Status</th><th>Actions</th></tr>
                <?php foreach($events as $event): ?>
                <tr>
                    <td>
                        <?php if($event['image']): ?>
                            <img src="<?php echo htmlspecialchars($event['image']); ?>" alt="" style="width:80px;height:60px;object-fit:cover;border-radius:6px;" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2280%22 height=%2260%22><rect fill=%22%23ddd%22 width=%2280%22 height=%2260%22/></svg>'">
                        <?php else: ?>
                            <span style="color:#999;">No image</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($event['title']); ?></td>
                    <td><?php echo htmlspecialchars($event['event_date']); ?></td>
                    <td><?php echo htmlspecialchars($event['venue']); ?></td>
                    <td><?php echo htmlspecialchars($event['organizer'] ?? 'N/A'); ?></td>
                    <td><span class="badge badge-<?php echo $event['status']; ?>"><?php echo htmlspecialchars($event['status']); ?></span></td>
                    <td>
                        <a href="?edit=<?php echo $event['id']; ?>&edit_image=<?php echo urlencode($event['image'] ?? ''); ?>" class="btn btn-sm btn-primary">Edit</a>
                        <a href="?delete=<?php echo $event['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this event?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </main>
    <script>
        <?php if(isset($_GET['edit'])): 
            $editId = intval($_GET['edit']);
            $editEvent = array_filter($events, fn($e) => $e['id'] == $editId);
            if($editEvent): 
                $editEvent = array_values($editEvent)[0];
        ?>
        document.getElementById('title').value = '<?php echo htmlspecialchars($editEvent['title']); ?>';
        document.getElementById('event_date').value = '<?php echo $editEvent['event_date']; ?>';
        document.getElementById('venue').value = '<?php echo htmlspecialchars($editEvent['venue']); ?>';
        document.getElementById('organizer').value = '<?php echo htmlspecialchars($editEvent['organizer'] ?? ''); ?>';
        document.getElementById('status').value = '<?php echo $editEvent['status']; ?>';
        document.getElementById('description').value = '<?php echo htmlspecialchars($editEvent['description'] ?? ''); ?>';
        <?php endif; endif; ?>
    </script>
</body>
</html>
