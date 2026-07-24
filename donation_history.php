<?php
require_once __DIR__ . '/includes/functions.php';
requireRole('donor');
$pageTitle = 'Donation History';

$donorId = $_SESSION['donor_id'];
$stmt = $pdo->prepare("SELECT * FROM blood_donations WHERE donor_id = ? ORDER BY donation_date DESC");
$stmt->execute([$donorId]);
$rows = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h4 class="mb-3"><i class="bi bi-clock-history text-danger"></i> My Donation History</h4>

<div class="card p-3">
  <?php if (empty($rows)): ?>
    <p class="text-muted mb-0">You haven't made any donations yet.</p>
  <?php else: ?>
    <table class="table table-hover">
      <thead><tr><th>Date</th><th>Quantity</th><th>Status</th><th>Notes</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= h($r['donation_date']) ?></td>
            <td><?= (int)$r['quantity'] ?> unit(s)</td>
            <td>
              <?php $badge = ['scheduled'=>'info','completed'=>'success','cancelled'=>'secondary'][$r['status']]; ?>
              <span class="badge bg-<?= $badge ?>"><?= h($r['status']) ?></span>
            </td>
            <td><?= h($r['notes']) ?: '—' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
