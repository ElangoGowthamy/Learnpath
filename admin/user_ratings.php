<?php
// session_start();
ob_start();

// Enable PHP error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Log session details
error_log("manage_preferences.php started: " . microtime(true), 3, __DIR__ . '/../error_log.txt');

// Verify admin access
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    error_log("Admin access denied: is_admin not set or false", 3, __DIR__ . '/../error_log.txt');
    header("Location: ../auth/login.php");
    ob_end_flush();
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    error_log("Generated new CSRF token: " . $_SESSION['csrf_token'], 3, __DIR__ . '/../error_log.txt');
}

require_once 'db_connect.php';

// Check if PDO is valid
if ($pdo === null) {
    error_log("PDO is null, cannot proceed", 3, __DIR__ . '/../error_log.txt');
    http_response_code(500);
    die("Database connection is not available.");
}

$error = '';
$success = '';
$ratings = [];
$feedbacks = [];

$start_time = microtime(true);

try {
    // Fetch user ratings with user name
    $stmt = $pdo->query("
        SELECT cr.id, cr.user_id, u.name AS user_name, cr.course_id, cr.rating
        FROM course_ratings cr
        LEFT JOIN users u ON cr.user_id = u.id
    ");
    $ratings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    error_log("Fetched " . count($ratings) . " ratings from database, time: " . (microtime(true) - $start_time), 3, __DIR__ . '/../error_log.txt');

    // Fetch user feedback with user name
    $stmt = $pdo->query("
        SELECT cm.id, cm.user_id, COALESCE(u.name, cm.name) AS user_name, cm.email, cm.message
        FROM contact_messages cm
        LEFT JOIN users u ON cm.user_id = u.id
    ");
    $feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    error_log("Fetched " . count($feedbacks) . " feedbacks from database, time: " . (microtime(true) - $start_time), 3, __DIR__ . '/../error_log.txt');
} catch (PDOException $e) {
    $error = 'Failed to fetch data: ' . htmlspecialchars($e->getMessage());
    error_log("Database fetch error: " . $e->getMessage(), 3, __DIR__ . '/../error_log.txt');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid CSRF token.';
        error_log("CSRF token mismatch: Received=" . ($_POST['csrf_token'] ?? 'none') . ", Expected=" . $_SESSION['csrf_token'], 3, __DIR__ . '/../error_log.txt');
    } else {
        try {
            $post_time = microtime(true);
            if ($_POST['action'] === 'delete_rating') {
                $rating_id = filter_var($_POST['rating_id'] ?? '', FILTER_SANITIZE_NUMBER_INT);
                error_log("Delete rating attempt: rating_id=$rating_id", 3, __DIR__ . '/../error_log.txt');
                if (empty($rating_id) || !is_numeric($rating_id) || $rating_id <= 0) {
                    $error = 'Invalid rating ID.';
                    error_log("Delete rating failed: Invalid rating ID $rating_id", 3, __DIR__ . '/../error_log.txt');
                } else {
                    $stmt = $pdo->prepare("DELETE FROM course_ratings WHERE id = ?");
                    $result = $stmt->execute([$rating_id]);
                    if ($result) {
                        $success = 'Rating deleted successfully.';
                        error_log("Delete rating successful: rating_id=$rating_id, time: " . (microtime(true) - $post_time), 3, __DIR__ . '/../error_log.txt');
                    } else {
                        $error = 'Failed to delete rating.';
                        error_log("Delete rating failed: Query execution failed for rating_id=$rating_id", 3, __DIR__ . '/../error_log.txt');
                    }
                }
            } elseif ($_POST['action'] === 'delete_feedback') {
                $feedback_id = filter_var($_POST['feedback_id'] ?? '', FILTER_SANITIZE_NUMBER_INT);
                error_log("Delete feedback attempt: feedback_id=$feedback_id", 3, __DIR__ . '/../error_log.txt');
                if (empty($feedback_id) || !is_numeric($feedback_id) || $feedback_id <= 0) {
                    $error = 'Invalid feedback ID.';
                    error_log("Delete feedback failed: Invalid feedback ID $feedback_id", 3, __DIR__ . '/../error_log.txt');
                } else {
                    $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
                    $result = $stmt->execute([$feedback_id]);
                    if ($result) {
                        $success = 'Feedback deleted successfully.';
                        error_log("Delete feedback successful: feedback_id=$feedback_id, time: " . (microtime(true) - $post_time), 3, __DIR__ . '/../error_log.txt');
                    } else {
                        $error = 'Failed to delete feedback.';
                        error_log("Delete feedback failed: Query execution failed for feedback_id=$feedback_id", 3, __DIR__ . '/../error_log.txt');
                    }
                }
            }
        } catch (PDOException $e) {
            $error = 'Operation error: ' . htmlspecialchars($e->getMessage());
            error_log("Operation error: " . $e->getMessage(), 3, __DIR__ . '/../error_log.txt');
        }
    }

    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        try {
            echo json_encode(['success' => $success, 'error' => $error], JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            error_log("JSON encode error: " . $e->getMessage(), 3, __DIR__ . '/../error_log.txt');
            echo json_encode(['error' => 'Failed to process request.']);
        }
        ob_end_flush();
        exit;
    } else {
        header("Location: manage_preferences.php#manage-preferences");
        ob_end_flush();
        exit;
    }
}

error_log("Page processing completed in: " . (microtime(true) - $start_time) . " seconds", 3, __DIR__ . '/../error_log.txt');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - User Preferences</title>
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/main.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .star-filled { color: #ffc107; }
        .star-empty { color: #e4e5e9; }
    </style>
</head>
<body>
    <!-- <header id="header" class="header d-flex align-items-center">
        <div class="container-fluid container-xl d-flex align-items-center justify-content-between">
            <a href="../index.php" class="logo d-flex align-items-center">
                <img src="../assets/img/logo.jpg" alt="LearnPath">
            </a>
            <nav id="navmenu" class="navmenu">
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="../about.php">About Us</a></li>
                    <li><a href="../courses.php">Courses</a></li>
                    <li><a href="../recommendations.php">Recommendations</a></li>
                    <li><a href="../contact.php">Contact</a></li>
                    <li><a href="../profile.php">Profile</a></li>
                    <li><a href="manage_users.php">Manage Users</a></li>
                    <li><a href="manage_preferences.php" class="active">Manage Preferences</a></li>
                    <li><a href="../auth/logout.php">Logout</a></li>
                </ul>
                <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
            </nav>
        </div>
    </header> -->

    <main class="main">
        <section id="manage-preferences" class="section">
            <div class="container">
                <h2 class="mb-4">User Preferences</h2>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <div class="toast-container position-fixed bottom-0 end-0 p-3">
                    <div id="successToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
                        <div class="toast-header">
                            <strong class="me-auto">Success</strong>
                            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                        <div class="toast-body"></div>
                    </div>
                    <div id="errorToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
                        <div class="toast-header">
                            <strong class="me-auto">Error</strong>
                            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                        <div class="toast-body"></div>
                    </div>
                </div>

                <!-- User Ratings Table -->
                <h3 class="mb-3">User Ratings</h3>
                <div class="card shadow-sm mb-5">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="ratingsTable" class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>User</th>
                                        <th>Course ID</th>
                                        <th>Rating</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ratings as $rating): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($rating['id']); ?></td>
                                            <td><?php echo $rating['user_name'] ? htmlspecialchars($rating['user_name']) : '-'; ?></td>
                                            <td><?php echo htmlspecialchars($rating['course_id']); ?></td>
                                            <td>
                                                <?php
                                                $rating_value = (int)$rating['rating'];
                                                for ($i = 1; $i <= 5; $i++) {
                                                    echo $i <= $rating_value ? '<span class="star-filled">★</span>' : '<span class="star-empty">☆</span>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <form action="manage_preferences.php#manage-preferences" method="post" style="display:inline;" class="delete-rating-form" data-rating-id="<?php echo $rating['id']; ?>">
                                                    <input type="hidden" name="action" value="delete_rating">
                                                    <input type="hidden" name="rating_id" value="<?php echo $rating['id']; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                            aria-label="Delete rating <?php echo $rating['id']; ?>">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- User Feedback Table -->
                <h3 class="mb-3">User Feedback</h3>
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="feedbackTable" class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <!-- <th>User</th> -->
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Message</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($feedbacks as $feedback): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($feedback['id']); ?></td>
                                            <td><?php echo htmlspecialchars($feedback['user_name']); ?></td>
                                            <td><?php echo htmlspecialchars($feedback['email']); ?></td>
                                            <td><?php echo htmlspecialchars($feedback['message']); ?></td>
                                            <td>
                                                <form action="manage_preferences.php#manage-preferences" method="post" style="display:inline;" class="delete-feedback-form" data-feedback-id="<?php echo $feedback['id']; ?>">
                                                    <input type="hidden" name="action" value="delete_feedback">
                                                    <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                            aria-label="Delete feedback <?php echo $feedback['id']; ?>">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- <footer id="footer" class="footer dark-background">
        <div class="copyright text-center">
            <div class="container">
                © Copyright <strong><span>LearnPath</span></strong>. All Rights Reserved
            </div>
        </div>
    </footer> -->

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        $(document).ready(function() {
            // Auto-hide alerts after 3 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.classList.remove('show');
                    alert.classList.add('fade');
                    setTimeout(() => alert.remove(), 150);
                }, 3000);
            });

            console.time('RatingsTableInit');
            // Initialize Ratings DataTable
            $('#ratingsTable').DataTable({
                paging: true,
                searching: true,
                ordering: true,
                info: true,
                pageLength: 10,
                language: {
                    search: "Search ratings:"
                }
            });
            console.timeEnd('RatingsTableInit');

            console.time('FeedbackTableInit');
            // Initialize Feedback DataTable
            $('#feedbackTable').DataTable({
                paging: true,
                searching: true,
                ordering: true,
                info: true,
                pageLength: 10,
                language: {
                    search: "Search feedback:"
                }
            });
            console.timeEnd('FeedbackTableInit');

            // Delete Rating Form Submission
            $(document).on('submit', '.delete-rating-form', function(e) {
                e.preventDefault();
                console.time('DeleteRatingSubmit');
                const ratingId = $(this).data('rating-id');
                console.log('Delete rating form submitted for rating ID:', ratingId);
                if (!confirm('Are you sure you want to delete this rating?')) {
                    console.timeEnd('DeleteRatingSubmit');
                    return;
                }
                const formData = $(this).serialize();
                console.log('Delete rating form data:', formData);
                $.ajax({
                    url: 'manage_preferences.php',
                    method: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        console.log('Delete rating response:', response);
                        if (response.error) {
                            showToast('errorToast', response.error);
                        } else {
                            showToast('successToast', response.success || 'Rating deleted successfully.');
                            location.reload();
                        }
                        console.timeEnd('DeleteRatingSubmit');
                    },
                    error: function(xhr, status, error) {
                        console.log('Delete rating AJAX error:', { status: status, error: error, responseText: xhr.responseText });
                        showToast('errorToast', 'Error: ' + (xhr.responseJSON?.error || 'Request failed.'));
                        console.timeEnd('DeleteRatingSubmit');
                    }
                });
            });

            // Delete Feedback Form Submission
            $(document).on('submit', '.delete-feedback-form', function(e) {
                e.preventDefault();
                console.time('DeleteFeedbackSubmit');
                const feedbackId = $(this).data('feedback-id');
                console.log('Delete feedback form submitted for feedback ID:', feedbackId);
                if (!confirm('Are you sure you want to delete this feedback?')) {
                    console.timeEnd('DeleteFeedbackSubmit');
                    return;
                }
                const formData = $(this).serialize();
                console.log('Delete feedback form data:', formData);
                $.ajax({
                    url: 'manage_preferences.php',
                    method: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        console.log('Delete feedback response:', response);
                        if (response.error) {
                            showToast('errorToast', response.error);
                        } else {
                            showToast('successToast', response.success || 'Feedback deleted successfully.');
                            location.reload();
                        }
                        console.timeEnd('DeleteFeedbackSubmit');
                    },
                    error: function(xhr, status, error) {
                        console.log('Delete feedback AJAX error:', { status: status, error: error, responseText: xhr.responseText });
                        showToast('errorToast', 'Error: ' + (xhr.responseJSON?.error || 'Request failed.'));
                        console.timeEnd('DeleteFeedbackSubmit');
                    }
                });
            });

            // Toast notification function
            function showToast(toastId, message) {
                const toast = new bootstrap.Toast(document.getElementById(toastId));
                $(`#${toastId} .toast-body`).text(message);
                toast.show();
            }
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>