<?php
include '../config/database.php';
include '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

if(!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../login.php");
    exit;
}

$message = '';
$message_type = '';

// Handle status update
if(isset($_POST['update_status'])) {
    $appointment_id = $_POST['appointment_id'];
    $status = $_POST['status'];
    
    $query = "UPDATE appointments SET status = :status WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":status", $status);
    $stmt->bindParam(":id", $appointment_id);
    
    if($stmt->execute()) {
        $message = "Appointment status updated successfully!";
        $message_type = 'success';
    } else {
        $message = "Error updating appointment status.";
        $message_type = 'error';
    }
}

// Handle appointment deletion
if(isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $delete_query = "DELETE FROM appointments WHERE id = :id";
    $delete_stmt = $db->prepare($delete_query);
    $delete_stmt->bindParam(":id", $delete_id);
    
    if($delete_stmt->execute()) {
        $message = "Appointment deleted successfully!";
        $message_type = 'success';
    } else {
        $message = "Error deleting appointment.";
        $message_type = 'error';
    }
}

// Build query with filters
$filter = $_GET['filter'] ?? '';
$search = $_GET['search'] ?? '';

$query = "SELECT a.*, s.name as service_name, s.price, u.full_name as client_name, u.contact_number as client_contact 
          FROM appointments a 
          JOIN services s ON a.service_id = s.id 
          JOIN users u ON a.client_id = u.id 
          WHERE 1=1";

$params = [];

if (!empty($filter)) {
    $query .= " AND a.status = :status";
    $params[':status'] = $filter;
}

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE :search OR s.name LIKE :search OR u.contact_number LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include '../includes/header.php'; ?>

<div class="container-fluid mt-4">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Appointments</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="?filter=" class="btn btn-sm btn-outline-secondary">All</a>
                        <a href="?filter=pending" class="btn btn-sm btn-outline-warning">Pending</a>
                        <a href="?filter=confirmed" class="btn btn-sm btn-outline-info">Confirmed</a>
                        <a href="?filter=completed" class="btn btn-sm btn-outline-success">Completed</a>
                    </div>
                </div>
            </div>

            <?php if($message): ?>
                <div class="alert alert-<?php echo $message_type == 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Search and Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-8">
                            <input type="text" name="search" class="form-control" placeholder="Search by client name, service, or contact..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <select name="filter" class="form-select">
                                <option value="">All Status</option>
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

            <!-- Appointments Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Appointments List</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Client</th>
                                    <th>Service</th>
                                    <th>Date & Time</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($appointments) > 0): ?>
                                    <?php foreach($appointments as $appointment): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $appointment['client_name']; ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo $appointment['client_contact']; ?></small>
                                        </td>
                                        <td>
                                            <?php echo $appointment['service_name']; ?>
                                            <br>
                                            <small class="text-muted">Rs. <?php echo number_format($appointment['price'], 2); ?></small>
                                        </td>
                                        <td>
                                            <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?>
                                            <br>
                                            <small class="text-muted">
                                                <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <strong class="text-primary">Rs. <?php echo number_format($appointment['price'], 2); ?></strong>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                    <option value="pending" <?php echo $appointment['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="confirmed" <?php echo $appointment['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                    <option value="completed" <?php echo $appointment['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                    <option value="cancelled" <?php echo $appointment['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark">
                                                <?php echo ucfirst(str_replace('_', ' ', $appointment['payment_method'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#detailsModal<?php echo $appointment['id']; ?>">
                                                <i class="fas fa-eye me-1"></i>Details
                                            </button>
                                            <a href="?delete_id=<?php echo $appointment['id']; ?>" class="btn btn-sm btn-outline-danger" 
                                               onclick="return confirm('Are you sure you want to delete this appointment?')">
                                                <i class="fas fa-trash me-1"></i>Delete
                                            </a>
                                        </td>
                                    </tr>

                                    <!-- Details Modal -->
                                    <div class="modal fade" id="detailsModal<?php echo $appointment['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Appointment Details</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h6>Client Information</h6>
                                                            <p><strong>Name:</strong> <?php echo $appointment['client_name']; ?></p>
                                                            <p><strong>Contact:</strong> <?php echo $appointment['client_contact']; ?></p>
                                                            <p><strong>Appointment ID:</strong> #<?php echo $appointment['id']; ?></p>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6>Service Information</h6>
                                                            <p><strong>Service:</strong> <?php echo $appointment['service_name']; ?></p>
                                                            <p><strong>Amount:</strong> Rs. <?php echo number_format($appointment['price'], 2); ?></p>
                                                            <p><strong>Payment Method:</strong> <?php echo ucfirst(str_replace('_', ' ', $appointment['payment_method'])); ?></p>
                                                        </div>
                                                    </div>
                                                    <div class="row mt-3">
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
                                                        <div class="col-md-6">
                                                            <h6>Service Address</h6>
                                                            <p><?php echo nl2br($appointment['address']); ?></p>
                                                            <?php if(!empty($appointment['special_instructions'])): ?>
                                                                <h6>Special Instructions</h6>
                                                                <p><?php echo nl2br($appointment['special_instructions']); ?></p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <div class="row mt-3">
                                                        <div class="col-12">
                                                            <h6>Timeline</h6>
                                                            <p><strong>Booked On:</strong> <?php echo date('M j, Y g:i A', strtotime($appointment['created_at'])); ?></p>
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
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <i class="fas fa-calendar-times fa-2x text-muted mb-3"></i>
                                            <p class="text-muted">No appointments found.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include '../includes/footer.php'; ?>