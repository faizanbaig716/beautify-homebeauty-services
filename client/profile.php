<?php
include '../config/database.php';
include '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

if(!$auth->isLoggedIn() || $auth->isAdmin()) {
    header("Location: ../login.php");
    exit;
}

$client_id = $_SESSION['user_id'];
 $user_info = $auth->getUserInfo();

$message = '';
$message_type = '';

// Handle profile update
if($_POST && isset($_POST['update_profile'])) {
    $full_name = $_POST['full_name'];
    $contact_number = $_POST['contact_number'];
    $address = $_POST['address'];
    $email = $_POST['email'];
    
    $query = "UPDATE users SET full_name = :full_name, contact_number = :contact_number, 
              address = :address, email = :email WHERE id = :id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":full_name", $full_name);
    $stmt->bindParam(":contact_number", $contact_number);
    $stmt->bindParam(":address", $address);
    $stmt->bindParam(":email", $email);
    $stmt->bindParam(":id", $client_id);
    
    if($stmt->execute()) {
        $message = "Profile updated successfully!";
        $message_type = 'success';
        // Update session
        $_SESSION['full_name'] = $full_name;
        $user_info = $auth->getUserInfo(); // Refresh user info
    } else {
        $message = "Error updating profile.";
        $message_type = 'error';
    }
}

// Handle password change
if($_POST && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    if(!password_verify($current_password, $user_info['password'])) {
        $message = "Current password is incorrect.";
        $message_type = 'error';
    } elseif($new_password !== $confirm_password) {
        $message = "New passwords do not match.";
        $message_type = 'error';
    } elseif(strlen($new_password) < 6) {
        $message = "New password must be at least 6 characters long.";
        $message_type = 'error';
    } else {
        $password_hash = password_hash($new_password, PASSWORD_BCRYPT);
        $query = "UPDATE users SET password = :password WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":password", $password_hash);
        $stmt->bindParam(":id", $client_id);
        
        if($stmt->execute()) {
            $message = "Password changed successfully!";
            $message_type = 'success';
        } else {
            $message = "Error changing password.";
            $message_type = 'error';
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="container mt-4">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <!-- Page Header -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="h3 mb-1">My Profile</h1>
                            <p class="text-muted">Manage your personal information and account settings</p>
                        </div>
                        <a href="dashboard.php" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>

            <?php if($message): ?>
                <div class="alert alert-<?php echo $message_type == 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                    <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Profile Information Card -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-user me-2"></i>Personal Information</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="update_profile" value="1">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" name="full_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_info['full_name']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Date of Birth</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo date('M j, Y', strtotime($user_info['dob'])); ?>" readonly>
                                    <small class="form-text text-muted">Date of birth cannot be changed</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">CNIC Number</label>
                                    <input type="text" class="form-control" value="<?php echo $user_info['cnic']; ?>" readonly>
                                    <small class="form-text text-muted">CNIC cannot be changed</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Contact Number *</label>
                                    <input type="text" name="contact_number" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_info['contact_number']); ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email Address *</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($user_info['email']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Complete Address *</label>
                            <textarea name="address" class="form-control" rows="3" required><?php echo htmlspecialchars($user_info['address']); ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Username</label>
                                    <input type="text" class="form-control" value="<?php echo $user_info['username']; ?>" readonly>
                                    <small class="form-text text-muted">Username cannot be changed</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Member Since</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo date('M j, Y', strtotime($user_info['created_at'])); ?>" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Change Password Card -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-lock me-2"></i>Change Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="change_password" value="1">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Current Password *</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">New Password *</label>
                                    <input type="password" name="new_password" class="form-control" minlength="6" required>
                                    <small class="form-text text-muted">Minimum 6 characters</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Confirm New Password *</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        <div class="text-end">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-key me-2"></i>Change Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Account Statistics -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Account Statistics</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <?php
                        // Get user statistics
                        $total_appointments = $db->prepare("SELECT COUNT(*) FROM appointments WHERE client_id = :client_id");
                        $total_appointments->bindParam(":client_id", $client_id);
                        $total_appointments->execute();
                        $total_appointments_count = $total_appointments->fetchColumn();

                        $completed_appointments = $db->prepare("SELECT COUNT(*) FROM appointments WHERE client_id = :client_id AND status = 'completed'");
                        $completed_appointments->bindParam(":client_id", $client_id);
                        $completed_appointments->execute();
                        $completed_appointments_count = $completed_appointments->fetchColumn();

                        $total_spent = $db->prepare("SELECT SUM(s.price) FROM appointments a JOIN services s ON a.service_id = s.id WHERE a.client_id = :client_id AND a.status = 'completed'");
                        $total_spent->bindParam(":client_id", $client_id);
                        $total_spent->execute();
                        $total_spent_amount = $total_spent->fetchColumn();
                        ?>
                        <div class="col-md-4 mb-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body py-3">
                                    <h4><?php echo $total_appointments_count; ?></h4>
                                    <small>Total Appointments</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card bg-success text-white">
                                <div class="card-body py-3">
                                    <h4><?php echo $completed_appointments_count; ?></h4>
                                    <small>Completed Services</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card bg-info text-white">
                                <div class="card-body py-3">
                                    <h4>Rs. <?php echo number_format($total_spent_amount ?: 0, 2); ?></h4>
                                    <small>Total Spent</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>