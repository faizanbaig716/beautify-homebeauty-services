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

// Default values
$report_type = $_GET['type'] ?? 'daily';
$start_date = $_GET['start_date'] ?? date('Y-m-d');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Validate dates
if($start_date > $end_date) {
    $temp = $start_date;
    $start_date = $end_date;
    $end_date = $temp;
}

// Generate report based on type
switch($report_type) {
    case 'daily':
        $query = "SELECT a.*, s.name as service_name, s.price, u.full_name as client_name 
                  FROM appointments a 
                  JOIN services s ON a.service_id = s.id 
                  JOIN users u ON a.client_id = u.id 
                  WHERE DATE(a.created_at) = :start_date 
                  ORDER BY a.created_at DESC";
        $title = "Daily Report - " . date('F j, Y', strtotime($start_date));
        break;
        
    case 'weekly':
        $query = "SELECT a.*, s.name as service_name, s.price, u.full_name as client_name 
                  FROM appointments a 
                  JOIN services s ON a.service_id = s.id 
                  JOIN users u ON a.client_id = u.id 
                  WHERE YEARWEEK(a.created_at) = YEARWEEK(:start_date) 
                  ORDER BY a.created_at DESC";
        $title = "Weekly Report - Week of " . date('F j, Y', strtotime($start_date));
        break;
        
    case 'monthly':
        $query = "SELECT a.*, s.name as service_name, s.price, u.full_name as client_name 
                  FROM appointments a 
                  JOIN services s ON a.service_id = s.id 
                  JOIN users u ON a.client_id = u.id 
                  WHERE MONTH(a.created_at) = MONTH(:start_date) 
                  AND YEAR(a.created_at) = YEAR(:start_date) 
                  ORDER BY a.created_at DESC";
        $title = "Monthly Report - " . date('F Y', strtotime($start_date));
        break;
        
    case 'yearly':
        $query = "SELECT a.*, s.name as service_name, s.price, u.full_name as client_name 
                  FROM appointments a 
                  JOIN services s ON a.service_id = s.id 
                  JOIN users u ON a.client_id = u.id 
                  WHERE YEAR(a.created_at) = YEAR(:start_date) 
                  ORDER BY a.created_at DESC";
        $title = "Yearly Report - " . date('Y', strtotime($start_date));
        break;
        
    case 'custom':
        $query = "SELECT a.*, s.name as service_name, s.price, u.full_name as client_name 
                  FROM appointments a 
                  JOIN services s ON a.service_id = s.id 
                  JOIN users u ON a.client_id = u.id 
                  WHERE DATE(a.created_at) BETWEEN :start_date AND :end_date 
                  ORDER BY a.created_at DESC";
        $title = "Custom Report - " . date('M j, Y', strtotime($start_date)) . " to " . date('M j, Y', strtotime($end_date));
        break;
}

$stmt = $db->prepare($query);
$stmt->bindParam(":start_date", $start_date);
if($report_type == 'custom') {
    $stmt->bindParam(":end_date", $end_date);
}
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_appointments = count($appointments);
$pending_appointments = 0;
$confirmed_appointments = 0;
$completed_appointments = 0;
$cancelled_appointments = 0;
$total_revenue = 0;

foreach($appointments as $appointment) {
    switch($appointment['status']) {
        case 'pending': $pending_appointments++; break;
        case 'confirmed': $confirmed_appointments++; break;
        case 'completed': 
            $completed_appointments++; 
            $total_revenue += $appointment['price'];
            break;
        case 'cancelled': $cancelled_appointments++; break;
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="container-fluid mt-4">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Reports & Analytics</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <button class="btn btn-success" onclick="window.print()">
                        <i class="fas fa-print me-1"></i>Print Report
                    </button>
                </div>
            </div>

            <!-- Report Filters -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Generate Report</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Report Type</label>
                            <select name="type" class="form-select" onchange="this.form.submit()">
                                <option value="daily" <?php echo $report_type == 'daily' ? 'selected' : ''; ?>>Daily Report</option>
                                <option value="weekly" <?php echo $report_type == 'weekly' ? 'selected' : ''; ?>>Weekly Report</option>
                                <option value="monthly" <?php echo $report_type == 'monthly' ? 'selected' : ''; ?>>Monthly Report</option>
                                <option value="yearly" <?php echo $report_type == 'yearly' ? 'selected' : ''; ?>>Yearly Report</option>
                                <option value="custom" <?php echo $report_type == 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>" required>
                        </div>
                        <div class="col-md-3" id="endDateField" style="<?php echo $report_type != 'custom' ? 'display: none;' : ''; ?>">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">Generate Report</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Report Summary -->
            <div class="row mb-4">
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Appointments</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_appointments; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-calendar fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Completed</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $completed_appointments; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-warning shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Pending</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $pending_appointments; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-clock fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-info shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Confirmed</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $confirmed_appointments; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-calendar-check fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-danger shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                        Cancelled</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $cancelled_appointments; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Total Revenue</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">Rs. <?php echo number_format($total_revenue, 2); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Report -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><?php echo $title; ?></h5>
                </div>
                <div class="card-body">
                    <?php if($total_appointments > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Appointment ID</th>
                                        <th>Client Name</th>
                                        <th>Service</th>
                                        <th>Date & Time</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Payment Method</th>
                                        <th>Booked On</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($appointments as $appointment): ?>
                                    <tr>
                                        <td>#<?php echo $appointment['id']; ?></td>
                                        <td><?php echo $appointment['client_name']; ?></td>
                                        <td><?php echo $appointment['service_name']; ?></td>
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
                                            <small class="text-muted">
                                                <?php echo date('M j, Y g:i A', strtotime($appointment['created_at'])); ?>
                                            </small>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-dark">
                                        <td colspan="4" class="text-end"><strong>Total Revenue:</strong></td>
                                        <td colspan="4"><strong>Rs. <?php echo number_format($total_revenue, 2); ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                            <h4>No Data Available</h4>
                            <p class="text-muted">No appointments found for the selected criteria.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const reportType = document.querySelector('select[name="type"]');
    const endDateField = document.getElementById('endDateField');
    
    reportType.addEventListener('change', function() {
        if(this.value === 'custom') {
            endDateField.style.display = 'block';
            document.querySelector('input[name="end_date"]').required = true;
        } else {
            endDateField.style.display = 'none';
            document.querySelector('input[name="end_date"]').required = false;
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>