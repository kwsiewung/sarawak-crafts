<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/profile_validation.php';

$is_post = auth_form_is_post();
if (auth_current_user() !== null) {
    auth_redirect('modules/auth/profile.php');
}

$values = [];
$errors = [];
if ($is_post) {
    $values = auth_profile_input();
    $errors = auth_validate_profile($values);
    $submitted_password = auth_post_string('password');

    if (!auth_valid_new_password($submitted_password)) {
        $errors[] = 'Use a password of 10 to 64 characters (up to 72 bytes) with uppercase and lowercase letters, a number, and a symbol.';
    }
    if ($submitted_password !== auth_post_string('confirm_password')) {
        $errors[] = 'The passwords must match.';
    }

    if (!$errors) {
        try {
            $statement = auth_db()->prepare(
                'INSERT INTO users (full_name, email, contact_number, address_line, postcode, city, state, password_hash, role)
                 VALUES (:full_name, :email, :contact_number, :address_line, :postcode, :city, :state, :password_hash, \'member\')'
            );
            $statement->execute($values + ['password_hash' => password_hash($submitted_password, PASSWORD_BCRYPT)]);
            $_SESSION['registration_complete'] = true;
            auth_redirect('modules/auth/login.php');
        } catch (PDOException $error) {
            if (!auth_is_duplicate($error)) {
                throw $error;
            }
            $errors[] = 'An account already uses that email address.';
        }
    }
    http_response_code(422);
}

$page_title = 'Create Account';
require __DIR__ . '/../../includes/header.php';
?>

<main class="container my-4">
    <div class="card mx-auto" style="max-width: 38rem">
        <div class="card-body p-4">
            <h1 class="h3 mb-3">Create Account</h1>
            <?php require __DIR__ . '/form_errors.php'; ?>
            <form id="registration-form" method="post" action="register.php">
                <input type="hidden" name="csrf_token" value="<?= auth_csrf_token() ?>">
                <?php require __DIR__ . '/profile_fields.php'; ?>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password" autocomplete="new-password"
                           minlength="10" maxlength="64" pattern="(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[\p{P}\p{S}]).{10,64}"
                           aria-describedby="password-help" required>
                    <div class="form-text" id="password-help">
                        Use 10 to 64 characters with uppercase and lowercase letters, a number, and a symbol.
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="confirm_password">Confirm password</label>
                    <input class="form-control" type="password" id="confirm_password" name="confirm_password"
                           autocomplete="new-password" minlength="10" maxlength="64" required>
                </div>
                <button class="btn btn-brand" type="submit">Create Account</button>
            </form>
            <p class="mt-3 mb-0"><a href="login.php">Sign in</a></p>
        </div>
    </div>
</main>
<script>
    const registrationForm = document.getElementById('registration-form');
    const passwordInput = registrationForm.elements.password;
    const confirmationInput = registrationForm.elements.confirm_password;
    function validatePassword() {
        const byteLength = new TextEncoder().encode(passwordInput.value).length;
        passwordInput.setCustomValidity(byteLength > 72 ? 'Use a password of up to 72 bytes.' : '');
        confirmationInput.setCustomValidity(confirmationInput.value !== passwordInput.value ? 'The passwords must match.' : '');
    }
    passwordInput.addEventListener('input', validatePassword);
    confirmationInput.addEventListener('input', validatePassword);
    registrationForm.addEventListener('submit', (event) => {
        validatePassword();
        if (!registrationForm.reportValidity()) {
            event.preventDefault();
        }
    });
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
