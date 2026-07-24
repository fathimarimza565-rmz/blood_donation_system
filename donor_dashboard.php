<?php
require_once __DIR__ . '/includes/functions.php';
requireRole('donor');
$pageTitle = 'Donor Dashboard';

$donorId = $_SESSION['donor_id'];

$stmt = $pdo->prepare("SELECT d.*, u.name, u.email FROM donors d JOIN users u ON u.user_id = d.user_id WHERE d.donor_id = ?");
$stmt->execute([$donorId]);
$donor = $stmt->fetch();

$totalDonations = $pdo->prepare("SELECT COUNT(*) FROM blood_donations WHERE donor_id = ? AND status='completed'");
$totalDonations->execute([$donorId]);
$totalDonations = $totalDonations->fetchColumn();

$upcoming = $pdo->prepare("SELECT * FROM blood_donations WHERE donor_id = ? AND status='scheduled' ORDER BY donation_date ASC LIMIT 5");
$upcoming->execute([$donorId]);
$upcoming = $upcoming->fetchAll();

// Eligibility: must wait ~90 days since last completed donation
$eligible = true;
$nextEligibleDate = null;
if ($donor['last_donation_date']) {
    $next = new DateTime($donor['last_donation_date']);
    $next->modify('+90 days');
    $nextEligibleDate = $next;
    $eligible = (new DateTime()) >= $next;
}

require_once __DIR__ . '/includes/header.php';
?>

<h3 class="mb-4">Welcome, <?= h($donor['name']) ?> <span class="badge bg-danger"><?= h($donor['blood_group']) ?></span></h3>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card stat-card p-3 text-center">
      <i class="bi bi-heart-pulse fs-1 text-danger"></i>
      <h4 class="mt-2"><?= (int)$totalDonations ?></h4>
      <p class="text-muted mb-0">Total Donations</p>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card stat-card p-3 text-center">
      <i class="bi bi-calendar-check fs-1 text-danger"></i>
      <h4 class="mt-2"><?= count($upcoming) ?></h4>
      <p class="text-muted mb-0">Upcoming Appointments</p>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card stat-card p-3 text-center">
      <i class="bi bi-<?= $eligible ? 'check-circle text-success' : 'clock text-warning' ?> fs-1"></i>
      <h4 class="mt-2"><?= $eligible ? 'Eligible' : 'Not Yet' ?></h4>
      <p class="text-muted mb-0">
        <?= $eligible ? 'You can donate now' : 'Eligible from ' . $nextEligibleDate->format('d M Y') ?>
      </p>
    </div>
  </div>
</div>

<div class="card p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Upcoming Appointments</h5>
    <a href="schedule_donation.php" class="btn btn-sm btn-danger"><i class="bi bi-plus-lg"></i> Schedule New</a>
  </div>
  <?php if (empty($upcoming)): ?>
    <p class="text-muted mb-0">No upcoming appointments scheduled.</p>
  <?php else: ?>
    <table class="table table-hover">
      <thead><tr><th>Date</th><th>Quantity (units)</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($upcoming as $u): ?>
          <tr>
            <td><?= h($u['donation_date']) ?></td>
            <td><?= (int)$u['quantity'] ?></td>
            <td><span class="badge bg-info text-dark"><?= h($u['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
