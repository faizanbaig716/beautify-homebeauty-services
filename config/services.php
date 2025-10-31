<?php
include 'config/database.php';
include 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Fetch categories and services
$categories_query = "SELECT c.*, s.id as service_id, s.name as service_name, s.price, s.description 
                     FROM categories c 
                     LEFT JOIN services s ON c.id = s.category_id 
                     ORDER BY c.name, s.name";
$stmt = $db->prepare($categories_query);
$stmt->execute();

$services_by_category = [];
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $services_by_category[$row['name']][] = $row;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Services - BEAUTIFY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <h2 class="text-center mb-4">Our Beauty Services</h2>
        
        <?php foreach($services_by_category as $category => $services): ?>
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h4><?php echo $category; ?> Services</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach($services as $service): ?>
                    <div class="col-md-4 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $service['service_name']; ?></h5>
                                <p class="card-text"><?php echo $service['description']; ?></p>
                                <p class="card-text"><strong>Price: Rs. <?php echo $service['price']; ?></strong></p>
                                <?php if($auth->isLoggedIn() && !$auth->isAdmin()): ?>
                                <a href="book_appointment.php?service_id=<?php echo $service['service_id']; ?>" 
                                   class="btn btn-primary">Book Now</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</body>
</html>