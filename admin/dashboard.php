<?php
require_once 'db_connect.php';

$debug = [];
$error = '';
$total_users = 0;
$total_courses = 0;
$total_contact_messages = 0;

// Fetch total users and feedback from database
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $debug[] = "Fetched total users: $total_users";

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM contact_messages");
    $total_contact_messages = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $debug[] = "Fetched total contact messages: $total_contact_messages";
} catch (PDOException $e) {
    $error = 'Failed to fetch database counts: ' . htmlspecialchars($e->getMessage());
    $debug[] = "Database error: " . $e->getMessage();
    error_log("Dashboard database error: " . $e->getMessage(), 3, __DIR__ . '/../error_log.txt');
}

// Fetch total courses from API
$api_url = "http://localhost:8001/courses";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response_json = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

if ($response_json === false || $curl_error) {
    $error = "Failed to fetch courses from API: " . ($curl_error ?: "Unknown error");
    $debug[] = "cURL error: $curl_error, HTTP code: $http_code, URL: $api_url";
} elseif ($http_code !== 200) {
    $error = "API returned non-200 status: HTTP $http_code";
    $debug[] = "HTTP code: $http_code, Response: $response_json";
} else {
    $response = json_decode($response_json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $error = "Failed to parse API response: " . json_last_error_msg();
        $debug[] = "JSON error: " . json_last_error_msg() . ", Response: $response_json";
    } elseif (isset($response['detail'])) {
        $error = "API error: " . $response['detail'];
        $debug[] = "API response: " . json_encode($response);
    } elseif (isset($response['courses']) && !empty($response['courses'])) {
        $total_courses = count($response['courses']);
        $debug[] = "Fetched total courses: $total_courses from API";
    } else {
        $error = "No courses found in API response";
        $debug[] = "API response: " . json_encode($response);
    }
}

// Fallback to database if API fails
if ($total_courses === 0) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'courses'");
        if ($stmt->rowCount() > 0) {
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM courses");
            $total_courses = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            $debug[] = "Fetched total courses from database (fallback): $total_courses";
            if ($total_courses > 0) {
                $error = $error ? $error . " (Using database fallback for course count)" : "Using database fallback for course count";
            }
        } else {
            $debug[] = "Courses table not found for fallback";
        }
    } catch (PDOException $e) {
        $error = $error ? $error . " | Database fallback failed: " . htmlspecialchars($e->getMessage()) : "Database fallback failed: " . htmlspecialchars($e->getMessage());
        $debug[] = "Database fallback error: " . $e->getMessage();
        error_log("Dashboard database fallback error: " . $e->getMessage(), 3, __DIR__ . '/../error_log.txt');
    }
}
?>

<div class="row g-4 mt-3"  style="margin-bottom: 20px;">
  <div class="col-md-4">
    <div class="card text-center dashboard-card" data-aos="fade-up">
      <div class="card-body">
        <h5 class="card-title">Total Users</h5>
        <p class="card-text display-4"><?php echo htmlspecialchars($total_users); ?></p>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-center dashboard-card" data-aos="fade-up" data-aos-delay="100">
      <div class="card-body">
        <h5 class="card-title">Total Courses</h5>
        <p class="card-text display-4"><?php echo htmlspecialchars($total_courses); ?></p>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-center dashboard-card" data-aos="fade-up" data-aos-delay="200">
      <div class="card-body">
        <h5 class="card-title">Total Feedback</h5>
        <p class="card-text display-4"><?php echo htmlspecialchars($total_contact_messages); ?></p>
      </div>
    </div>
  </div>
</div>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger text-center mt-3"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>