<?php
/**
 * One-time seed: creates the default admin account.
 * Run from a terminal after importing schema.sql:
 *   php database/seed.php
 */

require_once __DIR__ . '/../config/config.php';

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$email = 'admin@medilink.com';
$plainPassword = 'Admin@123';

$exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$exists->execute([$email]);

if ($exists->fetch()) {
    echo "Admin account already exists ({$email}).\n";
    exit;
}

$stmt = $pdo->prepare(
    'INSERT INTO users (name, email, password_hash, role, phone, status) VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    'Platform Admin',
    $email,
    password_hash($plainPassword, PASSWORD_DEFAULT),
    'admin',
    '+8801000000000',
    'active',
]);

echo "Admin account created.\n";
echo "  Email:    {$email}\n";
echo "  Password: {$plainPassword}\n";
