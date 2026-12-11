<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);

$role = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');

$where = ["u.role <> 'admin'"]; $types = ''; $params = [];
if (in_array($role, ['customer', 'provider'])) { $where[] = "u.role = ?"; $types .= 's'; $params[] = $role; }
if ($status === 'pending') $where[] = "u.role = 'provider' AND u.is_approved = 0";
if ($status === 'disabled') $where[] = "u.is_active = 0";
if ($status === 'active') $where[] = "u.is_active = 1";
if ($q !== '') { $where[] = "(u.name LIKE ? OR u.email LIKE ?)"; $types .= 'ss'; $like = "%$q%"; $params[] = $like; $params[] = $like; }

$sql = "SELECT u.*,
          (SELECT COUNT(*) FROM orders o WHERE o.buyer_id = u.id OR o.seller_id = u.id) AS order_count,
          (SELECT COUNT(*) FROM reports r WHERE r.reported_user_id = u.id) AS report_count
        FROM users u WHERE " . implode(' AND ', $where) . " ORDER BY u.role, u.created_at DESC";
$page = current_page(); $per = 25;
$cstmt = $conn->prepare("SELECT COUNT(*) AS c FROM users u WHERE " . implode(' AND ', $where));
if ($params) $cstmt->bind_param($types, ...$params);
$cstmt->execute(); $total = (int) $cstmt->get_result()->fetch_assoc()['c']; $cstmt->close();
$sql .= " LIMIT $per OFFSET " . (($page - 1) * $per);
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = $stmt->get_result();

$page_title = "Manage users — GigMitra";
require "includes/header.php";
$self = 'admin_users.php' . (($_SERVER['QUERY_STRING'] ?? '') ? '?' . ($_SERVER['QUERY_STRING'] ?? '') : '');
?>
<section class="wrap">
  <?php $active_tab = 'users'; require "includes/admin_nav.php"; ?>
  <h1>Users &amp; Providers <span class="result-count"><?= number_format($total) ?></span></h1>
  <form class="filter-bar" method="get" action="admin_users.php">
    <input type="text" name="q" placeholder="Search name or email" value="<?= h($q) ?>">
    <select name="role">
      <option value="">All roles</option>
      <option value="customer" <?= $role === 'customer' ? 'selected' : '' ?>>Customers</option>
      <option value="provider" <?= $role === 'provider' ? 'selected' : '' ?>>Providers</option>
    </select>
    <select name="status">
      <option value="">Any status</option>
      <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending approval</option>
      <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="disabled" <?= $status === 'disabled' ? 'selected' : '' ?>>Disabled</option>
    </select>
    <button class="btn-primary" type="submit">Filter</button>
  </form>

  <?php if ($rows->num_rows === 0): ?><p class="empty-note">No users match.</p><?php else: ?>
  <div class="table-responsive">
    <table class="order-table">
      <thead><tr><th>Name</th><th>Role</th><th>Email / Phone</th><th>City</th><th>Orders</th><th>Reports</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php while ($u = $rows->fetch_assoc()): ?>
        <tr>
          <td><?php if ($u['role'] === 'provider'): ?><a class="text-link" href="provider.php?id=<?= (int)$u['id'] ?>"><?= h($u['name']) ?></a><?php else: ?><?= h($u['name']) ?><?php endif; ?></td>
          <td><?= h($u['role']) ?></td>
          <td><?= h($u['email']) ?><br><span class="note"><?= h($u['phone']) ?></span></td>
          <td><?= h($u['city']) ?></td>
          <td><?= (int)$u['order_count'] ?></td>
          <td><?= (int)$u['report_count'] ?></td>
          <td>
            <?php if (!$u['is_active']): ?><span class="status-pill status-cancelled">disabled</span>
            <?php elseif ($u['role'] === 'provider' && !$u['is_approved']): ?><span class="status-pill status-pending">pending</span>
            <?php else: ?><span class="status-pill status-active">active</span><?php endif; ?>
          </td>
          <td class="admin-actions">
            <?php if ($u['role'] === 'provider' && !$u['is_approved']): ?>
              <form method="post" action="approve_provider.php">
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <input type="hidden" name="return" value="<?= h($self) ?>">
                <button class="btn-primary btn-small" type="submit">Approve</button>
              </form>
            <?php endif; ?>
            <form method="post" action="toggle_active.php">
              <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
              <input type="hidden" name="return" value="<?= h($self) ?>">
              <button class="<?= $u['is_active'] ? 'btn-danger' : 'btn-secondary' ?> btn-small" type="submit"><?= $u['is_active'] ? 'Disable' : 'Enable' ?></button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
  <?= pager($total, $per, $page) ?>
</section>
<?php require "includes/footer.php"; ?>
