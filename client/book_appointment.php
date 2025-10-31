<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

if(!$auth->isLoggedIn() || $auth->isAdmin()) {
    header("Location: login.php");
    exit;
}

$error = '';
$success = '';

// Get service details if service_id is provided
$service = null;
if(isset($_GET['service_id'])) {
    $query = "SELECT * FROM services WHERE id = :service_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":service_id", $_GET['service_id']);
    $stmt->execute();
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$service) {
        header("Location: services.php");
        exit;
    }
}

if($_POST) {
    $service_id = $_POST['service_id'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $address = $_POST['address'];
    $contact_number = $_POST['contact_number'];
    $payment_method = $_POST['payment_method'];
    $special_instructions = $_POST['special_instructions'] ?? '';
    
    // Validate appointment date (must be future date)
    $selected_date = new DateTime($appointment_date);
    $today = new DateTime();
    if($selected_date < $today) {
        $error = "Please select a future date for your appointment.";
    } else {
        // Check if the time slot is available (you can add more sophisticated booking logic)
        $check_query = "SELECT COUNT(*) FROM appointments 
                       WHERE appointment_date = :appointment_date 
                       AND appointment_time = :appointment_time 
                       AND status IN ('pending', 'confirmed')";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(":appointment_date", $appointment_date);
        $check_stmt->bindParam(":appointment_time", $appointment_time);
        $check_stmt->execute();
        
        if($check_stmt->fetchColumn() > 0) {
            $error = "This time slot is already booked. Please choose a different time.";
        } else {
            $query = "INSERT INTO appointments 
                     SET client_id=:client_id, service_id=:service_id, appointment_date=:appointment_date, 
                     appointment_time=:appointment_time, address=:address, contact_number=:contact_number, 
                     payment_method=:payment_method, special_instructions=:special_instructions, status='pending'";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(":client_id", $_SESSION['user_id']);
            $stmt->bindParam(":service_id", $service_id);
            $stmt->bindParam(":appointment_date", $appointment_date);
            $stmt->bindParam(":appointment_time", $appointment_time);
            $stmt->bindParam(":address", $address);
            $stmt->bindParam(":contact_number", $contact_number);
            $stmt->bindParam(":payment_method", $payment_method);
            $stmt->bindParam(":special_instructions", $special_instructions);
            
            if($stmt->execute()) {
                $success = "Appointment booked successfully! You can view and manage your appointments from your dashboard.";
            } else {
                $error = "Failed to book appointment. Please try again.";
            }
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0"><i class="fas fa-calendar-plus me-2"></i>Book Appointment</h3>
                </div>
                <div class="card-body">
                    <?php if($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            <div class="mt-2">
                                <a href="client/dashboard.php" class="btn btn-success btn-sm me-2">View Dashboard</a>
                                <a href="services.php" class="btn btn-outline-success btn-sm">Book Another Service</a>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if($service && !$success): ?>
                    <div class="service-summary mb-4 p-4 bg-light rounded">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h4 class="text-primary"><?php echo htmlspecialchars($service['name']); ?></h4>
                                <p class="mb-1"><?php echo htmlspecialchars($service['description']); ?></p>
                                <p class="mb-0"><strong>Duration:</strong> Approximately 1-2 hours</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="h3 text-primary mb-0">Rs. <?php echo number_format($service['price'], 2); ?></div>
                                <small class="text-muted">Inclusive of all charges</small>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if(!$success): ?>
                    <form method="POST" class="needs-validation" novalidate>
                        <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Appointment Date *</label>
                                    <input type="date" name="appointment_date" class="form-control" 
                                           min="<?php echo date('Y-m-d'); ?>" required>
                                    <div class="invalid-feedback">Please select a valid date.</div>
                                    <small class="form-text text-muted">Select a future date for your appointment</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Appointment Time *</label>
                                    <input type="time" name="appointment_time" class="form-control" 
                                           min="09:00" max="20:00" required>
                                    <small class="form-text text-muted">Available hours: 9:00 AM - 8:00 PM</small>
                                    <div class="invalid-feedback">Please select a valid time.</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Service Address *</label>
                            <textarea name="address" class="form-control" rows="3" 
                                      placeholder="Enter the complete address where you want the service" required><?php 
                                echo $auth->getUserInfo() ? htmlspecialchars($auth->getUserInfo()['address']) : ''; 
                            ?></textarea>
                            <div class="invalid-feedback">Please provide the service address.</div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Contact Number *</label>
                                    <input type="text" name="contact_number" class="form-control" 
                                           value="<?php echo $auth->getUserInfo() ? htmlspecialchars($auth->getUserInfo()['contact_number']) : ''; ?>" 
                                           placeholder="+92 XXX XXXXXXX" required>
                                    <div class="invalid-feedback">Please provide a valid contact number.</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Payment Method *</label>
                                    <select name="payment_method" class="form-select" required>
                                        <option value="">Select Payment Method</option>
                                        <option value="cash">Cash on Delivery</option>
                                        <option value="credit_card">Credit Card</option>
                                        <option value="debit_card">Debit Card</option>
                                        <option value="easypaisa">Easy Paisa</option>
                                        <option value="jazzcash">Jazz Cash</option>
                                    </select>
                                    <div class="invalid-feedback">Please select a payment method.</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Special Instructions (Optional)</label>
                            <textarea name="special_instructions" class="form-control" rows="3" 
                                      placeholder="Any special requirements or instructions for our beautician..."></textarea>
                        </div>
                        
                        <div class="booking-summary card bg-light">
                            <div class="card-body">
                                <h6 class="card-title">Booking Summary</h6>
                                <div class="row">
                                    <div class="col-6">
                                        <small class="text-muted">Service:</small>
                                        <br><strong><?php echo htmlspecialchars($service['name']); ?></strong>
                                    </div>
                                    <div class="col-6 text-end">
                                        <small class="text-muted">Total Amount:</small>
                                        <br><strong class="h5 text-primary">Rs. <?php echo number_format($service['price'], 2); ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-calendar-check me-2"></i>Confirm Booking
                            </button>
                            <a href="services.php" class="btn btn-outline-secondary w-100 mt-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to Services
                            </a>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Important Information -->
            <div class="card mt-4">
                <div class="card-body">
                    <h6><i class="fas fa-info-circle text-primary me-2"></i>Important Information</h6>
                    <ul class="list-unstyled mb-0">
                        <li><small class="text-muted"><i class="fas fa-clock me-1"></i> You can cancel your appointment within 5 minutes of booking</small></li>
                        <li><small class="text-muted"><i class="fas fa-home me-1"></i> Our beautician will arrive 15 minutes before the scheduled time</small></li>
                        <li><small class="text-muted"><i class="fas fa-shield-alt me-1"></i> All our equipment is sterilized and hygienic</small></li>
                        <li><small class="text-muted"><i class="fas fa-phone me-1"></i> We'll confirm your appointment via call/SMS</small></li>
                        <li><small class="text-muted"><i class="fas fa-user me-1"></i> Please ensure an adult is present at the service address</small></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // Set minimum time to current time if today is selected
    const dateInput = document.querySelector('input[name="appointment_date"]');
    const timeInput = document.querySelector('input[name="appointment_time"]');
    
    dateInput.addEventListener('change', function() {
        const today = new Date().toISOString().split('T')[0];
        if(this.value === today) {
            const now = new Date();
            const currentHour = now.getHours().toString().padStart(2, '0');
            const currentMinute = now.getMinutes().toString().padStart(2, '0');
            timeInput.min = `${currentHour}:${currentMinute}`;
        } else {
            timeInput.min = '09:00';
        }
    });

    // Auto-fill current time if not set
    if (!timeInput.value) {
        const now = new Date();
        const currentHour = now.getHours().toString().padStart(2, '0');
        const currentMinute = now.getMinutes().toString().padStart(2, '0');
        timeInput.value = `${currentHour}:${currentMinute}`;
    }

    // Auto-fill today's date if not set
    if (!dateInput.value) {
        dateInput.value = new Date().toISOString().split('T')[0];
    }
});
</script>

<?php include 'includes/footer.php'; ?>