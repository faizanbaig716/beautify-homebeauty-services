<?php
// client/dashboard.php

// safe session start (avoid "session already started" warnings)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// includes (adjust paths if your structure differs)
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// init
$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// only non-admin logged-in clients allowed
if (!$auth->isLoggedIn() || $auth->isAdmin()) {
    header("Location: ../login.php");
    exit;
}

// Determine client id from session reliably (supports various session shapes)
$client_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? $_SESSION['user']['id'] ?? null;
if (!$client_id) {
    // not logged properly — redirect
    header("Location: ../login.php");
    exit;
}

// =======================
// Handle appointment cancellation (POST)
// =======================
$success = $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_appointment'])) {
    $appointment_id = (int) ($_POST['appointment_id'] ?? 0);

    if ($appointment_id > 0) {
        // verify appointment belongs to this client
        $check_query = "SELECT created_at FROM appointments WHERE id = :appointment_id AND client_id = :client_id LIMIT 1";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':appointment_id', $appointment_id, PDO::PARAM_INT);
        $check_stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
        $check_stmt->execute();
        $appointment_data = $check_stmt->fetch(PDO::FETCH_ASSOC);

        if ($appointment_data) {
            $created_time = strtotime($appointment_data['created_at']);
            $current_time = time();
            $time_diff_minutes = ($current_time - $created_time) / 60;

            if ($time_diff_minutes <= 5) {
                // safe delete (could change to update status = 'cancelled' depending on app rules)
                $cancel_query = "DELETE FROM appointments WHERE id = :appointment_id AND client_id = :client_id";
                $cancel_stmt = $db->prepare($cancel_query);
                $cancel_stmt->bindParam(':appointment_id', $appointment_id, PDO::PARAM_INT);
                $cancel_stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

                if ($cancel_stmt->execute()) {
                    $success = "Appointment cancelled successfully!";
                    // refresh appointments after cancel
                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error = "Failed to cancel the appointment. Please try again.";
                }
            } else {
                $error = "Appointment can only be cancelled within 5 minutes of booking.";
            }
        } else {
            $error = "Appointment not found or does not belong to you.";
        }
    } else {
        $error = "Invalid appointment selected.";
    }
}

// =======================
// Fetch client appointments & stats
// =======================

// We select s.image (or s.image_path) and s.price AS service_price to be consistent
$appointments_query = "
    SELECT a.*, s.name AS service_name, 
           COALESCE(s.image, s.image_path, '') AS service_image,
           s.price AS service_price
    FROM appointments a
    JOIN services s ON a.service_id = s.id
    WHERE a.client_id = :client_id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
";
$stmt = $db->prepare($appointments_query);
$stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$total_appointments_stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE client_id = :client_id");
$total_appointments_stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
$total_appointments_stmt->execute();
$total_appointments_count = (int) $total_appointments_stmt->fetchColumn();

$completed_appointments_stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE client_id = :client_id AND status = 'completed'");
$completed_appointments_stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
$completed_appointments_stmt->execute();
$completed_appointments_count = (int) $completed_appointments_stmt->fetchColumn();

$total_spent_stmt = $db->prepare("
    SELECT COALESCE(SUM(s.price), 0) 
    FROM appointments a 
    JOIN services s ON a.service_id = s.id 
    WHERE a.client_id = :client_id AND a.status = 'completed'
");
$total_spent_stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
$total_spent_stmt->execute();
$total_spent_amount = (float) $total_spent_stmt->fetchColumn();

// include header (should not start session again)
include __DIR__ . '/../includes/header.php';
?>

<div class="container mt-4">
    <!-- Welcome -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card text-white" style="background: linear-gradient(90deg,#6a11cb,#2575fc);">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="card-title">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['user']['full_name'] ?? 'Client'); ?>!</h2>
                            <p class="card-text">Manage your beauty appointments and discover new services.</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <a href="../services.php" class="btn btn-light btn-lg">
                                <i class="fas fa-plus me-2"></i>Book New Service
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Messages -->
    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-uppercase text-muted">Total Appointments</h6>
                    <h3><?php echo $total_appointments_count; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-uppercase text-muted">Completed Services</h6>
                    <h3><?php echo $completed_appointments_count; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-uppercase text-muted">Total Spent</h6>
                    <h3>Rs. <?php echo number_format($total_spent_amount ?: 0, 2); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card p-3">
                <div class="row text-center">
                    <div class="col-md-3 mb-3">
                        <a href="../services.php" class="btn btn-outline-primary w-100 py-3">
                            <i class="fas fa-spa fa-2x mb-2"></i><br>Book Service
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="my_appointments.php" class="btn btn-outline-success w-100 py-3">
                            <i class="fas fa-calendar-alt fa-2x mb-2"></i><br>My Appointments
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="profile.php" class="btn btn-outline-info w-100 py-3">
                            <i class="fas fa-user fa-2x mb-2"></i><br>My Profile
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="booking_history.php" class="btn btn-outline-warning w-100 py-3">
                            <i class="fas fa-history fa-2x mb-2"></i><br>Booking History
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Appointments -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Recent Appointments</h5>
                    <a href="my_appointments.php" class="btn btn-primary btn-sm"><i class="fas fa-list me-1"></i>View All</a>
                </div>

                <div class="card-body">
                    <?php if (!empty($appointments)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Service</th>
                                        <th>Date & Time</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $recent_appointments = array_slice($appointments, 0, 5);
                                    foreach ($recent_appointments as $appointment):
                                        // image resolution: check likely locations and fallback
                                        $defaultImage = '../assets/images/default-service.jpg';
                                        $imgFromDb = trim($appointment['service_image'] ?? '');
                                        $imageSrc = $defaultImage;

                                        if ($imgFromDb !== '') {
                                            $candidates = [
                                                __DIR__ . '/../' . ltrim($imgFromDb, '/'),            // relative from project root if stored like "uploads/..."
                                                __DIR__ . '/../uploads/' . basename($imgFromDb),      // uploads folder
                                                __DIR__ . '/../assets/uploads/services/' . basename($imgFromDb), // asset uploads
                                                $imgFromDb, // maybe absolute or full URL
                                            ];

                                            // if imgFromDb is a URL, use it (no file_exists)
                                            if (filter_var($imgFromDb, FILTER_VALIDATE_URL)) {
                                                $imageSrc = $imgFromDb;
                                            } else {
                                                foreach ($candidates as $candidate) {
                                                    if (filter_var($candidate, FILTER_VALIDATE_URL)) {
                                                        $imageSrc = $candidate;
                                                        break;
                                                    }
                                                    if (file_exists($candidate)) {
                                                        // convert filesystem path to web path
                                                        // candidate like __DIR__ . '/../uploads/xxx' -> web path '../uploads/xxx'
                                                        $imageSrc = str_replace(realpath(__DIR__ . '/..'), '', realpath($candidate));
                                                        // Ensure relative leading slash is removed and prefix ../
                                                        $imageSrc = ltrim($imageSrc, DIRECTORY_SEPARATOR);
                                                        $imageSrc = '../' . $imageSrc;
                                                        break;
                                                    }
                                                }
                                            }
                                        }
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo htmlspecialchars($imageSrc); ?>"
                                                    alt="<?php echo htmlspecialchars($appointment['service_name']); ?>"
                                                    class="rounded me-3" width="50" height="50" style="object-fit: cover;">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($appointment['service_name']); ?></strong><br>
                                                    <small class="text-muted">Booked: <?php echo htmlspecialchars(date('M j, Y', strtotime($appointment['created_at']))); ?></small>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars(date('M j, Y', strtotime($appointment['appointment_date']))); ?>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars(date('g:i A', strtotime($appointment['appointment_time']))); ?></small>
                                        </td>

                                        <td>
                                            <strong class="text-primary">Rs. <?php echo number_format($appointment['service_price'] ?? $appointment['price'] ?? 0, 2); ?></strong>
                                        </td>

                                        <td>
                                            <?php
                                            $status = strtolower($appointment['status'] ?? '');
                                            switch ($status) {
                                                case 'pending': $badge = 'warning'; break;
                                                case 'confirmed': $badge = 'info'; break;
                                                case 'completed': $badge = 'success'; break;
                                                case 'cancelled': $badge = 'danger'; break;
                                                default: $badge = 'secondary'; break;
                                            }
                                            ?>
                                            <span class="badge bg-<?php echo $badge; ?>"><?php echo ucfirst($status); ?></span>
                                        </td>

                                        <td>
                                            <span class="badge bg-light text-dark"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $appointment['payment_method'] ?? 'N/A'))); ?></span>
                                        </td>

                                        <td>
                                            <?php
                                            $created_time = strtotime($appointment['created_at']);
                                            $current_time = time();
                                            $time_diff_minutes = ($current_time - $created_time) / 60;
                                            if ($status === 'pending' && $time_diff_minutes <= 5): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="appointment_id" value="<?php echo (int)$appointment['id']; ?>">
                                                    <button type="submit" name="cancel_appointment" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to cancel this appointment?');">
                                                        <i class="fas fa-times me-1"></i>Cancel
                                                    </button>
                                                </form>
                                            <?php elseif ($status === 'pending'): ?>
                                                <span class="text-muted small">Cancellation expired</span>
                                            <?php endif; ?>

                                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#appointmentModal<?php echo (int)$appointment['id']; ?>">
                                                <i class="fas fa-eye me-1"></i>View
                                            </button>
                                        </td>
                                    </tr>

                                    <!-- Modal -->
                                    <div class="modal fade" id="appointmentModal<?php echo (int)$appointment['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Appointment Details</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h6>Service Information</h6>
                                                            <p><strong>Service:</strong> <?php echo htmlspecialchars($appointment['service_name']); ?></p>
                                                            <p><strong>Amount:</strong> Rs. <?php echo number_format($appointment['service_price'] ?? $appointment['price'] ?? 0, 2); ?></p>
                                                            <p><strong>Payment Method:</strong> <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $appointment['payment_method'] ?? 'N/A'))); ?></p>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6>Appointment Details</h6>
                                                            <p><strong>Date:</strong> <?php echo htmlspecialchars(date('F j, Y', strtotime($appointment['appointment_date']))); ?></p>
                                                            <p><strong>Time:</strong> <?php echo htmlspecialchars(date('g:i A', strtotime($appointment['appointment_time']))); ?></p>
                                                            <p><strong>Status:</strong> <span class="badge bg-<?php echo $badge; ?>"><?php echo ucfirst($status); ?></span></p>
                                                        </div>
                                                    </div>

                                                    <div class="row mt-3">
                                                        <div class="col-12">
                                                            <h6>Contact Information</h6>
                                                            <p><strong>Address:</strong> <?php echo htmlspecialchars($appointment['address'] ?? 'N/A'); ?></p>
                                                            <p><strong>Contact:</strong> <?php echo htmlspecialchars($appointment['contact_number'] ?? 'N/A'); ?></p>
                                                            <?php if (!empty($appointment['special_instructions'])): ?>
                                                                <p><strong>Special Instructions:</strong> <?php echo htmlspecialchars($appointment['special_instructions']); ?></p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; // end recent appointments ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: // no appointments ?>
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h4>No Appointments Yet</h4>
                            <p class="text-muted mb-4">You haven't booked any services yet. Discover our amazing beauty services!</p>
                            <a href="../services.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-spa me-2"></i>Explore Services
                            </a>
                        </div>
                    <?php endif; ?>
                </div> <!-- card-body -->
            </div> <!-- card -->
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
