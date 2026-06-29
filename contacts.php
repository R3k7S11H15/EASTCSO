<?php
require_once '../php/config.php';
requireAdmin();
$conn = getConnection();

$message = '';

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM contacts WHERE id=?");
    $stmt->bind_param("i", $id);
    $message = $stmt->execute() ? 'Contact message deleted' : 'Error deleting message';
}

$contacts = $conn->query("SELECT * FROM contacts ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages - EASTCSO Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
    <?php echo '<meta name="csrf-token" content="' . htmlspecialchars(csrf_token()) . '">'; ?>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <main class="admin-content">
        <h1>Contact Messages</h1>
        <?php if($message): ?>
            <div class="alert alert-<?php echo strpos($message, 'Error') === false ? 'success' : 'danger'; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="admin-section">
            <h2>All Messages (<?php echo count($contacts); ?>)</h2>
            <div class="data-table-wrapper">
                <table class="data-table">
                    <tr><th>Date</th><th>Name</th><th>Email</th><th>Subject</th><th>Message</th><th>Actions</th></tr>
                    <?php foreach($contacts as $contact): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($contact['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($contact['full_name']); ?></td>
                        <td><a href="mailto:<?php echo htmlspecialchars($contact['email']); ?>"><?php echo htmlspecialchars($contact['email']); ?></a></td>
                        <td><?php echo htmlspecialchars($contact['subject'] ?? 'No Subject'); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($contact['message'])); ?></td>
                        <td>
                            <a href="?delete=<?php echo $contact['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this message?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <?php if(count($contacts) === 0): ?>
                <p style="color:#999;padding:20px;">No contact messages yet.</p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
