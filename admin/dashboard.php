<?php
// Ensure strict error reporting during development
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Redirect non-logged-in or non-admin users
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../login.php");
    exit;
}

/* ------------------------------
   DASHBOARD STATISTICS
------------------------------ */
try {
    $total_appointments = $db->query("SELECT COUNT(*) FROM appointments")->fetchColumn() ?: 0;

    $pending_appointments = $db->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn() ?: 0;

    $completed_appointments = $db->query("SELECT COUNT(*) FROM appointments WHERE status = 'completed'")->fetchColumn() ?: 0;

    $total_clients = $db->query("SELECT COUNT(*) FROM users WHERE user_type = 'client'")->fetchColumn() ?: 0;

    $total_services = $db->query("SELECT COUNT(*) FROM services")->fetchColumn() ?: 0;

    $total_revenue = $db->query("
        SELECT SUM(s.price) 
        FROM appointments a 
        JOIN services s ON a.service_id = s.id 
        WHERE a.status = 'completed'
    ")->fetchColumn() ?: 0;

    // Recent appointments (latest 5)
    $recent_appointments_query = "
        SELECT a.*, s.name AS service_name, u.full_name AS client_name 
        FROM appointments a 
        JOIN services s ON a.service_id = s.id 
        JOIN users u ON a.client_id = u.id 
        ORDER BY a.created_at DESC 
        LIMIT 5
    ";
    $recent_appointments_stmt = $db->prepare($recent_appointments_query);
    $recent_appointments_stmt->execute();
    $recent_appointments = $recent_appointments_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Monthly revenue chart (last 6 months)
    $monthly_revenue_query = "
        SELECT 
            MONTH(a.created_at) AS month, 
            YEAR(a.created_at) AS year, 
            SUM(s.price) AS revenue 
        FROM appointments a 
        JOIN services s ON a.service_id = s.id 
        WHERE a.status = 'completed' 
          AND a.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY YEAR(a.created_at), MONTH(a.created_at)
        ORDER BY year, month
    ";
    $monthly_revenue_stmt = $db->prepare($monthly_revenue_query);
    $monthly_revenue_stmt->execute();
    $monthly_revenue = $monthly_revenue_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid mt-4">
    <div class="row">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Dashboard Overview</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary">Share</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary">Export</button>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle">
                        <span data-feather="calendar"></span> This Week
                    </button>
                </div>
            </div>

            <!-- Dashboard Cards -->
            <div class="row">
                <?php
                $cards = [
                    ['title' => 'Total Appointments', 'count' => $total_appointments, 'icon' => 'calendar', 'color' => 'primary'],
                    ['title' => 'Pending Appointments', 'count' => $pending_appointments, 'icon' => 'clock', 'color' => 'warning'],
                    ['title' => 'Completed', 'count' => $completed_appointments, 'icon' => 'check-circle', 'color' => 'success'],
                    ['title' => 'Total Clients', 'count' => $total_clients, 'icon' => 'users', 'color' => 'info'],
                    ['title' => 'Services', 'count' => $total_services, 'icon' => 'spa', 'color' => 'secondary'],
                    ['title' => 'Total Revenue', 'count' => 'Rs. ' . number_format($total_revenue, 2), 'icon' => 'dollar-sign', 'color' => 'danger']
                ];

                foreach ($cards as $card): ?>
                    <div class="col-xl-2 col-md-4 mb-4">
                        <div class="card border-left-<?= $card['color'] ?> shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-<?= $card['color'] ?> text-uppercase mb-1">
                                            <?= $card['title'] ?>
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?= $card['count'] ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-<?= $card['icon'] ?> fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Charts & Recent Appointments -->
            <div class="row">
                <!-- Revenue Chart -->
                <div class="col-xl-8 col-lg-7">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">Revenue Overview (Last 6 Months)</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="revenueChart" height="200"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Recent Appointments -->
                <div class="col-xl-4 col-lg-5">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Recent Appointments</h6>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recent_appointments)): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($recent_appointments as $a): ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <div>
                                                <h6 class="mb-1"><?= htmlspecialchars($a['client_name']) ?></h6>
                                                <small class="text-muted"><?= htmlspecialchars($a['service_name']) ?></small><br>
                                                <small class="text-muted">
                                                    <?= date('M j, Y', strtotime($a['appointment_date'])) ?> 
                                                    at <?= date('g:i A', strtotime($a['appointment_time'])) ?>
                                                </small>
                                            </div>
                                            <span class="badge bg-<?php
                                                echo match ($a['status']) {
                                                    'pending' => 'warning',
                                                    'confirmed' => 'info',
                                                    'completed' => 'success',
                                                    'cancelled' => 'danger',
                                                    default => 'secondary'
                                                };
                                            ?>">
                                                <?= ucfirst($a['status']) ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted text-center">No recent appointments</p>
                            <?php endif; ?>

                            <div class="text-center mt-3">
                                <a href="view_appointments.php" class="btn btn-sm btn-primary">View All Appointments</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row">
                <div class="col-12">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-3 mb-3">
                                    <a href="manage_services.php" class="btn btn-outline-primary btn-lg w-100 py-3">
                                        <i class="fas fa-spa fa-2x mb-2"></i><br>Manage Services
                                    </a>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <a href="view_appointments.php" class="btn btn-outline-success btn-lg w-100 py-3">
                                        <i class="fas fa-calendar-alt fa-2x mb-2"></i><br>View Appointments
                                    </a>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <a href="view_clients.php" class="btn btn-outline-info btn-lg w-100 py-3">
                                        <i class="fas fa-users fa-2x mb-2"></i><br>Manage Clients
                                    </a>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <a href="reports.php" class="btn btn-outline-warning btn-lg w-100 py-3">
                                        <i class="fas fa-chart-bar fa-2x mb-2"></i><br>Generate Reports
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('revenueChart').getContext('2d');
    const labels = <?php
        $labels = array_map(fn($r) => date('M Y', mktime(0, 0, 0, $r['month'], 1, $r['year'])), $monthly_revenue);
        echo json_encode($labels);
    ?>;
    const data = <?php
        $revenues = array_map(fn($r) => (float)$r['revenue'], $monthly_revenue);
        echo json_encode($revenues);
    ?>;

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Revenue (Rs)',
                data: data,
                borderColor: '#4e73df',
                backgroundColor: 'rgba(78, 115, 223, 0.1)',
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } }
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
