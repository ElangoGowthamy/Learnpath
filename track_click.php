<?php
// No whitespace before this line
ob_start();
session_start();

error_log("track_click.php started: " . microtime(true), 3, __DIR__ . '/error_log.txt');

try {
    require_once __DIR__ . '/db_connect.php';
    error_log("db_connect.php included successfully", 3, __DIR__ . '/error_log.txt');
} catch (Exception $e) {
    error_log("Failed to include db_connect.php: " . $e->getMessage(), 3, __DIR__ . '/error_log.txt');
    die("Database connection failed.");
}

$redirect_url = 'auth/login.php'; // Default for non-logged-in users
if (isset($_GET['course_title']) && isset($_GET['course_url'])) {
    $course_title = urldecode($_GET['course_title']);
    $course_url = urldecode($_GET['course_url']);

    if (!filter_var($course_url, FILTER_VALIDATE_URL)) {
        error_log("Invalid course_url: $course_url", 3, __DIR__ . '/error_log.txt');
        $course_url = '#';
    }

    if (!isset($_SESSION['user_id'])) {
        error_log("User not logged in, redirecting to login: title=$course_title, url=$course_url", 3, __DIR__ . '/error_log.txt');
        $redirect_url = 'auth/login.php?redirect=' . urlencode("track_click.php?course_title=" . urlencode($course_title) . "&course_url=" . urlencode($course_url));
    } else {
        $user_id = (int)$_SESSION['user_id'];
        $redirect_url = $course_url;

        if (isset($pdo) && $pdo instanceof PDO) {
            try {
                $stmt = $pdo->prepare("INSERT INTO user_course_clicks (user_id, course_title, course_url, click_timestamp) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$user_id, $course_title, $course_url]);
                error_log("Course click tracked: user_id=$user_id, title=$course_title, url=$course_url", 3, __DIR__ . '/error_log.txt');
            } catch (PDOException $e) {
                error_log("Failed to store course click: " . $e->getMessage(), 3, __DIR__ . '/error_log.txt');
            }
        } else {
            error_log("Database error: PDO object not initialized", 3, __DIR__ . '/error_log.txt');
        }
    }
} else {
    error_log("Missing parameters: title=" . ($_GET['course_title'] ?? 'none') . ", url=" . ($_GET['course_url'] ?? 'none'), 3, __DIR__ . '/error_log.txt');
}

if (!headers_sent()) {
    header("Location: $redirect_url");
    ob_end_flush();
    exit;
} else {
    error_log("Headers already sent, using JS redirect to $redirect_url", 3, __DIR__ . '/error_log.txt');
    echo "<script>window.location.href = '" . addslashes($redirect_url) . "';</script>";
    ob_end_flush();
    exit;
}
?>