<?php
include '../config/database.php';
include '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../login.php");
    exit;
}

$message = '';
$message_type = '';

// Handle Add/Edit Service
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $category_id = $_POST['category_id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $gender = $_POST['gender'];

    // Upload handling
    $image_path = '';
    $upload_dir = "../uploads/services/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    if (!empty($_FILES['image']['name'])) {
        $file_name = time() . '_' . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $file_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($imageFileType, $allowed_types) && $_FILES['image']['size'] < 2 * 1024 * 1024) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_path = "uploads/services/" . $file_name;
            }
        }
    }

    // Build query
    if (empty($id)) {
        $query = "INSERT INTO services (category_id, name, description, price, gender, image) 
                  VALUES (:category_id, :name, :description, :price, :gender, :image)";
        $message = "Service added successfully!";
    } else {
        // Update service — keep old image if new one not uploaded
        if (empty($image_path)) {
            $query = "UPDATE services 
                      SET category_id=:category_id, name=:name, description=:description, price=:price, gender=:gender 
                      WHERE id=:id";
        } else {
            $query = "UPDATE services 
                      SET category_id=:category_id, name=:name, description=:description, price=:price, gender=:gender, image=:image 
                      WHERE id=:id";
        }
        $message = "Service updated successfully!";
    }

    $stmt = $db->prepare($query);
    if (!empty($id)) $stmt->bindParam(":id", $id);
    $stmt->bindParam(":category_id", $category_id);
    $stmt->bindParam(":name", $name);
    $stmt->bindParam(":description", $description);
    $stmt->bindParam(":price", $price);
    $stmt->bindParam(":gender", $gender);
    if (!empty($image_path)) $stmt->bindParam(":image", $image_path);

    if ($stmt->execute()) {
        $message_type = 'success';
    } else {
        $message = "Error saving service.";
        $message_type = 'error';
    }
}

// Handle Delete Service
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];

    // delete image file if exists
    $find_stmt = $db->prepare("SELECT image FROM services WHERE id = :id");
    $find_stmt->bindParam(":id", $delete_id);
    $find_stmt->execute();
    $img = $find_stmt->fetch(PDO::FETCH_ASSOC);
    if ($img && file_exists("../" . $img['image'])) {
        unlink("../" . $img['image']);
    }

    $delete_stmt = $db->prepare("DELETE FROM services WHERE id = :id");
    $delete_stmt->bindParam(":id", $delete_id);

    if ($delete_stmt->execute()) {
        $message = "Service deleted successfully!";
        $message_type = 'success';
    } else {
        $message = "Error deleting service.";
        $message_type = 'error';
    }
}

// Get all services
$services_query = "SELECT s.*, c.name as category_name 
                   FROM services s 
                   JOIN categories c ON s.category_id = c.id 
                   ORDER BY c.name, s.name";
$services_stmt = $db->prepare($services_query);
$services_stmt->execute();
$services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories
$categories_stmt = $db->prepare("SELECT * FROM categories ORDER BY name");
$categories_stmt->execute();
$categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get service for editing
$edit_service = null;
if (isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
    $edit_stmt = $db->prepare("SELECT * FROM services WHERE id = :id");
    $edit_stmt->bindParam(":id", $edit_id);
    $edit_stmt->execute();
    $edit_service = $edit_stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid mt-4">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Services</h1>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#serviceModal">
                    <i class="fas fa-plus me-1"></i> Add New Service
                </button>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type == 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Services Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">All Services</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Service Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Gender</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($services) > 0): ?>
                                    <?php foreach ($services as $service): 
                                        $img_path = !empty($service['image']) && file_exists("../" . $service['image']) 
                                                    ? "../" . $service['image'] 
                                                    : "../assets/images/placeholder.png";
                                    ?>
                                    <tr>
                                        <td>
                                            <img src="<?php echo $img_path; ?>" alt="Service Image" width="70" height="70" style="object-fit:cover; border-radius:8px;">
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($service['name']); ?></strong></td>
                                        <td><span class="badge bg-primary"><?php echo htmlspecialchars($service['category_name']); ?></span></td>
                                        <td><strong>Rs. <?php echo number_format($service['price'], 2); ?></strong></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $service['gender'] == 'both' ? 'info' : 
                                                    ($service['gender'] == 'male' ? 'primary' : 'danger'); 
                                            ?>">
                                                <?php echo ucfirst($service['gender']); ?>
                                            </span>
                                        </td>
                                        <td><small class="text-muted"><?php echo substr(htmlspecialchars($service['description']), 0, 50); ?>...</small></td>
                                        <td>
                                            <a href="?edit_id=<?php echo $service['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-edit me-1"></i>Edit
                                            </a>
                                            <a href="?delete_id=<?php echo $service['id']; ?>" class="btn btn-sm btn-outline-danger" 
                                               onclick="return confirm('Are you sure you want to delete this service?')">
                                                <i class="fas fa-trash me-1"></i>Delete
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">No services found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Add/Edit Service Modal -->
<div class="modal fade" id="serviceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo $edit_service ? 'Edit Service' : 'Add New Service'; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?php echo $edit_service['id'] ?? ''; ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Service Name *</label>
                            <input type="text" name="name" class="form-control" required value="<?php echo $edit_service['name'] ?? ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category *</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>"
                                        <?php echo ($edit_service['category_id'] ?? '') == $category['id'] ? 'selected' : ''; ?>>
                                        <?php echo $category['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description *</label>
                        <textarea name="description" class="form-control" rows="3" required><?php echo $edit_service['description'] ?? ''; ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Price (Rs) *</label>
                            <input type="number" name="price" class="form-control" required value="<?php echo $edit_service['price'] ?? ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender *</label>
                            <select name="gender" class="form-select" required>
                                <option value="female" <?php echo ($edit_service['gender'] ?? '') == 'female' ? 'selected' : ''; ?>>Female</option>
                                <option value="male" <?php echo ($edit_service['gender'] ?? '') == 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="both" <?php echo ($edit_service['gender'] ?? '') == 'both' ? 'selected' : ''; ?>>Both</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Service Image</label>
                        <input type="file" name="image" class="form-control">
                        <?php if (!empty($edit_service['image'])): ?>
                            <div class="mt-2">
                                <img src="../<?php echo $edit_service['image']; ?>" width="100" height="100" style="object-fit:cover; border-radius:8px;">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <?php echo $edit_service ? 'Update Service' : 'Add Service'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if(isset($_GET['edit_id'])): ?>
        var serviceModal = new bootstrap.Modal(document.getElementById('serviceModal'));
        serviceModal.show();
    <?php endif; ?>
});
</script>

<?php include '../includes/footer.php'; ?>
