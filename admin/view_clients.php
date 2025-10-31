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

// Handle client deletion
if(isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    
    // Check if client has appointments
    $check_query = "SELECT COUNT(*) FROM appointments WHERE client_id = :id";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(":id", $delete_id);
    $check_stmt->execute();
    $appointment_count = $check_stmt->fetchColumn();
    
    if($appointment_count > 0) {
        $message = "Cannot delete client. There are appointments associated with this client.";
        $message_type = 'error';
    } else {
        $delete_query = "DELETE FROM users WHERE id = :id AND user_type = 'client'";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->bindParam(":id", $delete_id);
        
        if($delete_stmt->execute()) {
            $message = "Client deleted successfully!";
            $message_type = 'success';
        } else {
            $message = "Error deleting client.";
            $message_type = 'error';
        }
    }
}

// Build query with search
$search = $_GET['search'] ?? '';

$query = "SELECT u.*, 
          COUNT(a.id) as total_appointments,
          SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed_appointments,
          SUM(CASE WHEN a.status = 'completed' THEN s.price ELSE 0 END) as total_spent
          FROM users u 
          LEFT JOIN appointments a ON u.id = a.client_id 
          LEFT JOIN services s ON a.service_id = s.id 
          WHERE u.user_type = 'client'";

$params = [];

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE :search OR u.email LIKE :search OR u.contact_number LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " GROUP BY u.id ORDER BY u.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include '../includes/header.php'; ?>

<div class="container-fluid mt-4">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Clients</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <span class="badge bg-primary fs-6"><?php echo count($clients); ?> Clients</span>
                </div>
            </div>

            <?php if($message): ?>
                <div class="alert alert-<?php echo $message_type == 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Search -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-10">
                            <input type="text" name="search" class="form-control" placeholder="Search by name, email, or contact number..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">Search</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Clients Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Clients List</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Client Information</th>
                                    <th>Contact</th>
                                    <th>Appointments</th>
                                    <th>Total Spent</th>
                                    <th>Member Since</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($clients) > 0): ?>
                                    <?php foreach($clients as $client): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $client['full_name']; ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo $client['email']; ?></small>
                                            <br>
                                            <small class="text-muted">CNIC: <?php echo $client['cnic']; ?></small>
                                        </td>
                                        <td>
                                            <?php echo $client['contact_number']; ?>
                                            <br>
                                            <small class="text-muted"><?php echo $client['address']; ?></small>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="badge bg-primary">Total: <?php echo $client['total_appointments']; ?></span>
                                                <span class="badge bg-success mt-1">Completed: <?php echo $client['completed_appointments']; ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <strong class="text-primary">Rs. <?php echo number_format($client['total_spent'] ?: 0, 2); ?></strong>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?php echo date('M j, Y', strtotime($client['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#clientModal<?php echo $client['id']; ?>">
                                                <i class="fas fa-eye me-1"></i>View
                                            </button>
                                            <a href="?delete_id=<?php echo $client['id']; ?>" class="btn btn-sm btn-outline-danger" 
                                               onclick="return confirm('Are you sure you want to delete this client?')">
                                                <i class="fas fa-trash me-1"></i>Delete
                                            </a>
                                        </td>
                                    </tr>

                                    <!-- Client Details Modal -->
                                    <div class="modal fade" id="clientModal<?php echo $client['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Client Details</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h6>Personal Information</h6>
                                                            <p><strong>Full Name:</strong> <?php echo $client['full_name']; ?></p>
                                                            <p><strong>Date of Birth:</strong> <?php echo date('M j, Y', strtotime($client['dob'])); ?></p>
                                                            <p><strong>CNIC:</strong> <?php echo $client['cnic']; ?></p>
                                                            <p><strong>Username:</strong> <?php echo $client['username']; ?></p>
                                                            <p><strong>Email:</strong> <?php echo $client['email']; ?></p>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6>Contact Information</h6>
                                                            <p><strong>Contact Number:</strong> <?php echo $client['contact_number']; ?></p>
                                                            <p><strong>Address:</strong> <?php echo nl2br($client['address']); ?></p>
                                                        </div>
                                                    </div>
                                                    <div class="row mt-3">
                                                        <div class="col-12">
                                                            <h6>Appointment Statistics</h6>
                                                            <div class="row text-center">
                                                                <div class="col-md-3">
                                                                    <div class="card bg-primary text-white">
                                                                        <div class="card-body py-2">
                                                                            <h5><?php echo $client['total_appointments']; ?></h5>
                                                                            <small>Total Appointments</small>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <div class="card bg-success text-white">
                                                                        <div class="card-body py-2">
                                                                            <h5><?php echo $client['completed_appointments']; ?></h5>
                                                                            <small>Completed</small>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <div class="card bg-info text-white">
                                                                        <div class="card-body py-2">
                                                                            <h5><?php echo $client['total_appointments'] - $client['completed_appointments']; ?></h5>
                                                                            <small>Pending</small>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <div class="card bg-warning text-white">
                                                                        <div class="card-body py-2">
                                                                            <h5>Rs. <?php echo number_format($client['total_spent'] ?: 0, 2); ?></h5>
                                                                            <small>Total Spent</small>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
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
                                        <td colspan="6" class="text-center py-4">
                                            <i class="fas fa-users fa-2x text-muted mb-3"></i>
                                            <p class="text-muted">No clients found.</p>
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