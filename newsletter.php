<?php
require_once '../php/config.php';
requireAdmin();
$conn = getConnection();

$message = '';

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM newsletter WHERE id=?");
    $stmt->bind_param("i", $id);
    $message = $stmt->execute() ? 'Subscription deleted' : 'Error deleting subscription';
}

$subscribers = $conn->query("SELECT * FROM newsletter ORDER BY subscribed_at DESC")->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Newsletter Subscribers - EASTCSO Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
    <?php echo '<meta name="csrf-token" content="' . htmlspecialchars(csrf_token()) . '">'; ?>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <main class="admin-content">
        <h1>Newsletter Subscribers</h1>
        <?php if($message): ?>
            <div class="alert alert-<?php echo strpos($message, 'Error') === false ? 'success' : 'danger'; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="admin-section">
            <h2>All Subscribers (<?php echo count($subscribers); ?>)</h2>
            <div class="data-table-wrapper">
                <table class="data-table">
                    <tr><th>Date</th><th>Email</th><th>Actions</th></tr>
                    <?php foreach($subscribers as $sub): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($sub['subscribed_at'])); ?></td>
                        <td><a href="mailto:<?php echo htmlspecialchars($sub['email']); ?>"><?php echo htmlspecialchars($sub['email']); ?></a></td>
                        <td>
                            <a href="?delete=<?php echo $sub['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove this subscriber?')">Remove</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <?php if(count($subscribers) === 0): ?>
                <p style="color:#999;padding:20px;">No newsletter subscribers yet.</p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
