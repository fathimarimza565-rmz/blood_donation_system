<?php
require_once __DIR__ . '/includes/functions.php';
requireRole('blood_bank_staff');
$pageTitle = 'Manage Donations';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $donationId = (int)($_POST['donation_id'] ?? 0);
    $action     = $_POST['action'] ?? '';

    $stmt = $pdo->prepare("SELECT bd.*, d.blood_group FROM blood_donations bd JOIN donors d ON d.donor_id = bd.donor_id WHERE bd.donation_id = ?");
    $stmt->execute([$donationId]);
    $donation = $stmt->fetch();

    if (!$donation || $donation['status'] !== 'scheduled') {
        setFlash('danger', 'Appointment not found or already processed.');
    } elseif ($action === 'complete') {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE blood_donations SET status='completed' WHERE donation_id=?")->execute([$donationId]);
        $pdo->prepare("UPDATE donors SET last_donation_date = ? WHERE donor_id = ?")
            ->execute([$donation['donation_date'], $donation['donor_id']]);
        // Add the collected units into stock
        $pdo->prepare("UPDATE blood_stock SET quantity = quantity + ? WHERE blood_group = ?")
            ->execute([$donation['quantity'], $donation['blood_group']]);
        $pdo->commit();
        setFlash('success', 'Donation marked as completed and stock updated.');
    } elseif ($action === 'cancel') {
        $pdo->prepare("UPDATE blood_donations SET status='cancelled' WHERE donation_id=?")->execute([$donationId]);
        setFlash('success', 'Appointment cancelled.');
    }
    redirect('manage_donations.php');
}

$scheduled = $pdo->query("SELECT bd.*, u.name, d.blood_group FROM blood_donations bd
                           JOIN donors d ON d.donor_id = bd.donor_id
                           JOIN users u ON u.user_id = d.user_id
                           WHERE bd.status='scheduled' ORDER BY bd.donation_date ASC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h4 class="mb-3"><i class="bi bi-calendar2-check text-danger"></i> Manage Scheduled Donations</h4>

<div class="card p-3">
  <?php if (empty($scheduled)): ?>
    <p class="text-muted mb-0">No scheduled appointments at the moment.</p>
  <?php else: ?>
    <table class="table table-hover align-middle">
      <thead><tr><th>Donor</th><th>Blood Group</th><th>Date</th><th>Qty</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach ($scheduled as $s): ?>
        <tr>
          <td><?= h($s['name']) ?></td>
          <td><span class="badge bg-secondary"><?= h($s['blood_group']) ?></span></td>
          <td><?= h($s['donation_date']) ?></td>
          <td><?= (int)$s['quantity'] ?></td>
          <td>
            <form method="POST" class="d-inline">
              <input type="hidden" name="donation_id" value="<?= (int)$s['donation_id'] ?>">
              <input type="hidden" name="action" value="complete">
              <button class="btn btn-sm btn-success" data-confirm="Mark this donation as completed and add to stock?">Mark Completed</button>
            </form>
            <form method="POST" class="d-inline">
              <input type="hidden" name="donation_id" value="<?= (int)$s['donation_id'] ?>">
              <input type="hidden" name="action" value="cancel">
              <button class="btn btn-sm btn-outline-secondary" data-confirm="Cancel this appointment?">Cancel</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
