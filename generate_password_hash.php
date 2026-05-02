<?php
/**
 * Script untuk generate password hash
 * Jalankan di terminal: php generate_password_hash.php
 */

echo "=== Password Hash Generator ===\n\n";

$passwords = [
    'admin' => 'admin123',
    'user1' => 'user123'
];

foreach ($passwords as $username => $password) {
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    echo "Username: $username\n";
    echo "Password: $password\n";
    echo "Hash: $hash\n";
    echo "---\n\n";
}

echo "Gunakan hash di atas untuk update tabel users dalam migration.sql\n";
echo "\nContoh UPDATE query:\n";
echo "UPDATE users SET password = 'hash_hasil_generate' WHERE username = 'admin';\n";
