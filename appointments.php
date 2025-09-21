<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Handle appointment booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    $service_id = (int)$_POST['service_id'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $notes = sanitize($_POST['notes']);

    // Validation
    if (empty($service_id)) $errors[] = "Please select a service";
    if (empty($appointment_date)) $errors[] = "Please select a date";
    if (empty($appointment_time)) $errors[] = "Please select a time";
    
    // Check if date is not in the past
    if (strtotime($appointment_date) < strtotime(date('Y-m-d'))) {
        $errors[] = "Appointment date cannot be in the past";
    }

    // Check if time slot is available
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM appointments WHERE appointment_date = ? AND appointment_time = ? AND status != 'cancelled'");
        $stmt->execute([$appointment_date, $appointment_time]);
        if ($stmt->fetch()) {
            $errors[] = "This time slot is already booked";
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO appointments (user_id, service_id, appointment_date, appointment_time, notes) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $service_id, $appointment_date, $appointment_time, $notes])) {
            $success = "Appointment booked successfully!";
        } else {
            $errors[] = "Failed to book appointment. Please try again.";
        }
    }
}

// Handle appointment cancellation
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $appointment_id = (int)$_GET['cancel'];
    $stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$appointment_id, $user_id])) {
        setFlashMessage('success', 'Appointment cancelled successfully.');
        header('Location: appointments.php');
        exit();
    }
}

// Get user's appointments
$stmt = $pdo->prepare("
    SELECT a.*, s.name as service_name, s.price, s.duration 
    FROM appointments a 
    JOIN services s ON a.service_id = s.id 
    WHERE a.user_id = ? 
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->execute([$user_id]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all services
$services = getAllServices($pdo);

$page_title = 'Appointments';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-calendar"></i> My Appointments</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bookingModal">
        <i class="fas fa-plus"></i> Book New Appointment
    </button>
</div>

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

<div class="card">
    <div class="card-body">
        <?php if (empty($appointments)): ?>
            <div class="text-center py-4">
                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                <h5>No Appointments Yet</h5>
                <p class="text-muted">Book your first appointment to get started!</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bookingModal">
                    Book Appointment
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Date & Time</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Notes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($appointment['service_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo formatCurrency($appointment['price']); ?></small>
                                </td>
                                <td>
                                    <?php echo formatDate($appointment['appointment_date']); ?><br>
                                    <small><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></small>
                                </td>
                                <td><?php echo $appointment['duration']; ?> min</td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $appointment['status'] == 'confirmed' ? 'success' : 
                                            ($appointment['status'] == 'pending' ? 'warning' : 
                                            ($appointment['status'] == 'completed' ? 'info' : 'danger')); 
                                    ?>">
                                        <?php echo ucfirst($appointment['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($appointment['notes']); ?></td>
                                <td>
                                    <?php if ($appointment['status'] == 'pending' || $appointment['status'] == 'confirmed'): ?>
                                        <a href="?cancel=<?php echo $appointment['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Are you sure you want to cancel this appointment?')">
                                            Cancel
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Booking Modal -->
<div class="modal fade" id="bookingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Book New Appointment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="service_id" class="form-label">Service</label>
                        <select class="form-select" id="service_id" name="service_id" required>
                            <option value="">Select a service</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?php echo $service['id']; ?>" 
                                        <?php echo (isset($_GET['service']) && $_GET['service'] == $service['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($service['name']); ?> - <?php echo formatCurrency($service['price']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="appointment_date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="appointment_date" name="appointment_date" 
                               min="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="appointment_time" class="form-label">Time</label>
                        <select class="form-select" id="appointment_time" name="appointment_time" required>
                            <option value="">Select time</option>
                            <?php
                            for ($hour = 9; $hour <= 17; $hour++) {
                                for ($minute = 0; $minute < 60; $minute += 30) {
                                    $time = sprintf('%02d:%02d', $hour, $minute);
                                    $display_time = date('g:i A', strtotime($time));
                                    echo "<option value='$time'>$display_time</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes (Optional)</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" 
                                  placeholder="Any special requirements or notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="book_appointment" class="btn btn-primary">Book Appointment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
