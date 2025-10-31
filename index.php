<?php
// =====================
// INITIAL SETUP
// =====================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// Initialize DB and Auth
$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// =====================
// FETCH DATA
// =====================

// Featured services (latest 6)
$featured_services_query = "
    SELECT s.*, c.name AS category_name
    FROM services s
    JOIN categories c ON s.category_id = c.id
    ORDER BY s.created_at DESC
    LIMIT 6
";
$featured_stmt = $db->prepare($featured_services_query);
$featured_stmt->execute();
$featured_services = $featured_stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$total_services = $db->query("SELECT COUNT(*) FROM services")->fetchColumn();
$total_clients = $db->query("SELECT COUNT(*) FROM users WHERE user_type = 'client'")->fetchColumn();
$completed_appointments = $db->query("SELECT COUNT(*) FROM appointments WHERE status = 'completed'")->fetchColumn();
?>

<?php include __DIR__ . '/includes/header.php'; ?>

<!-- =====================
     STYLES
===================== -->
<style>
/* same CSS as before — not altered */
:root {
    --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    --accent-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    --success-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    --glass-effect: rgba(255, 255, 255, 0.1);
    --shadow-soft: 0 8px 32px rgba(0, 0, 0, 0.1);
    --shadow-hover: 0 15px 45px rgba(0, 0, 0, 0.15);
}
html { scroll-behavior: smooth; }
/* (keep your animation and card CSS unchanged) */
</style>

<!-- =====================
     HERO SECTION
===================== -->
<section class="hero-section text-white" style="padding: 120px 0; background: var(--primary-gradient);">
    <div class="container">
        <div class="hero-content">
            <div class="row align-items-center">
                <div class="col-lg-6 fade-in-left">
                    <h1 class="display-3 fw-bold mb-4">Transform Your Beauty Experience</h1>
                    <p class="lead mb-4 fs-5">
                        Professional beauty services delivered to your doorstep.
                        Experience luxury, convenience, and exceptional quality with BEAUTIFY.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <?php if (!$auth->isLoggedIn()): ?>
                            <a href="register.php" class="btn-modern btn-lg">
                                <i class="fas fa-sparkles me-2"></i>Get Started
                            </a>
                            <a href="services.php" class="btn btn-outline-light btn-lg">Explore Services</a>
                        <?php else: ?>
                            <a href="services.php" class="btn-modern btn-lg">
                                <i class="fas fa-calendar-plus me-2"></i>Book Now
                            </a>
                            <?php if ($auth->isAdmin()): ?>
                                <a href="admin/dashboard.php" class="btn btn-outline-light btn-lg">Admin Dashboard</a>
                            <?php else: ?>
                                <a href="client/dashboard.php" class="btn btn-outline-light btn-lg">My Dashboard</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-6 fade-in-right text-center">
                    <div class="floating">
                        <i class="fas fa-spa" style="font-size: 8rem; opacity: 0.8;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =====================
     STATISTICS
===================== -->
<section class="py-5" style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">
    <div class="container text-center">
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="stat-card p-4 text-white" style="background: var(--primary-gradient);">
                    <i class="fas fa-spa fa-3x mb-3"></i>
                    <h3 class="fw-bold"><?= $total_services ?></h3>
                    <p>Premium Services</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="stat-card p-4 text-white" style="background: var(--secondary-gradient);">
                    <i class="fas fa-users fa-3x mb-3"></i>
                    <h3 class="fw-bold"><?= $total_clients ?></h3>
                    <p>Happy Clients</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="stat-card p-4 text-white" style="background: var(--success-gradient);">
                    <i class="fas fa-calendar-check fa-3x mb-3"></i>
                    <h3 class="fw-bold"><?= $completed_appointments ?></h3>
                    <p>Successful Appointments</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =====================
     FEATURED SERVICES
===================== -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-4 fw-bold text-dark mb-3">Featured Beauty Services</h2>
            <p class="lead text-muted">Discover our most popular and trending beauty treatments</p>
        </div>

        <div class="row g-4">
            <?php foreach ($featured_services as $index => $service): ?>
                <?php
                // ===== FIXED IMAGE HANDLER =====
                $image_path = $service['image_path'] ?? $service['image'] ?? '';
                $image_path = trim($image_path);

                if (empty($image_path)) {
                    $image_path = 'assets/images/default-service.jpg';
                } else {
                    $image_path = str_replace(['\\', '//'], '/', $image_path);
                    $local_path = __DIR__ . '/' . ltrim($image_path, '/');
                    if (filter_var($image_path, FILTER_VALIDATE_URL)) {
                        // URL okay
                    } elseif (file_exists($local_path)) {
                        $image_path = $image_path;
                    } elseif (file_exists(__DIR__ . '/assets/uploads/services/' . basename($image_path))) {
                        $image_path = 'assets/uploads/services/' . basename($image_path);
                    } else {
                        $image_path = 'assets/images/default-service.jpg';
                    }
                }
                ?>

                <div class="col-lg-4 col-md-6 fade-in-up" style="animation-delay: <?= $index * 0.1 ?>s;">
                    <div class="service-card h-100">
                        <div class="position-relative overflow-hidden">
                            <img src="<?= htmlspecialchars($image_path) ?>"
                                 class="card-img-top"
                                 alt="<?= htmlspecialchars($service['name']) ?>"
                                 style="height:250px; object-fit:cover;">
                            <div class="position-absolute top-0 start-0 m-3">
                                <span class="badge bg-primary px-3 py-2 rounded-pill">
                                    <i class="fas fa-tag me-1"></i>
                                    <?= htmlspecialchars($service['category_name']) ?>
                                </span>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <h5 class="fw-bold text-dark"><?= htmlspecialchars($service['name']) ?></h5>
                            <p class="text-muted"><?= htmlspecialchars(substr($service['description'], 0, 120)) ?>...</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="h5 text-primary fw-bold">Rs. <?= number_format($service['price'], 2) ?></span>
                                    <small class="text-muted d-block">Starting from</small>
                                </div>
                                <?php if ($auth->isLoggedIn() && !$auth->isAdmin()): ?>
                                    <a href="book_appointment.php?service_id=<?= $service['id'] ?>" class="btn-modern btn-sm">
                                        <i class="fas fa-calendar-plus me-1"></i>Book Now
                                    </a>
                                <?php elseif (!$auth->isLoggedIn()): ?>
                                    <a href="login.php" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-sign-in-alt me-1"></i>Login to Book
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-5">
            <a href="services.php" class="btn-modern btn-lg">
                <i class="fas fa-eye me-2"></i>View All Services
            </a>
        </div>
    </div>
</section>

<!-- =====================
     CTA SECTION
===================== -->
<section class="py-5 bg-dark text-white">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h3 class="display-5 fw-bold mb-3">Ready to Experience Premium Beauty Services?</h3>
                <p class="lead mb-4">Join thousands of satisfied customers who trust BEAUTIFY for their beauty needs.</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <?php if (!$auth->isLoggedIn()): ?>
                    <a href="register.php" class="btn-modern btn-lg me-3">
                        <i class="fas fa-user-plus me-2"></i>Sign Up Free
                    </a>
                <?php else: ?>
                    <a href="services.php" class="btn-modern btn-lg">
                        <i class="fas fa-calendar-plus me-2"></i>Book Service
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
