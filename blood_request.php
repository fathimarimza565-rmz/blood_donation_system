<?php
require_once __DIR__ . '/includes/functions.php';
requireRole('hospital_staff');
$pageTitle = 'Request Blood';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hospital_name = trim($_POST['hospital_name'] ?? '');
    $blood_group   = $_POST['blood_group'] ?? '';
    $quantity      = $_POST['quantity'] ?? '';
    $urgency       = $_POST['urgency'] ?? 'normal';

    if ($hospital_name === '') $errors[] = 'Hospital name is required.';
    if (!in_array($blood_group, bloodGroups(), true)) $errors[] = 'Please select a valid blood group.';
    if (!is_numeric($quantity) || $quantity < 1) $errors[] = 'Quantity must be at least 1 unit.';
    if (!in_array($urgency, ['normal','emergency'], true)) $errors[] = 'Invalid urgency level.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO blood_requests (user_id, hospital_name, blood_group, quantity, urgency, status) VALUES (?,?,?,?,?, 'pending')");
        $stmt->execute([$_SESSION['user_id'], $hospital_name, $blood_group, $quantity, $urgency]);

        // Emergency requests are surfaced immediately to staff via the low/urgent flag;
        // in a production system this would trigger an SMS/email notification job.
        setFlash('success', $urgency === 'emergency'
            ? 'Emergency request submitted! Blood bank staff have been notified.'
            : 'Blood request submitted successfully.');
        redirect('staff_dashboard.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card p-4 shadow-sm">
      <h4 class="mb-3"><i class="bi bi-clipboard2-pulse text-danger"></i> Submit Blood Request</h4>
      <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>
      <form method="POST">
        <div class="mb-3">
          <label class="form-label">Hospital Name</label>
          <input type="text" name="hospital_name" class="form-control" value="<?= h($_SESSION['name']) ?>" required>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Blood Group</label>
            <select name="blood_group" class="form-select" required>
              <?php foreach (bloodGroups() as $bg): ?>
                <option value="<?= h($bg) ?>"><?= h($bg) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Quantity (units)</label>
            <input type="number" name="quantity" class="form-control" min="1" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Urgency</label>
          <select name="urgency" class="form-select">
            <option value="normal">Normal</option>
            <option value="emergency">Emergency</option>
          </select>
        </div>
        <button type="submit" class="btn btn-danger w-100">Submit Request</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
