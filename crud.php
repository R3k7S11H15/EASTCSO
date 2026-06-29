<?php
header('Content-Type: application/json');
require_once 'config.php';

$action = $_GET['action'] ?? '';
$conn = getConnection();

if (!$conn) {
    jsonError('Database connection failed');
}

function verifyRequest() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonError('Invalid request method');
    }
    if (empty($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
        jsonError('Invalid CSRF token');
    }
}

// Handle different CRUD operations
switch($action) {
    // ========== LEADERS CRUD ==========
    case 'getLeaders':
        $result = $conn->query("SELECT * FROM leaders ORDER BY created_at DESC");
        $leaders = [];
        while($row = $result->fetch_assoc()) {
            $leaders[] = $row;
        }
        jsonResponse($leaders);
        break;

    case 'addLeader':
        verifyRequest();
        $name = sanitize($_POST['name'] ?? '');
        $position = sanitize($_POST['position'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $term_start = $_POST['term_start'] ?? '';
        $term_end = $_POST['term_end'] ?? '';
        $photo = '';
        
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $photo = handleImageUpload($_FILES['photo']);
            if (!$photo) jsonError('Failed to upload photo');
        } elseif (!empty($_POST['photo_url'])) {
            $photo = sanitize($_POST['photo_url']);
        }
        
        $stmt = $conn->prepare("INSERT INTO leaders (name, position, email, phone, photo, term_start, term_end) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $name, $position, $email, $phone, $photo, $term_start, $term_end);
        
        if ($stmt->execute()) {
            jsonResponse(['id' => $stmt->insert_id, 'message' => 'Leader added successfully']);
        } else {
            jsonError('Failed to add leader');
        }
        break;

    case 'updateLeader':
        verifyRequest();
        $id = intval($_POST['id'] ?? 0);
        $name = sanitize($_POST['name'] ?? '');
        $position = sanitize($_POST['position'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $term_start = $_POST['term_start'] ?? '';
        $term_end = $_POST['term_end'] ?? '';
        
        $photo = $_POST['existing_photo'] ?? '';
        
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $newPhoto = handleImageUpload($_FILES['photo']);
            if ($newPhoto) {
                deleteImageFile($photo);
                $photo = $newPhoto;
            }
        } elseif (!empty($_POST['photo_url'])) {
            $photo = sanitize($_POST['photo_url']);
        }
        
        $stmt = $conn->prepare("UPDATE leaders SET name=?, position=?, email=?, phone=?, photo=?, term_start=?, term_end=? WHERE id=?");
        $stmt->bind_param("sssssssi", $name, $position, $email, $phone, $photo, $term_start, $term_end, $id);
        
        if ($stmt->execute()) {
            jsonResponse(['message' => 'Leader updated successfully']);
        } else {
            jsonError('Failed to update leader');
        }
        break;

    case 'deleteLeader':
        $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM leaders WHERE id=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            jsonResponse(['message' => 'Leader deleted successfully']);
        } else {
            jsonError('Failed to delete leader');
        }
        break;

    // ========== EVENTS CRUD ==========
    case 'getEvents':
        $status = $_GET['status'] ?? '';
        $count = $_GET['count'] ?? 0;
        
        if ($count) {
            $query = "SELECT COUNT(*) as total FROM events";
            if ($status) {
                $query = "SELECT COUNT(*) as total FROM events WHERE status = '" . $conn->real_escape_string($status) . "'";
            }
            $result = $conn->query($query);
            jsonResponse($result->fetch_assoc());
        }
        
        $query = "SELECT * FROM events";
        if ($status) {
            $query .= " WHERE status = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $status);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($query);
        }
        
        $events = [];
        while($row = $result->fetch_assoc()) {
            $events[] = $row;
        }
        jsonResponse($events);
        break;

    case 'addEvent':
        verifyRequest();
        $title = sanitize($_POST['title'] ?? '');
        $event_date = $_POST['event_date'] ?? '';
        $venue = sanitize($_POST['venue'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $organizer = sanitize($_POST['organizer'] ?? '');
        $status = $_POST['status'] ?? 'upcoming';
        
        $stmt = $conn->prepare("INSERT INTO events (title, event_date, venue, description, organizer, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $title, $event_date, $venue, $description, $organizer, $status);
        
        if ($stmt->execute()) {
            jsonResponse(['id' => $stmt->insert_id, 'message' => 'Event added successfully']);
        } else {
            jsonError('Failed to add event');
        }
        break;

    case 'updateEvent':
        verifyRequest();
        $id = intval($_POST['id'] ?? 0);
        $title = sanitize($_POST['title'] ?? '');
        $event_date = $_POST['event_date'] ?? '';
        $venue = sanitize($_POST['venue'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $organizer = sanitize($_POST['organizer'] ?? '');
        $status = $_POST['status'] ?? 'upcoming';
        
        $stmt = $conn->prepare("UPDATE events SET title=?, event_date=?, venue=?, description=?, organizer=?, status=? WHERE id=?");
        $stmt->bind_param("ssssssi", $title, $event_date, $venue, $description, $organizer, $status, $id);
        
        if ($stmt->execute()) {
            jsonResponse(['message' => 'Event updated successfully']);
        } else {
            jsonError('Failed to update event');
        }
        break;

    case 'deleteEvent':
        $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM events WHERE id=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            jsonResponse(['message' => 'Event deleted successfully']);
        } else {
            jsonError('Failed to delete event');
        }
        break;

    // ========== ANNOUNCEMENTS CRUD ==========
    case 'getAnnouncements':
        $count = $_GET['count'] ?? 0;
        $limit = $_GET['limit'] ?? 0;
        
        if ($count) {
            $query = "SELECT COUNT(*) as total FROM announcements";
            $result = $conn->query($query);
            jsonResponse($result->fetch_assoc());
        }
        
        $query = "SELECT * FROM announcements ORDER BY created_at DESC";
        if ($limit) {
            $query .= " LIMIT " . intval($limit);
        }
        $result = $conn->query($query);
        $announcements = [];
        while($row = $result->fetch_assoc()) {
            $announcements[] = $row;
        }
        jsonResponse(['data' => $announcements]);
        break;

    case 'addAnnouncement':
        verifyRequest();
        $title = sanitize($_POST['title'] ?? '');
        $content = sanitize($_POST['content'] ?? '');
        
        $stmt = $conn->prepare("INSERT INTO announcements (title, content) VALUES (?, ?)");
        $stmt->bind_param("ss", $title, $content);
        
        if ($stmt->execute()) {
            jsonResponse(['id' => $stmt->insert_id, 'message' => 'Announcement added successfully']);
        } else {
            jsonError('Failed to add announcement');
        }
        break;

    case 'updateAnnouncement':
        verifyRequest();
        $id = intval($_POST['id'] ?? 0);
        $title = sanitize($_POST['title'] ?? '');
        $content = sanitize($_POST['content'] ?? '');
        
        $stmt = $conn->prepare("UPDATE announcements SET title=?, content=? WHERE id=?");
        $stmt->bind_param("ssi", $title, $content, $id);
        
        if ($stmt->execute()) {
            jsonResponse(['message' => 'Announcement updated successfully']);
        } else {
            jsonError('Failed to update announcement');
        }
        break;

    case 'deleteAnnouncement':
        $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM announcements WHERE id=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            jsonResponse(['message' => 'Announcement deleted successfully']);
        } else {
            jsonError('Failed to delete announcement');
        }
        break;

    // ========== CONTACT FORM ==========
    case 'submitContact':
        verifyRequest();
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $subject = sanitize($_POST['subject'] ?? '');
        $message = sanitize($_POST['message'] ?? '');
        
        if (empty($full_name) || empty($email) || empty($message)) {
            jsonError('Please fill in all required fields');
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonError('Invalid email address');
        }
        
        $stmt = $conn->prepare("INSERT INTO contacts (full_name, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $full_name, $email, $subject, $message);
        
        if ($stmt->execute()) {
            jsonResponse(['message' => 'Message sent successfully!']);
        } else {
            jsonError('Failed to send message');
        }
        break;

    // ========== NEWSLETTER ==========
    case 'subscribeNewsletter':
        verifyRequest();
        $email = sanitize($_POST['email'] ?? '');
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonError('Invalid email address');
        }
        
        $stmt = $conn->prepare("INSERT INTO newsletter (email) VALUES (?)");
        $stmt->bind_param("s", $email);
        
        if ($stmt->execute()) {
            jsonResponse(['message' => 'Subscribed successfully!']);
        } else {
            if ($conn->errno == 1062) {
                jsonError('Email already subscribed');
            }
            jsonError('Failed to subscribe');
        }
        break;

    // ========== ADMIN AUTH ==========
    case 'login':
        verifyRequest();
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_email'] = $admin['email'];
                jsonResponse(['message' => 'Login successful', 'redirect' => 'admin/dashboard.php']);
            } else {
                jsonError('Invalid password');
            }
        } else {
            jsonError('Admin not found');
        }
        break;

    case 'logout':
        session_destroy();
        jsonResponse(['message' => 'Logged out successfully', 'redirect' => '../login.html']);
        break;

    case 'checkAuth':
        if (isAdminLoggedIn()) {
            jsonResponse(['authenticated' => true, 'email' => $_SESSION['admin_email']]);
        } else {
            jsonError('Not authenticated');
        }
        break;

    // ========== GALLERY ==========
    case 'getGallery':
        $result = $conn->query("SELECT * FROM gallery ORDER BY created_at DESC");
        $gallery = [];
        while($row = $result->fetch_assoc()) {
            $gallery[] = $row;
        }
        jsonResponse($gallery);
        break;

    case 'addGallery':
        verifyRequest();
        checkAdminAuth();

        $title = sanitize($_POST['title'] ?? '');
        $category = sanitize($_POST['category'] ?? 'general');
        $image = '';

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image = handleImageUpload($_FILES['image']);
            if (!$image) jsonError('Failed to upload image');
        } elseif (!empty($_POST['image_url'])) {
            $image = sanitize($_POST['image_url']);
        }

        if (empty($image)) jsonError('Image is required');

        $stmt = $conn->prepare("INSERT INTO gallery (title, image, category) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $title, $image, $category);

        if ($stmt->execute()) {
            jsonResponse(['id' => $stmt->insert_id, 'message' => 'Gallery item added successfully']);
        } else {
            jsonError('Failed to add gallery item');
        }
        break;

    case 'updateGallery':
        verifyRequest();
        checkAdminAuth();

        $id = intval($_POST['id'] ?? 0);
        $title = sanitize($_POST['title'] ?? '');
        $category = sanitize($_POST['category'] ?? 'general');
        $image = $_POST['existing_image'] ?? '';

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $newImage = handleImageUpload($_FILES['image']);
            if ($newImage) {
                deleteImageFile($image);
                $image = $newImage;
            }
        } elseif (!empty($_POST['image_url'])) {
            $image = sanitize($_POST['image_url']);
        }

        if (empty($image)) jsonError('Image is required');

        $stmt = $conn->prepare("UPDATE gallery SET title=?, image=?, category=? WHERE id=?");
        $stmt->bind_param("sssi", $title, $image, $category, $id);

        if ($stmt->execute()) {
            jsonResponse(['message' => 'Gallery item updated successfully']);
        } else {
            jsonError('Failed to update gallery item');
        }
        break;

    case 'deleteGallery':
        checkAdminAuth();
        $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);

        $stmt = $conn->prepare("SELECT image FROM gallery WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        $stmt = $conn->prepare("DELETE FROM gallery WHERE id=?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            if ($row && $row['image']) {
                deleteImageFile($row['image']);
            }
            jsonResponse(['message' => 'Gallery item deleted successfully']);
        } else {
            jsonError('Failed to delete gallery item');
        }
        break;

    // ========== COMMENTS ==========
    case 'getComments':
        $announcement_id = intval($_GET['announcement_id'] ?? 0);
        $stmt = $conn->prepare("SELECT c.*, s.full_name, s.student_id FROM comments c JOIN students s ON c.student_id = s.id WHERE c.announcement_id = ? ORDER BY c.created_at ASC");
        $stmt->bind_param("i", $announcement_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $comments = [];
        while($row = $result->fetch_assoc()) {
            $comments[] = $row;
        }
        jsonResponse(['data' => $comments]);
        break;

    case 'addComment':
        verifyRequest();
        $announcement_id = intval($_POST['announcement_id'] ?? 0);
        $comment = sanitize($_POST['comment'] ?? '');
        
        if (!isStudentLoggedIn()) jsonError('Please login to comment');
        if (empty($comment)) jsonError('Comment cannot be empty');
        
        $stmt = $conn->prepare("INSERT INTO comments (announcement_id, student_id, comment) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $announcement_id, $_SESSION['student_id'], $comment);
        
        if ($stmt->execute()) {
            jsonResponse(['id' => $stmt->insert_id, 'message' => 'Comment added successfully']);
        } else {
            jsonError('Failed to add comment');
        }
        break;

    case 'getAllComments':
        $query = "SELECT c.*, s.full_name, s.student_id, a.title as announcement_title FROM comments c JOIN students s ON c.student_id = s.id JOIN announcements a ON c.announcement_id = a.id ORDER BY c.created_at DESC";
        $result = $conn->query($query);
        $comments = [];
        while($row = $result->fetch_assoc()) {
            $comments[] = $row;
        }
        jsonResponse($comments);
        break;

    case 'addReply':
        verifyRequest();
        checkAdminAuth();
        $id = intval($_POST['id'] ?? 0);
        $reply = sanitize($_POST['reply'] ?? '');

        if (empty($reply)) {
            jsonError('Reply cannot be empty');
        }

        $stmt = $conn->prepare("UPDATE comments SET reply=?, replied_at=NOW() WHERE id=?");
        $stmt->bind_param("si", $reply, $id);

        if ($stmt->execute()) {
            jsonResponse(['message' => 'Reply posted successfully']);
        } else {
            jsonError('Failed to post reply');
        }
        break;

    case 'deleteComment':
        if (!isStudentLoggedIn() && !isAdminLoggedIn()) jsonError('Unauthorized');
        $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);

        if (isStudentLoggedIn()) {
            $stmt = $conn->prepare("DELETE FROM comments WHERE id=? AND student_id=?");
            $stmt->bind_param("ii", $id, $_SESSION['student_id']);
        } else {
            $stmt = $conn->prepare("DELETE FROM comments WHERE id=?");
            $stmt->bind_param("i", $id);
        }

        if ($stmt->execute()) {
            jsonResponse(['message' => 'Comment deleted successfully']);
        } else {
            jsonError('Failed to delete comment');
        }
        break;

    // ========== STUDENT AUTH ==========
    case 'studentRegister':
        verifyRequest();
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $student_id = !empty($_POST['student_id']) ? sanitize($_POST['student_id']) : null;
        $password = $_POST['password'] ?? '';
        
        if (empty($full_name) || empty($email) || empty($password)) jsonError('Please fill in all required fields');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonError('Invalid email address');
        if (strlen($password) < 6) jsonError('Password must be at least 6 characters');
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            if ($student_id) {
                $stmt = $conn->prepare("INSERT INTO students (full_name, email, student_id, password) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $full_name, $email, $student_id, $hashed_password);
            } else {
                $stmt = $conn->prepare("INSERT INTO students (full_name, email, password) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $full_name, $email, $hashed_password);
            }
            
            if ($stmt->execute()) {
                $_SESSION['student_id'] = $stmt->insert_id;
                $_SESSION['student_name'] = $full_name;
                $_SESSION['student_email'] = $email;
                jsonResponse(['message' => 'Registration successful', 'redirect' => 'login.html']);
            } else {
                if ($conn->errno == 1062) jsonError('Email or Student ID already exists');
                jsonError('Registration failed');
            }
        } catch (Exception $e) {
            jsonError('Registration failed: ' . $e->getMessage());
        }
        break;

    case 'autoLogin':
        verifyRequest();
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            jsonError('Please fill in all fields');
        }
        
        try {
            $stmt = $conn->prepare("SELECT * FROM students WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                if (password_verify($password, $user['password'])) {
                    $_SESSION['student_id'] = $user['id'];
                    $_SESSION['student_name'] = $user['full_name'];
                    $_SESSION['student_email'] = $user['email'];
                    jsonResponse(['message' => 'Login successful', 'redirect' => 'student/dashboard.php']);
                } else {
                    jsonError('Invalid password');
                }
                break;
            }
            
            $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $admin = $result->fetch_assoc();
                if (password_verify($password, $admin['password'])) {
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_email'] = $admin['email'];
                    jsonResponse(['message' => 'Login successful', 'redirect' => 'admin/dashboard.php']);
                } else {
                    jsonError('Invalid password');
                }
            } else {
                jsonError('No account found with this email');
            }
        } catch (Exception $e) {
            jsonError('Login failed: ' . $e->getMessage());
        }
        break;

    case 'studentLogin':
        verifyRequest();
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        $stmt = $conn->prepare("SELECT * FROM students WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $student = $result->fetch_assoc();
            if (password_verify($password, $student['password'])) {
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['student_name'] = $student['full_name'];
                $_SESSION['student_email'] = $student['email'];
                jsonResponse(['message' => 'Login successful', 'redirect' => 'student/dashboard.php']);
            } else {
                jsonError('Invalid password');
            }
        } else {
            jsonError('Student not found');
        }
        break;

    case 'studentLogout':
        session_destroy();
        jsonResponse(['message' => 'Logged out successfully', 'redirect' => '../index.html']);
        break;

    case 'checkStudentAuth':
        if (isStudentLoggedIn()) {
            jsonResponse(['authenticated' => true, 'name' => $_SESSION['student_name'], 'email' => $_SESSION['student_email']]);
        } else {
            jsonError('Not authenticated');
        }
        break;

    // ========== STATISTICS ==========
    case 'getStudents':
        $query = "SELECT COUNT(*) as total FROM students";
        $result = $conn->query($query);
        $data = $result->fetch_assoc();
        jsonResponse($data);
        break;

    default:
        jsonError('Invalid action');
}

$conn->close();
?>
