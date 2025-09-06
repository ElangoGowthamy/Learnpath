<?php session_start(); ?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>LearnPath - Personalized Course Recommendations</title>
  <meta name="description" content="Discover personalized online courses tailored to your interests and career goals.">
  <meta name="keywords" content="online courses, personalized learning, course recommendations, education">

  <!-- Favicons -->
  <link href="/Learns/assets/img/favicon.png" rel="icon">
  <link href="/Learns/assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500;1,600;1,700;1,800&family=Marcellus:wght@400&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="/Learns/assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="/Learns/assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="/Learns/assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="/Learns/assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <link href="/Learns/assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="/Learns/assets/css/main.css" rel="stylesheet">

  <!-- =======================================================
  * Template Name: LearnPath
  * Updated: August 25, 2025
  * Author: BootstrapMade.com (Adapted for LearnPath)
  * License: https://bootstrapmade.com/license/
  ======================================================== -->
</head>

<body class="index-page">

  <header id="header" class="header d-flex align-items-center position-relative">
    <div class="container-fluid container-xl position-relative d-flex align-items-center justify-content-between">

      <a href="index.php" class="logo d-flex align-items-center">
        <!-- Uncomment the line below if you also wish to use an image logo -->
        <img src="/Learns/assets/img/logo.jpg" alt="LearnPath">
        <!-- <h1 class="sitename">LearnPath</h1> -->
      </a>

      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="index.php" class="active">Home</a></li>
          <li><a href="about.php">About Us</a></li>
          <li><a href="courses.php">Courses</a></li>
          <li><a href="recommendations.php">Recommendations</a></li>
          <li><a href="contact.php">Contact</a></li>

          <?php if (isset($_SESSION['user_id'])): ?>
            <li><a href="profile.php">Profile</a></li>
            <li><a href="auth/logout.php">Logout</a></li>
          <?php else: ?>
            <li><a href="auth/login.php">Login</a></li>
          <?php endif; ?>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>

    </div>
  </header>

  <main class="main">

    <!-- Hero Section -->
    <section id="hero" class="hero section dark-background">

      <div id="hero-carousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5000">

        <div class="carousel-item active">
          <img src="/Learns/assets/img/hero_1.jpg" alt="">
          <div class="carousel-container">
            <h2>Learn Your Way: Personalized Course Recommendations</h2>
            <p>Discover courses tailored to your interests, skills, and career goals to unlock your full potential.</p>
          </div>
        </div><!-- End Carousel Item -->

        <div class="carousel-item">
          <img src="/Learns/assets/img/hero_2.jpg" alt="">
          <div class="carousel-container">
            <h2>Education That Fits Your Life</h2>
            <p>Explore a wide range of online courses designed to match your learning style and schedule.</p>
          </div>
        </div><!-- End Carousel Item -->

        <div class="carousel-item">
          <img src="/Learns/assets/img/hero_3.jpg" alt="">
          <div class="carousel-container">
            <h2>Build Skills for the Future</h2>
            <p>Our intelligent recommendation system guides you to courses that align with your career aspirations.</p>
          </div>
        </div><!-- End Carousel Item -->
<!-- 
        <div class="carousel-item">
          <img src="/Learns/assets/img/hero_4.jpg" alt="">
          <div class="carousel-container">
            <h2>Your Learning Journey Starts Here</h2>
            <p>Get personalized course suggestions to help you achieve your academic and professional goals.</p>
          </div>
        </div>

        <div class="carousel-item">
          <img src="/Learns/assets/img/hero_5.jpg" alt="">
          <div class="carousel-container">
            <h2>Empowering Lifelong Learning</h2>
            <p>Access high-quality courses from top educators, curated just for you.</p>
          </div>
        </div> -->

        <a class="carousel-control-prev" href="#hero-carousel" role="button" data-bs-slide="prev">
          <span class="carousel-control-prev-icon bi bi-chevron-left" aria-hidden="true"></span>
        </a>

        <a class="carousel-control-next" href="#hero-carousel" role="button" data-bs-slide="next">
          <span class="carousel-control-next-icon bi bi-chevron-right" aria-hidden="true"></span>
        </a>

        <ol class="carousel-indicators"></ol>

      </div>

    </section><!-- /Hero Section -->

    <!-- Services Section -->
    <section id="services" class="services section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <h2>OUR SERVICES</h2>
        <p>Empowering Your Learning Journey with Personalized Solutions</p>
      </div><!-- End Section Title -->

      <div class="content">
        <div class="container">
          <div class="row g-0">
            <div class="col-lg-3 col-md-6">
              <div class="service-item">
                <span class="number">01</span>
                <div class="service-item-icon">
                  <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2a10 10 0 0 0-10 10c0 5.523 4.477 10 10 10s10-4.477 10-10a10 10 0 0 0-10-10zm0 18c-4.418 0-8-3.582-8-8s3.582-8 8-8 8 3.582 8 8-3.582 8-8 8z"></path>
                    <path d="M12 6v6l4 2"></path>
                  </svg>
                </div>
                <div class="service-item-content">
                  <h3 class="service-heading">Personalized Recommendations</h3>
                  <p>Our AI-driven system suggests courses tailored to your interests and career goals.</p>
                </div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="service-item">
                <span class="number">02</span>
                <div class="service-item-icon">
                  <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 4h16v16H4z"></path>
                    <path d="M4 8h16"></path>
                    <path d="M8 4v16"></path>
                  </svg>
                </div>
                <div class="service-item-content">
                  <h3 class="service-heading">Diverse Course Catalog</h3>
                  <p>Access a wide range of courses from programming to creative arts, all in one place.</p>
                </div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="service-item">
                <span class="number">03</span>
                <div class="service-item-icon">
                  <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2v20"></path>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                  </svg>
                </div>
                <div class="service-item-content">
                  <h3 class="service-heading">Flexible Learning Paths</h3>
                  <p>Learn at your own pace with courses designed for busy schedules.</p>
                </div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="service-item">
                <span class="number">04</span>
                <div class="service-item-icon">
                  <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                  </svg>
                </div>
                <div class="service-item-content">
                  <h3 class="service-heading">Expert Instructors</h3>
                  <p>Learn from industry professionals and certified educators.</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section><!-- /Services Section -->

    <!-- About Section -->
    <section id="about" class="about section">

      <div class="content">
        <div class="container">
          <div class="row">
            <div class="col-lg-6 mb-4 mb-lg-0">
              <img src="assets/img/img_long_5.jpg" alt="Learning Environment" class="img-fluid img-overlap" data-aos="zoom-out">
            </div>
            <div class="col-lg-5 ml-auto" data-aos="fade-up" data-aos-delay="100">
              <h3 class="content-subtitle text-white opacity-50">Why Choose LearnPath</h3>
              <h2 class="content-title mb-4">
                Over <strong>10 years of expertise</strong> in personalized education
              </h2>
              <p class="opacity-50">
                We are dedicated to helping learners find the right courses to achieve their academic and professional goals.
              </p>

              <div class="row my-5">
                <div class="col-lg-12 d-flex align-items-start mb-4">
                  <i class="bi bi-book me-4 display-6"></i>
                  <div>
                    <h4 class="m-0 h5 text-white">Tailored Learning</h4>
                    <p class="text-white opacity-50">Courses recommended based on your unique interests and goals.</p>
                  </div>
                </div>
                <div class="col-lg-12 d-flex align-items-start mb-4">
                  <i class="bi bi-laptop me-4 display-6"></i>
                  <div>
                    <h4 class="m-0 h5 text-white">Accessible Anywhere</h4>
                    <p class="text-white opacity-50">Learn from any device, anytime, anywhere.</p>
                  </div>
                </div>
                <div class="col-lg-12 d-flex align-items-start">
                  <i class="bi bi-award me-4 display-6"></i>
                  <div>
                    <h4 class="m-0 h5 text-white">Certified Courses</h4>
                    <p class="text-white opacity-50">Earn certificates to boost your career credentials.</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section><!-- /About Section -->

    <!-- About 3 Section -->
    <section id="about-3" class="about-3 section">

      <div class="container">
        <div class="row gy-4 justify-content-between align-items-center">
          <div class="col-lg-6 order-lg-2 position-relative" data-aos="zoom-out">
            <img src="assets/img/img_sq_1.jpg" alt="Online Learning" class="img-fluid">
            <!-- <a href="https://www.youtube.com/watch?v=FCMxA3m_Imc" class="glightbox pulsating-play-btn">
              <span class="play"><i class="bi bi-play-fill"></i></span>
            </a> -->
          </div>
          <div class="col-lg-5 order-lg-1" data-aos="fade-up" data-aos-delay="100">
            <h2 class="content-title mb-4">Your Path to Success Starts Here</h2>
            <p class="mb-4">
              Our platform uses advanced algorithms to recommend courses that align with your skills, interests, and career aspirations.
            </p>
            <ul class="list-unstyled list-check">
              <li>Personalized course suggestions powered by AI</li>
              <li>Access to top-tier educational content</li>
              <li>Support for lifelong learning and career growth</li>
            </ul>
            <!-- <p><a href="recommendations.php" class="btn-cta">Get Your Recommendations</a></p> -->
          </div>
        </div>
      </div>
    </section><!-- /About 3 Section -->

    <!-- Call To Action Section 
    <section id="call-to-action" class="call-to-action section light-background">

      <div class="content">
        <div class="container">
          <div class="row align-items-center">
            <div class="col-lg-6">
              <h3>Subscribe To Our Newsletter</h3>
              <p class="opacity-50">
                Stay updated with the latest courses, learning tips, and educational news delivered straight to your inbox.
              </p>
            </div>
            <div class="col-lg-6">
              <form action="forms/newsletter.php" class="form-subscribe php-email-form">
                <div class="form-group d-flex align-items-stretch">
                  <input type="email" name="email" class="form-control h-100" placeholder="Enter your e-mail">
                  <input type="submit" class="btn btn-secondary px-4" value="Subscribe">
                </div>
                <div class="loading">Loading</div>
                <div class="error-message"></div>
                <div class="sent-message">
                  Your subscription request has been sent. Thank you!
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </section> /Call To Action Section -->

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
          <a href=""><i class="bi bi-twitter-x"></i></a>
          <a href=""><i class="bi bi-facebook"></i></a>
          <a href=""><i class="bi bi-instagram"></i></a>
          <a href=""><i class="bi bi-linkedin"></i></a>
        </div>

      </div>
    </div>

  </footer>

  <!-- Scroll Top -->
  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Preloader -->
  <div id="preloader"></div>

  <!-- Vendor JS Files -->
  <script src="/Learns/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="/Learns/assets/vendor/php-email-form/validate.js"></script>
  <script src="/Learns/assets/vendor/aos/aos.js"></script>
  <script src="/Learns/assets/vendor/swiper/swiper-bundle.min.js"></script>
  <script src="/Learns/assets/vendor/glightbox/js/glightbox.min.js"></script>

  <!-- Main JS File -->
  <script src="/Learns/assets/js/main.js"></script>

</body>

</html>