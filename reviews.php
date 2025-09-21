<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_review'])) {
    $order_id = (int)$_POST['order_id'];
    $rating = (int)$_POST['rating'];
    $comment = sanitize($_POST['comment']);

    // Validate that the order belongs to the user and is delivered
    $stmt = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ? AND status = 'delivered'");
    $stmt->execute([$order_id, $user_id]);
    
    if ($stmt->fetch()) {
        // Check if review already exists
        $stmt = $pdo->prepare("SELECT id FROM reviews WHERE order_id = ? AND user_id = ?");
        $stmt->execute([$order_id, $user_id]);
        
        if (!$stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO reviews (user_id, order_id, rating, comment) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$user_id, $order_id, $rating, $comment])) {
                setFlashMessage('success', 'Review submitted successfully!');
                header('Location: reviews.php');
                exit();
            }
        }
    }
}

// Get user's reviews
$stmt = $pdo->prepare("
    SELECT r.*, o.id as order_id, s.name as service_name, o.order_date
    FROM reviews r 
    JOIN orders o ON r.order_id = o.id 
    JOIN services s ON o.service_id = s.id 
    WHERE r.user_id = ? 
    ORDER BY r.created_at DESC
");
$stmt->execute([$user_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'My Reviews';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-star"></i> My Reviews</h2>
</div>

<div class="row">
    <?php if (empty($reviews)): ?>
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-star fa-3x text-muted mb-3"></i>
                    <h5>No Reviews Yet</h5>
                    <p class="text-muted">Complete an order to leave your first review!</p>
                    <a href="orders.php" class="btn btn-primary">View Orders</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($reviews as $review): ?>
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><?php echo htmlspecialchars($review['service_name']); ?></h6>
                        <div class="rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="card-text"><?php echo htmlspecialchars($review['comment']); ?></p>
                        
                        <div class="row text-sm text-muted">
                            <div class="col-6">
                                <small><strong>Order Date:</strong><br><?php echo formatDate($review['order_date']); ?></small>
                            </div>
                            <div class="col-6">
                                <small><strong>Review Date:</strong><br><?php echo formatDate($review['created_at']); ?></small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
