<?php
/**
 * Admin (Entity class)
 * An administrator account that manages the content of DevPath.
 */
require_once __DIR__ . '/../data/Database.php';

class Admin
{
    public int $id;
    public string $name;
    public string $email;
    public string $passwordHash;

    public static function findByEmail(string $email): ?Admin
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM admins WHERE email = ?');
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function findById(int $id): ?Admin
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM admins WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    private static function fromRow(array $row): Admin
    {
        $a = new Admin();
        $a->id = (int) $row['id'];
        $a->name = $row['name'];
        $a->email = $row['email'];
        $a->passwordHash = $row['password_hash'];
        return $a;
    }
}
