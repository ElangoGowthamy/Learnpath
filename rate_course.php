<?php
session_start();
require_once 'db_connect.php';

$debug = [];
$error = null;

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = isset($_POST['course_id']) ? trim($_POST['course_id']) : '';
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;

    if (empty($course_id) || $rating < 1 || $rating > 5) {
        $error = "Invalid course or rating.";
        $debug[] = "Validation failed: course_id=$course_id, rating=$rating";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO course_ratings (user_id, course_id, rating, timestamp) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE rating = ?, timestamp = NOW()");
            $stmt->execute([$_SESSION['user_id'], $course_id, $rating, $rating]);
            $debug[] = "Rating saved: user_id={$_SESSION['user_id']}, course_id=$course_id, rating=$rating";
            header('Location: recommendations.php');
            exit;
        } catch (PDOException $e) {
            $error = "Failed to save rating: " . $e->getMessage();
            $debug[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Rate Course - LearnPath</title>
</head>
<body>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <pre><?php echo implode("\n", array_map('htmlspecialchars', $debug)); ?></pre>
</body>
</html>