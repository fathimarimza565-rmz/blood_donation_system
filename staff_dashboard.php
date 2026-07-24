<?php
require_once __DIR__ . '/includes/functions.php';
requireRole(['blood_bank_staff', 'hospital_staff']);
$pageTitle = 'Dashboard';
$role = $_SESSION['role'];

if ($role === 'blood_bank_staff') {
    $totalDonors    = $pdo->query("SELECT COUNT(*) FROM donors")->fetchColumn();
    $totalStock     = $pdo->query("SELECT COALESCE(SUM(quantity),0) FROM blood_stock")->fetchColumn();
    $pendingReq     = $pdo->query("SELECT COUNT(*) FROM blood_requests WHERE status='pending'")->fetchColumn();
    $emergencyReq   = $pdo->query("SELECT COUNT(*) FROM blood_requests WHERE status='pending' AND urgency='emergency'")->fetchColumn();
    $recentDonations = $pdo->query("SELECT bd.*, u.name FROM blood_donations bd
                                     JOIN donors d ON d.donor_id = bd.donor_id
                                     JOIN users u ON u.user_id = d.user_id
                                     ORDER BY bd.created_at DESC LIMIT 5")->fetchAll();
    $lowStock = $pdo->query("SELECT * FROM blood_stock WHERE quantity < 10 ORDER BY quantity ASC")->fetchAll();
} else {
    // hospital_staff: show only their own requests
    $stmt = $pdo->prepare("SELECT * FROM blood_requests WHERE user_id = ? ORDER BY request_date DESC LIMIT 10");
    $stmt->execute([$_SESSION['user_id']]);
    $myRequests = $stmt->fetchAll();

    $counts = $pdo->prepare("SELECT status, COUNT(*) c FROM blood_requests WHERE user_id = ? GROUP BY status");
    $counts->execute([$_SESSION['user_id']]);
    $statusCounts = ['pending'=>0,'approved'=>0,'rejected'=>0];
    foreach ($counts->fetchAll() as $c) { $statusCounts[$c['status']] = $c['c']; }
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($role === 'blood_bank_staff'): ?>

  <h4 class="mb-4"><i class="bi bi-speedometer2 text-danger"></i> Blood Bank Staff Dashboard</h4>

  <?php if ($emergencyReq > 0): ?>
    <div class="alert alert-danger d-flex align-items-center">
      <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i>
      <div><strong><?= (int)$emergencyReq ?></strong> emergency blood request(s) awaiting approval.
      <a href="manage_requests.php" class="alert-link">Review now</a></div>
    </div>
  <?php endif; ?>

  <div class="row g-3 mb-4">
    <div class="col-md-3">
      <div class="card stat-card p-3 text-center"><i class="bi bi-people-fill fs-1 text-danger"></i>
        <h4 class="mt-2"><?= (int)$totalDonors ?></h4><p class="text-muted mb-0">Total Donors</p></div>
    </div>
    <div class="col-md-3">
      <div class="card stat-card p-3 text-center"><i class="bi bi-droplet-fill fs-1 text-danger"></i>
        <h4 class="mt-2"><?= (int)$totalStock ?></h4><p class="text-muted mb-0">Units in Stock</p></div>
    </div>
    <div class="col-md-3">
      <div class="card stat-card p-3 text-center"><i class="bi bi-hourglass-split fs-1 text-danger"></i>
        <h4 class="mt-2"><?= (int)$pendingReq ?></h4><p class="text-muted mb-0">Pending Requests</p></div>
    </div>
    <div class="col-md-3">
      <div class="card stat-card p-3 text-center"><i class="bi bi-exclamation-circle-fill fs-1 text-danger"></i>
        <h4 class="mt-2"><?= (int)$emergencyReq ?></h4><p class="text-muted mb-0">Emergency Requests</p></div>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-6">
      <div class="card p-3 h-100">
        <h6>Recent Donations</h6>
        <?php if (empty($recentDonations)): ?>
          <p class="text-muted mb-0">No donations recorded yet.</p>
        <?php else: ?>
          <table class="table table-sm">
            <thead><tr><th>Donor</th><th>Date</th><th>Qty</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($recentDonations as $r): ?>
              <tr><td><?= h($r['name']) ?></td><td><?= h($r['donation_date']) ?></td><td><?= (int)$r['quantity'] ?></td>
                <td><span class="badge bg-secondary"><?= h($r['status']) ?></span></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card p-3 h-100">
        <h6>Low Stock Alerts</h6>
        <?php if (empty($lowStock)): ?>
          <p class="text-muted mb-0">All blood groups are sufficiently stocked.</p>
        <?php else: ?>
          <ul class="list-group">
            <?php foreach ($lowStock as $s): ?>
              <li class="list-group-item d-flex justify-content-between">
                <span><?= h($s['blood_group']) ?></span>
                <span class="badge bg-danger"><?= (int)$s['quantity'] ?> units</span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>

<?php else: /* hospital_staff */ ?>

  <h4 class="mb-4"><i class="bi bi-hospital text-danger"></i> Hospital Staff Dashboard</h4>

  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card stat-card p-3 text-center"><i class="bi bi-hourglass-split fs-1 text-warning"></i>
        <h4 class="mt-2"><?= (int)$statusCounts['pending'] ?></h4><p class="text-muted mb-0">Pending</p></div>
    </div>
    <div class="col-md-4">
      <div class="card stat-card p-3 text-center"><i class="bi bi-check-circle-fill fs-1 text-success"></i>
        <h4 class="mt-2"><?= (int)$statusCounts['approved'] ?></h4><p class="text-muted mb-0">Approved</p></div>
    </div>
    <div class="col-md-4">
      <div class="card stat-card p-3 text-center"><i class="bi bi-x-circle-fill fs-1 text-danger"></i>
        <h4 class="mt-2"><?= (int)$statusCounts['rejected'] ?></h4><p class="text-muted mb-0">Rejected</p></div>
    </div>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">My Recent Requests</h5>
    <a href="blood_request.php" class="btn btn-danger btn-sm"><i class="bi bi-plus-lg"></i> New Request</a>
  </div>
  <div class="card p-3">
    <?php if (empty($myRequests)): ?>
      <p class="text-muted mb-0">You haven't submitted any blood requests yet.</p>
    <?php else: ?>
      <table class="table table-hover">
        <thead><tr><th>Blood Group</th><th>Qty</th><th>Urgency</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($myRequests as $r): ?>
          <tr>
            <td><?= h($r['blood_group']) ?></td>
            <td><?= (int)$r['quantity'] ?></td>
            <td><span class="badge <?= $r['urgency']==='emergency' ? 'bg-danger' : 'bg-secondary' ?>"><?= h($r['urgency']) ?></span></td>
            <td><?php $b=['pending'=>'warning','approved'=>'success','rejected'=>'danger'][$r['status']]; ?>
              <span class="badge bg-<?= $b ?>"><?= h($r['status']) ?></span></td>
            <td><?= h(date('d M Y', strtotime($r['request_date']))) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
