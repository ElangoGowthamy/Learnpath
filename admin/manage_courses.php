<?php
// session_start();
ob_start();

// Enable PHP error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Log session details
error_log("manage_courses.php started: " . microtime(true), 3, __DIR__ . '/error_log.txt');

// Verify admin access
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    error_log("Admin access denied: is_admin not set or false", 3, __DIR__ . '/error_log.txt');
    header("Location: login.php");
    ob_end_flush();
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    error_log("Generated new CSRF token: " . $_SESSION['csrf_token'], 3, __DIR__ . '/error_log.txt');
}

$error = '';
$success = '';
$courses = [];

// Simple in-memory caching
$cache_key = 'courses_cache';
$cache_ttl = 300; // 5 minutes
$start_time = microtime(true);

if (isset($_SESSION[$cache_key]) && (time() - $_SESSION[$cache_key]['timestamp']) < $cache_ttl) {
    $courses = $_SESSION[$cache_key]['data'];
    error_log("Courses loaded from cache: " . count($courses) . " courses, time: " . (microtime(true) - $start_time), 3, __DIR__ . '/error_log.txt');
} else {
    try {
        // Fetch courses from API
        $api_url = "http://localhost:8001/courses";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5); // Reduced timeout
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response_json = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        $api_time = microtime(true);
        error_log("API request completed in: " . ($api_time - $start_time) . " seconds", 3, __DIR__ . '/error_log.txt');

        if ($curl_error) {
            $error = 'API request failed: ' . htmlspecialchars($curl_error);
            error_log("API request error: $curl_error", 3, __DIR__ . '/error_log.txt');
        } elseif ($http_code !== 200) {
            $error = 'API request failed with HTTP code: ' . $http_code;
            error_log("API request failed with HTTP code: $http_code", 3, __DIR__ . '/error_log.txt');
        } else {
            $api_data = json_decode($response_json, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $error = 'Failed to parse API response: ' . json_last_error_msg();
                error_log("API JSON parse error: " . json_last_error_msg(), 3, __DIR__ . '/error_log.txt');
            } elseif (!isset($api_data['courses'])) {
                $error = 'Invalid API response format: Missing "courses" key';
                error_log("API response error: Missing 'courses' key", 3, __DIR__ . '/error_log.txt');
            } else {
                $courses = $api_data['courses'];
                $_SESSION[$cache_key] = ['data' => $courses, 'timestamp' => time()];
                error_log("Fetched " . count($courses) . " courses from API, cached, time: " . (microtime(true) - $start_time), 3, __DIR__ . '/error_log.txt');
            }
        }
    } catch (Exception $e) {
        $error = 'Failed to fetch courses: ' . htmlspecialchars($e->getMessage());
        error_log("Courses fetch error: " . $e->getMessage(), 3, __DIR__ . '/error_log.txt');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid CSRF token.';
        error_log("CSRF token mismatch: Received=" . ($_POST['csrf_token'] ?? 'none') . ", Expected=" . $_SESSION['csrf_token'], 3, __DIR__ . '/error_log.txt');
    } else {
        try {
            $course_id = filter_var($_POST['course_id'] ?? '', FILTER_SANITIZE_NUMBER_INT);
            $title = filter_var($_POST['course_title'] ?? '', FILTER_SANITIZE_STRING);
            $description = filter_var($_POST['description'] ?? '', FILTER_SANITIZE_STRING) ?: null;
            $subject = filter_var($_POST['subject'] ?? '', FILTER_SANITIZE_STRING) ?: null;
            $level = filter_var($_POST['level'] ?? '', FILTER_SANITIZE_STRING) ?: null;
            $content_duration = filter_var($_POST['content_duration'] ?? '', FILTER_SANITIZE_STRING) ?: null;
            $url = filter_var($_POST['url'] ?? '', FILTER_SANITIZE_URL) ?: null;
            $price = filter_var($_POST['price'] ?? '', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) ?: null;
            $num_subscribers = filter_var($_POST['num_subscribers'] ?? '', FILTER_SANITIZE_NUMBER_INT) ?: null;

            $course_data = [
                'course_id' => $course_id,
                'course_title' => $title,
                'description' => $description,
                'subject' => $subject,
                'level' => $level,
                'content_duration' => $content_duration,
                'url' => $url,
                'price' => $price,
                'num_subscribers' => $num_subscribers
            ];

            $post_time = microtime(true);

            if ($_POST['action'] === 'create_course') {
                error_log("Create course attempt: course_id=$course_id, course_title=$title", 3, __DIR__ . '/error_log.txt');

                if (empty($course_id) || empty($title)) {
                    $error = 'Please fill in all required fields (Course ID, Title).';
                    error_log("Create course failed: Missing required fields", 3, __DIR__ . '/error_log.txt');
                } else {
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, "http://localhost:8001/courses");
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($course_data));
                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    $response = curl_exec($ch);
                    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $curl_error = curl_error($ch);
                    curl_close($ch);

                    error_log("Create API completed in: " . (microtime(true) - $post_time) . " seconds", 3, __DIR__ . '/error_log.txt');

                    if ($curl_error) {
                        $error = 'Create API request failed: ' . htmlspecialchars($curl_error);
                        error_log("Create API error: $curl_error", 3, __DIR__ . '/error_log.txt');
                    } elseif ($http_code !== 201) {
                        $error = 'Create API request failed with HTTP code: ' . $http_code;
                        error_log("Create API failed with HTTP code: $http_code, response: $response", 3, __DIR__ . '/error_log.txt');
                    } else {
                        $success = 'Course added successfully.';
                        unset($_SESSION[$cache_key]); // Clear cache
                        error_log("Create course successful: course_id=$course_id", 3, __DIR__ . '/error_log.txt');
                    }
                }
            } elseif ($_POST['action'] === 'update_course') {
                error_log("Update course attempt: course_id=$course_id, course_title=$title", 3, __DIR__ . '/error_log.txt');

                if (empty($course_id) || empty($title)) {
                    $error = 'Please fill in all required fields (Course ID, Title).';
                    error_log("Update course failed: Missing required fields", 3, __DIR__ . '/error_log.txt');
                } else {
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, "http://localhost:8001/courses/$course_id");
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($course_data));
                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    $response = curl_exec($ch);
                    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $curl_error = curl_error($ch);
                    curl_close($ch);

                    error_log("Update API completed in: " . (microtime(true) - $post_time) . " seconds", 3, __DIR__ . '/error_log.txt');

                    if ($curl_error) {
                        $error = 'Update API request failed: ' . htmlspecialchars($curl_error);
                        error_log("Update API error: $curl_error", 3, __DIR__ . '/error_log.txt');
                    } elseif ($http_code !== 200) {
                        $error = 'Update API request failed with HTTP code: ' . $http_code;
                        error_log("Update API failed with HTTP code: $http_code, response: $response", 3, __DIR__ . '/error_log.txt');
                    } else {
                        $success = 'Course updated successfully.';
                        unset($_SESSION[$cache_key]); // Clear cache
                        error_log("Update course successful: course_id=$course_id", 3, __DIR__ . '/error_log.txt');
                    }
                }
            } elseif ($_POST['action'] === 'delete_course') {
                error_log("Delete course attempt: course_id=$course_id", 3, __DIR__ . '/error_log.txt');
                if (empty($course_id) || !is_numeric($course_id) || $course_id <= 0) {
                    $error = 'Invalid course ID.';
                    error_log("Delete course failed: Invalid course ID $course_id", 3, __DIR__ . '/error_log.txt');
                } else {
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, "http://localhost:8001/courses/$course_id");
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    $response = curl_exec($ch);
                    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $curl_error = curl_error($ch);
                    curl_close($ch);

                    error_log("Delete API completed in: " . (microtime(true) - $post_time) . " seconds", 3, __DIR__ . '/error_log.txt');

                    if ($curl_error) {
                        $error = 'Delete API request failed: ' . htmlspecialchars($curl_error);
                        error_log("Delete API error: $curl_error", 3, __DIR__ . '/error_log.txt');
                    } elseif ($http_code !== 204) {
                        $error = 'Delete API request failed with HTTP code: ' . $http_code;
                        error_log("Delete API failed with HTTP code: $http_code, response: $response", 3, __DIR__ . '/error_log.txt');
                    } else {
                        $success = 'Course deleted successfully.';
                        unset($_SESSION[$cache_key]); // Clear cache
                        error_log("Delete course successful: course_id=$course_id", 3, __DIR__ . '/error_log.txt');
                    }
                }
            }
        } catch (Exception $e) {
            $error = 'Operation error: ' . htmlspecialchars($e->getMessage());
            error_log("Course operation error: " . $e->getMessage(), 3, __DIR__ . '/error_log.txt');
        }
    }

    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        try {
            echo json_encode(['success' => $success, 'error' => $error], JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            error_log("JSON encode error: " . $e->getMessage(), 3, __DIR__ . '/error_log.txt');
            echo json_encode(['error' => 'Failed to process request.']);
        }
        ob_end_flush();
        exit;
    } else {
        header("Location: manage_courses.php#manage-courses");
        ob_end_flush();
        exit;
    }
}

error_log("Page processing completed in: " . (microtime(true) - $start_time) . " seconds", 3, __DIR__ . '/error_log.txt');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Courses</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
<section id="manage-courses" class="section">
  <div class="container">
    <h2 class="mb-4">Manage Courses</h2>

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

    <div class="mb-3 d-flex justify-content-end">
      <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#addCourseModal" aria-label="Add new course">
        <i class="fas fa-plus me-2"></i>Add Course
      </button>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
          <table id="coursesTable" class="table table-hover">
            <thead>
              <tr>
                <th>Course ID</th>
                <th>Title</th>
                <th>Subject</th>
                <th>Level</th>
                <th>Duration</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($courses as $course): ?>
                <tr data-course-id="<?php echo htmlspecialchars($course['course_id']); ?>">
                  <td><?php echo htmlspecialchars($course['course_id']); ?></td>
                  <td><?php echo htmlspecialchars($course['course_title'] ?? 'N/A'); ?></td>
                  <td><?php echo htmlspecialchars($course['subject'] ?? 'N/A'); ?></td>
                  <td><?php echo htmlspecialchars($course['level'] ?? 'N/A'); ?></td>
                  <td><?php echo htmlspecialchars($course['content_duration'] ?? 'N/A'); ?></td>
                  <td>
                    <button class="btn btn-sm btn-outline-warning me-2 edit-course-btn" 
                            data-bs-toggle="modal" 
                            data-bs-target="#editCourseModal" 
                            data-course-id="<?php echo htmlspecialchars($course['course_id']); ?>"
                            data-course-title="<?php echo htmlspecialchars($course['course_title'] ?? ''); ?>"
                            data-description="<?php echo htmlspecialchars($course['description'] ?? ''); ?>"
                            data-subject="<?php echo htmlspecialchars($course['subject'] ?? ''); ?>"
                            data-level="<?php echo htmlspecialchars($course['level'] ?? ''); ?>"
                            data-content-duration="<?php echo htmlspecialchars($course['content_duration'] ?? ''); ?>"
                            data-url="<?php echo htmlspecialchars($course['url'] ?? ''); ?>"
                            data-price="<?php echo htmlspecialchars($course['price'] ?? ''); ?>"
                            data-num-subscribers="<?php echo htmlspecialchars($course['num_subscribers'] ?? ''); ?>"
                            aria-label="Edit course <?php echo htmlspecialchars($course['course_title'] ?? 'Course'); ?>">
                      <i class="fas fa-pencil-alt"></i>
                    </button>
                    <form action="manage_courses.php#manage-courses" method="post" style="display:inline;" class="delete-form" data-course-id="<?php echo $course['course_id']; ?>">
                      <input type="hidden" name="action" value="delete_course">
                      <input type="hidden" name="course_id" value="<?php echo $course['course_id']; ?>">
                      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger" 
                              aria-label="Delete course <?php echo htmlspecialchars($course['course_title'] ?? 'Course'); ?>">
                        <i class="fas fa-trash-alt"></i>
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

    <!-- Add Course Modal -->
    <div class="modal fade" id="addCourseModal" tabindex="-1" aria-labelledby="addCourseModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="addCourseModalLabel">Add New Course</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="addCourseForm" action="manage_courses.php#manage-courses" method="post">
              <input type="hidden" name="action" value="create_course">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
              <div class="mb-3">
                <label for="course_id" class="form-label">Course ID *</label>
                <input type="number" name="course_id" id="course_id" class="form-control" required aria-required="true">
              </div>
              <div class="mb-3">
                <label for="course_title" class="form-label">Course Title *</label>
                <input type="text" name="course_title" id="course_title" class="form-control" required aria-required="true">
              </div>
              <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea name="description" id="description" class="form-control"></textarea>
              </div>
              <div class="mb-3">
                <label for="subject" class="form-label">Subject</label>
                <input type="text" name="subject" id="subject" class="form-control">
              </div>
              <div class="mb-3">
                <label for="level" class="form-label">Level</label>
                <select name="level" id="level" class="form-control" aria-label="Select level">
                  <option value="">Select Level (Optional)</option>
                  <option value="Beginner">Beginner</option>
                  <option value="Intermediate">Intermediate</option>
                  <option value="Advanced">Advanced</option>
                  <option value="All Levels">All Levels</option>
                </select>
              </div>
              <div class="mb-3">
                <label for="content_duration" class="form-label">Duration</label>
                <input type="text" name="content_duration" id="content_duration" class="form-control" placeholder="e.g., 1.5 hours">
              </div>
              <div class="mb-3">
                <label for="url" class="form-label">URL</label>
                <input type="url" name="url" id="url" class="form-control" placeholder="e.g., https://example.com">
              </div>
              <div class="mb-3">
                <label for="price" class="form-label">Price</label>
                <input type="number" name="price" id="price" class="form-control" step="0.01" placeholder="e.g., 200">
              </div>
              <div class="mb-3">
                <label for="num_subscribers" class="form-label">Number of Subscribers</label>
                <input type="number" name="num_subscribers" id="num_subscribers" class="form-control" placeholder="e.g., 2147">
              </div>
              <button type="submit" class="btn btn-primary">Add Course</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Edit Course Modal (Single Modal) -->
    <div class="modal fade" id="editCourseModal" tabindex="-1" aria-labelledby="editCourseModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editCourseModalLabel">Edit Course</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="editCourseForm" action="manage_courses.php#manage-courses" method="post">
              <input type="hidden" name="action" value="update_course">
              <input type="hidden" name="course_id" id="edit_course_id">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
              <div class="mb-3">
                <label for="edit_course_title" class="form-label">Course Title *</label>
                <input type="text" name="course_title" id="edit_course_title" class="form-control" required aria-required="true">
              </div>
              <div class="mb-3">
                <label for="edit_description" class="form-label">Description</label>
                <textarea name="description" id="edit_description" class="form-control"></textarea>
              </div>
              <div class="mb-3">
                <label for="edit_subject" class="form-label">Subject</label>
                <input type="text" name="subject" id="edit_subject" class="form-control">
              </div>
              <div class="mb-3">
                <label for="edit_level" class="form-label">Level</label>
                <select name="level" id="edit_level" class="form-control" aria-label="Select level">
                  <option value="">Select Level (Optional)</option>
                  <option value="Beginner">Beginner</option>
                  <option value="Intermediate">Intermediate</option>
                  <option value="Advanced">Advanced</option>
                  <option value="All Levels">All Levels</option>
                </select>
              </div>
              <div class="mb-3">
                <label for="edit_content_duration" class="form-label">Duration</label>
                <input type="text" name="content_duration" id="edit_content_duration" class="form-control">
              </div>
              <div class="mb-3">
                <label for="edit_url" class="form-label">URL</label>
                <input type="url" name="url" id="edit_url" class="form-control">
              </div>
              <div class="mb-3">
                <label for="edit_price" class="form-label">Price</label>
                <input type="number" name="price" id="edit_price" class="form-control" step="0.01">
              </div>
              <div class="mb-3">
                <label for="edit_num_subscribers" class="form-label">Number of Subscribers</label>
                <input type="number" name="num_subscribers" id="edit_num_subscribers" class="form-control">
              </div>
              <button type="submit" class="btn btn-primary">Save Changes</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    console.time('DataTableInit');
    // Initialize DataTables with search bar
    const table = $('#coursesTable').DataTable({
        paging: true,
        searching: true,
        ordering: true,
        info: true,
        pageLength: 10,
        language: {
            search: "Search all columns:"
        }
    });
    console.timeEnd('DataTableInit');

    // Add Course Form Submission
    $('#addCourseForm').on('submit', function(e) {
        e.preventDefault();
        console.time('AddCourseSubmit');
        const courseId = $('#course_id').val();
        const title = $('#course_title').val();
        if (!courseId || !title) {
            showToast('errorToast', 'Please fill in all required fields (Course ID, Title).');
            console.timeEnd('AddCourseSubmit');
            return;
        }
        const formData = $(this).serialize();
        console.log('Add course form data:', formData);
        $.ajax({
            url: 'manage_courses.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                console.log('Add course response:', response);
                if (response.error) {
                    showToast('errorToast', response.error);
                } else {
                    showToast('successToast', response.success || 'Course added successfully.');
                    $('#addCourseModal').modal('hide');
                    location.reload();
                    $('#addCourseForm')[0].reset();
                }
                console.timeEnd('AddCourseSubmit');
            },
            error: function(xhr, status, error) {
                console.log('Add course AJAX error:', { status: status, error: error, responseText: xhr.responseText });
                showToast('errorToast', 'Error: ' + (xhr.responseJSON?.error || 'Request failed.'));
                console.timeEnd('AddCourseSubmit');
            }
        });
    });

    // Edit Course Form Submission
    $('#editCourseForm').on('submit', function(e) {
        e.preventDefault();
        console.time('EditCourseSubmit');
        const title = $('#edit_course_title').val();
        const courseId = $('#edit_course_id').val();
        if (!title) {
            showToast('errorToast', 'Please fill in the required field (Title).');
            console.timeEnd('EditCourseSubmit');
            return;
        }
        const formData = $(this).serialize();
        console.log('Edit course form data:', formData);
        $.ajax({
            url: 'manage_courses.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                console.log('Edit course response:', response);
                if (response.error) {
                    showToast('errorToast', response.error);
                } else {
                    showToast('successToast', response.success || 'Course updated successfully.');
                    $('#editCourseModal').modal('hide');
                    location.reload();
                }
                console.timeEnd('EditCourseSubmit');
            },
            error: function(xhr, status, error) {
                console.log('Edit course AJAX error:', { status: status, error: error, responseText: xhr.responseText });
                showToast('errorToast', 'Error: ' + (xhr.responseJSON?.error || 'Request failed.'));
                console.timeEnd('EditCourseSubmit');
            }
        });
    });

    // Delete Course Form Submission
    $(document).on('submit', '.delete-form', function(e) {
        e.preventDefault();
        console.time('DeleteCourseSubmit');
        const courseId = $(this).data('course-id');
        console.log('Delete course form submitted for course ID:', courseId);
        if (!confirm('Are you sure you want to delete this course?')) {
            console.timeEnd('DeleteCourseSubmit');
            return;
        }
        const formData = $(this).serialize();
        console.log('Delete course form data:', formData);
        $.ajax({
            url: 'manage_courses.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                console.log('Delete course response:', response);
                if (response.error) {
                    showToast('errorToast', response.error);
                } else {
                    showToast('successToast', response.success || 'Course deleted successfully.');
                    location.reload();
                }
                console.timeEnd('DeleteCourseSubmit');
            },
            error: function(xhr, status, error) {
                console.log('Delete course AJAX error:', { status: status, error: error, responseText: xhr.responseText });
                showToast('errorToast', 'Error: ' + (xhr.responseJSON?.error || 'Request failed.'));
                console.timeEnd('DeleteCourseSubmit');
            }
        });
    });

    // Edit Button Click - Populate Single Modal
    $(document).on('click', '.edit-course-btn', function() {
        console.time('EditButtonClick');
        const courseId = $(this).data('course-id');
        console.log('Edit button clicked for course ID:', courseId);
        $('#edit_course_id').val($(this).data('course-id'));
        $('#edit_course_title').val($(this).data('course-title'));
        $('#edit_description').val($(this).data('description'));
        $('#edit_subject').val($(this).data('subject'));
        $('#edit_level').val($(this).data('level'));
        $('#edit_content_duration').val($(this).data('content-duration'));
        $('#edit_url').val($(this).data('url'));
        $('#edit_price').val($(this).data('price'));
        $('#edit_num_subscribers').val($(this).data('num-subscribers'));
        $('#editCourseModal').modal('show');
        console.timeEnd('EditButtonClick');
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