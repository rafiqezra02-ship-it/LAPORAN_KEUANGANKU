<?php
/**
 * Setup Script - Aplikasi Manajemen Keuangan
 * Script ini akan:
 * 1. Test koneksi database
 * 2. Mengecek struktur database
 * 3. Menambah kolom role jika belum ada
 * 4. Insert user demo dengan password hash yang benar
 * 
 * Jalankan di terminal: php setup_auto.php
 */

echo "=== Setup Aplikasi Manajemen Keuangan ===\n\n";

// 1. Test Database Connection
echo "[1/4] Testing database connection...\n";

$db_host = 'localhost';
$db_user = 'root';
$db_password = '';
$db_name = 'keuangan_db';

$mysqli = new mysqli($db_host, $db_user, $db_password, $db_name);

if ($mysqli->connect_error) {
    echo "❌ FAILED: Koneksi database gagal: " . $mysqli->connect_error . "\n";
    echo "   Periksa config/db.php\n";
    exit(1);
}

echo "✅ SUCCESS: Koneksi database berhasil\n";
$mysqli->set_charset('utf8mb4');

// 2. Check users table structure
echo "\n[2/4] Checking database structure...\n";

$result = $mysqli->query("DESCRIBE users");

if (!$result) {
    echo "❌ FAILED: Tabel users tidak ditemukan\n";
    echo "   Jalankan database.sql terlebih dahulu\n";
    exit(1);
}

$columns = [];
while ($row = $result->fetch_assoc()) {
    $columns[$row['Field']] = $row['Type'];
}

echo "✅ SUCCESS: Tabel users ditemukan\n";

// 3. Check if role column exists
echo "\n[3/4] Checking role column...\n";

if (!isset($columns['role'])) {
    echo "⚠️  Role column tidak ditemukan, menambahkan...\n";
    
    if ($mysqli->query("ALTER TABLE users ADD COLUMN role ENUM('admin', 'user') DEFAULT 'user' AFTER password")) {
        echo "✅ SUCCESS: Kolom role berhasil ditambahkan\n";
    } else {
        echo "❌ FAILED: Gagal menambahkan kolom role: " . $mysqli->error . "\n";
        exit(1);
    }
} else {
    echo "✅ SUCCESS: Kolom role sudah ada\n";
}

// 4. Insert demo users
echo "\n[4/4] Setting up demo users...\n";

// Check existing users
$result = $mysqli->query("SELECT COUNT(*) as count FROM users");
$row = $result->fetch_assoc();
$userCount = $row['count'];

if ($userCount == 0) {
    echo "Tidak ada user, membuat user demo...\n";
    
    // Generate password hash
    $adminHash = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 10]);
    $userHash = password_hash('user123', PASSWORD_BCRYPT, ['cost' => 10]);
    
    // Delete existing users
    $mysqli->query("DELETE FROM users");
    
    // Insert admin
    $stmt = $mysqli->prepare("INSERT INTO users (username, password, email, nama_lengkap, role) VALUES (?, ?, ?, ?, ?)");
    $adminUsername = 'admin';
    $adminEmail = 'admin@example.com';
    $adminName = 'Administrator';
    $adminRole = 'admin';
    
    $stmt->bind_param('sssss', $adminUsername, $adminHash, $adminEmail, $adminName, $adminRole);
    if (!$stmt->execute()) {
        echo "❌ FAILED: Gagal insert admin user: " . $stmt->error . "\n";
        exit(1);
    }
    $stmt->close();
    
    echo "  ✅ Admin user created (username: admin, password: admin123)\n";
    
    // Insert regular user
    $stmt = $mysqli->prepare("INSERT INTO users (username, password, email, nama_lengkap, role) VALUES (?, ?, ?, ?, ?)");
    $userUsername = 'user1';
    $userEmail = 'user1@example.com';
    $userName = 'User Pertama';
    $userRole = 'user';
    
    $stmt->bind_param('sssss', $userUsername, $userHash, $userEmail, $userName, $userRole);
    if (!$stmt->execute()) {
        echo "❌ FAILED: Gagal insert user1: " . $stmt->error . "\n";
        exit(1);
    }
    $stmt->close();
    
    echo "  ✅ User1 created (username: user1, password: user123)\n";
    
    echo "✅ SUCCESS: Demo users berhasil dibuat\n";
} else {
    echo "ℹ️  $userCount user sudah ada di database\n";
    echo "⚠️  Tidak membuat user baru\n";
    
    // Show existing users
    $result = $mysqli->query("SELECT id, username, role FROM users");
    echo "\n   Users di database:\n";
    while ($row = $result->fetch_assoc()) {
        echo "   - " . $row['username'] . " (Role: " . $row['role'] . ")\n";
    }
}

// Summary
echo "\n" . str_repeat("=", 50) . "\n";
echo "✅ SETUP BERHASIL!\n";
echo str_repeat("=", 50) . "\n\n";

echo "Aplikasi sudah siap digunakan.\n\n";

echo "Demo Accounts:\n";
echo "  Admin:\n";
echo "    Username: admin\n";
echo "    Password: admin123\n";
echo "    Role: Admin (akses penuh)\n\n";

echo "  Regular User:\n";
echo "    Username: user1\n";
echo "    Password: user123\n";
echo "    Role: User (akses terbatas)\n\n";

echo "URL Aplikasi:\n";
echo "  http://localhost/LAPORAN_KEUANGANKU/\n\n";

echo "Setup Notes:\n";
echo "  1. Jika login gagal, pastikan password hash sudah benar\n";
echo "  2. Jalankan 'php generate_password_hash.php' untuk verify hash\n";
echo "  3. Edit config/db.php jika setting database berbeda\n";
echo "  4. Hapus file setup_auto.php setelah selesai\n\n";

$mysqli->close();
echo "✅ Setup Complete!\n";
