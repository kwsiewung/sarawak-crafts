<?php

// The caller commits the business change and the audit row together.
function admin_audit(PDO $pdo, int $actor, string $event, string $table, int $id, ?string $before, string $after): void
{
    $statement = $pdo->prepare('INSERT INTO audit_logs
        (admin_id, action_type, target_table, target_id, old_value, new_value)
        VALUES (?, ?, ?, ?, ?, ?)');
    $statement->execute([$actor, $event, $table, $id, $before, $after]);
    // Some hosts silently store an empty ENUM value if migration 009 is missing.
    $logId = $pdo->lastInsertId();
    $check = $pdo->prepare('SELECT action_type FROM audit_logs WHERE log_id = ?');
    $check->execute([$logId]);
    if ($check->fetchColumn() !== $event) {
        throw new PDOException('Check the audit log schema.');
    }
}

// Log only changed fields. Keep long descriptions within the 255-character column.
function admin_audit_fields(PDO $pdo, int $actor, string $event, string $table, int $id, array $before, array $after): void
{
    foreach ($after as $field => $value) {
        $old = (string) ($before[$field] ?? '');
        if ($old === (string) $value) {
            continue;
        }
        $format = static function (string $text) use ($field): string {
            $label = $field . '=' . $text;
            return mb_strlen($label, 'UTF-8') <= 255 ? $label
                : mb_substr($label, 0, 228, 'UTF-8') . '...#' . substr(hash('sha256', $text), 0, 16);
        };
        admin_audit($pdo, $actor, $event, $table, $id, $format($old), $format((string) $value));
    }
}
