<?php
require_once __DIR__ . '/includes/functions.php';
requireRole('blood_bank_staff');
$pageTitle = 'Reports';

$totalDonors     = $pdo->query("SELECT COUNT(*) FROM donors")->fetchColumn();
$totalDonations  = $pdo->query("SELECT COUNT(*) FROM blood_donations WHERE status='completed'")->fetchColumn();
$totalRequests   = $pdo->query("SELECT COUNT(*) FROM blood_requests")->fetchColumn();
$approvedReq     = $pdo->query("SELECT COUNT(*) FROM blood_requests WHERE status='approved'")->fetchColumn();
$rejectedReq     = $pdo->query("SELECT COUNT(*) FROM blood_requests WHERE status='rejected'")->fetchColumn();

$byGroup = $pdo->query("SELECT blood_group, COUNT(*) c FROM donors GROUP BY blood_group ORDER BY blood_group")->fetchAll();
$stock = $pdo->query("SELECT blood_group, quantity FROM blood_stock ORDER BY blood_group")->fetchAll();
$monthly = $pdo->query("SELECT DATE_FORMAT(donation_date, '%Y-%m') ym, COUNT(*) c
                         FROM blood_donations WHERE status='completed'
                         GROUP BY ym ORDER BY ym DESC LIMIT 6")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h4 class="mb-4"><i class="bi bi-bar-chart-fill text-danger"></i> Dashboard Statistics &amp; Reports</h4>

<div class="row g-3 mb-4">
  <div class="col-md-3"><div class="card stat-card p-3 text-center"><h4><?= (int)$totalDonors ?></h4><p class="text-muted mb-0">Donors</p></div></div>
  <div class="col-md-3"><div class="card stat-card p-3 text-center"><h4><?= (int)$totalDonations ?></h4><p class="text-muted mb-0">Completed Donations</p></div></div>
  <div class="col-md-3"><div class="card stat-card p-3 text-center"><h4><?= (int)$approvedReq ?>/<?= (int)$totalRequests ?></h4><p class="text-muted mb-0">Requests Approved</p></div></div>
  <div class="col-md-3"><div class="card stat-card p-3 text-center"><h4><?= (int)$rejectedReq ?></h4><p class="text-muted mb-0">Requests Rejected</p></div></div>
</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card p-3">
      <h6>Donors by Blood Group</h6>
      <table class="table table-sm">
        <thead><tr><th>Blood Group</th><th>Donors</th></tr></thead>
        <tbody>
        <?php foreach ($byGroup as $b): ?>
          <tr><td><?= h($b['blood_group']) ?></td><td><?= (int)$b['c'] ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card p-3">
      <h6>Current Stock Levels</h6>
      <table class="table table-sm">
        <thead><tr><th>Blood Group</th><th>Units</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($stock as $s): ?>
          <tr>
            <td><?= h($s['blood_group']) ?></td><td><?= (int)$s['quantity'] ?></td>
            <td><span class="badge <?= $s['quantity']<10?'bg-danger':'bg-success' ?>"><?= $s['quantity']<10?'Low':'OK' ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-12">
    <div class="card p-3">
      <h6>Donations per Month (last 6 months with activity)</h6>
      <?php if (empty($monthly)): ?>
        <p class="text-muted mb-0">Not enough data yet.</p>
      <?php else: ?>
        <table class="table table-sm">
          <thead><tr><th>Month</th><th>Completed Donations</th></tr></thead>
          <tbody>
          <?php foreach ($monthly as $m): ?>
            <tr><td><?= h($m['ym']) ?></td><td><?= (int)$m['c'] ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
