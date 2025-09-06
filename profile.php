<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

require_once 'db_connect.php';
$error = '';
$success = '';

$user_id = $_SESSION['user_id'];

// Fetch current user data
try {
    $stmt = $pdo->prepare("SELECT name, email, dob, gender, address, phone_number, profile_photo FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        $error = 'User not found.';
        error_log("No user found with id: $user_id", 3, __DIR__ . '/error_log.txt');
    }
} catch (PDOException $e) {
    $error = 'Database error: ' . htmlspecialchars($e->getMessage());
    error_log("Profile fetch error: " . $e->getMessage(), 3, __DIR__ . '/error_log.txt');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['remove_photo'])) {
        // Remove profile photo
        try {
            if ($user['profile_photo']) {
                $photo_path = 'assets/img/profiles/' . $user['profile_photo'];
                if (file_exists($photo_path)) {
                    unlink($photo_path);
                }
                $stmt = $pdo->prepare("UPDATE users SET profile_photo = NULL WHERE id = ?");
                $stmt->execute([$user_id]);
                $success = 'Profile photo removed successfully!';
                $user['profile_photo'] = null; // Update local user data
            } else {
                $error = 'No profile photo to remove.';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . htmlspecialchars($e->getMessage());
            error_log("Photo remove error: " . $e->getMessage(), 3, __DIR__ . '/error_log.txt');
        }
    } else {
        // Handle photo upload and profile data update
        $name = filter_var($_POST['name'] ?? '', FILTER_SANITIZE_STRING);
        $dob = $_POST['dob'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $address = filter_var($_POST['address'] ?? '', FILTER_SANITIZE_STRING);
        $phone_number = filter_var($_POST['phone_number'] ?? '', FILTER_SANITIZE_STRING);
        $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        $profile_photo = $_FILES['profile_photo'] ?? null;

        // Validate inputs
        if (empty($name) || empty($email)) {
            $error = 'Name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format.';
        } elseif ($phone_number && !preg_match('/^\+?[1-9]\d{1,14}$/', $phone_number)) {
            $error = 'Invalid phone number format.';
        } elseif ($gender && !in_array($gender, ['male', 'female', 'other'])) {
            $error = 'Invalid gender.';
        } elseif ($dob && !DateTime::createFromFormat('Y-m-d', $dob)) {
            $error = 'Invalid date of birth format.';
        } elseif ($password && (strlen($password) < 8 || !preg_match('/[A-Za-z0-9]/', $password))) {
            $error = 'Password must be at least 8 characters long and contain letters or numbers.';
        } else {
            try {
                // Handle photo upload
                $photo_path = $user['profile_photo'];
                if ($profile_photo && $profile_photo['error'] === UPLOAD_ERR_OK) {
                    $allowed_types = ['image/jpeg', 'image/png'];
                    $max_size = 2 * 1024 * 1024; // 2MB
                    if (!in_array($profile_photo['type'], $allowed_types)) {
                        throw new Exception("Invalid file type. Only JPEG and PNG are allowed.");
                    }
                    if ($profile_photo['size'] > $max_size) {
                        throw new Exception("File size exceeds 2MB limit.");
                    }
                    $ext = pathinfo($profile_photo['name'], PATHINFO_EXTENSION);
                    $photo_filename = "user_{$user_id}_" . time() . ".$ext";
                    $upload_dir = 'assets/img/profiles/';
                    $upload_path = $upload_dir . $photo_filename;
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    if ($user['profile_photo']) {
                        $old_photo = 'assets/img/profiles/' . $user['profile_photo'];
                        if (file_exists($old_photo)) {
                            unlink($old_photo);
                        }
                    }
                    if (!move_uploaded_file($profile_photo['tmp_name'], $upload_path)) {
                        throw new Exception("Failed to upload photo.");
                    }
                    $photo_path = $photo_filename;
                } elseif ($profile_photo && $profile_photo['error'] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception("Photo upload error: " . $profile_photo['error']);
                }

                // Prepare update query
                $params = [$name, $email];
                $query = "UPDATE users SET name = ?, email = ?";
                if ($dob) {
                    $query .= ", dob = ?";
                    $params[] = $dob;
                }
                if ($gender) {
                    $query .= ", gender = ?";
                    $params[] = $gender;
                }
                if ($address) {
                    $query .= ", address = ?";
                    $params[] = $address;
                }
                if ($phone_number) {
                    $query .= ", phone_number = ?";
                    $params[] = $phone_number;
                }
                if ($password) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $query .= ", password = ?";
                    $params[] = $hashed_password;
                }
                if ($photo_path !== $user['profile_photo']) {
                    $query .= ", profile_photo = ?";
                    $params[] = $photo_path;
                }
                $query .= " WHERE id = ?";
                $params[] = $user_id;

                // Update database
                $stmt = $pdo->prepare($query);
                $stmt->execute($params);

                // Update session variables
                $_SESSION['username'] = $name;
                $_SESSION['user_email'] = $email;

                // Send email notification for password change
                if ($password) {
                    $to = $email;
                    $subject = "LearnPath Password Changed";
                    $message = "Dear $name,\n\nYour password for LearnPath has been successfully changed.\n\nIf you did not initiate this change, please contact support at info@learnpath.com.\n\nBest regards,\nLearnPath Team";
                    $headers = "From: info@learnpath.com\r\n";
                    if (!mail($to, $subject, $message, $headers)) {
                        error_log("Email send failed for $to", 3, __DIR__ . '/error_log.txt');
                    }
                }

                $success = 'Profile updated successfully!';
                // Refresh user data
                $stmt = $pdo->prepare("SELECT name, email, dob, gender, address, phone_number, profile_photo FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                $error = 'An error occurred: ' . htmlspecialchars($e->getMessage());
                error_log("Profile update error: " . $e->getMessage(), 3, __DIR__ . '/error_log.txt');
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>User Profile - LearnPath</title>
  <meta name="description" content="Manage your profile on LearnPath.">
  <meta name="keywords" content="user profile, personalized courses">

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
</head>
<body class="profile-page">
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
          <li><a href="contact.php">Contact</a></li>
          <li><a href="profile.php" class="active">Profile</a></li>
          <li><a href="auth/logout.php">Logout</a></li>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>
    </div>
  </header>

  <div class="page-title dark-background" data-aos="fade" style="background-image: url(assets/img/page-title-bg.webp);">
    <div class="container position-relative">
      <h1>Profile</h1>
      <p>Manage your account in your programming learning journey.</p>
      <nav class="breadcrumbs">
        <ol>
          <li><a href="index.php">Home</a></li>
          <li class="current">Profile</li>
        </ol>
      </nav>
    </div>
  </div>

  <main class="main">
    <section id="profile" class="profile section">
      <div class="container section-title" data-aos="fade-up">
        <h2>Your Profile</h2>
        <p>Manage your account details.</p>
      </div>
      <div class="content">
        <div class="container">
          <div class="row justify-content-center">
            <div class="col-lg-6">
              <div class="card mb-4" data-aos="fade-up">
                <div class="card-body text-center">
                  <h5 class="card-title">Profile Picture</h5>
                  <img src="<?php echo htmlspecialchars($user['profile_photo'] ? 'assets/img/profiles/' . $user['profile_photo'] : 'assets/img/profile-placeholder.jpg'); ?>" alt="Profile" class="rounded-circle mb-3" style="width: 150px;">
                  <h5 class="card-title"><?php echo htmlspecialchars($user['name'] ?? $_SESSION['username'] ?? 'User'); ?></h5>
                  <form action="profile.php" method="post" enctype="multipart/form-data" class="mt-3">
                    <div class="row g-3">
                      <div class="col-12">
                        <label for="profile_photo" class="form-label">Profile Photo (JPEG/PNG, max 2MB)</label>
                        <input type="file" name="profile_photo" id="profile_photo" class="form-control" accept="image/jpeg,image/png">
                      </div>
                      <div class="col-12">
                        <button type="submit" class="btn btn-primary">Update Photo</button>
                        <?php if ($user['profile_photo']): ?>
                          <button type="submit" name="remove_photo" value="1" class="btn btn-danger">Remove Photo</button>
                        <?php endif; ?>
                      </div>
                    </div>
                  </form>
                </div>
              </div>
              <div class="card" data-aos="fade-up" data-aos-delay="100">
                <div class="card-body">
                  <h5 class="card-title">Account Details</h5>
                  <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                  <?php endif; ?>
                  <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                  <?php endif; ?>
                  <form action="profile.php" method="post">
                    <div class="row g-3">
                      <div class="col-md-6">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" name="name" id="name" class="form-control" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
                      </div>
                      <div class="col-md-6">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                      </div>
                      <div class="col-md-6">
                        <label for="dob" class="form-label">Date of Birth</label>
                        <input type="date" name="dob" id="dob" class="form-control" value="<?php echo htmlspecialchars($user['dob'] ?? ''); ?>">
                      </div>
                      <div class="col-md-6">
                        <label for="gender" class="form-label">Gender</label>
                        <select name="gender" id="gender" class="form-select">
                          <option value="">Select Gender</option>
                          <option value="male" <?php echo ($user['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                          <option value="female" <?php echo ($user['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                          <option value="other" <?php echo ($user['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label for="address" class="form-label">Address</label>
                        <input type="text" name="address" id="address" class="form-control" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                      </div>
                      <div class="col-md-6">
                        <label for="phone_number" class="form-label">Phone Number</label>
                        <input type="text" name="phone_number" id="phone_number" class="form-control" value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>" placeholder="+1234567890">
                      </div>
                      <div class="col-md-6">
                        <label for="password" class="form-label">New Password (leave blank to keep current)</label>
                        <input type="password" name="password" id="password" class="form-control">
                      </div>
                      <div class="col-12">
                        <button type="submit" class="btn btn-primary">Update Details</button>
                      </div>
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

  <!-- Scroll Top -->
  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Preloader -->
  <div id="preloader"></div>

  <!-- Vendor JS Files -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/php-email-form/validate.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>

  <!-- Main JS File -->
  <script src="assets/js/main.js"></script>
</body>
</html>