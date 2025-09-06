<?php
session_start();
require_once 'db_connect.php';

$debug = [];
$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'contact') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    $user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : NULL;

    // Validate input
    if (empty($name) || empty($email) || empty($message)) {
        $error = "All fields are required.";
        $debug[] = "Validation failed: name=$name, email=$email, message=$message";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
        $debug[] = "Invalid email: $email";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (user_id, name, email, message, timestamp) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$user_id, $name, $email, $message]);
            $debug[] = "Message saved: user_id=" . ($user_id ?? 'NULL') . ", name=$name, email=$email";
            $success = "Your message has been sent.";
        } catch (PDOException $e) {
            $error = "Failed to send message: " . htmlspecialchars($e->getMessage());
            $debug[] = "Database error: " . $e->getMessage();
        }
    }

    // Log debug info
    file_put_contents('error_log.txt', implode("\n", array_map('htmlspecialchars', $debug)) . "\n", FILE_APPEND);
}

// Fetch messages for admin view
$messages = [];
if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1) {
    try {
        $stmt = $pdo->query("SELECT id, user_id, name, email, message, timestamp FROM contact_messages ORDER BY timestamp DESC");
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Failed to fetch messages: " . htmlspecialchars($e->getMessage());
        $debug[] = "Fetch messages error: " . $e->getMessage();
        file_put_contents('error_log.txt', implode("\n", array_map('htmlspecialchars', $debug)) . "\n", FILE_APPEND);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Contact Us - LearnPath</title>
    <meta name="description" content="Get in touch with LearnPath for support or inquiries about our programming courses.">
    <meta name="keywords" content="contact, support, programming courses">
    <link href="assets/img/favicon.png" rel="icon">
    <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500;1,600;1,700;1,800&family=Marcellus:wght@400&display=stylesheet" rel="stylesheet">
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/vendor/aos/aos.css" rel="stylesheet">
    <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
    <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
    <link href="assets/css/main.css" rel="stylesheet">
    <style>
        .map-iframe {
            width: 100%;
            height: 200px;
            border: 0;
            border-radius: 5px;
        }
    </style>
</head>
<body class="contact-page">
    <header id="header" class="header d-flex align-items-center position-relative">
        <div class="container-fluid container-xl position-relative d-flex align-items-center justify-content-between">
            <a href="index.php" class="logo d-flex align-items-center">
                <img src="assets/img/logo.jpg" alt="LearnPath">
            </a>
            <nav id="navmenu" class="navmenu">
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="courses.php">Courses</a></li>
                    <li><a href="recommendations.php">Recommendations</a></li>
                    <li><a href="contact.php" class="active">Contact</a></li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="profile.php">Profile</a></li>
                        <li><a href="auth/logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="auth/login.php">Login</a></li>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
                        <li><a href="admin/manage_users.php">Manage Users</a></li>
                    <?php endif; ?>
                </ul>
                <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
            </nav>
        </div>
    </header>

    <div class="page-title dark-background" data-aos="fade" style="background-image: url(assets/img/page-title-bg.webp);">
        <div class="container position-relative">
            <h1>Contact Us</h1>
            <p>Reach out to our team for support, inquiries, or feedback about your programming learning journey with LearnPath.</p>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="index.php">Home</a></li>
                    <li class="current">Contact</li>
                </ol>
            </nav>
        </div>
    </div>

    <main class="main">
        <section id="contact" class="contact section">
            <div class="container section-title" data-aos="fade-up">
                <h2>Contact Us</h2>
                <p>We're here to help with any questions or support you need for your learning journey.</p>
            </div>
            <div class="content">
                <div class="container">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($success); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    <div class="row gy-4">
                        <div class="col-lg-6">
                            <div class="card" data-aos="fade-up">
                                <div class="card-body">
                                    <h5 class="card-title">Get in Touch</h5>
                                    <p><strong>Address:</strong> 123 Learning Lane, Education City, Near Knowledge Hub</p>
                                    <p><strong>Phone:</strong> +94 77 123 4567</p>
                                    <p><strong>Email:</strong> info@learnpath.com</p>
                                    <p><strong>Hours:</strong> Mon-Fri, 9 AM - 5 PM</p>
                                </div>
                            </div>
                            <div class="card mt-4" data-aos="fade-up" data-aos-delay="100">
                                <div class="card-body">
                                    <h5 class="card-title">Our Location</h5>
                                    <iframe class="map-iframe" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3606.6554767142976!2d51.4368833150541!3d25.315258983837598!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3e45c5343c1a3f0d%3A0x4b0e5f6f9b0b7c7e!2sEducation%20City!5e0!3m2!1sen!2sqa!4v1696191234567!5m2!1sen!2sqa" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="card" data-aos="fade-up" data-aos-delay="200">
                                <div class="card-body">
                                    <h5 class="card-title">Send Us a Message</h5>
                                    <form action="contact.php" method="post" class="php-email-form" id="contactForm">
                                        <input type="hidden" name="action" value="contact">
                                        <div class="mb-3">
                                            <label for="name" class="form-label">Your Name</label>
                                            <input type="text" name="name" id="name" class="form-control" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Your Email</label>
                                            <input type="email" name="email" id="email" class="form-control" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="message" class="form-label">Message</label>
                                            <textarea name="message" id="message" class="form-control" rows="5" required></textarea>
                                        </div>
                                        <div class="text-center">
                                            <button type="submit" class="btn btn-primary">Send Message</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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
    <script>
        // Auto-hide alerts after 3 seconds
        document.addEventListener('DOMContentLoaded', function () {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.classList.remove('show');
                    alert.classList.add('fade');
                    setTimeout(() => alert.remove(), 150);
                }, 3000);
            });
        });

        // Client-side form validation
        document.getElementById('contactForm').addEventListener('submit', function (e) {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const message = document.getElementById('message').value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!name || !email || !message) {
                e.preventDefault();
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-danger alert-dismissible fade show';
                alertDiv.innerHTML = 'All fields are required.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                document.querySelector('.content .container').prepend(alertDiv);
                setTimeout(() => {
                    alertDiv.classList.remove('show');
                    alertDiv.classList.add('fade');
                    setTimeout(() => alertDiv.remove(), 150);
                }, 3000);
            } else if (!emailRegex.test(email)) {
                e.preventDefault();
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-danger alert-dismissible fade show';
                alertDiv.innerHTML = 'Invalid email format.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                document.querySelector('.content .container').prepend(alertDiv);
                setTimeout(() => {
                    alertDiv.classList.remove('show');
                    alertDiv.classList.add('fade');
                    setTimeout(() => alertDiv.remove(), 150);
                }, 3000);
            }
        });
    </script>
</body>
</html>