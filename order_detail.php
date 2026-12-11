<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_login($user);

$order_id = (int) ($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT o.*, buyer.name AS buyer_name, seller.name AS seller_name
                         FROM orders o
                         JOIN users buyer ON o.buyer_id = buyer.id
                         JOIN users seller ON o.seller_id = seller.id
                         WHERE o.id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    http_response_code(404);
    die("<h1>404 — Order not found</h1>");
}

// Only the buyer, the seller, or an admin may view this order.
$is_buyer = $user['id'] == $order['buyer_id'];
$is_seller = $user['id'] == $order['seller_id'];
if (!$is_buyer && !$is_seller && $user['role'] !== 'admin') {
    http_response_code(403);
    die("<h1>403 — You don't have permission to view this order.</h1>");
}

// Chat messages for this order, oldest first.
$stmt = $conn->prepare("SELECT m.*, u.name AS sender_name FROM messages m
                         JOIN users u ON m.sender_id = u.id
                         WHERE m.order_id = ? ORDER BY m.created_at ASC");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$messages = $stmt->get_result();

// Does this order already have a review?
$stmt = $conn->prepare("SELECT * FROM reviews WHERE order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$review = $stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("SELECT * FROM deliveries WHERE order_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $order_id); $stmt->execute();
$deliveries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
$stmt = $conn->prepare("SELECT * FROM disputes WHERE order_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $order_id); $stmt->execute();
$disputes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
$open_dispute = false; foreach ($disputes as $dp) if ($dp['status'] === 'open') $open_dispute = true;
$last_delivery = $deliveries[0] ?? null;

$steps = ['pending', 'accepted', 'in_progress', 'completed'];
$current_step_index = array_search($order['status'], $steps);

$page_title = "Order #" . $order_id . " — GigMitra";
require "includes/header.php";
?>

<section class="order-page">
  <div class="wrap order-page">
    <div class="order-main">
      <div class="order-head">
        <div>
          <span class="order-type"><?= $order['item_type'] === 'gig' ? 'Gig &middot; delivered online' : 'Service &middot; at your place' ?></span>
          <h1 class="order-item-title"><?= h($order['item_title']) ?></h1>
        </div>
        <span class="status-pill status-<?= h($order['status']) ?>"><?= h(str_replace('_', ' ', $order['status'])) ?></span>
      </div>

      <?php if ($order['scheduled_date_time']): ?>
        <p class="order-schedule">Scheduled for <?= h(date('d M Y, g:i A', strtotime($order['scheduled_date_time']))) ?></p>
      <?php endif; ?>
      <?php if ($order['requirements']): ?>
        <p class="order-notes">Note from customer: <?= h($order['requirements']) ?></p>
      <?php endif; ?>

      <?php if ($order['status'] === 'cancelled'): ?>
        <div class="order-timeline">
          <div class="timeline-step timeline-cancelled"><span class="timeline-dot"></span><span class="timeline-label">Cancelled</span></div>
        </div>
      <?php else: ?>
        <div class="order-timeline">
          <?php foreach ($steps as $i => $step): ?>
            <div class="timeline-step <?= $i <= $current_step_index ? 'timeline-done' : '' ?>">
              <span class="timeline-dot"></span>
              <span class="timeline-label"><?= h(str_replace('_', ' ', $step)) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="order-parties">
        <div><span class="label">Customer</span><?= h($order['buyer_name']) ?></div>
        <div><span class="label">Provider</span><a class="text-link" href="provider.php?id=<?= (int)$order['seller_id'] ?>"><?= h($order['seller_name']) ?></a></div>
        <div><span class="label">Total</span><?= money(payable_amount($order)) ?>
          <?php if ($order['discount_amount'] > 0): ?><span class="note">(<?= money($order['price']) ?> &minus; <?= money($order['discount_amount']) ?> coupon <?= h($order['coupon_code']) ?>)</span><?php endif; ?>
          <?php if ($is_seller || $user['role'] === 'admin'): ?><span class="note">platform fee <?= money($order['commission_amount']) ?></span><?php endif; ?></div>
      </div>
      <?php if ($order['package_name'] || $order['addons_text']): ?>
        <p class="order-notes"><?php if ($order['package_name']): ?>Package: <strong><?= h(ucfirst($order['package_name'])) ?></strong>. <?php endif; ?><?php if ($order['addons_text']): ?>Extras: <?= h($order['addons_text']) ?><?php endif; ?></p>
      <?php endif; ?>

      <p class="pay-line">
        Payment: <span class="status-pill status-<?= $order['payment_status'] === 'paid' ? 'completed' : ($order['payment_status'] === 'refunded' ? 'cancelled' : 'pending') ?>"><?= h($order['payment_status']) ?></span>
        <?php if ($is_buyer && $order['payment_status'] === 'unpaid' && $order['status'] !== 'cancelled'): ?>
          <a class="btn-primary btn-small" href="pay_order.php?id=<?= (int)$order_id ?>">Pay <?= money(payable_amount($order)) ?> now</a>
        <?php endif; ?>
        <?php if ($order['payment_status'] !== 'unpaid'): ?><a class="btn-secondary btn-small" href="invoice.php?id=<?= (int)$order_id ?>" target="_blank">Invoice</a><?php endif; ?>
      </p>

      <?php
      // ---- status change buttons ----
      // Only the seller (provider) can move the order forward; either side can cancel while it's still early.
      $next_steps = ['pending' => 'accepted', 'accepted' => 'in_progress', 'in_progress' => 'completed'];
      $can_advance = $is_seller && isset($next_steps[$order['status']]) && !($order['status'] === 'in_progress' && $order['item_type'] === 'gig');
      $can_cancel = in_array($order['status'], ['pending', 'accepted']) && ($is_seller || $is_buyer);
      ?>
      <?php if ($can_advance || $can_cancel): ?>
      <div class="order-actions">
        <?php if ($can_advance): ?>
          <form method="post" action="update_status.php" style="display:inline">
            <input type="hidden" name="order_id" value="<?= $order_id ?>">
            <input type="hidden" name="status" value="<?= $next_steps[$order['status']] ?>">
            <button class="btn-primary" type="submit">Mark as <?= h(str_replace('_', ' ', $next_steps[$order['status']])) ?></button>
          </form>
        <?php endif; ?>
        <?php if ($can_cancel): ?>
          <form method="post" action="update_status.php" class="cancel-form" style="display:inline">
            <input type="hidden" name="order_id" value="<?= $order_id ?>">
            <input type="hidden" name="status" value="cancelled">
            <button class="btn-danger" type="submit">Cancel order</button>
          </form>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <?php if ($order['item_type'] === 'gig' && ($deliveries || ($is_seller && $order['status'] === 'in_progress'))): ?>
        <div class="delivery-box">
          <h3>Delivery</h3>
          <?php foreach ($deliveries as $i => $d): ?>
            <div class="delivery-item delivery-<?= h($d['status']) ?>">
              <span class="status-pill status-<?= $d['status'] === 'accepted' ? 'completed' : ($d['status'] === 'submitted' ? 'in_progress' : 'pending') ?>"><?= h(str_replace('_', ' ', $d['status'])) ?></span>
              <span class="entry-meta"><?= h(date('d M Y, g:i A', strtotime($d['created_at']))) ?></span>
              <p><?= nl2br(h($d['message'])) ?></p>
              <?php if ($d['link']): ?><p><a class="text-link" href="<?= h($d['link']) ?>" target="_blank" rel="noopener noreferrer">Open delivered files &rarr;</a></p><?php endif; ?>
              <?php if ($d['feedback']): ?><p class="review-reply"><strong>Customer feedback:</strong> <?= h($d['feedback']) ?></p><?php endif; ?>
              <?php if ($i === 0 && $d['status'] === 'submitted' && $is_buyer && $order['status'] === 'in_progress'): ?>
                <form class="report-form" method="post" action="delivery_respond.php">
                  <input type="hidden" name="delivery_id" value="<?= (int)$d['id'] ?>">
                  <textarea name="feedback" rows="2" maxlength="1000" placeholder="If you need changes, describe them here"></textarea>
                  <div class="form-actions">
                    <button class="btn-primary btn-small" name="action" value="accept" type="submit">Accept delivery</button>
                    <button class="btn-secondary btn-small" name="action" value="revision" type="submit">Request changes</button>
                  </div>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
          <?php if ($is_seller && $order['status'] === 'in_progress' && $order['payment_status'] === 'paid' && !($last_delivery && $last_delivery['status'] === 'submitted')): ?>
            <form class="card-form" method="post" action="deliver_work.php">
              <input type="hidden" name="order_id" value="<?= (int)$order_id ?>">
              <label>Note to the customer <textarea name="message" rows="3" maxlength="2000" required></textarea></label>
              <label>Link to the files (Google Drive, Dropbox, etc.) <input type="url" name="link" maxlength="250" placeholder="https://"></label>
              <button class="btn-primary" type="submit"><?= $deliveries ? 'Deliver again' : 'Deliver work' ?></button>
            </form>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php foreach ($disputes as $dp): ?>
        <div class="report-card"><strong>Dispute</strong> <span class="status-pill status-<?= $dp['status'] === 'open' ? 'pending' : ($dp['status'] === 'refunded' ? 'completed' : 'cancelled') ?>"><?= h($dp['status']) ?></span>
          <p class="report-details"><?= nl2br(h($dp['reason'])) ?></p><?php if ($dp['admin_note']): ?><p class="note">Admin: <?= h($dp['admin_note']) ?></p><?php endif; ?></div>
      <?php endforeach; ?>
      <?php if ($is_buyer && $order['payment_status'] === 'paid' && !$open_dispute): ?>
        <details class="dispute-box"><summary>Not happy? Ask for a refund</summary>
          <form class="report-form" method="post" action="dispute_open.php">
            <input type="hidden" name="order_id" value="<?= (int)$order_id ?>">
            <textarea name="reason" rows="3" maxlength="1000" minlength="20" required placeholder="Explain what went wrong (at least 20 characters)"></textarea>
            <button class="btn-danger btn-small" type="submit">Open dispute</button>
          </form>
        </details>
      <?php endif; ?>

      <?php if ($is_buyer || $is_seller): ?>
        <p class="report-link"><a class="text-link" href="report_user.php?user_id=<?= (int)($is_buyer ? $order['seller_id'] : $order['buyer_id']) ?>&order_id=<?= (int)$order_id ?>">&#9873; Report a problem with this <?= $is_buyer ? 'provider' : 'customer' ?></a></p>
      <?php endif; ?>

      <?php if ($review && !$is_buyer): ?>
        <div class="review-item"><span class="review-stars"><?= stars($review['rating']) ?></span> <strong>Customer review</strong><?= $review['is_hidden'] ? ' <span class="note">(hidden by admin)</span>' : '' ?>
          <p><?= h($review['comment']) ?></p><?php if ($review['provider_reply']): ?><div class="review-reply"><strong>Reply:</strong> <?= h($review['provider_reply']) ?></div><?php endif; ?></div>
      <?php endif; ?>
      <?php if ($order['status'] === 'completed' && $is_buyer): ?>
        <a class="btn-primary rebook-btn" href="<?= $order['item_type'] === 'gig' ? 'gig_detail.php' : 'service_detail.php' ?>?id=<?= (int) $order['item_id'] ?>">&#8635; Book again</a>
        <span id="review"></span>
        <?php if ($review): ?>
          <div class="review-item review-own">
            <span class="review-stars"><?= stars($review['rating']) ?></span>
            <p>You reviewed this order: <?= h($review['comment']) ?></p>
            <?php if ($review['provider_reply']): ?><div class="review-reply"><strong>Reply from <?= h($order['seller_name']) ?>:</strong> <?= h($review['provider_reply']) ?></div><?php endif; ?>
          </div>
        <?php else: ?>
          <form class="review-form" method="post" action="submit_review.php">
            <input type="hidden" name="order_id" value="<?= $order_id ?>">
            <h3>Rate this order</h3>
            <select name="rating" required>
              <option value="5">&#9733;&#9733;&#9733;&#9733;&#9733; Excellent</option>
              <option value="4">&#9733;&#9733;&#9733;&#9733; Good</option>
              <option value="3">&#9733;&#9733;&#9733; Okay</option>
              <option value="2">&#9733;&#9733; Poor</option>
              <option value="1">&#9733; Bad</option>
            </select>
            <textarea name="comment" rows="2" placeholder="Say a bit about your experience..."></textarea>
            <button class="btn-primary" type="submit">Submit review</button>
          </form>
        <?php endif; ?>
      <?php endif; ?>

      <div class="order-chat">
        <h3>Messages</h3>
        <div class="chat-thread">
          <?php if ($messages->num_rows === 0): ?>
            <p class="empty-note">No messages yet.</p>
          <?php endif; ?>
          <?php while ($msg = $messages->fetch_assoc()): ?>
            <div class="chat-msg <?= $msg['sender_id'] == $user['id'] ? 'chat-msg-self' : '' ?>">
              <span class="chat-sender"><?= h($msg['sender_name']) ?></span>
              <?= h($msg['body']) ?>
            </div>
          <?php endwhile; ?>
        </div>
        <form class="chat-form" method="post" action="send_message.php">
          <input type="hidden" name="order_id" value="<?= $order_id ?>">
          <input type="text" name="body" placeholder="Type a message..." required>
          <button class="btn-secondary" type="submit">Send</button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require "includes/footer.php"; ?>
