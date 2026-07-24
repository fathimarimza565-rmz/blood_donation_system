<?php
require_once __DIR__ . '/includes/functions.php';
requireRole('blood_bank_staff');
$pageTitle = 'Manage Users';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($userId === (int)$_SESSION['user_id']) {
        setFlash('danger', 'You cannot change the status of your own account.');
    } elseif (in_array($action, ['activate', 'deactivate'], true)) {
        $status = $action === 'activate' ? 'active' : 'inactive';
        $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ?")->execute([$status, $userId]);
        setFlash('success', 'Account status updated.');
    }
    redirect('manage_users.php');
}

$search = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM users";
$params = [];
if ($search !== '') {
    $sql .= " WHERE name LIKE ? OR email LIKE ?";
    $params = ["%$search%", "%$search%"];
}
$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h4 class="mb-3"><i class="bi bi-people text-danger"></i> User Account Management</h4>

<form method="GET" class="mb-3">
  <div class="input-group" style="max-width:400px;">
    <input type="text" name="q" class="form-control" placeholder="Search by name or email" value="<?= h($search) ?>">
    <button class="btn btn-danger"><i class="bi bi-search"></i></button>
  </div>
</form>

<div class="card p-3">
  <table class="table table-hover align-middle">
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><?= h($u['name']) ?></td>
        <td><?= h($u['email']) ?></td>
        <td><span class="badge bg-secondary"><?= h(str_replace('_',' ', $u['role'])) ?></span></td>
        <td><span class="badge <?= $u['status']==='active' ? 'bg-success' : 'bg-danger' ?>"><?= h($u['status']) ?></span></td>
        <td><?= h(date('d M Y', strtotime($u['created_at']))) ?></td>
        <td>
          <?php if ($u['user_id'] != $_SESSION['user_id']): ?>
            <form method="POST" class="d-inline">
              <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
              <input type="hidden" name="action" value="<?= $u['status']==='active' ? 'deactivate' : 'activate' ?>">
              <button class="btn btn-sm <?= $u['status']==='active' ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                data-confirm="<?= $u['status']==='active' ? 'Deactivate' : 'Activate' ?> this account?">
                <?= $u['status']==='active' ? 'Deactivate' : 'Activate' ?>
              </button>
            </form>
          <?php else: ?>
            <span class="text-muted small">This is you</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
