<?php
include 'config/database.php';
include 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Handle search and category filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';

// Build dynamic query
$query = "SELECT s.*, c.name AS category_name 
          FROM services s 
          JOIN categories c ON s.category_id = c.id 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (s.name LIKE :search OR s.description LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($category_filter)) {
    $query .= " AND c.name = :category";
    $params[':category'] = $category_filter;
}

$query .= " ORDER BY c.name, s.name";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();

$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group services by category
$services_by_category = [];
foreach ($services as $service) {
    $services_by_category[$service['category_name']][] = $service;
}

// Get all categories for dropdown
$categories_query = "SELECT DISTINCT name FROM categories ORDER BY name";
$categories_stmt = $db->prepare($categories_query);
$categories_stmt->execute();
$categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<?php include 'includes/header.php'; ?>

<div class="container mt-4">
    <!-- Page Header -->
    <div class="row mb-4 text-center">
        <div class="col-12">
            <h1 class="display-5 fw-bold">Our Beauty Services</h1>
            <p class="lead text-muted">Explore a wide range of professional beauty and grooming services</p>
        </div>
    </div>

    <!-- Search & Filter -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-light">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                        <input type="text" name="search" class="form-control" placeholder="Search services..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach($categories as $category): ?>
                            <option value="<?php echo htmlspecialchars($category); ?>" 
                                <?php echo $category_filter == $category ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter me-1"></i>Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Services Display -->
    <?php if (empty($services_by_category)): ?>
        <div class="text-center py-5">
            <i class="fas fa-search fa-3x text-muted mb-3"></i>
            <h4>No services found</h4>
            <p class="text-muted">Try adjusting your search or filter options.</p>
            <a href="services.php" class="btn btn-primary">View All Services</a>
        </div>
    <?php else: ?>
        <?php foreach ($services_by_category as $category => $category_services): ?>
            <div class="category-section mb-5">
                <div class="d-flex align-items-center mb-4">
                    <h3 class="fw-bold mb-0"><?php echo htmlspecialchars($category); ?> Services</h3>
                    <span class="badge bg-primary ms-3 fs-6"><?php echo count($category_services); ?> services</span>
                </div>
                
                <div class="row">
                    <?php foreach ($category_services as $service): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card service-card h-100 shadow-sm border-0">
                                <div class="position-relative">
                                    <?php
                                    // Correct image field
                                    $imagePath = !empty($service['image']) ? $service['image'] : '';
                                    $fullImagePath = !empty($imagePath) ? $imagePath : '';
                                    $defaultImage = "assets/images/default-service.jpg";

                                    // If file exists, use it; else fallback
                                    $imageSrc = (!empty($fullImagePath) && file_exists($fullImagePath)) 
                                        ? $fullImagePath 
                                        : $defaultImage;
                                    ?>
                                    <img src="<?php echo htmlspecialchars($imageSrc); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($service['name']); ?>" 
                                         style="height: 200px; object-fit: cover;">
                                    <span class="category-badge position-absolute top-0 start-0 m-2 badge bg-dark text-white">
                                        <?php echo htmlspecialchars($service['category_name']); ?>
                                    </span>
                                </div>
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title"><?php echo htmlspecialchars($service['name']); ?></h5>
                                    <p class="card-text flex-grow-1 text-muted"><?php echo htmlspecialchars($service['description']); ?></p>
                                    <div class="mt-auto">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="h5 text-primary mb-0">Rs. <?php echo number_format($service['price'], 2); ?></span>
                                            <span class="badge bg-<?php 
                                                echo $service['gender'] == 'both' ? 'info' : 
                                                     ($service['gender'] == 'male' ? 'primary' : 'danger'); ?>">
                                                <?php echo ucfirst($service['gender']); ?>
                                            </span>
                                        </div>
                                        <?php if ($auth->isLoggedIn() && !$auth->isAdmin()): ?>
                                            <a href="book_appointment.php?service_id=<?php echo $service['id']; ?>" 
                                               class="btn btn-primary w-100">
                                                <i class="fas fa-calendar-plus me-1"></i>Book Now
                                            </a>
                                        <?php elseif (!$auth->isLoggedIn()): ?>
                                            <a href="login.php" class="btn btn-outline-primary w-100">
                                                <i class="fas fa-sign-in-alt me-1"></i>Login to Book
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
