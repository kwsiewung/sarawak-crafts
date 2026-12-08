<?php

require_once __DIR__ . '/../../auth/auth.php';
$admin_user = auth_require_role('admin');

if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
header('Cache-Control: no-store');

$pdo = auth_db();
$base_url = auth_base_url();
$admin_section = $page_title = 'Members';
$url = $base_url . 'modules/admin_dashboard/members/index.php';
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$status = $_GET['status'] ?? '';
$statuses = ['active' => 'Active', 'suspended' => 'Suspended'];
if (!is_string($status) || !isset($statuses[$status])) {
    $status = '';
}

$conditions = ["role = 'member'"];
$parameters = [];
if ($search !== '') {
    $conditions[] = '(full_name LIKE ? OR email LIKE ? OR contact_number LIKE ?)';
    $parameters = array_fill(0, 3, '%' . $search . '%');
}
if ($status !== '') {
    $conditions[] = 'status = ?';
    $parameters[] = $status;
}
$where = implode(' AND ', $conditions);
$count = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $where");
$count->execute($parameters);
$total = (int) $count->fetchColumn();
$limit = 15;
$last_page = max(1, (int) ceil($total / $limit));
$requested_page = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = min($requested_page ?: 1, $last_page);
$offset = ($page - 1) * $limit;
$query = $pdo->prepare("SELECT user_id, full_name, email, contact_number, created_at, status
    FROM users WHERE $where ORDER BY created_at DESC, user_id DESC LIMIT $limit OFFSET $offset");
$query->execute($parameters);
$members = $query->fetchAll();
$page_url = static fn(int $number): string => auth_escape($url . '?' . http_build_query([
    'search' => $search, 'status' => $status, 'page' => $number,
]));
require __DIR__ . '/../includes/layout_header.php';
?>
<h1 class="h2 mb-4">Members</h1>
<form method="get" action="<?= auth_escape($url) ?>" class="site-card p-3 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md">
            <label for="member-search" class="form-label">Name, email or phone number</label>
            <input type="search" id="member-search" name="search" class="form-control" value="<?= auth_escape($search) ?>">
        </div>
        <div class="col-md-3">
            <label for="member-status" class="form-label">Account status</label>
            <select id="member-status" name="status" class="form-select">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-brand" type="submit">Apply</button>
            <a class="btn btn-outline-dark" href="<?= auth_escape($url) ?>">Reset</a>
        </div>
    </div>
</form>
<?php if (!$members): ?>
    <p class="site-card p-4 mb-0">No members match these filters.</p>
<?php else: ?>
    <section class="site-card" aria-label="Member results">
        <p class="p-3 mb-0">Showing <?= $offset + 1 ?>–<?= $offset + count($members) ?> of <?= $total ?> members</p>
        <p class="d-lg-none small text-secondary px-3 mb-2">Scroll the table to see all columns and actions.</p>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Members table">
            <table class="table align-middle admin-products-table mb-0">
                <thead><tr><th scope="col">Member</th><th scope="col">Email</th><th scope="col">Phone</th>
                    <th scope="col">Registered</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($members as $row): ?>
                    <tr>
                        <th scope="row" class="text-break">
                            <?= auth_escape($row['full_name']) ?>
                            <small class="d-block text-secondary">#<?= (int) $row['user_id'] ?></small>
                        </th>
                        <td class="text-break"><?= auth_escape($row['email']) ?></td>
                        <td class="text-nowrap"><?= auth_escape($row['contact_number']) ?></td>
                        <td class="text-nowrap"><?= auth_escape((string) $row['created_at']) ?></td>
                        <td><span class="badge <?= $row['status'] === 'active' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                            <?= $statuses[$row['status']] ?>
                        </span></td>
                        <td><a class="btn btn-sm btn-outline-dark text-nowrap" href="profile.php?id=<?= (int) $row['user_id'] ?>">View Profile</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($last_page > 1): ?>
            <nav class="p-3 d-flex flex-wrap align-items-center gap-2" aria-label="Members pagination">
                <?php if ($page > 1): ?><a class="btn btn-sm btn-outline-dark" href="<?= $page_url($page - 1) ?>">Previous</a><?php endif; ?>
                <span>Page <?= $page ?> of <?= $last_page ?></span>
                <?php if ($page < $last_page): ?><a class="btn btn-sm btn-outline-dark" href="<?= $page_url($page + 1) ?>">Next</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
