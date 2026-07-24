<?php
require_once __DIR__ . '/includes/functions.php';
requireRole('donor');
$pageTitle = 'Schedule Donation';

$donorId = $_SESSION['donor_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date     = $_POST['donation_date'] ?? '';
    $quantity = $_POST['quantity'] ?? 1;
    $notes    = trim($_POST['notes'] ?? '');

    $today = new DateTime('today');
    $chosen = DateTime::createFromFormat('Y-m-d', $date);

    if (!$chosen || $chosen < $today) {
        $errors[] = 'Please choose a valid future date.';
    }
    if (!is_numeric($quantity) || $quantity < 1 || $quantity > 2) {
        $errors[] = 'Quantity must be 1 or 2 units.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO blood_donations (donor_id, donation_date, quantity, status, notes) VALUES (?,?,?,'scheduled',?)");
        $stmt->execute([$donorId, $date, $quantity, $notes]);
        setFlash('success', 'Donation appointment scheduled successfully!');
        redirect('donor_dashboard.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card p-4 shadow-sm">
      <h4 class="mb-3"><i class="bi bi-calendar-plus text-danger"></i> Schedule a Donation</h4>
      <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>
      <form method="POST">
        <div class="mb-3">
          <label class="form-label">Preferred Date</label>
          <input type="date" name="donation_date" class="form-control" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Quantity (units of 450ml)</label>
          <select name="quantity" class="form-select">
            <option value="1">1</option>
            <option value="2">2</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Notes (optional)</label>
          <textarea name="notes" class="form-control" rows="3" placeholder="Any health notes for the blood bank staff..."></textarea>
        </div>
        <button type="submit" class="btn btn-danger w-100">Confirm Appointment</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
