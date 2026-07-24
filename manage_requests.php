<?php
require_once __DIR__ . '/includes/functions.php';
requireRole('blood_bank_staff');
$pageTitle = 'Manage Blood Requests';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestId = (int)($_POST['request_id'] ?? 0);
    $action    = $_POST['action'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM blood_requests WHERE request_id = ?");
    $stmt->execute([$requestId]);
    $req = $stmt->fetch();

    if (!$req || $req['status'] !== 'pending') {
        setFlash('danger', 'Request not found or already processed.');
    } elseif ($action === 'approve') {
        // Check stock availability before approving
        $stockStmt = $pdo->prepare("SELECT * FROM blood_stock WHERE blood_group = ?");
        $stockStmt->execute([$req['blood_group']]);
        $stock = $stockStmt->fetch();

        if (!$stock || $stock['quantity'] < $req['quantity']) {
            setFlash('danger', 'Cannot approve: insufficient stock for ' . $req['blood_group'] . '.');
        } else {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE blood_stock SET quantity = quantity - ? WHERE stock_id = ?")
                ->execute([$req['quantity'], $stock['stock_id']]);
            $pdo->prepare("UPDATE blood_requests SET status='approved', processed_by=?, processed_at=NOW() WHERE request_id=?")
                ->execute([$_SESSION['user_id'], $requestId]);
            $pdo->commit();
            setFlash('success', 'Request approved and stock updated.');
        }
    } elseif ($action === 'reject') {
        $pdo->prepare("UPDATE blood_requests SET status='rejected', processed_by=?, processed_at=NOW() WHERE request_id=?")
            ->execute([$_SESSION['user_id'], $requestId]);
        setFlash('success', 'Request rejected.');
    }
    redirect('manage_requests.php');
}

$pending = $pdo->query("SELECT * FROM blood_requests WHERE status='pending' ORDER BY urgency='emergency' DESC, request_date ASC")->fetchAll();
$processed = $pdo->query("SELECT * FROM blood_requests WHERE status!='pending' ORDER BY processed_at DESC LIMIT 10")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h4 class="mb-3"><i class="bi bi-clipboard2-check text-danger"></i> Manage Blood Requests</h4>

<div class="card p-3 mb-4">
  <h6>Pending Requests (<?= count($pending) ?>)</h6>
  <?php if (empty($pending)): ?>
    <p class="text-muted mb-0">No pending requests.</p>
  <?php else: ?>
    <table class="table table-hover align-middle">
      <thead><tr><th>Hospital</th><th>Blood Group</th><th>Qty</th><th>Urgency</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach ($pending as $r): ?>
        <tr class="<?= $r['urgency']==='emergency' ? 'table-danger' : '' ?>">
          <td><?= h($r['hospital_name']) ?></td>
          <td><span class="badge bg-secondary"><?= h($r['blood_group']) ?></span></td>
          <td><?= (int)$r['quantity'] ?></td>
          <td><?= $r['urgency']==='emergency' ? '<span class="badge bg-danger">EMERGENCY</span>' : 'Normal' ?></td>
          <td><?= h(date('d M Y H:i', strtotime($r['request_date']))) ?></td>
          <td>
            <form method="POST" class="d-inline">
              <input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>">
              <input type="hidden" name="action" value="approve">
              <button class="btn btn-sm btn-success" data-confirm="Approve this request and deduct stock?">Approve</button>
            </form>
            <form method="POST" class="d-inline">
              <input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>">
              <input type="hidden" name="action" value="reject">
              <button class="btn btn-sm btn-outline-danger" data-confirm="Reject this request?">Reject</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="card p-3">
  <h6>Recently Processed</h6>
  <?php if (empty($processed)): ?>
    <p class="text-muted mb-0">No requests processed yet.</p>
  <?php else: ?>
    <table class="table table-sm">
      <thead><tr><th>Hospital</th><th>Blood Group</th><th>Qty</th><th>Status</th><th>Processed At</th></tr></thead>
      <tbody>
      <?php foreach ($processed as $r): ?>
        <tr>
          <td><?= h($r['hospital_name']) ?></td>
          <td><?= h($r['blood_group']) ?></td>
          <td><?= (int)$r['quantity'] ?></td>
          <td><span class="badge <?= $r['status']==='approved' ? 'bg-success' : 'bg-danger' ?>"><?= h($r['status']) ?></span></td>
          <td><?= h(date('d M Y H:i', strtotime($r['processed_at']))) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
