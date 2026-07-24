<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Home';

// Pull live stock so the home page shows real availability
$stmt = $pdo->query("SELECT blood_group, quantity FROM blood_stock ORDER BY blood_group");
$stock = $stmt->fetchAll();

// Quick counts for the "About" strip
$totalDonors = $pdo->query("SELECT COUNT(*) FROM donors")->fetchColumn();
$totalDonations = $pdo->query("SELECT COUNT(*) FROM blood_donations WHERE status='completed'")->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<div class="hero text-center mb-5">
  <div class="container">
    <h1 class="display-5">Every Drop Counts</h1>
    <p class="lead">A faster, digital way to connect donors, blood banks, and hospitals.</p>
    <?php if (!isLoggedIn()): ?>
      <a href="register.php" class="btn btn-light btn-lg me-2"><i class="bi bi-person-plus"></i> Become a Donor</a>
      <a href="login.php" class="btn btn-outline-light btn-lg">Login</a>
    <?php else: ?>
      <a href="<?= $_SESSION['role'] === 'donor' ? 'donor_dashboard.php' : 'staff_dashboard.php' ?>" class="btn btn-light btn-lg">
        Go to Dashboard
      </a>
    <?php endif; ?>
  </div>
</div>

<section class="mb-5">
  <h3 class="mb-3">About Blood Donation</h3>
  <div class="row g-3">
    <div class="col-md-4">
      <div class="card stat-card p-3 text-center h-100">
        <i class="bi bi-people-fill fs-1 text-danger"></i>
        <h4 class="mt-2"><?= (int)$totalDonors ?></h4>
        <p class="text-muted mb-0">Registered Donors</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card stat-card p-3 text-center h-100">
        <i class="bi bi-heart-pulse-fill fs-1 text-danger"></i>
        <h4 class="mt-2"><?= (int)$totalDonations ?></h4>
        <p class="text-muted mb-0">Successful Donations</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card stat-card p-3 text-center h-100">
        <i class="bi bi-clock-history fs-1 text-danger"></i>
        <h4 class="mt-2">24/7</h4>
        <p class="text-muted mb-0">Emergency Request Handling</p>
      </div>
    </div>
  </div>
  <p class="text-muted mt-3">
    One blood donation can help save up to three lives. Whole blood can be donated roughly
    every 3 months. Register as a donor so hospitals and blood banks can find you quickly
    during an emergency.
  </p>
</section>

<section class="mb-5">
  <h3 class="mb-3">Available Blood Groups</h3>
  <div class="row g-3 text-center">
    <?php foreach ($stock as $s): ?>
      <div class="col-6 col-md-3">
        <div class="card stat-card p-3">
          <div class="blood-badge"><?= h($s['blood_group']) ?></div>
          <strong><?= (int)$s['quantity'] ?> units</strong>
          <span class="badge <?= $s['quantity'] < 10 ? 'bg-danger' : 'bg-success' ?> mt-2">
            <?= $s['quantity'] < 10 ? 'Low Stock' : 'Available' ?>
          </span>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="mb-5" id="contact">
  <h3 class="mb-3">Contact Section</h3>
  <div class="card p-4">
    <div class="row">
      <div class="col-md-4"><i class="bi bi-geo-alt-fill text-danger"></i> Central Blood Bank, Main Street</div>
      <div class="col-md-4"><i class="bi bi-telephone-fill text-danger"></i> +977-1-1234567</div>
      <div class="col-md-4"><i class="bi bi-envelope-fill text-danger"></i> contact@bdms.test</div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
