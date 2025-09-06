<?php
session_start();
require_once 'db_connect.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

// Restrict access to admin users
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: auth/login.php");
    exit;
}

$debug = [];
$error = '';
$valid_tabs = ['dashboard', 'manage_users', 'manage_courses', 'user_ratings', 'logout'];
$tab = isset($_GET['tab']) && in_array($_GET['tab'], $valid_tabs) ? $_GET['tab'] : 'dashboard';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Admin Dashboard - LearnPath</title>
  <meta name="description" content="Manage users, courses, ratings, categories, logs, roles, and feedback in the LearnPath admin dashboard.">
  <meta name="keywords" content="admin, LearnPath, dashboard">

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
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="assets/css/main.css" rel="stylesheet">

  <!-- Custom CSS for Dashboard -->
  <style>
    .dashboard-card { transition: transform 0.2s; }
    .dashboard-card:hover { transform: scale(1.05); }
    .table-responsive { margin-top: 20px; }
    .action-buttons .btn { margin-right: 5px; }
    .navmenu .active { color: #00ccff !important; }
  </style>
</head>
<body class="admin-page">

  <header id="header" class="header d-flex align-items-center position-relative">
    <div class="container-fluid container-xl position-relative d-flex align-items-center justify-content-between">
      <a href="index.php" class="logo d-flex align-items-center">
        <img src="assets/img/logo.jpg" alt="LearnPath">
      </a>
      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="admin.php?tab=dashboard" class="<?php echo $tab === 'dashboard' ? 'active' : ''; ?>">Dashboard</a></li>
          <li><a href="admin.php?tab=manage_users" class="<?php echo $tab === 'manage_users' ? 'active' : ''; ?>">Manage Users</a></li>
          <li><a href="admin.php?tab=manage_courses" class="<?php echo $tab === 'manage_courses' ? 'active' : ''; ?>">Manage Courses</a></li>
          <li><a href="admin.php?tab=user_ratings" class="<?php echo $tab === 'user_ratings' ? 'active' : ''; ?>">User Preferences</a></li>
          <!-- <li><a href="admin.php?tab=logout" class="<?php echo $tab === 'logout' ? 'active' : ''; ?>">Logout</a></li> -->
           <li><a href="#" onclick="confirmLogout()">Logout</a></li>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>
    </div>
  </header>

  <div class="page-title dark-background" data-aos="fade" style="background-image: url(assets/img/page-title-bg.webp);">
    <div class="container position-relative">
      <h1>Admin Dashboard</h1>
      <p>Manage users, courses, categories, roles, ratings, feedback, and logs for LearnPath.</p>
      <nav class="breadcrumbs">
        <ol>
          <li><a href="index.php">Home</a></li>
          <li class="current">Admin Dashboard</li>
        </ol>
      </nav>
    </div>
  </div>

  <main class="main">
    <section id="admin" class="admin section">
      <div class="container section-title" data-aos="fade-up">
        <h2><?php echo ucwords(str_replace('_', ' ', $tab === 'user_ratings' ? 'user preferences' : $tab)); ?></h2>
        <p>Manage platform resources efficiently.</p>
      </div>
      <div class="container">
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php include "admin/{$tab}.php"; ?>
      </div>
    </section>
  </main>

  <footer id="footer" class="footer dark-background">
    <div class="footer-top">
      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-4 col-md-6 footer-about">
            <a href="index.php" class="logo d-flex align-items-center">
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
              <li><a href="index.php">Home</a></li>
              <li><a href="about.php">About Us</a></li>
              <li><a href="courses.php">Courses</a></li>
              <li><a href="recommendations.php">Recommendations</a></li>
              <li><a href="contact.php">Contact</a></li>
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
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
  <script src="assets/js/main.js"></script>
  <<script>
    function confirmLogout() {
      if (confirm('Are you sure you want to logout?')) {
        window.location.href = '/Learns/auth/logout.php';
      }
    }
  </script>
</body>
</html>