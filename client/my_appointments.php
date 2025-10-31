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

// Handle filters
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query with filters
$query = "SELECT a.*, s.name as service_name, s.price, s.image_path 
          FROM appointments a 
          JOIN services s ON a.service_id = s.id 
          WHERE a.client_id = :client_id";

$params = [':client_id' => $client_id];

if ($filter !== 'all') {
    $query .= " AND a.status = :status";
    $params[':status'] = $filter;
}

if (!empty($search)) {
    $query .= " AND s.name LIKE :search";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle appointment cancellation
if(isset($_POST['cancel_appointment'])) {
    $appointment_id = $_POST['appointment_id'];
    
    // Check if appointment is within 5 minutes of booking
    $check_query = "SELECT created_at FROM appointments WHERE id = :appointment_id AND client_id = :client_id";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(":appointment_id", $appointment_id);
    $check_stmt->bindParam(":client_id", $client_id);
    $check_stmt->execute();
    $appointment_data = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if($appointment_data) {
        $created_time = strtotime($appointment_data['created_at']);
        $current_time = time();
        $time_diff = ($current_time - $created_time) / 60;
        
        if($time_diff <= 5) {
            $cancel_query = "DELETE FROM appointments WHERE id = :appointment_id";
            $cancel_stmt = $db->prepare($cancel_query);
            $cancel_stmt->bindParam(":appointment_id", $appointment_id);
            if($cancel_stmt->execute()) {
                $success = "Appointment cancelled successfully!";
                header("Location: my_appointments.php");
                exit;
            }
        } else {
            $error = "Appointment can only be cancelled within 5 minutes of booking.";
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="container mt-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-1">My Appointments</h1>
                    <p class="text-muted">Manage and view all your beauty service appointments</p>
                </div>
                <a href="../services.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Book New Service
                </a>
            </div>
        </div>
    </div>

    <?php if(isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filters and Search -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <input type="text" name="search" class="form-control" placeholder="Search by service name..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-4">
                    <select name="filter" class="form-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>All Appointments</option>
                        <option value="pending" <?php echo $filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="completed" <?php echo $filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Search</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Appointments List -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-list me-2"></i>
                Appointments (<?php echo count($appointments); ?>)
            </h5>
        </div>
        <div class="card-body">
            <?php if(count($appointments) > 0): ?>
                <div class="row">
                    <?php foreach($appointments as $appointment): ?>
                    <div class="col-lg-6 mb-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-3">
                                        <img src="<?php echo $appointment['image_path'] ?: '../assets/images/default-service.jpg'; ?>" 
                                             alt="<?php echo $appointment['service_name']; ?>" 
                                             class="img-fluid rounded" style="height: 80px; object-fit: cover;">
                                    </div>
                                    <div class="col-9">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0"><?php echo $appointment['service_name']; ?></h6>
                                            <span class="badge bg-<?php 
                                                switch($appointment['status']) {
                                                    case 'pending': echo 'warning'; break;
                                                    case 'confirmed': echo 'info'; break;
                                                    case 'completed': echo 'success'; break;
                                                    case 'cancelled': echo 'danger'; break;
                                                    default: echo 'secondary';
                                                }
                                            ?>"><?php echo ucfirst($appointment['status']); ?></span>
                                        </div>
                                        
                                        <div class="row text-sm mb-2">
                                            <div class="col-6">
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?>
                                                </small>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                        
                                        <div class="row text-sm mb-3">
                                            <div class="col-6">
                                                <small class="text-muted">
                                                    <i class="fas fa-dollar-sign me-1"></i>
                                                    Rs. <?php echo number_format($appointment['price'], 2); ?>
                                                </small>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">
                                                    <i class="fas fa-credit-card me-1"></i>
                                                    <?php echo ucfirst(str_replace('_', ' ', $appointment['payment_method'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between">
                                            <button type="button" class="btn btn-outline-primary btn-sm" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#appointmentModal<?php echo $appointment['id']; ?>">
                                                <i class="fas fa-eye me-1"></i>Details
                                            </button>
                                            
                                            <?php 
                                            $created_time = strtotime($appointment['created_at']);
                                            $current_time = time();
                                            $time_diff = ($current_time - $created_time) / 60;
                                            
                                            if($appointment['status'] == 'pending' && $time_diff <= 5): 
                                            ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                <button type="submit" name="cancel_appointment" class="btn btn-danger btn-sm" 
                                                        onclick="return confirm('Are you sure you want to cancel this appointment?')">
                                                    <i class="fas fa-times me-1"></i>Cancel
                                                </button>
                                            </form>
                                            <?php elseif($appointment['status'] == 'pending'): ?>
                                                <span class="text-muted small align-self-center">Cancellation expired</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Appointment Details Modal -->
                    <div class="modal fade" id="appointmentModal<?php echo $appointment['id']; ?>" tabindex="-1">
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
                                            <p><strong>Service:</strong> <?php echo $appointment['service_name']; ?></p>
                                            <p><strong>Amount:</strong> Rs. <?php echo number_format($appointment['price'], 2); ?></p>
                                            <p><strong>Payment Method:</strong> <?php echo ucfirst(str_replace('_', ' ', $appointment['payment_method'])); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Appointment Details</h6>
                                            <p><strong>Date:</strong> <?php echo date('F j, Y', strtotime($appointment['appointment_date'])); ?></p>
                                            <p><strong>Time:</strong> <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></p>
                                            <p><strong>Status:</strong> 
                                                <span class="badge bg-<?php 
                                                    switch($appointment['status']) {
                                                        case 'pending': echo 'warning'; break;
                                                        case 'confirmed': echo 'info'; break;
                                                        case 'completed': echo 'success'; break;
                                                        case 'cancelled': echo 'danger'; break;
                                                        default: echo 'secondary';
                                                    }
                                                ?>"><?php echo ucfirst($appointment['status']); ?></span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-12">
                                            <h6>Contact Information</h6>
                                            <p><strong>Address:</strong> <?php echo nl2br($appointment['address']); ?></p>
                                            <p><strong>Contact:</strong> <?php echo $appointment['contact_number']; ?></p>
                                            <?php if(!empty($appointment['special_instructions'])): ?>
                                                <p><strong>Special Instructions:</strong> <?php echo nl2br($appointment['special_instructions']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-12">
                                            <h6>Booking Information</h6>
                                            <p><strong>Booked On:</strong> <?php echo date('M j, Y g:i A', strtotime($appointment['created_at'])); ?></p>
                                            <?php if($appointment['status'] == 'completed'): ?>
                                                <p><strong>Completed On:</strong> <?php echo date('M j, Y g:i A', strtotime($appointment['updated_at'])); ?></p>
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
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <h4>No Appointments Found</h4>
                    <p class="text-muted mb-4">
                        <?php if($filter !== 'all' || !empty($search)): ?>
                            Try adjusting your search criteria or 
                        <?php endif; ?>
                        Book your first beauty service!
                    </p>
                    <a href="../services.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-spa me-2"></i>Explore Services
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>