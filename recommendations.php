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
$watched_courses = [];
$recommended_courses = [];
$error = null;
$db_error = isset($db_error) ? $db_error : null;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 12;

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

// Fetch watched courses and user ratings for logged-in user
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT ucc.course_title, ucc.course_url, ucc.click_timestamp, cr.rating 
                               FROM user_course_clicks ucc 
                               LEFT JOIN course_ratings cr ON ucc.user_id = cr.user_id AND ucc.course_title = cr.course_id 
                               WHERE ucc.user_id = ? 
                               ORDER BY ucc.click_timestamp DESC");
        $stmt->execute([$_SESSION['user_id']]);
        $watched_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $debug[] = "Fetched " . count($watched_courses) . " watched courses for user_id={$_SESSION['user_id']}";
    } catch (PDOException $e) {
        $error = "Failed to fetch watched courses: " . $e->getMessage();
        $debug[] = "Database error: " . $e->getMessage();
    }

    // Fetch recent search queries to generate recommendations
    try {
        $stmt = $pdo->prepare("SELECT search_title FROM user_searches WHERE user_id = ? ORDER BY search_timestamp DESC LIMIT 5");
        $stmt->execute([$_SESSION['user_id']]);
        $recent_searches = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $debug[] = "Fetched " . count($recent_searches) . " recent searches for user_id={$_SESSION['user_id']}";

        // Get watched course titles for exclusion
        $watched_titles = array_column($watched_courses, 'course_title');

        // Get recommendations based on recent searches
        $all_recommendations = [];
        foreach ($recent_searches as $search_title) {
            $api_url = "http://localhost:8001/course_recommendation?course_title=" . urlencode($search_title);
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
                $debug[] = "cURL error for $search_title: $curl_error, HTTP code: $http_code";
            } elseif ($http_code !== 200) {
                $debug[] = "API error for $search_title: HTTP $http_code, Response: $response_json";
            } else {
                $response = json_decode($response_json, true);
                if (isset($response['recommendations']) && !empty($response['recommendations'])) {
                    // Exclude watched courses
                    foreach ($response['recommendations'] as $rec) {
                        if (!in_array($rec['course_title'], $watched_titles)) {
                            $all_recommendations[] = $rec;
                        }
                    }
                    $debug[] = "Fetched " . count($response['recommendations']) . " recommendations for $search_title, " . (count($response['recommendations']) - count($all_recommendations)) . " excluded as watched";
                }
            }
        }

        // Fetch average ratings for recommendations
        if (!empty($all_recommendations)) {
            $course_titles = array_unique(array_column($all_recommendations, 'course_title'));
            $placeholders = implode(',', array_fill(0, count($course_titles), '?'));
            $stmt = $pdo->prepare("SELECT course_id, AVG(rating) as avg_rating, COUNT(rating) as rating_count 
                                   FROM course_ratings 
                                   WHERE course_id IN ($placeholders) 
                                   GROUP BY course_id");
            $stmt->execute($course_titles);
            $avg_ratings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            $debug[] = "Fetched average ratings for " . count($avg_ratings) . " courses";

            // Add average rating to recommendations and calculate combined score
            foreach ($all_recommendations as &$rec) {
                $rec['avg_rating'] = isset($avg_ratings[$rec['course_title']]) ? floatval($avg_ratings[$rec['course_title']]) : 0;
                $rec['combined_score'] = 0.7 * $rec['Similarity_Score'] + 0.3 * ($rec['avg_rating'] / 5);
            }
            unset($rec);

            // Remove duplicates and sort by combined_score
            $unique_recommendations = [];
            $seen_titles = [];
            foreach ($all_recommendations as $course) {
                if (!in_array($course['course_title'], $seen_titles)) {
                    $unique_recommendations[] = $course;
                    $seen_titles[] = $course['course_title'];
                }
            }
            usort($unique_recommendations, function ($a, $b) {
                return $b['combined_score'] <=> $a['combined_score'];
            });

            // Limit to top 5 recommendations
            $recommended_courses = array_slice($unique_recommendations, 0, 5);
            $debug[] = "Selected top " . count($recommended_courses) . " recommendations after sorting by combined score";
        }
    } catch (PDOException $e) {
        $error = "Failed to fetch search history or ratings: " . $e->getMessage();
        $debug[] = "Database error: " . $e->getMessage();
    }
}

// Apply pagination to recommended courses (though limited to 5)
$total_recommended = count($recommended_courses);
$total_pages = ceil($total_recommended / $per_page);
$start = ($page - 1) * $per_page;
$end = min($start + $per_page, $total_recommended);
$recommended_courses = array_slice($recommended_courses, $start, $per_page);

// Limit watched courses to 5 for initial display
$initial_watched = array_slice($watched_courses, 0, 5);
$show_more = count($watched_courses) > 5;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Recommendations - LearnPath</title>
  <meta name="description" content="View your watched courses and personalized recommendations.">
  <meta name="keywords" content="recommendations, courses, LearnPath">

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

  <!-- Custom CSS -->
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
    .watched-card {
      background: #e6f3ff; /* Light blue background for watched courses */
      border: 2px solid #007bff; /* Blue border */
      border-radius: 15px;
      overflow: hidden;
      margin-bottom: 20px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      position: relative;
      height: auto;
      padding: 20px;
    }
    .recommendation-card {
      background: #fff3e6; /* Light orange background for recommendations */
      border: 2px solid #ff9900; /* Orange border */
      border-radius: 15px;
      overflow: hidden;
      margin-bottom: 20px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      position: relative;
      height: auto;
      padding: 20px;
    }
    .watched-card:hover, .recommendation-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
    }
    .watched-card .card-title, .recommendation-card .card-title {
      font-size: 1.5rem;
      color: #333;
      margin: 0 0 10px 0;
      text-align: center;
      transition: color 0.3s ease;
    }
    .watched-card:hover .card-title {
      color: #007bff; /* Blue hover for watched */
    }
    .recommendation-card:hover .card-title {
      color: #ff9900; /* Orange hover for recommendations */
    }
    .watched-card .card-text, .recommendation-card .card-text {
      margin: 5px 0;
      color: #555;
    }
    .watched-card .btn-primary, .recommendation-card .btn-primary {
      background-color: #007bff;
      border-color: #007bff;
      border-radius: 20px;
      padding: 5px 20px;
      width: 100%;
      margin-top: 15px;
    }
    .watched-card .btn-primary:hover {
      background-color: #0056b3;
      border-color: #0056b3;
    }
    .recommendation-card .btn-primary:hover {
      background-color: #cc7a00;
      border-color: #cc7a00;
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
    .more-button {
      display: block;
      margin: 20px auto;
      width: 200px;
    }
    .hidden-course {
      display: none;
    }
    .show-all .hidden-course {
      display: block;
    }
    .rating-form {
      margin-top: 10px;
      text-align: center;
    }
    .star-rating {
      color: #ffc107;
      font-size: 1.5rem;
      cursor: pointer;
    }
    .star-rating span {
      margin: 0 2px;
    }
    .star-rating span:hover,
    .star-rating span:hover ~ span {
      color: #ffeb3b;
    }
    .star-rating .filled {
      color: #ffeb3b;
    }
    .rating-form input[type="radio"] {
      display: none;
    }
    .rating-form label {
      font-size: 1.5rem;
      margin: 0 2px;
      cursor: pointer;
    }
    .rating-form button {
      margin-left: 10px;
      padding: 5px 15px;
      border-radius: 5px;
    }
    .container h3 {
      color : #0056b3;
    }
    .mt-5 {
      color: #ec7e09 !important;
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
          <li><a href="/Learns/courses.php">Courses</a></li>
          <li><a href="/Learns/recommendations.php" class="active">Recommendations</a></li>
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
      <h1>Recommendations</h1>
      <p>View your watched courses and personalized recommendations.</p>
      <nav class="breadcrumbs">
        <ol>
          <li><a href="/Learns/index.php">Home</a></li>
          <li class="current">Recommendations</li>
        </ol>
      </nav>
    </div>
  </div>

  <main class="main">
    <section id="recommendations" class="recommendations section">
      <div class="container">
        <?php if (isset($db_error)): ?>
          <div class="alert alert-danger text-center" data-aos="fade-up">
            <p><?php echo htmlspecialchars($db_error); ?> <a href="/Learns/contact.php" class="btn btn-outline-primary btn-sm">Contact Support</a></p>
          </div>
        <?php endif; ?>
        <?php if (!isset($_SESSION['user_id'])): ?>
          <div class="alert alert-info" data-aos="fade-up">Please log in to view your watched courses and personalized recommendations.</div>
        <?php else: ?>
          <!-- Watched Courses -->
          <h3 data-aos="fade-up">Watched Courses</h3>
          <?php if (empty($watched_courses)): ?>
            <div class="alert alert-info" data-aos="fade-up">You haven't viewed any courses yet.</div>
          <?php else: ?>
            <div class="row gy-4 watched-courses" id="watched-courses" data-aos="fade-up">
              <?php foreach ($watched_courses as $index => $course): ?>
                <div class="col-lg-4 col-md-6 <?php echo $index >= 5 ? 'hidden-course' : ''; ?>" data-aos="fade-up" data-aos-delay="<?php echo 100 * ($index % 6); ?>">
                  <div class="watched-card h-100">
                    <div class="card-body">
                      <h4 class="card-title"><?php echo htmlspecialchars($course['course_title']); ?></h4>
                      <p class="card-text">
                        <strong>Clicked:</strong> <?php echo htmlspecialchars($course['click_timestamp']); ?><br>
                        <strong>Your Rating:</strong> 
                        <span class="star-rating">
                          <?php 
                          $current_rating = $course['rating'] ? intval($course['rating']) : 0;
                          for ($i = 1; $i <= 5; $i++): ?>
                            <span class="<?php echo $i <= $current_rating ? 'filled' : ''; ?>">★</span>
                          <?php endfor; ?>
                        </span>
                      </p>
                      <form class="rating-form" action="rate_course.php" method="post">
                        <input type="hidden" name="course_id" value="<?php echo htmlspecialchars($course['course_title']); ?>">
                        <div class="star-rating">
                          <?php for ($i = 1; $i <= 5; $i++): ?>
                            <input type="radio" name="rating" id="rating-<?php echo $index . '-' . $i; ?>" value="<?php echo $i; ?>" <?php echo $i == $current_rating ? 'checked' : ''; ?> required>
                            <label for="rating-<?php echo $index . '-' . $i; ?>" class="star"><?php echo $i <= $current_rating ? '★' : '☆'; ?></label>
                          <?php endfor; ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Submit</button>
                      </form>
                      <a href="/Learns/track_click.php?course_title=<?php echo urlencode($course['course_title']); ?>&course_url=<?php echo urlencode($course['course_url']); ?>" class="btn btn-primary" target="_blank">View Again</a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
            <?php if ($show_more): ?>
              <button class="btn btn-primary more-button" id="more-watched" data-aos="fade-up">More</button>
            <?php endif; ?>
          <?php endif; ?>

          <!-- Personalized Recommendations -->
          <h3 class="mt-5" data-aos="fade-up">Personalized Recommendations</h3>
          <?php if (isset($error)): ?>
            <div class="alert alert-danger" data-aos="fade-up"><?php echo htmlspecialchars($error); ?></div>
          <?php elseif (empty($recommended_courses)): ?>
            <div class="alert alert-info" data-aos="fade-up">No recommendations available. Try searching for courses to get personalized suggestions.</div>
          <?php else: ?>
            <div class="row gy-4" data-aos="fade-up">
              <?php foreach ($recommended_courses as $index => $course): ?>
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?php echo 100 * ($index % 6); ?>">
                  <div class="recommendation-card h-100">
                    <div class="card-body">
                      <h4 class="card-title"><?php echo htmlspecialchars($course['course_title']); ?></h4>
                      <p class="card-text">
                        <strong>Similarity Score:</strong> <?php echo number_format($course['Similarity_Score'] * 100, 2); ?>%<br>
                        <strong>Average Rating:</strong> 
                        <?php echo $course['avg_rating'] ? number_format($course['avg_rating'], 1) . ' ★' : 'Not rated'; ?><br>
                        <strong>Price:</strong> $<?php echo htmlspecialchars($course['price']); ?><br>
                        <strong>Subscribers:</strong> <?php echo htmlspecialchars($course['num_subscribers']); ?>
                      </p>
                      <a href="/Learns/track_click.php?course_title=<?php echo urlencode($course['course_title']); ?>&course_url=<?php echo urlencode($course['url']); ?>" class="btn btn-primary" target="_blank">Learn More</a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <!-- Pagination for Recommendations -->
          <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation" data-aos="fade-up">
              <ul class="pagination">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                  <a class="page-link" href="?page=1">First</a>
                </li>
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                  <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                </li>
                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                  <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                </li>
                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                  <a class="page-link" href="?page=<?php echo $total_pages; ?>">Last</a>
                </li>
              </ul>
            </nav>
          <?php endif; ?>
        <?php endif; ?>

        <?php if (!empty($debug)): ?>
          <div class="debug-info" data-aos="fade-up">
            <h4>Debug Information</h4>
            <ul>
              <?php foreach ($debug as $log): ?>
                <li><?php echo htmlspecialchars($log); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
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

    // Toggle more watched courses
    document.addEventListener('DOMContentLoaded', function () {
      const moreButton = document.getElementById('more-watched');
      const watchedCourses = document.getElementById('watched-courses');
      if (moreButton && watchedCourses) {
        moreButton.addEventListener('click', function () {
          watchedCourses.classList.toggle('show-all');
          moreButton.textContent = watchedCourses.classList.contains('show-all') ? 'Less' : 'More';
        });
      }

      // Star rating interaction
      document.querySelectorAll('.star-rating input[type="radio"]').forEach(star => {
        star.addEventListener('change', function () {
          const stars = this.parentElement.querySelectorAll('label');
          const rating = parseInt(this.value);
          stars.forEach((label, index) => {
            label.innerHTML = index < rating ? '★' : '☆';
            label.classList.toggle('filled', index < rating);
          });
        });
      });
    });
  </script>
</body>
</html>