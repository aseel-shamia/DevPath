<?php
/**
 * LoginAttempt (Entity class)
 * Saves failed log in attempts to stop password guessing.
 */
require_once __DIR__ . '/../data/Database.php';

class LoginAttempt
{
    public const MAX_TRIES = 5;          // allowed failed attempts
    public const BLOCK_SECONDS = 600;    // 10 minutes

    public static function record(string $email, string $ip): void
    {
        $stmt = Database::getConnection()->prepare('INSERT INTO login_attempts (email, ip, attempted_at) VALUES (?, ?, ?)');
        $stmt->execute([strtolower(trim($email)), $ip, time()]);
    }

    /** Number of failed attempts for this email from this IP in the last 10 minutes. */
    public static function recentFailures(string $email, string $ip): int
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip = ? AND attempted_at > ?');
        $stmt->execute([strtolower(trim($email)), $ip, time() - self::BLOCK_SECONDS]);
        return (int) $stmt->fetchColumn();
    }

    public static function clear(string $email, string $ip): void
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM login_attempts WHERE email = ? AND ip = ?');
        $stmt->execute([strtolower(trim($email)), $ip]);
    }
}
