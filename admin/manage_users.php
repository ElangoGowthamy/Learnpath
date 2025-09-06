<?php
// session_start();
ob_start();

require_once __DIR__ . '/../db_connect.php';

// Log the requested URL for debugging
error_log("Requested URL: " . $_SERVER['REQUEST_URI'], 3, __DIR__ . '/../error_log.txt');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    error_log("Unauthorized access to manage_users.php: user_id=" . ($_SESSION['user_id'] ?? 'none'), 3, __DIR__ . '/../error_log.txt');
    header("Location: ../auth/login.php?redirect=" . urlencode("admin.php?tab=manage_users"));
    ob_end_flush();
    exit;
}

// Handle Add/Edit/Delete User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;
    $profile_photo = $_FILES['profile_photo']['name'] ?? '';
    $dob = $_POST['dob'] ? $_POST['dob'] : null;
    $gender = $_POST['gender'] ?? null;
    $address = $_POST['address'] ?? null;
    $phone_number = $_POST['phone_number'] ?? null;

    // Handle file upload for profile photo
    if ($profile_photo) {
        $target_dir = "assets/img/profiles/";
        $target_file = $target_dir . basename($profile_photo);
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        if (!move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target_file)) {
            $error = "Failed to upload profile photo.";
            $profile_photo = 'default.jpg';
        }
    } else {
        $profile_photo = 'default.jpg';
    }

    try {
        if ($action === 'add') {
            if (empty($name) || empty($email) || empty($password)) {
                $error = "Name, email, and password are required.";
            } else {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = "Email already exists.";
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, is_admin, profile_photo, dob, gender, address, phone_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $email, $hashed_password, $is_admin, $profile_photo, $dob, $gender, $address, $phone_number]);
                    error_log("User added: email=$email", 3, __DIR__ . '/../error_log.txt');
                    header("Location: admin.php?tab=manage_users");
                    ob_end_flush();
                    exit;
                }
            }
        } elseif ($action === 'edit' && isset($_POST['user_id'])) {
            $user_id = (int)$_POST['user_id'];
            if (empty($name) || empty($email) || empty($password)) {
                $error = "Name, email, and password are required.";
            } else {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $user_id]);
                if ($stmt->fetch()) {
                    $error = "Email already exists.";
                } else {
                    $update_query = "UPDATE users SET name = ?, email = ?, password = ?, is_admin = ?, profile_photo = ?, dob = ?, gender = ?, address = ?, phone_number = ?";
                    $params = [$name, $email, password_hash($password, PASSWORD_DEFAULT), $is_admin, $profile_photo, $dob, $gender, $address, $phone_number];
                    $update_query .= " WHERE id = ?";
                    $params[] = $user_id;
                    $stmt = $pdo->prepare($update_query);
                    $stmt->execute($params);
                    error_log("User updated: id=$user_id, email=$email", 3, __DIR__ . '/../error_log.txt');
                    header("Location:admin.php?tab=manage_users");
                    ob_end_flush();
                    exit;
                }
            }
        } elseif ($action === 'delete' && isset($_POST['user_id'])) {
            $user_id = (int)$_POST['user_id'];
            if ($user_id === (int)$_SESSION['user_id']) {
                $error = "Cannot delete your own account.";
            } else {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                error_log("User deleted: id=$user_id", 3, __DIR__ . '/../error_log.txt');
                header("Location: admin.php?tab=manage_users");
                ob_end_flush();
                exit;
            }
        }
    } catch (PDOException $e) {
        $error = "Database error: " . htmlspecialchars($e->getMessage());
        error_log("Manage users error: " . $e->getMessage(), 3, __DIR__ . '/../error_log.txt');
    }
}

// Fetch users
try {
    $stmt = $pdo->query("SELECT id, name, email, is_admin, profile_photo, dob, gender, address, phone_number FROM users ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Failed to fetch users: " . htmlspecialchars($e->getMessage());
    error_log("Fetch users error: " . $e->getMessage(), 3, __DIR__ . '/../error_log.txt');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Manage Users - LearnPath</title>
    <link href="assets/img/favicon.png" rel="icon">
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/main.css" rel="stylesheet">
</head>
<body>
    <!-- <header id="header" class="header d-flex align-items-center">
        <div class="container-fluid container-xl d-flex align-items-center justify-content-between">
            <a href="../index.php" class="logo d-flex align-items-center">
                <img src="../assets/img/logo.png" alt="LearnPath">
            </a>
            <nav id="navmenu" class="navmenu">
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="../about.php">About Us</a></li>
                    <li><a href="../courses.php">Courses</a></li>
                    <li><a href="../contact.php">Contact</a></li>
                    <li><a href="../profile.php">Profile</a></li>
                    <li><a href="" class="active">Manage Users</a></li>
                    <li><a href="../auth/logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header> -->

    <main class="main">
        <section id="manage-users" class="section">
            <div class="container">
                <h1 style = "color:black">Manage Users</h1>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars(urldecode($_GET['success'])); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addUserModal">Add User</button>
                <?php if (empty($users)): ?>
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        No users found.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Admin</th>
                                    <th>Profile Photo</th>
                                    <th>DOB</th>
                                    <th>Gender</th>
                                    <th>Address</th>
                                    <th>Phone Number</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['id']); ?></td>
                                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo $user['is_admin'] ? 'Yes' : 'No'; ?></td>
                                        <td>
                                            <?php echo $user['profile_photo'] ? 
                                                '<img src="assets/img/profiles/' . htmlspecialchars($user['profile_photo']) . '" width="50" alt="Profile">' : 
                                                '<img src="assets/img/profiles/default.jpg" width="50" alt="Default Profile">'; ?>
                                        </td>
                                        <td><?php echo $user['dob'] ? htmlspecialchars($user['dob']) : '-'; ?></td>
                                        <td><?php echo htmlspecialchars($user['gender'] ?? '-') ; ?></td>
                                        <td><?php echo htmlspecialchars($user['address'] ?? '-') ; ?></td>
                                        <td><?php echo htmlspecialchars($user['phone_number'] ?? '-') ; ?></td>
                                        <td>
                                            <a href="#" class="text-primary" data-bs-toggle="modal" data-bs-target="#editUserModal" 
                                               data-id="<?php echo $user['id']; ?>" 
                                               data-name="<?php echo htmlspecialchars($user['name']); ?>" 
                                               data-email="<?php echo htmlspecialchars($user['email']); ?>" 
                                               data-is_admin="<?php echo $user['is_admin']; ?>"
                                               data-profile_photo="<?php echo htmlspecialchars($user['profile_photo'] ?? 'default.jpg'); ?>"
                                               data-dob="<?php echo htmlspecialchars($user['dob'] ?? ''); ?>"
                                               data-gender="<?php echo htmlspecialchars($user['gender'] ?? ''); ?>"
                                               data-address="<?php echo htmlspecialchars($user['address'] ?? ''); ?>"
                                               data-phone_number="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="#" class="text-danger ms-2" data-bs-toggle="modal" data-bs-target="#deleteUserModal" 
                                               data-id="<?php echo $user['id']; ?>">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Add User Modal -->
        <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addUserModalLabel">Add New User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="post" enctype="multipart/form-data" action="admin.php?tab=manage_users" id="addUserForm">
                        <div class="modal-body">
                            <input type="hidden" name="action" value="add">
                            <div class="mb-3">
                                <label for="addName" class="form-label">Name</label>
                                <input type="text" class="form-control" id="addName" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label for="addEmail" class="form-label">Email</label>
                                <input type="email" class="form-control" id="addEmail" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="addPassword" class="form-label">Password</label>
                                <input type="password" class="form-control" id="addPassword" name="password" required>
                            </div>
                            <div class="mb-3">
                                <label for="addIsAdmin" class="form-label">Admin</label>
                                <input type="checkbox" id="addIsAdmin" name="is_admin">
                            </div>
                            <div class="mb-3">
                                <label for="addProfilePhoto" class="form-label">Profile Photo</label>
                                <input type="file" class="form-control" id="addProfilePhoto" name="profile_photo" accept="image/*">
                            </div>
                            <div class="mb-3">
                                <label for="addDob" class="form-label">Date of Birth</label>
                                <input type="date" class="form-control" id="addDob" name="dob">
                            </div>
                            <div class="mb-3">
                                <label for="addGender" class="form-label">Gender</label>
                                <select class="form-control" id="addGender" name="gender">
                                    <option value="">Select</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="addAddress" class="form-label">Address</label>
                                <input type="text" class="form-control" id="addAddress" name="address">
                            </div>
                            <div class="mb-3">
                                <label for="addPhoneNumber" class="form-label">Phone Number</label>
                                <input type="text" class="form-control" id="addPhoneNumber" name="phone_number">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Add User</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Edit User Modal -->
        <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="post" enctype="multipart/form-data" action="admin.php?tab=manage_users" id="editUserForm">
                        <div class="modal-body">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="user_id" id="editUserId">
                            <div class="mb-3">
                                <label for="editName" class="form-label">Name</label>
                                <input type="text" class="form-control" id="editName" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label for="editEmail" class="form-label">Email</label>
                                <input type="email" class="form-control" id="editEmail" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="editPassword" class="form-label">Password</label>
                                <input type="password" class="form-control" id="editPassword" name="password" required>
                            </div>
                            <div class="mb-3">
                                <label for="editIsAdmin" class="form-label">Admin</label>
                                <input type="checkbox" id="editIsAdmin" name="is_admin">
                            </div>
                            <div class="mb-3">
                                <label for="editProfilePhoto" class="form-label">Profile Photo</label>
                                <input type="file" class="form-control" id="editProfilePhoto" name="profile_photo" accept="image/*">
                                <small>Current: <span id="currentProfilePhoto"></span></small>
                            </div>
                            <div class="mb-3">
                                <label for="editDob" class="form-label">Date of Birth</label>
                                <input type="date" class="form-control" id="editDob" name="dob">
                            </div>
                            <div class="mb-3">
                                <label for="editGender" class="form-label">Gender</label>
                                <select class="form-control" id="editGender" name="gender">
                                    <option value="">Select</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="editAddress" class="form-label">Address</label>
                                <input type="text" class="form-control" id="editAddress" name="address">
                            </div>
                            <div class="mb-3">
                                <label for="editPhoneNumber" class="form-label">Phone Number</label>
                                <input type="text" class="form-control" id="editPhoneNumber" name="phone_number">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Delete User Modal -->
        <div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteUserModalLabel">Confirm Delete</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="post" action="admin.php?tab=manage_users" id="deleteUserForm">
                        <div class="modal-body">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" id="deleteUserId">
                            <p>Are you sure you want to delete this user? This action cannot be undone.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <!-- <footer id="footer" class="footer dark-background">
        <div class="copyright text-center">
            <div class="container">
                © Copyright <strong><span>LearnPath</span></strong>. All Rights Reserved
            </div>
        </div>
    </footer> -->

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // Populate Edit Modal
        const editModal = document.getElementById('editUserModal');
        editModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const name = button.getAttribute('data-name');
            const email = button.getAttribute('data-email');
            const isAdmin = button.getAttribute('data-is_admin') === '1';
            const profilePhoto = button.getAttribute('data-profile_photo') || 'default.jpg';
            const dob = button.getAttribute('data-dob') || '';
            const gender = button.getAttribute('data-gender') || '';
            const address = button.getAttribute('data-address') || '';
            const phoneNumber = button.getAttribute('data-phone_number') || '';

            editModal.querySelector('#editUserId').value = id;
            editModal.querySelector('#editName').value = name;
            editModal.querySelector('#editEmail').value = email;
            editModal.querySelector('#editIsAdmin').checked = isAdmin;
            editModal.querySelector('#currentProfilePhoto').textContent = profilePhoto;
            editModal.querySelector('#editDob').value = dob;
            editModal.querySelector('#editGender').value = gender;
            editModal.querySelector('#editAddress').value = address;
            editModal.querySelector('#editPhoneNumber').value = phoneNumber;
        });

        // Populate Delete Modal
        const deleteModal = document.getElementById('deleteUserModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            deleteModal.querySelector('#deleteUserId').value = id;
        });

        // Auto-hide alerts after 3 seconds
        document.addEventListener('DOMContentLoaded', function () {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.classList.remove('show');
                    alert.classList.add('fade');
                    setTimeout(() => alert.remove(), 150);
                }, 10);
            });
        });

        // Client-side form validation
        document.getElementById('addUserForm').addEventListener('submit', function (e) {
            const name = document.getElementById('addName').value.trim();
            const email = document.getElementById('addEmail').value.trim();
            const password = document.getElementById('addPassword').value.trim();
            if (!name || !email || !password) {
                e.preventDefault();
                alert('Name, email, and password are required.');
            }
        });

        document.getElementById('editUserForm').addEventListener('submit', function (e) {
            const name = document.getElementById('editName').value.trim();
            const email = document.getElementById('editEmail').value.trim();
            const password = document.getElementById('editPassword').value.trim();
            if (!name || !email || !password) {
                e.preventDefault();
                alert('Name, email, and password are required.');
            }
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>