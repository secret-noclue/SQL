<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$page_title = 'Home';
?>

<?php include 'includes/header.php'; ?>

<div class="hero-section bg-primary text-white py-5 mb-5">
    <div class="container text-center">
        <h1 class="display-4"><i class="fas fa-cut"></i> GMAXX Tailoring Shop</h1>
        <p class="lead">Professional Custom Tailoring Services</p>
        <p>Experience the finest in custom tailoring with over 20 years of expertise</p>
        <?php if (!isLoggedIn()): ?>
            <a href="auth/register.php" class="btn btn-light btn-lg">Get Started</a>
        <?php else: ?>
            <a href="user/appointments.php" class="btn btn-light btn-lg">Book Appointment</a>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <h2>Our Services</h2>
        <div class="row">
            <?php
            $services = getAllServices($pdo);
            foreach ($services as $service):
            ?>
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($service['name']); ?></h5>
                            <p class="card-text"><?php echo htmlspecialchars($service['description']); ?></p>
                            <p class="text-primary fw-bold"><?php echo formatCurrency($service['price']); ?></p>
                            <?php if (isLoggedIn()): ?>
                                <a href="user/appointments.php?service=<?php echo $service['id']; ?>" class="btn btn-primary">Book Now</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-star"></i> Why Choose Us?</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled">
                    <li><i class="fas fa-check text-success"></i> 20+ Years Experience</li>
                    <li><i class="fas fa-check text-success"></i> Expert Tailors</li>
                    <li><i class="fas fa-check text-success"></i> Premium Fabrics</li>
                    <li><i class="fas fa-check text-success"></i> Perfect Fit Guarantee</li>
                    <li><i class="fas fa-check text-success"></i> Fast Turnaround</li>
                </ul>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="fas fa-clock"></i> Business Hours</h5>
            </div>
            <div class="card-body">
                <p><strong>Monday - Friday:</strong> 9:00 AM - 7:00 PM</p>
                <p><strong>Saturday:</strong> 9:00 AM - 5:00 PM</p>
                <p><strong>Sunday:</strong> Closed</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
