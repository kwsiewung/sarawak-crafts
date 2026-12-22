<?php

require_once __DIR__ . '/../../auth/auth.php';
$admin_user = auth_require_role('admin');
require_once __DIR__ . '/../includes/audit.php';
$actor = (int) $admin_user['user_id'];
require_once __DIR__ . '/../includes/order_workflow.php';
require_once __DIR__ . '/../../notifications/data.php';
require_once __DIR__ . '/../../checkout/place_order.php';

$is_post = auth_form_is_post();
header('Cache-Control: no-store');
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 2147483647],
]);
if ($id === false) {
    http_response_code(404);
    exit('Order not found.');
}

$pdo = auth_db();
$base_url = auth_base_url();
$admin_section = 'Orders';
$page_title = 'Order Details';
$orders_path = 'modules/admin_dashboard/orders/';
$detail_path = $orders_path . 'detail.php?id=' . $id;
$errors = [];
$tracking = $notes = null;
$metadata_revision = static fn(array $row): string => hash('sha256', serialize([
    $row['tracking_number'] ?? null, $row['admin_notes'] ?? null,
]));

if ($is_post) {
    try {
        $pdo->beginTransaction();
        // Lock the order so two admins cannot update the same version.
        $statement = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? FOR UPDATE');
        $statement->execute([$id]);
        $locked = $statement->fetch();
        if (!$locked) {
            $pdo->rollBack();
            http_response_code(404);
            exit('Order not found.');
        }

        $action = auth_post_string('action');
        if ($action === 'metadata') {
            $tracking = trim(auth_post_string('tracking_number'));
            $notes = auth_post_string('admin_notes');
            if (!array_key_exists('tracking_number', $locked) || !array_key_exists('admin_notes', $locked)) {
                throw new DomainException('Order detail fields are unavailable. Check the database schema.');
            }
            if (!hash_equals($metadata_revision($locked), auth_post_string('revision'))) {
                $tracking = $notes = null;
                throw new DomainException('Tracking or notes changed after this form was opened. Review the current order before saving.');
            }
            if (mb_strlen($tracking, 'UTF-8') > 100 || preg_match('/[\x00-\x1f\x7f]/', $tracking)) {
                throw new DomainException('Enter a tracking number of up to 100 characters on one line.');
            }
            if (strlen($notes) > 65535) {
                throw new DomainException('Admin notes exceed the database text limit.');
            }
            $tracking_number = $tracking === '' ? null : $tracking;
            $pdo->prepare('UPDATE orders SET tracking_number = ?, admin_notes = ? WHERE order_id = ?')
                ->execute([$tracking_number, $notes === '' ? null : $notes, $id]);
            admin_audit_fields($pdo, $actor, 'ORDER_DETAILS_CHANGE', 'orders', $id, $locked,
                ['tracking_number' => $tracking_number]);
            // Record the edit without copying private staff notes into the log.
            if ((string) $locked['admin_notes'] !== $notes) {
                admin_audit($pdo, $actor, 'ORDER_DETAILS_CHANGE', 'orders', $id,
                    (string) $locked['admin_notes'] === '' ? 'Notes empty' : 'Notes present',
                    $notes === '' ? 'Notes cleared' : 'Notes updated');
            }
            if ($tracking_number !== null && $tracking_number !== $locked['tracking_number']
                && in_array($locked['order_status'], ['Shipped', 'Completed'], true)) {
                notification_record($pdo, (int) $locked['user_id'], $id, 'Tracking');
            }
            $message = 'Order details saved.';
        } elseif ($action === 'advance' || $action === 'cancel') {
            $payment_query = $pdo->prepare('SELECT payment_status FROM payments WHERE order_id = ? FOR UPDATE');
            $payment_query->execute([$id]);
            $payment = $payment_query->fetchColumn() ?: null;
            $old_status = $locked['order_status'];
            if ($action === 'cancel') {
                if ($reason = admin_order_cancel_reason($locked, $payment)) {
                    throw new DomainException($reason);
                }
                if (auth_post_string('confirm_cancel') !== 'yes') {
                    throw new DomainException('Confirm order cancellation before continuing.');
                }
                $new_status = 'Cancelled';
                $pdo->prepare("UPDATE payments SET payment_status = 'Failed' WHERE order_id = ? AND payment_status = 'Pending'")
                    ->execute([$id]);
                if ($locked['inventory_state'] === 'deducted') {
                    admin_restore_order_stock($pdo, (int) $admin_user['user_id'], $id);
                    $pdo->prepare("UPDATE orders SET inventory_state = 'restored' WHERE order_id = ?")->execute([$id]);
                }
            } else {
                $new_status = auth_post_string('target_status');
                if (($locked['inventory_state'] ?? null) !== 'deducted') {
                    throw new DomainException('Verify stock deduction before fulfilment.');
                }
                if ($new_status !== admin_next_order_status($old_status, $payment)) {
                    throw new DomainException('This order cannot move to the requested status.');
                }
            }
            $pdo->prepare('UPDATE orders SET order_status = ? WHERE order_id = ?')->execute([$new_status, $id]);
            // Notify the buyer, then log the admin who made the change.
            notification_record($pdo, (int) $locked['user_id'], $id, $new_status);
            admin_audit($pdo, $actor, 'ORDER_STATUS_CHANGE', 'orders', $id, $old_status, $new_status);
            $message = $action === 'cancel' ? 'Order cancelled.' : 'Order status updated.';
        } else {
            throw new DomainException('Unknown order action.');
        }
        $pdo->commit();
        if (isset($new_status)) {
            order_notify($pdo, $id, 'Order status changed to ' . $new_status);
        }
        $_SESSION['admin_order_notice'] = $message;
        auth_redirect($detail_path);
    } catch (DomainException | PDOException $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($error instanceof PDOException) {
            error_log('Admin order update failed: ' . $error->getCode());
        }
        $errors[] = $error instanceof DomainException ? $error->getMessage() : 'The order could not be updated. Try again.';
    }
}

$statement = $pdo->prepare('SELECT o.*, u.full_name, u.email, u.contact_number, py.payment_method, py.payment_status, py.transaction_ref, py.paid_at
    FROM orders o JOIN users u ON u.user_id = o.user_id
    LEFT JOIN payments py ON py.order_id = o.order_id WHERE o.order_id = ?');
$statement->execute([$id]);
$order = $statement->fetch();
if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}
$query = $pdo->prepare('SELECT oi.product_id, p.product_name, oi.unit_price, oi.quantity, oi.line_total
    FROM order_items oi LEFT JOIN products p ON p.product_id = oi.product_id
    WHERE oi.order_id = ? ORDER BY oi.order_item_id');
$query->execute([$id]);
$items = $query->fetchAll();
$next_status = ($order['inventory_state'] ?? null) === 'deducted'
    ? admin_next_order_status($order['order_status'], $order['payment_status']) : null;
$cancel_reason = admin_order_cancel_reason($order, $order['payment_status']);
$notice = $_SESSION['admin_order_notice'] ?? null;
unset($_SESSION['admin_order_notice']);
$escape = static fn($value): string => auth_escape((string) $value);
$money = static fn($value): string => 'RM ' . number_format((float) $value, 2);
$csrf = auth_escape(auth_csrf_token());
$url = auth_escape($base_url . $detail_path);
require __DIR__ . '/../includes/layout_header.php';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <a class="d-print-none small" href="<?= $escape($base_url . $orders_path . 'index.php') ?>">Back to Orders</a>
        <h1 class="h2 mb-0 text-break">Order <?= $escape($order['order_number']) ?></h1>
    </div>
    <button type="button" class="btn btn-outline-dark d-print-none" id="print-order">
        <i class="bi bi-printer me-1" aria-hidden="true"></i>Print Order
    </button>
</div>
<?php if ($notice !== null): ?><p class="alert alert-success d-print-none" role="status"><?= $escape($notice) ?></p><?php endif; ?>
<?php foreach ($errors as $error): ?><p class="alert alert-danger d-print-none" role="alert"><?= $escape($error) ?></p><?php endforeach; ?>

<div class="row g-3 mb-4">
    <section class="col-md-6">
        <div class="site-card h-100 p-3 p-md-4">
            <h2 class="h5">Customer and Delivery</h2>
            <p class="mb-1 text-break"><strong><?= $escape($order['full_name']) ?></strong></p>
            <p class="mb-1 text-break"><?= $escape($order['email']) ?></p>
            <p class="mb-2"><?= $escape($order['contact_number'] ?: 'No phone number recorded') ?></p>
            <p class="mb-1 text-break"><?= $escape($order['shipping_recipient'] ?? '') ?>
                <?= $escape($order['shipping_phone'] ?? '') ?> <?= $escape($order['shipping_carrier'] ?? '') ?></p>
            <p class="mb-0 text-break"><?= nl2br($escape($order['shipping_address'])) ?></p>
        </div>
    </section>
    <section class="col-md-6">
        <div class="site-card h-100 p-3 p-md-4">
            <h2 class="h5">Order Summary</h2>
            <dl class="row mb-0">
                <dt class="col-6">Order date</dt><dd class="col-6"><?= $escape($order['created_at']) ?></dd>
                <dt class="col-6">Order status</dt><dd class="col-6"><?= $escape($order['order_status']) ?></dd>
                <dt class="col-6">Payment method</dt><dd class="col-6 text-break"><?= $escape($order['payment_method'] ?? 'Not recorded') ?></dd>
                <dt class="col-6">Payment status</dt><dd class="col-6"><?= $escape($order['payment_status'] ?? 'No payment record') ?></dd>
                <dt class="col-6">Payment reference</dt><dd class="col-6 text-break"><?= $escape($order['transaction_ref'] ?? 'Not recorded') ?></dd>
                <dt class="col-6">Paid on</dt><dd class="col-6"><?= $escape($order['paid_at'] ?? '—') ?></dd>
                <dt class="col-6">Tracking number</dt><dd class="col-6 text-break"><?= $escape($order['tracking_number'] ?? 'Not recorded') ?></dd>
            </dl>
        </div>
    </section>
</div>

<section class="site-card mb-4">
    <h2 class="h5 p-3 mb-0">Order Items</h2>
    <?php if (!$items): ?>
        <p class="px-3 mb-3">No items were recorded for this order.</p>
    <?php else: ?>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Order items">
            <table class="table align-middle mb-0">
                <thead><tr><th scope="col">Product</th><th scope="col">Qty</th><th scope="col">Unit Price</th><th scope="col">Subtotal</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <th scope="row" class="text-break"><?= $escape($item['product_name'] ?? 'Product #' . $item['product_id']) ?></th>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td class="text-nowrap"><?= $money($item['unit_price']) ?></td>
                        <td class="text-nowrap"><?= $money($item['line_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <dl class="row p-3 mb-0">
        <dt class="col-7 text-end">Subtotal</dt><dd class="col-5 text-end"><?= $money($order['subtotal_amount']) ?></dd>
        <dt class="col-7 text-end">Shipping</dt><dd class="col-5 text-end"><?= $money($order['shipping_fee']) ?></dd>
        <dt class="col-7 text-end">Order total</dt><dd class="col-5 text-end fw-bold"><?= $money($order['total_amount']) ?></dd>
    </dl>
</section>

<div class="row g-3 d-print-none">
    <section class="col-lg-6">
        <div class="site-card h-100 p-3 p-md-4">
            <h2 class="h5">Order Actions</h2>
            <?php if ($next_status !== null): ?>
                <form method="post" action="<?= $url ?>" class="mb-3">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="action" value="advance">
                    <input type="hidden" name="target_status" value="<?= $escape($next_status) ?>">
                    <button class="btn btn-brand" type="submit">Mark as <?= $escape($next_status) ?></button>
                </form>
            <?php else: ?>
                <p><?= $order['order_status'] === 'Pending Payment' ? 'Payment must be recorded before fulfilment can begin.' : 'No further status changes are available.' ?></p>
            <?php endif; ?>
            <?php if ($cancel_reason === null): ?>
                <form method="post" action="<?= $url ?>" class="border-top pt-3">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="action" value="cancel">
                    <div class="form-check mb-2">
                        <input class="form-check-input" id="confirm-cancel" type="checkbox" name="confirm_cancel" value="yes" required>
                        <label class="form-check-label" for="confirm-cancel">I confirm order cancellation.</label>
                    </div>
                    <button class="btn btn-outline-danger" type="submit">Cancel Order</button>
                </form>
            <?php else: ?>
                <p class="text-secondary mb-0"><?= $escape($cancel_reason) ?></p>
            <?php endif; ?>
        </div>
    </section>
    <section class="col-lg-6">
        <div class="site-card h-100 p-3 p-md-4">
            <h2 class="h5">Tracking and Notes</h2>
            <?php if (array_key_exists('tracking_number', $order) && array_key_exists('admin_notes', $order)): ?>
                <form method="post" action="<?= $url ?>">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="action" value="metadata">
                    <input type="hidden" name="revision" value="<?= $escape($metadata_revision($order)) ?>">
                    <div class="mb-3">
                        <label class="form-label" for="tracking-number">Tracking number</label>
                        <input class="form-control" id="tracking-number" name="tracking_number" maxlength="100"
                               value="<?= $escape($tracking ?? $order['tracking_number'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="admin-notes">Internal admin notes</label>
                        <textarea id="admin-notes" name="admin_notes" class="form-control" rows="4"><?= $escape($notes ?? $order['admin_notes'] ?? '') ?></textarea>
                    </div>
                    <button class="btn btn-brand" type="submit">Save Order Details</button>
                </form>
            <?php else: ?>
                <p class="mb-0">Order detail fields are unavailable. Check the database schema.</p>
            <?php endif; ?>
        </div>
    </section>
</div>
<script>
    document.getElementById('print-order').addEventListener('click', () => window.print());
</script>
<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
