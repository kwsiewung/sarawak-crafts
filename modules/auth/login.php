<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/guest_cart.php';

$is_post = auth_form_is_post();
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['next'] ?? null) === 'checkout') {
    $_SESSION['checkout_pending'] = true;
}
$user = auth_current_user();

function auth_finish_login(string $role): never
{
    $checkout_pending = !empty($_SESSION['checkout_pending']);
    unset($_SESSION['checkout_pending']);
    auth_redirect($checkout_pending && $role === 'member' ? 'modules/checkout/' : 'modules/auth/profile.php');
}

if ($user !== null) {
    auth_finish_login($user['role']);
}

$email = '';
$error = '';
if ($is_post) {
    $email = strtolower(trim(auth_post_string('email')));
    $submitted_password = auth_post_string('password');

    if (!auth_valid_email($email) || $submitted_password === '' || strlen($submitted_password) > 72
        || str_contains($submitted_password, chr(0))) {
        $error = 'Enter a valid email address and password.';
    } else {
        $pdo = auth_db();
        $statement = $pdo->prepare(
            "SELECT user_id, full_name, role, password_hash FROM users WHERE email = ? AND status = 'active'"
        );
        $statement->execute([$email]);
        $user = $statement->fetch();

        // Run bcrypt for unknown and suspended accounts too.
        $password_hash = $user['password_hash'] ?? '$2y$12$BeYaYQ4fvUmZTHb62qwhDOOUFW9igHg7u95CUXJtXzQo8q7twaj1O';
        if (password_verify($submitted_password, $password_hash) && $user) {
            auth_regenerate_session();
            if ($user['role'] === 'member') {
                auth_merge_guest_cart($pdo, (int) $user['user_id'], $_SESSION['guest_cart'] ?? []);
                unset($_SESSION['guest_cart']);
            }
            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            unset($_SESSION['csrf_token']);
            auth_csrf_token();
            auth_finish_login($user['role']);
        }
        $error = 'The email or password is incorrect.';
    }
    http_response_code(422);
}

$registered = !empty($_SESSION['registration_complete']);
$account_deleted = !empty($_SESSION['account_deleted']);
unset($_SESSION['registration_complete'], $_SESSION['account_deleted']);
$page_title = 'Sign In';
require __DIR__ . '/../../includes/header.php';
?>

<main class="container my-4">
    <div class="card mx-auto" style="max-width: 32rem">
        <div class="card-body p-4">
            <h1 class="h3 mb-3">Sign In</h1>
            <?php if (!empty($_SESSION['checkout_pending'])): ?>
                <p>Sign in to continue to checkout.</p>
            <?php endif; ?>
            <?php if ($registered): ?>
                <div class="alert alert-success" role="status">Account created. Sign in to continue.</div>
            <?php endif; ?>
            <?php if ($account_deleted): ?>
                <div class="alert alert-success" role="status">Your account was deleted.</div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= auth_escape($error) ?></div>
            <?php endif; ?>

            <form method="post" action="login.php">
                <input type="hidden" name="csrf_token" value="<?= auth_csrf_token() ?>">
                <div class="mb-3">
                    <label class="form-label" for="email">Email address</label>
                    <input class="form-control" type="email" id="email" name="email" autocomplete="username"
                           value="<?= auth_escape($email) ?>" maxlength="100" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password"
                           autocomplete="current-password" maxlength="72" required>
                </div>
                <button class="btn btn-brand" type="submit">Sign In</button>
            </form>
            <p class="mt-3 mb-0"><a href="register.php">Create an account</a></p>
        </div>
    </div>
</main>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
