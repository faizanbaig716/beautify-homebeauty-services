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

// Get booking history with filters
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? '';

$query = "SELECT a.*, s.name as service_name, s.price, s.image_path 
          FROM appointments a 
          JOIN services s ON a.service_id = s.id 
          WHERE a.client_id = :client_id";

$params = [':client_id' => $client_id];

if (!empty($year)) {
    $query .= " AND YEAR(a.created_at) = :year";
    $params[':year'] = $year;
}

if (!empty($month)) {
    $query .= " AND MONTH(a.created_at) = :month";
    $params[':month'] = $month;
}

$query .= " ORDER BY a.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available years for filter
$years_query = "SELECT DISTINCT YEAR(created_at) as year FROM appointments WHERE client_id = :client_id ORDER BY year DESC";
$years_stmt = $db->prepare($years_query);
$years_stmt->bindParam(":client_id", $client_id);
$years_stmt->execute();
$available_years = $years_stmt->fetchAll(PDO::FETCH_COLUMN);

// Calculate statistics
$total_bookings = count($appointments);
$total_spent = 0;
$completed_services = 0;

foreach($appointments as $appointment) {
    if($appointment['status'] == 'completed') {
        $total_spent += $appointment['price'];
        $completed_services++;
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
                    <h1 class="h3 mb-1">Booking History</h1>
                    <p class="text-muted">View your complete booking history and spending</p>
                </div>
                <a href="dashboard.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card border-left-primary shadow h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Bookings</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_bookings; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card border-left-success shadow h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Completed Services</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $completed_services; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card border-left-info shadow h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Total Spent</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">Rs. <?php echo number_format($total_spent, 2); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Year</label>
                    <select name="year" class="form-select" onchange="this.form.submit()">
                        <option value="">All Years</option>
                        <?php foreach($available_years as $available_year): ?>
                            <option value="<?php echo $available_year; ?>" <?php echo $year == $available_year ? 'selected' : ''; ?>>
                                <?php echo $available_year; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Month</label>
                    <select name="month" class="form-select" onchange="this.form.submit()">
                        <option value="">All Months</option>
                        <?php 
                        $months = [
                            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                        ];
                        foreach($months as $num => $name): ?>
                            <option value="<?php echo $num; ?>" <?php echo $month == $num ? 'selected' : ''; ?>>
                                <?php echo $name; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">&nbsp;</label>
                    <div>
                        <a href="booking_history.php" class="btn btn-outline-secondary">Clear Filters</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Booking History -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-history me-2"></i>
                Booking History
                <?php if($year || $month): ?>
                    <small class="text-muted">
                        (Filtered: 
                        <?php 
                        if($year) echo $year; 
                        if($year && $month) echo ' - '; 
                        if($month) echo $months[$month];
                        ?>)
                    </small>
                <?php endif; ?>
            </h5>
        </div>
        <div class="card-body">
            <?php if(count($appointments) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Booking Date</th>
                                <th>Service</th>
                                <th>Appointment Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($appointments as $appointment): ?>
                            <tr>
                                <td>
                                    <?php echo date('M j, Y', strtotime($appointment['created_at'])); ?>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo date('g:i A', strtotime($appointment['created_at'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <strong><?php echo $appointment['service_name']; ?></strong>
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
                                    <span class="badge bg-<?php 
                                        switch($appointment['status']) {
                                            case 'pending': echo 'warning'; break;
                                            case 'confirmed': echo 'info'; break;
                                            case 'completed': echo 'success'; break;
                                            case 'cancelled': echo 'danger'; break;
                                            default: echo 'secondary';
                                        }
                                    ?>"><?php echo ucfirst($appointment['status']); ?></span>
                                </td>
                                <td>
                                    <?php echo ucfirst(str_replace('_', ' ', $appointment['payment_method'])); ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-outline-primary btn-sm" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#historyModal<?php echo $appointment['id']; ?>">
                                        <i class="fas fa-eye me-1"></i>View
                                    </button>
                                </td>
                            </tr>

                            <!-- History Details Modal -->
                            <div class="modal fade" id="historyModal<?php echo $appointment['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Booking Details</h5>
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
                                                    <p><strong>Scheduled Date:</strong> <?php echo date('F j, Y', strtotime($appointment['appointment_date'])); ?></p>
                                                    <p><strong>Scheduled Time:</strong> <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></p>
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
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-history fa-3x text-muted mb-3"></i>
                    <h4>No Booking History</h4>
                    <p class="text-muted mb-4">
                        <?php if($year || $month): ?>
                            No bookings found for the selected criteria.
                        <?php else: ?>
                            You haven't made any bookings yet.
                        <?php endif; ?>
                    </p>
                    <a href="../services.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-spa me-2"></i>Book Your First Service
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>