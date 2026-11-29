<?php
/**
 * Coupon (Entity class)
 * A discount code for paid courses (e.g. DEVPATH50 = 50% off).
 */
require_once __DIR__ . '/../data/Database.php';

class Coupon
{
    /** Returns the discount percent of the code, or null if the code does not exist. */
    public static function discount(string $code): ?int
    {
        $stmt = Database::getConnection()->prepare('SELECT discount FROM coupons WHERE code = ?');
        $stmt->execute([strtoupper(trim($code))]);
        $value = $stmt->fetchColumn();
        return $value === false ? null : (int) $value;
    }
}
