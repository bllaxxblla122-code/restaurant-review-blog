<?php

const MAX_ATTEMPTS = 8;
const ATTEMPT_WINDOW = 15 * 60;

function attempts_table(): void
{
    static $ready = false;
    if (!$ready) {
        db()->exec(
            'CREATE TABLE IF NOT EXISTS login_attempts (
                id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
                subject      CHAR(64)     NOT NULL,
                attempted_at INT UNSIGNED NOT NULL,
                PRIMARY KEY (id),
                KEY idx_attempts_subject (subject, attempted_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $ready = true;
    }
}

function too_many_attempts(string $subject): bool
{
    attempts_table();

    return (int) db_value(
        'SELECT COUNT(*) FROM login_attempts WHERE subject = ? AND attempted_at > ?',
        [hash('sha256', $subject), time() - ATTEMPT_WINDOW]
    ) >= MAX_ATTEMPTS;
}

function record_attempt(string $subject): void
{
    attempts_table();
    db_run('DELETE FROM login_attempts WHERE attempted_at <= ?', [time() - ATTEMPT_WINDOW]);
    db_run('INSERT INTO login_attempts (subject, attempted_at) VALUES (?, ?)', [hash('sha256', $subject), time()]);
}

function clear_attempts(string $subject): void
{
    attempts_table();
    db_run('DELETE FROM login_attempts WHERE subject = ?', [hash('sha256', $subject)]);
}

function admin_key_is_set(): bool
{
    return strlen(config('admin_key')) >= 16;
}

function admin_key_matches($sent): bool
{
    return admin_key_is_set() && is_string($sent) && hash_equals(config('admin_key'), trim($sent));
}

// Në kompjuterin lokal çelësi nuk kërkohet; në hosting paneli mbetet i mbyllur pa të.
function admin_key_confirmed(): bool
{
    if (!is_hosted()) {
        return true;
    }

    return admin_key_is_set()
        && hash_equals(hash('sha256', config('admin_key')), (string) ($_SESSION['admin_key'] ?? ''));
}

function confirm_admin_key(): void
{
    session_regenerate_id(true);
    $_SESSION['admin_key'] = hash('sha256', config('admin_key'));
}
