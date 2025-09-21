<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Handle new order
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    $service_id = (int)$_POST['service_id'];
    $quantity = (int)$_POST['quantity'];
    $delivery_date = $_POST['delivery_date'];
    $special_instructions = sanitize($_POST['special_instructions']);

    // Get service price
    $stmt = $pdo->prepare("SELECT price FROM services WHERE id = ?");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($service) {
        $total_amount = $service['price'] * $quantity;
        $order_date = date('Y-m-d');

        $stmt = $pdo->prepare("INSERT INTO orders (user_id, service_id, quantity, total_amount, order_date, delivery_date, special_instructions) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$user_id, $service_id, $quantity, $total_amount, $order_date, $delivery_date, $special_instructions])) {
            setFlashMessage('success', 'Order placed successfully!');
            header('Location: orders.php');
            exit();
        }
    }
}

// Get user's orders
$stmt = $pdo->prepare("
    SELECT o.*, s.name as service_name, s.description 
    FROM orders o 
    JOIN services s ON o.service_id = s.id 
    WHERE o.user_id = ? 
    ORDER BY o.created_at DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$services = getAllServices($pdo);

$page_title = 'Orders';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-shopping-bag"></i> My Orders</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#orderModal">
        <i class="fas fa-plus"></i> Place New Order
    </button>
</div>

<div class="row">
    <?php if (empty($orders)): ?>
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                    <h5>No Orders Yet</h5>
                    <p class="text-muted">Place your first order to get started!</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#orderModal">
                        Place Order
                    </button>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Order #<?php echo $order['id']; ?></h6>
                        <span class="badge bg-<?php 
                            echo $order['status'] == 'delivered' ? 'success' : 
                                ($order['status'] == 'ready' ? 'info' : 
                                ($order['status'] == 'in_progress' ? 'warning' : 
                                ($order['status'] == 'pending' ? 'secondary' : 'danger'))); 
                        ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <h6><?php echo htmlspecialchars($order['service_name']); ?></h6>
                        <p class="text-muted small"><?php echo htmlspecialchars($order['description']); ?></p>
                        
                        <div class="row text-sm">
                            <div class="col-6">
                                <strong>Quantity:</strong> <?php echo $order['quantity']; ?>
                            </div>
                            <div class="col-6">
                                <strong>Total:</strong> <?php echo formatCurrency($order['total_amount']); ?>
                            </div>
                        </div>
                        
                        <div class="row text-sm mt-2">
                            <div class="col-6">
                                <strong>Order Date:</strong><br>
                                <small><?php echo formatDate($order['order_date']); ?></small>
                            </div>
                            <div class="col-6">
                                <strong>Delivery Date:</strong><br>
                                <small><?php echo $order['delivery_date'] ? formatDate($order['delivery_date']) : 'TBD'; ?></small>
                            </div>
                        </div>

                        <?php if ($order['special_instructions']): ?>
                            <div class="mt-2">
                                <strong>Instructions:</strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($order['special_instructions']); ?></small>
                            </div>
                        <?php endif; ?>

                        <?php if ($order['status'] == 'delivered'): ?>
                            <div class="mt-3">
                                <?php
                                // Check if review exists
                                $stmt = $pdo->prepare("SELECT id FROM reviews WHERE order_id = ? AND user_id = ?");
                                $stmt->execute([$order['id'], $user_id]);
                                $review_exists = $stmt->fetch();
                                ?>
                                
                                <?php if (!$review_exists): ?>
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="openReviewModal(<?php echo $order['id']; ?>, '<?php echo htmlspecialchars($order['service_name']); ?>')">
                                        <i class="fas fa-star"></i> Write Review
                                    </button>
                                <?php else: ?>
                                    <small class="text-success"><i class="fas fa-check"></i> Review submitted</small>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Order Modal -->
<div class="modal fade" id="orderModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Place New Order</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="service_id" class="form-label">Service</label>
                        <select class="form-select" id="service_id" name="service_id" required onchange="updatePrice()">
                            <option value="">Select a service</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?php echo $service['id']; ?>" data-price="<?php echo $service['price']; ?>">
                                    <?php echo htmlspecialchars($service['name']); ?> - <?php echo formatCurrency($service['price']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="quantity" class="form-label">Quantity</label>
                        <input type="number" class="form-control" id="quantity" name="quantity" 
                               min="1" value="1" required onchange="updatePrice()">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Total Amount</label>
                        <div class="form-control" id="total_display">$0.00</div>
                    </div>

                    <div class="mb-3">
                        <label for="delivery_date" class="form-label">Preferred Delivery Date</label>
                        <input type="date" class="form-control" id="delivery_date" name="delivery_date" 
                               min="<?php echo date('Y-m-d', strtotime('+3 days')); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="special_instructions" class="form-label">Special Instructions</label>
                        <textarea class="form-control" id="special_instructions" name="special_instructions" 
                                  rows="3"
                                  placeholder="Any special requirements, fabric preferences, style notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="place_order" class="btn btn-primary">Place Order</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="reviews.php">
                <div class="modal-header">
                    <h5 class="modal-title">Write Review</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="review_order_id" name="order_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Service</label>
                        <div id="review_service_name" class="form-control-plaintext"></div>
                    </div>

                    <div class="mb-3">
                        <label for="rating" class="form-label">Rating</label>
                        <div class="rating-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="star" data-rating="<?php echo $i; ?>">
                                    <i class="far fa-star"></i>
                                </span>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" id="rating" name="rating" required>
                    </div>

                    <div class="mb-3">
                        <label for="comment" class="form-label">Comment</label>
                        <textarea class="form-control" id="comment" name="comment" rows="4" 
                                  placeholder="Share your experience..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="submit_review" class="btn btn-primary">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updatePrice() {
    const serviceSelect = document.getElementById('service_id');
    const quantityInput = document.getElementById('quantity');
    const totalDisplay = document.getElementById('total_display');
    
    const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
    const price = selectedOption.getAttribute('data-price') || 0;
    const quantity = quantityInput.value || 1;
    const total = price * quantity;
    
    totalDisplay.textContent = '$' + total.toFixed(2);
}

function openReviewModal(orderId, serviceName) {
    document.getElementById('review_order_id').value = orderId;
    document.getElementById('review_service_name').textContent = serviceName;
    new bootstrap.Modal(document.getElementById('reviewModal')).show();
}

// Rating stars functionality
document.addEventListener('DOMContentLoaded', function() {
    const stars = document.querySelectorAll('.star');
    const ratingInput = document.getElementById('rating');
    
    stars.forEach(star => {
        star.addEventListener('click', function() {
            const rating = this.getAttribute('data-rating');
            ratingInput.value = rating;
            
            stars.forEach((s, index) => {
                const icon = s.querySelector('i');
                if (index < rating) {
                    icon.className = 'fas fa-star text-warning';
                } else {
                    icon.className = 'far fa-star';
                }
            });
        });
        
        star.addEventListener('mouseover', function() {
            const rating = this.getAttribute('data-rating');
            
            stars.forEach((s, index) => {
                const icon = s.querySelector('i');
                if (index < rating) {
                    icon.className = 'fas fa-star text-warning';
                } else {
                    icon.className = 'far fa-star';
                }
            });
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
