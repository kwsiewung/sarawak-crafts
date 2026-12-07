<?php

function auth_delete_account(int $user_id, string $password): ?string
{
    if ($password === '' || strlen($password) > 72 || str_contains($password, chr(0))) {
        return 'Enter your current password to delete your account.';
    }

    $pdo = auth_db();
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare(
            "SELECT password_hash FROM users WHERE user_id = ? AND status = 'active' FOR UPDATE"
        );
        $statement->execute([$user_id]);
        $password_hash = $statement->fetchColumn();
        if ($password_hash === false || !password_verify($password, $password_hash)) {
            $pdo->rollBack();
            return 'The current password is incorrect.';
        }

        // Cart items are deleted by the cart_items foreign key when the cart is deleted.
        $pdo->prepare('DELETE FROM carts WHERE user_id = ?')->execute([$user_id]);
        $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$user_id]);
        $pdo->commit();
        return null;
    } catch (PDOException $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((int) ($error->errorInfo[1] ?? 0) === 1451) {
            return 'This account is linked to order or audit history and cannot be deleted here.';
        }
        throw $error;
    }
}
