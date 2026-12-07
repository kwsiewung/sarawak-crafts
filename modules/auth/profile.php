<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/profile_validation.php';
require_once __DIR__ . '/account_deletion.php';

$is_post = auth_form_is_post();
$user = auth_require_role('member', 'admin');
$values = $user;
$errors = [];
$delete_error = null;
if ($is_post && auth_post_string('action') === 'delete_account') {
    $delete_error = auth_delete_account((int) $user['user_id'], auth_post_string('current_password'));
    if ($delete_error === null) {
        $_SESSION = [];
        auth_regenerate_session();
        $_SESSION['account_deleted'] = true;
        auth_redirect('modules/auth/login.php');
    }
    http_response_code(422);
} elseif ($is_post) {
    $values = auth_profile_input();
    $errors = auth_validate_profile($values);

    if (!$errors) {
        try {
            $statement = auth_db()->prepare(
                "UPDATE users
                 SET full_name = :full_name, email = :email, contact_number = :contact_number,
                     address_line = :address_line, postcode = :postcode, city = :city, state = :state
                 WHERE user_id = :user_id AND status = 'active'"
            );
            $statement->execute($values + ['user_id' => $user['user_id']]);
            $_SESSION['full_name'] = $values['full_name'];
            $_SESSION['profile_saved'] = true;
            auth_redirect('modules/auth/profile.php');
        } catch (PDOException $error) {
            if (!auth_is_duplicate($error)) {
                throw $error;
            }
            $errors[] = 'An account already uses that email address.';
        }
    }
    http_response_code(422);
}

$saved = !empty($_SESSION['profile_saved']);
unset($_SESSION['profile_saved']);
$page_title = 'My Profile';
require __DIR__ . '/../../includes/header.php';
?>

<main class="container my-4">
    <div class="card mx-auto" style="max-width: 38rem">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <h1 class="h3 mb-0">My Profile</h1>
                <form method="post" action="logout.php">
                    <input type="hidden" name="csrf_token" value="<?= auth_csrf_token() ?>">
                    <button class="btn btn-outline-dark" type="submit">Sign Out</button>
                </form>
            </div>
            <?php if ($saved): ?>
                <div class="alert alert-success" role="status">Profile updated.</div>
            <?php endif; ?>
            <?php require __DIR__ . '/form_errors.php'; ?>
            <form method="post" action="profile.php">
                <input type="hidden" name="csrf_token" value="<?= auth_csrf_token() ?>">
                <?php require __DIR__ . '/profile_fields.php'; ?>
                <button class="btn btn-brand" type="submit">Save Profile</button>
            </form>
            <details class="border rounded mt-4 p-3"<?= $delete_error !== null ? ' open' : '' ?>>
                <summary class="fw-semibold text-danger">Delete account</summary>
                <p class="mt-3">This permanently deletes your account and shopping cart.</p>
                <?php if ($delete_error !== null): ?>
                    <div class="alert alert-danger" role="alert"><?= auth_escape($delete_error) ?></div>
                <?php endif; ?>
                <form method="post" action="profile.php">
                    <input type="hidden" name="csrf_token" value="<?= auth_csrf_token() ?>">
                    <input type="hidden" name="action" value="delete_account">
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Current password</label>
                        <input class="form-control" type="password" id="current_password" name="current_password"
                               autocomplete="current-password" maxlength="72" required>
                    </div>
                    <button class="btn btn-outline-danger" type="submit">Permanently Delete Account</button>
                </form>
            </details>
        </div>
    </div>
</main>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
