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

// Handle Add/Edit Category
if($_POST) {
    $id = $_POST['id'] ?? '';
    $name = $_POST['name'];
    $description = $_POST['description'];
    
    if(empty($id)) {
        // Add new category
        $query = "INSERT INTO categories SET name=:name, description=:description";
        $message = "Category added successfully!";
    } else {
        // Update category
        $query = "UPDATE categories SET name=:name, description=:description WHERE id=:id";
        $message = "Category updated successfully!";
    }
    
    $stmt = $db->prepare($query);
    if(!empty($id)) $stmt->bindParam(":id", $id);
    $stmt->bindParam(":name", $name);
    $stmt->bindParam(":description", $description);
    
    if($stmt->execute()) {
        $message_type = 'success';
    } else {
        $message = "Error saving category.";
        $message_type = 'error';
    }
}

// Handle Delete Category
if(isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    
    // Check if category has services
    $check_query = "SELECT COUNT(*) FROM services WHERE category_id = :id";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(":id", $delete_id);
    $check_stmt->execute();
    $service_count = $check_stmt->fetchColumn();
    
    if($service_count > 0) {
        $message = "Cannot delete category. There are services associated with this category.";
        $message_type = 'error';
    } else {
        $delete_query = "DELETE FROM categories WHERE id = :id";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->bindParam(":id", $delete_id);
        
        if($delete_stmt->execute()) {
            $message = "Category deleted successfully!";
            $message_type = 'success';
        } else {
            $message = "Error deleting category.";
            $message_type = 'error';
        }
    }
}

// Get all categories
$categories_query = "SELECT c.*, COUNT(s.id) as service_count 
                    FROM categories c 
                    LEFT JOIN services s ON c.id = s.category_id 
                    GROUP BY c.id 
                    ORDER BY c.name";
$categories_stmt = $db->prepare($categories_query);
$categories_stmt->execute();
$categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get category for editing
$edit_category = null;
if(isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
    $edit_query = "SELECT * FROM categories WHERE id = :id";
    $edit_stmt = $db->prepare($edit_query);
    $edit_stmt->bindParam(":id", $edit_id);
    $edit_stmt->execute();
    $edit_category = $edit_stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<?php include '../includes/header.php'; ?>

<div class="container-fluid mt-4">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Categories</h1>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal">
                    <i class="fas fa-plus me-1"></i>Add New Category
                </button>
            </div>

            <?php if($message): ?>
                <div class="alert alert-<?php echo $message_type == 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Categories Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Service Categories</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Category Name</th>
                                    <th>Description</th>
                                    <th>Services Count</th>
                                    <th>Created Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($categories) > 0): ?>
                                    <?php foreach($categories as $category): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $category['name']; ?></strong>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?php echo $category['description']; ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $category['service_count']; ?> services</span>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?php echo date('M j, Y', strtotime($category['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <a href="?edit_id=<?php echo $category['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-edit me-1"></i>Edit
                                            </a>
                                            <a href="?delete_id=<?php echo $category['id']; ?>" class="btn btn-sm btn-outline-danger" 
                                               onclick="return confirm('Are you sure you want to delete this category?')">
                                                <i class="fas fa-trash me-1"></i>Delete
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            <i class="fas fa-tags fa-2x text-muted mb-3"></i>
                                            <p class="text-muted">No categories found. Add your first category!</p>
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

<!-- Add/Edit Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo $edit_category ? 'Edit Category' : 'Add New Category'; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?php echo $edit_category['id'] ?? ''; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Category Name *</label>
                        <input type="text" name="name" class="form-control" 
                               value="<?php echo $edit_category['name'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description *</label>
                        <textarea name="description" class="form-control" rows="3" required><?php echo $edit_category['description'] ?? ''; ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <?php echo $edit_category ? 'Update Category' : 'Add Category'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if(isset($_GET['edit_id'])): ?>
        var categoryModal = new bootstrap.Modal(document.getElementById('categoryModal'));
        categoryModal.show();
    <?php endif; ?>
});
</script>

<?php include '../includes/footer.php'; ?>