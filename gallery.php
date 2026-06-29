<?php
require_once '../php/config.php';
requireAdmin();
$conn = getConnection();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_gallery'])) {
    $id = intval($_POST['id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $category = sanitize($_POST['category'] ?? 'general');
    $existingImage = sanitize($_POST['existing_image'] ?? '');

    $image = $existingImage;

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = dirname(__DIR__) . '/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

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

            if ($id > 0 && $existingImage && file_exists(dirname(__DIR__) . '/' . $existingImage)) {
                @unlink(dirname(__DIR__) . '/' . $existingImage);
            }

            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                $image = 'uploads/' . $filename;
            }
        }
    } elseif (!empty($_POST['image_url'])) {
        $image = sanitize($_POST['image_url']);
    }

    if (empty($image)) {
        $message = '<div class="alert alert-danger">Image is required</div>';
    } elseif ($id > 0) {
        $stmt = $conn->prepare("UPDATE gallery SET title=?, image=?, category=? WHERE id=?");
        $stmt->bind_param("sssi", $title, $image, $category, $id);
        $message = $stmt->execute() ? '<div class="alert alert-success">Gallery item updated successfully</div>' : '<div class="alert alert-danger">Error updating gallery item</div>';
    } else {
        $stmt = $conn->prepare("INSERT INTO gallery (title, image, category) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $title, $image, $category);
        $message = $stmt->execute() ? '<div class="alert alert-success">Gallery item added successfully</div>' : '<div class="alert alert-danger">Error adding gallery item</div>';
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("SELECT image FROM gallery WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $stmt = $conn->prepare("DELETE FROM gallery WHERE id=?");
    $stmt->bind_param("i", $id);
    $delMsg = $stmt->execute() ? 'Gallery item deleted successfully' : 'Error deleting gallery item';

    if ($row && $row['image'] && file_exists(dirname(__DIR__) . '/' . $row['image'])) {
        @unlink(dirname(__DIR__) . '/' . $row['image']);
    }
}

$gallery = $conn->query("SELECT * FROM gallery ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Gallery - EASTCSO Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
    <?php echo '<meta name="csrf-token" content="' . htmlspecialchars(csrf_token()) . '">'; ?>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <main class="admin-content">
        <h1>Manage Gallery</h1>
        <?php echo $message; ?>

        <div class="admin-section">
            <h2><?php echo isset($_GET['edit']) ? 'Edit Gallery Item' : 'Add New Gallery Item'; ?></h2>
            <form method="POST" action="" enctype="multipart/form-data">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="id" id="galleryId" value="<?php echo $_GET['edit'] ?? ''; ?>">
                <input type="hidden" name="existing_image" id="existingImage" value="<?php echo $_GET['edit_image'] ?? ''; ?>">
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label for="title">Title</label>
                        <input type="text" id="title" name="title" placeholder="Image title (optional)">
                    </div>
                    <div class="form-group">
                        <label for="image">Image File *</label>
                        <input type="file" id="image" name="image" accept="image/*">
                    </div>
                    <div class="form-group">
                        <label for="category">Category *</label>
                        <select id="category" name="category">
                            <option value="events">Events</option>
                            <option value="sports">Sports</option>
                            <option value="general">General</option>
                        </select>
                    </div>
                    <div class="form-group full-width">
                        <label>Or paste image URL:</label>
                        <input type="text" name="image_url" placeholder="https://example.com/image.jpg">
                    </div>
                    <?php if(isset($_GET['edit']) && isset($_GET['edit_image']) && $_GET['edit_image']): ?>
                    <div class="form-group full-width">
                        <label>Current Image:</label>
                        <img src="<?php echo htmlspecialchars($_GET['edit_image']); ?>" alt="Current image" style="max-width:200px;max-height:150px;border-radius:8px;object-fit:cover;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                    </div>
                    <?php endif; ?>
                </div>
                <button type="submit" name="save_gallery" class="btn btn-primary">Save Gallery Item</button>
                <a href="gallery.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>

        <div class="admin-section">
            <h2>All Gallery Items</h2>
            <table class="data-table">
                <tr><th>Image</th><th>Title</th><th>Category</th><th>Date</th><th>Actions</th></tr>
                <?php foreach($gallery as $item): ?>
                <tr>
                    <td>
                        <?php if($item['image']): ?>
                            <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="" style="width:80px;height:60px;object-fit:cover;border-radius:6px;" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2280%22 height=%2260%22><rect fill=%22%23ddd%22 width=%2280%22 height=%2260%22/></svg>'">
                        <?php else: ?>
                            <span style="color:#999;">No image</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($item['title'] ?: 'Untitled'); ?></td>
                    <td><span class="badge badge-<?php echo $item['category'] === 'events' ? 'upcoming' : ($item['category'] === 'sports' ? '' : ''); ?>"><?php echo htmlspecialchars($item['category']); ?></span></td>
                    <td><?php echo date('M d, Y', strtotime($item['created_at'])); ?></td>
                    <td>
                        <a href="?edit=<?php echo $item['id']; ?>&edit_image=<?php echo urlencode($item['image']); ?>" class="btn btn-sm btn-primary">Edit</a>
                        <a href="?delete=<?php echo $item['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this gallery item?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
            <?php if(count($gallery) === 0): ?>
                <p style="color:#999;padding:20px;">No gallery items yet. Add one above!</p>
            <?php endif; ?>
        </div>
    </main>
    <script>
        <?php if(isset($_GET['edit'])): 
            $editId = intval($_GET['edit']);
            $editItem = array_filter($gallery, fn($g) => $g['id'] == $editId);
            if($editItem): 
                $editItem = array_values($editItem)[0];
        ?>
        document.getElementById('title').value = '<?php echo htmlspecialchars($editItem['title'] ?? ''); ?>';
        document.getElementById('category').value = '<?php echo htmlspecialchars($editItem['category'] ?? 'general'); ?>';
        document.getElementById('existingImage').value = '<?php echo htmlspecialchars($editItem['image'] ?? ''); ?>';
        <?php endif; endif; ?>
    </script>
</body>
</html>
