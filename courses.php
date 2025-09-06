<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

// Include database connection
try {
    require_once 'db_connect.php';
    $debug[] = "db_connect.php included successfully";
} catch (Exception $e) {
    $debug[] = "Failed to include db_connect.php: " . $e->getMessage();
    $db_error = "Unable to connect to the database. Please try again later.";
}

$debug = [];
$courses = [];
$error = null;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 12;
$course_recommendations = [];
$course_input_error = null;
$db_error = isset($db_error) ? $db_error : null;
$show_recommendations = false;
$search_title = isset($_GET['search_title']) ? trim($_GET['search_title']) : '';

// Debug session and request method
$debug[] = "Session user_id: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Not set');
$debug[] = "Request method: " . $_SERVER['REQUEST_METHOD'];

// Test database connection
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $pdo->query("SELECT 1");
        $debug[] = "Database connection test successful";
    } catch (PDOException $e) {
        $db_error = "Database connection test failed: " . $e->getMessage();
        $debug[] = "Database connection test failed: " . $e->getMessage();
    }
} else {
    $db_error = "No database connection available. Check server configuration or contact support.";
    $debug[] = "Database error: PDO object not initialized during test";
}

// Fetch courses from API (for default view)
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
        $courses = $response['courses'];
        $debug[] = "Fetched " . count($courses) . " courses from API";
    } else {
        $error = "No courses found in API response";
        $debug[] = "API response: " . json_encode($response);
    }
}

// Handle course title recommendation form submission or persisted search
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_title']) || !empty($search_title)) {
    $course_title = $_SERVER['REQUEST_METHOD'] === 'POST' ? trim($_POST['course_title']) : $search_title;
    $debug[] = "Course title processed: course_title=$course_title";

    if (empty($course_title)) {
        $course_input_error = "Please enter a course title.";
        $debug[] = "Validation failed: Empty course title";
    } else {
        $course_title = htmlspecialchars($course_title);
        $api_url = "http://localhost:8001/course_recommendation?course_title=" . urlencode($course_title);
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
            $course_input_error = "Failed to fetch course recommendations from API: " . ($curl_error ?: "Unknown error");
            $debug[] = "cURL error: $curl_error, HTTP code: $http_code, URL: $api_url";
        } elseif ($http_code !== 200) {
            $course_input_error = "API returned non-200 status: HTTP $http_code";
            $debug[] = "HTTP code: $http_code, Response: $response_json";
        } else {
            $response = json_decode($response_json, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $course_input_error = "Failed to parse API response: " . json_last_error_msg();
                $debug[] = "JSON error: " . json_last_error_msg() . ", Response: $response_json";
            } elseif (isset($response['detail'])) {
                $course_input_error = "No recommendations found for the course: $course_title. We'll report this to the Course Administrator.";
                $debug[] = "API error: " . json_encode($response);
            } elseif (isset($response['recommendations']) && !empty($response['recommendations'])) {
                $course_recommendations = $response['recommendations'];
                $show_recommendations = true;
                $debug[] = "Fetched " . count($course_recommendations) . " course recommendations for course_title=$course_title";
            } else {
                $course_input_error = "No recommendations found for the course: $course_title. We'll report this to the Course Administrator.";
                $debug[] = "No recommendations found for course_title=$course_title";
            }
        }

        // Store search query in database if user is logged in and course title is valid
        if (isset($_SESSION['user_id']) && !$course_input_error && !empty($course_title)) {
            $debug[] = "Attempting to save search: user_id={$_SESSION['user_id']}, course_title=$course_title";
            if (isset($pdo) && $pdo instanceof PDO) {
                try {
                    // Check for recent duplicate search (within last 5 minutes)
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_searches WHERE user_id = ? AND search_title = ? AND search_timestamp > NOW() - INTERVAL 5 MINUTE");
                    $stmt->execute([$_SESSION['user_id'], $course_title]);
                    $count = $stmt->fetchColumn();
                    if ($count > 0) {
                        $debug[] = "Search not saved: Duplicate search within 5 minutes for user_id={$_SESSION['user_id']}, course_title=$course_title";
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO user_searches (user_id, search_title, search_timestamp) VALUES (?, ?, NOW())");
                        $stmt->execute([$_SESSION['user_id'], $course_title]);
                        $debug[] = "Stored search query for user_id={$_SESSION['user_id']}, search_title=$course_title";
                    }
                } catch (PDOException $e) {
                    $db_error = "Failed to save search to database: " . $e->getMessage();
                    $debug[] = "Database error: " . $e->getMessage();
                }
            } else {
                $db_error = "Unable to save search due to database connection issues. Check server configuration or contact support.";
                $debug[] = "Database error: PDO object not initialized";
            }
        } else {
            $debug[] = "Search not saved: " . 
                (!isset($_SESSION['user_id']) ? "User not logged in" : "") .
                ($course_input_error ? " Course input error: $course_input_error" : "") .
                (empty($course_title) ? " Empty course title" : "");
        }

        // Redirect to persist search_title in URL after form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$course_input_error) {
            header("Location: courses.php?page=1&search_title=" . urlencode($course_title));
            exit;
        }
    }
}

// Apply pagination based on whether recommendations or all courses are displayed
$display_courses = $show_recommendations ? $course_recommendations : $courses;
$total_courses = count($display_courses);
$total_pages = ceil($total_courses / $per_page);
$start = ($page - 1) * $per_page;
$end = min($start + $per_page, $total_courses);
$display_courses = array_slice($display_courses, $start, $per_page);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Courses - LearnPath</title>
  <meta name="description" content="Explore our programming courses to enhance your skills.">
  <meta name="keywords" content="courses, programming, LearnPath">

  <!-- Favicons -->
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500;1,600;1,700;1,800&family=Marcellus:wght@400&display=sheet" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="assets/css/main.css" rel="stylesheet">

  <!-- Custom CSS for Card View with Details -->
  <style>
    body {
      background: #fff;
      min-height: 100vh;
      font-family: 'Open Sans', sans-serif;
    }
    .page-title {
      background: url('assets/img/page-title-bg.webp') no-repeat center center/cover;
      color: #fff;
      padding: 60px 0;
    }
    .course-input-section {
      background: #f8f9fa;
      padding: 20px;
      border-radius: 10px;
      margin-bottom: 30px;
    }
    .course-input-section h3 {
      font-size: 1.8rem;
      margin-bottom: 20px;
    }
    .course-input-section .form-control {
      border-radius: 5px;
    }
    .course-input-section .btn {
      border-radius: 5px;
    }
    .course-card, .recommendation-card {
      background: #fff;
      border: none;
      border-radius: 15px;
      overflow: hidden;
      margin-bottom: 20px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      position: relative;
      height: auto;
      padding: 20px;
    }
    .course-card:hover, .recommendation-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
    }
    .course-card .card-title, .recommendation-card .card-title {
      font-size: 1.5rem;
      color: #333;
      margin: 0 0 10px 0;
      text-align: center;
      transition: color 0.3s ease;
    }
    .course-card:hover .card-title, .recommendation-card:hover .card-title {
      color: #007bff;
    }
    .course-card .card-details {
      margin-top: 10px;
    }
    .course-card .card-details p, .recommendation-card .card-text {
      margin: 5px 0;
      color: #555;
    }
    .course-card .btn-primary, .recommendation-card .btn-primary {
      background-color: #007bff;
      border-color: #007bff;
      border-radius: 20px;
      padding: 5px 20px;
      width: 100%;
      margin-top: 15px;
    }
    .course-card .btn-primary:hover, .recommendation-card .btn-primary:hover {
      background-color: #0056b3;
      border-color: #0056b3;
    }
    .pagination {
      justify-content: center;
      margin-top: 20px;
    }
    .pagination .page-item .page-link {
      color: #007bff;
      background-color: #fff;
      border: 1px solid #007bff;
      border-radius: 5px;
      margin: 0 5px;
      font-weight: 500;
      transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
    }
    .pagination .page-item .page-link:hover {
      background-color: #007bff;
      color: #fff;
      border-color: #007bff;
    }
    .pagination .page-item.active .page-link {
      background-color: #007bff;
      border-color: #007bff;
      color: #fff;
      font-weight: bold;
    }
    .pagination .page-item.disabled .page-link {
      color: #6c757d;
      background-color: #f8f9fa;
      border-color: #dee2e6;
      opacity: 0.5;
      cursor: not-allowed;
    }
    .pagination .page-item:not(.disabled) .page-link {
      background-color: #e9f1ff;
      border-color: #0056b3;
      color: #0056b3;
    }
    .debug-info {
      background: #f8f9fa;
      padding: 15px;
      border-radius: 5px;
      margin-top: 20px;
      display: none;
    }
    .clear-search {
      margin-top: 10px;
      display: inline-block;
    }
  </style>
</head>
<body>
  <header id="header" class="header d-flex align-items-center position-relative">
    <div class="container-fluid container-xl position-relative d-flex align-items-center justify-content-between">
      <a href="/Learns/index.php" class="logo d-flex align-items-center">
        <img src="assets/img/logo.jpg" alt="LearnPath">
      </a>
      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="/Learns/index.php">Home</a></li>
          <li><a href="/Learns/about.php">About Us</a></li>
          <li><a href="/Learns/courses.php" class="active">Courses</a></li>
          <li><a href="/Learns/recommendations.php">Recommendations</a></li>
          <li><a href="/Learns/contact.php">Contact</a></li>
          <?php if (isset($_SESSION['user_id'])): ?>
            <li><a href="/Learns/profile.php">Profile</a></li>
            <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
              <li><a href="/Learns/admin.php">Admin</a></li>
            <?php endif; ?>
            <li><a href="#" onclick="confirmLogout()">Logout</a></li>
          <?php else: ?>
            <li><a href="/Learns/auth/login.php">Login</a></li>
          <?php endif; ?>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>
    </div>
  </header>

  <div class="page-title dark-background" data-aos="fade">
    <div class="container position-relative">
      <h1>Courses</h1>
      <p>Explore our range of programming courses to build your skills.</p>
      <nav class="breadcrumbs">
        <ol>
          <li><a href="/Learns/index.php">Home</a></li>
          <li class="current">Courses</li>
        </ol>
      </nav>
    </div>
  </div>

  <main class="main">
    <section id="courses" class="courses section">
      <div class="container">
        <!-- Recommendation Search -->
        <div class="course-input-section" data-aos="fade-up">
          <h3>Find Similar Courses</h3>
          <form action="courses.php" method="post" class="mb-4">
            <div class="row g-3">
              <div class="col-md-10">
                <input type="text" name="course_title" id="course_title" class="form-control" placeholder="Enter course title for recommendations" value="<?php echo htmlspecialchars($search_title); ?>">
              </div>
              <div class="col-md-2 text-center">
                <button type="submit" class="btn btn-primary w-100">Recommend</button>
              </div>
            </div>
          </form>
          <?php if ($show_recommendations): ?>
            <a href="courses.php" class="btn btn-outline-secondary clear-search">Clear Search</a>
          <?php endif; ?>
          <?php if (isset($db_error)): ?>
            <div class="alert alert-danger text-center">
              <p><?php echo htmlspecialchars($db_error); ?> <a href="/Learns/contact.php" class="btn btn-outline-primary btn-sm">Contact Support</a></p>
            </div>
          <?php endif; ?>
          <?php if (isset($course_input_error)): ?>
            <div class="alert alert-danger text-center">
              <p><?php echo htmlspecialchars($course_input_error); ?></p>
              <a href="index.php" class="btn btn-outline-primary">Home Page</a>
            </div>
          <?php endif; ?>
        </div>

        <?php if (isset($error)): ?>
          <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif (empty($display_courses)): ?>
          <div class="alert alert-info">
            <?php echo $show_recommendations ? "No recommendations available for the entered course title." : "No courses available."; ?>
          </div>
        <?php else: ?>
          <?php if ($show_recommendations): ?>
            <h4 class="mb-3">Recommendations for "<?php echo htmlspecialchars($search_title); ?>"</h4>
          <?php endif; ?>
          <div id="courseList" class="row gy-4">
            <?php foreach ($display_courses as $index => $course): ?>
              <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?php echo 100 * ($index % 6); ?>">
                <div class="<?php echo $show_recommendations ? 'recommendation-card' : 'course-card'; ?> h-100">
                  <div class="card-body">
                    <h4 class="card-title"><?php echo htmlspecialchars($course['course_title']); ?></h4>
                    <div class="<?php echo $show_recommendations ? 'card-text' : 'card-details'; ?>">
                      <?php if ($show_recommendations): ?>
                        <p>
                          <strong>Similarity Score:</strong> <?php echo number_format($course['Similarity_Score'] * 100, 2); ?>%<br>
                          <strong>Price:</strong> $<?php echo htmlspecialchars($course['price']); ?><br>
                          <strong>Subscribers:</strong> <?php echo htmlspecialchars($course['num_subscribers']); ?>
                        </p>
                      <?php else: ?>
                        <p><strong>Subject:</strong> <?php echo htmlspecialchars($course['subject'] ?? 'N/A'); ?></p>
                        <p><strong>Level:</strong> <?php echo htmlspecialchars($course['level'] ?? 'N/A'); ?></p>
                        <p><strong>Price:</strong> $<?php echo htmlspecialchars($course['price'] ?? 'N/A'); ?></p>
                        <p><strong>Subscribers:</strong> <?php echo htmlspecialchars($course['num_subscribers'] ?? 'N/A'); ?></p>
                        <p><strong>Duration:</strong> <?php echo htmlspecialchars($course['content_duration'] ?? 'N/A'); ?></p>
                      <?php endif; ?>
                      <a href="/Learns/track_click.php?course_title=<?php echo urlencode($course['course_title']); ?>&course_url=<?php echo urlencode($course['url'] ?? '#'); ?>" class="btn btn-primary" target="_blank">Learn More</a>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($debug)): ?>
          <div class="debug-info">
            <h4>Debug Information</h4>
            <ul>
              <?php foreach ($debug as $log): ?>
                <li><?php echo htmlspecialchars($log); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
          <nav aria-label="Page navigation">
            <ul class="pagination">
              <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="?page=1<?php echo $show_recommendations ? '&search_title=' . urlencode($search_title) : ''; ?>">First</a>
              </li>
              <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $show_recommendations ? '&search_title=' . urlencode($search_title) : ''; ?>">Previous</a>
              </li>
              <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $show_recommendations ? '&search_title=' . urlencode($search_title) : ''; ?>">Next</a>
              </li>
              <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $total_pages; ?><?php echo $show_recommendations ? '&search_title=' . urlencode($search_title) : ''; ?>">Last</a>
              </li>
            </ul>
          </nav>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <footer id="footer" class="footer dark-background">
    <div class="footer-top">
      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-4 col-md-6 footer-about">
            <a href="/Learns/index.php" class="logo d-flex align-items-center">
              <span class="sitename">LearnPath</span>
            </a>
            <div class="footer-contact pt-3">
              <p>123 Learning Lane, Education City</p>
              <p>Near Knowledge Hub</p>
              <p class="mt-3"><strong>Phone:</strong> <span>+94 77 123 4567</span></p>
              <p><strong>Email:</strong> <span>info@learnpath.com</span></p>
            </div>
          </div>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Quick Links</h4>
            <ul>
              <li><a href="/Learns/index.php">Home</a></li>
              <li><a href="/Learns/about.php">About Us</a></li>
              <li><a href="/Learns/courses.php">Courses</a></li>
              <li><a href="/Learns/recommendations.php">Recommendations</a></li>
              <li><a href="/Learns/contact.php">Contact</a></li>
            </ul>
          </div>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Our Services</h4>
            <ul>
              <li><a href="#">Course Recommendations</a></li>
              <li><a href="#">Learning Paths</a></li>
              <li><a href="#">Career Guidance</a></li>
              <li><a href="#">Online Learning</a></li>
              <li><a href="#">Certification Support</a></li>
            </ul>
          </div>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Resources</h4>
            <ul>
              <li><a href="#">Blog & News</a></li>
              <li><a href="#">FAQs</a></li>
              <li><a href="#">Course Catalog</a></li>
              <li><a href="#">Learning Guides</a></li>
              <li><a href="#">Customer Support</a></li>
            </ul>
          </div>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Community</h4>
            <ul>
              <li><a href="#">Learner Stories</a></li>
              <li><a href="#">Webinars</a></li>
              <li><a href="#">Events</a></li>
              <li><a href="#">Learning Communities</a></li>
              <li><a href="#">Mentorship Programs</a></li>
            </ul>
          </div>
        </div>
      </div>
    </div>
    <div class="copyright text-center">
      <div class="container d-flex flex-column flex-lg-row justify-content-center justify-content-lg-between align-items-center">
        <div class="d-flex flex-column align-items-center align-items-lg-start">
          <div>
            © Copyright <strong><span>LearnPath</span></strong>. All Rights Reserved
          </div>
          <div class="credits">
            Designed by <a href="#">SI</a> Distributed by <a href="#">SI</a>
          </div>
        </div>
        <div class="social-links order-first order-lg-last mb-3 mb-lg-0">
          <a href="#"><i class="bi bi-twitter-x"></i></a>
          <a href="#"><i class="bi bi-facebook"></i></a>
          <a href="#"><i class="bi bi-instagram"></i></a>
          <a href="#"><i class="bi bi-linkedin"></i></a>
        </div>
      </div>
    </div>
  </footer>

  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>
  <div id="preloader"></div>

  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/js/main.js"></script>
  <script>
    function confirmLogout() {
      if (confirm('Are you sure you want to logout?')) {
        window.location.href = '/Learns/auth/logout.php';
      }
    }
  </script>
</body>
</html>