# Database Commands Reference

Kumpulan SQL queries dan commands berguna untuk setup, verification, dan debugging.

---

## 🗂️ Database Setup Commands

### 1. Create Database
```bash
mysql -u root < database.sql
```
Output: Database `keuangan_db` dibuat dengan semua tabel.

### 2. Run Migration
```bash
mysql -u root keuangan_db < migration.sql
```
Output: Kolom `role` ditambahkan, users demo diinsert.

### 3. Verify Database Created
```bash
mysql -u root -e "SHOW DATABASES LIKE 'keuangan_db';"
```
Expected: `keuangan_db` database exists

### 4. Verify Tables Created
```bash
mysql -u root keuangan_db -e "SHOW TABLES;"
```
Expected:
```
+----------------------+
| Tables_in_keuangan_db |
+----------------------+
| budget               |
| kategori             |
| transaksi            |
| users                |
+----------------------+
```

---

## 👥 User Management Commands

### 1. Show All Users
```sql
SELECT id, username, role, email, nama_lengkap, created_at FROM users;
```

### 2. Show Specific User
```sql
SELECT * FROM users WHERE username = 'admin';
SELECT * FROM users WHERE id = 1;
```

### 3. Insert New User (Manual)
```sql
INSERT INTO users (username, password, email, nama_lengkap, role) VALUES
('newuser', '$2y$10$...hash...', 'newuser@example.com', 'New User', 'user');
```

**Note:** Ganti `$2y$10$...hash...` dengan hash dari `php generate_password_hash.php`

### 4. Update User Role
```sql
UPDATE users SET role = 'admin' WHERE username = 'user1';
UPDATE users SET role = 'user' WHERE username = 'admin';
```

### 5. Reset User Password
```php
// Step 1: Generate hash di PHP
php -r "echo password_hash('newpassword123', PASSWORD_BCRYPT);"

// Step 2: Update di database
UPDATE users SET password = '$2y$10$...hash...' WHERE username = 'admin';
```

### 6. Delete User
```sql
DELETE FROM users WHERE username = 'olduser';
```

**WARNING:** User yang dihapus juga akan menghapus/orphan semua transaksinya!

### 7. Check User Count
```sql
SELECT COUNT(*) as total_users FROM users;
SELECT role, COUNT(*) as count FROM users GROUP BY role;
```

---

## 💰 Transaction Management Commands

### 1. Show All Transactions
```sql
SELECT t.id, t.user_id, u.username, t.tipe, t.tanggal, t.jumlah, t.keterangan, t.created_at
FROM transaksi t
JOIN users u ON t.user_id = u.id
ORDER BY t.tanggal DESC;
```

### 2. Show User's Transactions
```sql
SELECT t.id, t.tipe, t.tanggal, t.jumlah, t.keterangan
FROM transaksi t
WHERE t.user_id = 2
ORDER BY t.tanggal DESC;
```

### 3. Show Transactions by Type
```sql
SELECT t.tipe, COUNT(*) as count, SUM(t.jumlah) as total
FROM transaksi t
WHERE t.user_id = 2
GROUP BY t.tipe;
```

### 4. Show Date Range
```sql
SELECT t.id, u.username, t.tipe, t.tanggal, t.jumlah, t.keterangan
FROM transaksi t
JOIN users u ON t.user_id = u.id
WHERE t.tanggal BETWEEN '2026-01-01' AND '2026-01-31'
ORDER BY t.tanggal DESC;
```

### 5. Delete All Transactions
```sql
DELETE FROM transaksi;
```

### 6. Reset Auto Increment
```sql
ALTER TABLE transaksi AUTO_INCREMENT = 1;
ALTER TABLE users AUTO_INCREMENT = 1;
```

---

## 🔐 Security Verification Commands

### 1. Verify Password Hash
```php
php -r "
\$hash = '\$2y\$10\$..hash..';
if (password_verify('admin123', \$hash)) {
    echo 'Password match!';
} else {
    echo 'Password NOT match!';
}
"
```

### 2. Check Session Variables (Debug in PHP)
```php
session_start();
require_once 'config/auth.php';
requireLogin();

echo 'User ID: ' . getUserId() . "\n";
echo 'Username: ' . getUsername() . "\n";
echo 'Role: ' . getRole() . "\n";
echo 'Is Admin: ' . (isAdmin() ? 'Yes' : 'No') . "\n";
```

### 3. Verify Prepared Statements
```php
// Check if query is using prepared statements
$mysqli->query("SELECT user_id FROM transaksi WHERE id = ?"); // WRONG - not prepared!

// Correct way
$stmt = $mysqli->prepare("SELECT user_id FROM transaksi WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
```

---

## 🗄️ Database Structure Verification

### 1. Show users Table Structure
```sql
DESCRIBE users;
```

Expected Output:
```
+---------------+-----------------------+------+-----+---------+----------------+
| Field         | Type                  | Null | Key | Default | Extra          |
+---------------+-----------------------+------+-----+---------+----------------+
| id            | int                   | NO   | PRI | NULL    | auto_increment |
| username      | varchar(50)           | NO   | UNI | NULL    |                |
| password      | varchar(255)          | NO   |     | NULL    |                |
| email         | varchar(100)          | NO   |     | NULL    |                |
| nama_lengkap  | varchar(100)          | NO   |     | NULL    |                |
| role          | enum('admin','user')  | NO   |     | user    |                |
| created_at    | timestamp             | NO   |     | ...     |                |
| updated_at    | timestamp             | NO   |     | ...     |                |
+---------------+-----------------------+------+-----+---------+----------------+
```

### 2. Show transaksi Table Structure
```sql
DESCRIBE transaksi;
```

Expected columns: id, user_id, kategori_id, tipe, tanggal, jumlah, keterangan, created_at, updated_at

### 3. Check Foreign Keys (Optional)
```sql
SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_NAME = 'transaksi' AND REFERENCED_TABLE_NAME IS NOT NULL;
```

---

## 📊 Database Statistics

### 1. Database Size
```sql
SELECT table_schema, ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
FROM information_schema.tables
WHERE table_schema = 'keuangan_db'
GROUP BY table_schema;
```

### 2. Table Row Counts
```sql
SELECT table_name, table_rows
FROM information_schema.tables
WHERE table_schema = 'keuangan_db';
```

### 3. Data Integrity Check
```sql
-- Check orphaned transactions (user_id not in users)
SELECT t.id, t.user_id
FROM transaksi t
LEFT JOIN users u ON t.user_id = u.id
WHERE u.id IS NULL;

-- Check missing columns
SELECT id FROM users WHERE role IS NULL;
```

---

## 🔄 Backup & Restore Commands

### 1. Backup Database
```bash
# Full database backup
mysqldump -u root keuangan_db > backup_keuangan_db.sql

# Backup with data
mysqldump -u root --add-drop-table --add-drop-database keuangan_db > backup_full.sql

# Backup only structure (no data)
mysqldump -u root --no-data keuangan_db > backup_structure.sql
```

### 2. Restore Database
```bash
mysql -u root keuangan_db < backup_keuangan_db.sql
```

### 3. Backup via PHP
```php
<?php
$backup_file = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
$command = "mysqldump -u root keuangan_db > " . $backup_file;
exec($command);
echo "Backup created: " . $backup_file;
?>
```

---

## 🧹 Cleanup Commands

### 1. Delete All Data (Keep Structure)
```sql
DELETE FROM transaksi;
DELETE FROM budget;
DELETE FROM kategori;
DELETE FROM users;
```

### 2. Reset Auto Increment
```sql
ALTER TABLE users AUTO_INCREMENT = 1;
ALTER TABLE transaksi AUTO_INCREMENT = 1;
ALTER TABLE kategori AUTO_INCREMENT = 1;
ALTER TABLE budget AUTO_INCREMENT = 1;
```

### 3. Drop and Recreate Database
```sql
DROP DATABASE keuangan_db;
CREATE DATABASE keuangan_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE keuangan_db;
-- Then run database.sql
```

---

## 🔍 Debugging Queries

### 1. Check Last Inserted ID
```php
$stmt = $mysqli->prepare("INSERT INTO users ...");
$stmt->execute();
echo $mysqli->insert_id; // Get last inserted ID
```

### 2. Check Affected Rows
```php
$stmt = $mysqli->prepare("UPDATE users SET ...");
$stmt->execute();
echo $stmt->affected_rows; // Number of rows updated
```

### 3. Check for Errors
```php
if ($mysqli->error) {
    echo "Database error: " . $mysqli->error;
}

if ($stmt->errno) {
    echo "Statement error: " . $stmt->error;
}
```

### 4. Show Query Info
```php
$stmt = $mysqli->prepare("SELECT * FROM users WHERE id = ?");
echo "Statement: " . $stmt->num_rows;
echo "Fields: " . $stmt->field_count;
```

---

## 🚨 Common Issues & Fixes

### Issue: "Table already exists"
```sql
DROP TABLE IF EXISTS users;
-- Then run CREATE TABLE again
```

### Issue: "Duplicate entry for key 'username'"
```sql
DELETE FROM users WHERE username = 'admin';
-- Then insert again with new hash
```

### Issue: "Charset is not utf8mb4"
```sql
ALTER DATABASE keuangan_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE users CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Issue: "Password hash mismatch"
```php
// Re-generate hash
php generate_password_hash.php

// Update in database
UPDATE users SET password = 'new_hash' WHERE username = 'admin';
```

---

## 📋 Useful Commands Cheat Sheet

```bash
# Login to MySQL
mysql -u root

# Show databases
SHOW DATABASES;

# Use database
USE keuangan_db;

# Show tables
SHOW TABLES;

# Show table structure
DESCRIBE users;
DESCRIBE transaksi;

# Count rows
SELECT COUNT(*) FROM users;
SELECT COUNT(*) FROM transaksi;

# Exit MySQL
exit;
```

---

## ✅ Verification Checklist

Gunakan queries di bawah untuk verify semuanya bekerja:

```sql
-- 1. Check database exists
SHOW DATABASES LIKE 'keuangan_db';

-- 2. Check tables exist
SHOW TABLES;

-- 3. Check users table structure
DESCRIBE users;

-- 4. Check role column exists
SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='users' AND COLUMN_NAME='role';

-- 5. Check demo users exist
SELECT username, role FROM users;

-- 6. Check transaksi table
SELECT COUNT(*) as total_transaksi FROM transaksi;

-- 7. Check kategori table
SELECT COUNT(*) as total_kategori FROM kategori;

-- All checks passed!
```

---

**Last Updated:** 2 May 2026
**Status:** ✅ Complete
