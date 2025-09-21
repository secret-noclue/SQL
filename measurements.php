<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Handle measurement update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $chest = !empty($_POST['chest']) ? (float)$_POST['chest'] : null;
    $waist = !empty($_POST['waist']) ? (float)$_POST['waist'] : null;
    $hips = !empty($_POST['hips']) ? (float)$_POST['hips'] : null;
    $shoulder = !empty($_POST['shoulder']) ? (float)$_POST['shoulder'] : null;
    $sleeve_length = !empty($_POST['sleeve_length']) ? (float)$_POST['sleeve_length'] : null;
    $neck = !empty($_POST['neck']) ? (float)$_POST['neck'] : null;
    $inseam = !empty($_POST['inseam']) ? (float)$_POST['inseam'] : null;
    $outseam = !empty($_POST['outseam']) ? (float)$_POST['outseam'] : null;
    $notes = sanitize($_POST['notes']);

    // Check if measurements already exist
    $stmt = $pdo->prepare("SELECT id FROM measurements WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Update existing measurements
        $stmt = $pdo->prepare("UPDATE measurements SET chest = ?, waist = ?, hips = ?, shoulder = ?, sleeve_length = ?, neck = ?, inseam = ?, outseam = ?, notes = ? WHERE user_id = ?");
        $result = $stmt->execute([$chest, $waist, $hips, $shoulder, $sleeve_length, $neck, $inseam, $outseam, $notes, $user_id]);
    } else {
        // Insert new measurements
        $stmt = $pdo->prepare("INSERT INTO measurements (user_id, chest, waist, hips, shoulder, sleeve_length, neck, inseam, outseam, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([$user_id, $chest, $waist, $hips, $shoulder, $sleeve_length, $neck, $inseam, $outseam, $notes]);
    }

    if ($result) {
        $success = "Measurements saved successfully!";
    } else {
        $errors[] = "Failed to save measurements. Please try again.";
    }
}

// Get current measurements
$stmt = $pdo->prepare("SELECT * FROM measurements WHERE user_id = ?");
$stmt->execute([$user_id]);
$measurements = $stmt->fetch(PDO::FETCH_ASSOC);

$page_title = 'Measurements';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-ruler"></i> My Measurements</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Upper Body</h5>
                            
                            <div class="mb-3">
                                <label for="chest" class="form-label">Chest (inches)</label>
                                <input type="number" step="0.1" class="form-control" id="chest" name="chest" 
                                       value="<?php echo $measurements ? $measurements['chest'] : ''; ?>" 
                                       placeholder="e.g., 40.5">
                            </div>

                            <div class="mb-3">
                                <label for="waist" class="form-label">Waist (inches)</label>
                                <input type="number" step="0.1" class="form-control" id="waist" name="waist" 
                                       value="<?php echo $measurements ? $measurements['waist'] : ''; ?>" 
                                       placeholder="e.g., 34.0">
                            </div>

                            <div class="mb-3">
                                <label for="shoulder" class="form-label">Shoulder Width (inches)</label>
                                <input type="number" step="0.1" class="form-control" id="shoulder" name="shoulder" 
                                       value="<?php echo $measurements ? $measurements['shoulder'] : ''; ?>" 
                                       placeholder="e.g., 18.5">
                            </div>

                            <div class="mb-3">
                                <label for="sleeve_length" class="form-label">Sleeve Length (inches)</label>
                                <input type="number" step="0.1" class="form-control" id="sleeve_length" name="sleeve_length" 
                                       value="<?php echo $measurements ? $measurements['sleeve_length'] : ''; ?>" 
                                       placeholder="e.g., 25.0">
                            </div>

                            <div class="mb-3">
                                <label for="neck" class="form-label">Neck (inches)</label>
                                <input type="number" step="0.1" class="form-control" id="neck" name="neck" 
                                       value="<?php echo $measurements ? $measurements['neck'] : ''; ?>" 
                                       placeholder="e.g., 16.0">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h5>Lower Body</h5>
                            
                            <div class="mb-3">
                                <label for="hips" class="form-label">Hips (inches)</label>
                                <input type="number" step="0.1" class="form-control" id="hips" name="hips" 
                                       value="<?php echo $measurements ? $measurements['hips'] : ''; ?>" 
                                       placeholder="e.g., 38.0">
                            </div>

                            <div class="mb-3">
                                <label for="inseam" class="form-label">Inseam (inches)</label>
                                <input type="number" step="0.1" class="form-control" id="inseam" name="inseam" 
                                       value="<?php echo $measurements ? $measurements['inseam'] : ''; ?>" 
                                       placeholder="e.g., 32.0">
                            </div>

                            <div class="mb-3">
                                <label for="outseam" class="form-label">Outseam (inches)</label>
                                <input type="number" step="0.1" class="form-control" id="outseam" name="outseam" 
                                       value="<?php echo $measurements ? $measurements['outseam'] : ''; ?>" 
                                       placeholder="e.g., 42.0">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Additional Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" 
                                  placeholder="Any additional fitting preferences or notes..."><?php echo $measurements ? htmlspecialchars($measurements['notes']) : ''; ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <?php echo $measurements ? 'Update' : 'Save'; ?> Measurements
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-info-circle"></i> Measurement Guide</h5>
            </div>
            <div class="card-body">
                <h6>How to Measure:</h6>
                <ul class="small">
                    <li><strong>Chest:</strong> Around the fullest part of your chest</li>
                    <li><strong>Waist:</strong> Around your natural waistline</li>
                    <li><strong>Hips:</strong> Around the fullest part of your hips</li>
                    <li><strong>Shoulder:</strong> From shoulder point to shoulder point</li>
                    <li><strong>Sleeve:</strong> From shoulder to wrist</li>
                    <li><strong>Neck:</strong> Around the base of your neck</li>
                    <li><strong>Inseam:</strong> From crotch to ankle</li>
                    <li><strong>Outseam:</strong> From waist to ankle</li>
                </ul>
                
                <div class="alert alert-info">
                    <small><i class="fas fa-lightbulb"></i> <strong>Tip:</strong> For best results, have someone help you take measurements while wearing well-fitted undergarments.</small>
                </div>
            </div>
        </div>

        <?php if ($measurements): ?>
        <div class="card mt-3">
            <div class="card-header">
                <h5><i class="fas fa-history"></i> Last Updated</h5>
            </div>
            <div class="card-body">
                <p><strong>Created:</strong><br><?php echo formatDate($measurements['created_at']); ?></p>
                <p><strong>Last Updated:</strong><br><?php echo formatDate($measurements['updated_at']); ?></p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
