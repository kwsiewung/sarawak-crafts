<?php

require_once __DIR__ . '/../../auth/auth.php';
$admin_user = auth_require_role('admin');
require_once __DIR__ . '/../includes/audit.php';
$actor = (int) $admin_user['user_id'];
$is_post = auth_form_is_post();
header('Cache-Control: no-store');

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 2147483647],
]);
if ($id === false) {
    http_response_code(404);
    exit('Member not found.');
}

$pdo = auth_db();
$base_url = auth_base_url();
$admin_section = 'Members';
$page_title = 'Member Profile';
$members_path = 'modules/admin_dashboard/members/';
$profile_path = $members_path . 'profile.php?id=' . $id;
$error = null;
$fetch = $pdo->prepare("SELECT user_id, full_name, email, contact_number, address_line, postcode, city, state, status, created_at
    FROM users WHERE user_id = ? AND role = 'member'");
$fetch->execute([$id]);
$member = $fetch->fetch();
if (!$member) {
    http_response_code(404);
    exit('Member not found.');
}

if ($is_post) {
    // Restrict status changes to member accounts.
    $action = auth_post_string('action');
    if (!in_array($action, ['suspend', 'reactivate'], true)) {
        http_response_code(400);
        exit('Invalid member action.');
    }
    if ($action === 'suspend' && auth_post_string('confirm_suspend') !== 'yes') {
        $error = 'Confirm the account suspension before continuing.';
    } else {
        $expected = $action === 'suspend' ? 'active' : 'suspended';
        $next = $action === 'suspend' ? 'suspended' : 'active';
        try {
            $pdo->beginTransaction();
            $update = $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ? AND role = 'member' AND status = ?");
            $update->execute([$next, $id, $expected]);
            $changed = $update->rowCount();
            if ($changed) {
                admin_audit($pdo, $actor, 'MEMBER_STATUS_CHANGE', 'users', $id, $expected, $next);
            }
            $pdo->commit();
            if ($changed) {
                $_SESSION['admin_member_notice'] = $action === 'suspend' ? 'Member suspended.' : 'Member reactivated.';
                auth_redirect($profile_path);
            }
            $error = 'The status on this form is no longer current. Review the account and try again.';
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin member status update failed: ' . $exception->getCode());
            $error = 'The member status could not be updated. Please try again.';
        }
        $fetch->execute([$id]);
        $member = $fetch->fetch();
        if (!$member) {
            http_response_code(404);
            exit('Member not found.');
        }
    }
}

$count = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
$count->execute([$id]);
$total = (int) $count->fetchColumn();
$limit = 10;
$last_page = max(1, (int) ceil($total / $limit));
$requested_page = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = min($requested_page ?: 1, $last_page);
$offset = ($page - 1) * $limit;
$orders = $pdo->prepare("SELECT order_id, order_number, total_amount, order_status, created_at FROM orders
    WHERE user_id = ? ORDER BY created_at DESC, order_id DESC LIMIT $limit OFFSET $offset");
$orders->execute([$id]);
$history = $orders->fetchAll();
$escape = static fn($value): string => auth_escape((string) $value);
$profile_url = $base_url . $profile_path;
$page_url = static fn(int $number): string => $escape($profile_url . '&page=' . $number);
$notice = $_SESSION['admin_member_notice'] ?? null;
unset($_SESSION['admin_member_notice']);
$active = $member['status'] === 'active';
require __DIR__ . '/../includes/layout_header.php';
?>
<div class="mb-4">
    <a class="small" href="<?= $escape($base_url . $members_path . 'index.php') ?>">Back to Members</a>
    <h1 class="h2 mb-0 text-break"><?= $escape($member['full_name']) ?></h1>
</div>
<?php if ($notice !== null): ?><p class="alert alert-success" role="status"><?= $escape($notice) ?></p><?php endif; ?>
<?php if ($error !== null): ?><p class="alert alert-danger" role="alert"><?= $escape($error) ?></p><?php endif; ?>
<div class="row g-3 mb-4">
    <section class="col-lg-7">
        <div class="site-card h-100 p-3 p-md-4">
            <h2 class="h5">Member Information</h2>
            <dl class="row mb-0">
                <dt class="col-5">Member ID</dt><dd class="col-7">#<?= $id ?></dd>
                <dt class="col-5">Email</dt><dd class="col-7 text-break"><?= $escape($member['email']) ?></dd>
                <dt class="col-5">Phone</dt><dd class="col-7"><?= $escape($member['contact_number']) ?></dd>
                <dt class="col-5">Address</dt>
                <dd class="col-7 text-break">
                    <?= $escape($member['address_line']) ?><br>
                    <?= $escape(trim($member['postcode'] . ' ' . $member['city'])) ?><br>
                    <?= $escape($member['state']) ?>
                </dd>
                <dt class="col-5">Registered</dt><dd class="col-7"><?= $escape($member['created_at']) ?></dd>
            </dl>
        </div>
    </section>
    <section class="col-lg-5">
        <div class="site-card h-100 p-3 p-md-4">
            <h2 class="h5">Account Status</h2>
            <p><span class="badge <?= $active ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $active ? 'Active' : 'Suspended' ?></span></p>
            <form method="post" action="<?= $escape($profile_url) ?>">
                <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">
                <input type="hidden" name="action" value="<?= $active ? 'suspend' : 'reactivate' ?>">
                <?php if ($active): ?>
                    <p>Suspension blocks sign-in and access to protected account pages. Order history is kept.</p>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="confirm-suspend" name="confirm_suspend" value="yes" required>
                        <label class="form-check-label" for="confirm-suspend">I confirm the account suspension.</label>
                    </div>
                    <button type="submit" class="btn btn-outline-danger">Suspend Member</button>
                <?php else: ?>
                    <p>This member can sign in again after reactivation.</p>
                    <button type="submit" class="btn btn-brand">Reactivate Member</button>
                <?php endif; ?>
            </form>
        </div>
    </section>
</div>
<section class="site-card" aria-label="Member order history">
    <h2 class="h5 p-3 mb-0">Order History</h2>
    <?php if (!$history): ?>
        <p class="px-3 pb-3 mb-0">This member has no orders.</p>
    <?php else: ?>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Member orders table">
            <table class="table align-middle admin-categories-table mb-0">
                <thead><tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col">Total</th><th scope="col">Status</th>
                    <th scope="col">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($history as $order): ?>
                    <tr>
                        <th scope="row"><?= $escape($order['order_number']) ?></th>
                        <td class="text-nowrap"><?= $escape($order['created_at']) ?></td>
                        <td class="text-nowrap">RM <?= number_format((float) $order['total_amount'], 2) ?></td>
                        <td><?= $escape($order['order_status']) ?></td>
                        <td><a class="btn btn-sm btn-outline-dark text-nowrap"
                            href="<?= $escape($base_url) ?>modules/admin_dashboard/orders/detail.php?id=<?= (int) $order['order_id'] ?>">View Order</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($last_page > 1): ?>
            <nav class="p-3 d-flex flex-wrap align-items-center gap-2" aria-label="Member orders pagination">
                <?php if ($page > 1): ?><a class="btn btn-sm btn-outline-dark" href="<?= $page_url($page - 1) ?>">Previous</a><?php endif; ?>
                <span>Page <?= $page ?> of <?= $last_page ?></span>
                <?php if ($page < $last_page): ?><a class="btn btn-sm btn-outline-dark" href="<?= $page_url($page + 1) ?>">Next</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
