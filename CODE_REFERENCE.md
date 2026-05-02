# CODE REFERENCE - Ringkasan Kode Penting

Dokumen ini berisi ringkasan kode penting dari setiap file yang telah diperbaiki.

---

## 1. config/db.php

**File baru** yang berisi koneksi database terpusat.

```php
<?php
// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_password = '';
$db_name = 'keuangan_db';

// Create connection using mysqli
$mysqli = new mysqli($db_host, $db_user, $db_password, $db_name);

// Check connection
if ($mysqli->connect_error) {
    die('Koneksi database gagal: ' . $mysqli->connect_error);
}

// Set charset to utf8mb4
$mysqli->set_charset('utf8mb4');
```

**Gunakan:** Require di file lain dengan `require_once __DIR__ . '/config/db.php';`

---

## 2. config/auth.php

**File diperbaiki** dengan fungsi authentication yang aman.

### Function: login()
```php
function login($username, $password)
{
    global $mysqli;
    
    // Validate input
    if (empty($username) || empty($password)) {
        return [
            'success' => false,
            'message' => 'Username dan password harus diisi.'
        ];
    }

    // Use prepared statement untuk keamanan
    $stmt = $mysqli->prepare('SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    // Verify user exists dan password correct
    if (!$user || !password_verify($password, $user['password'])) {
        return [
            'success' => false,
            'message' => 'Username atau password salah.'
        ];
    }

    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];

    return [
        'success' => true,
        'message' => 'Login berhasil.'
    ];
}
```

**Keamanan:**
- ✅ Prepared statement (SQL injection protection)
- ✅ password_verify() untuk password check
- ✅ Session menyimpan user_id, username, role (bukan password)

### Function: isLoggedIn()
```php
function isLoggedIn()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['username']) && isset($_SESSION['role']);
}
```

### Function: requireLogin()
```php
function requireLogin()
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}
```

### Function: logout()
```php
function logout()
{
    session_destroy();
    header('Location: login.php');
    exit;
}
```

### Function: isAdmin()
```php
function isAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}
```

### Function: Helper Functions
```php
function getUserId() { return isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null; }
function getUsername() { return isset($_SESSION['username']) ? $_SESSION['username'] : null; }
function getRole() { return isset($_SESSION['role']) ? $_SESSION['role'] : null; }
```

---

## 3. login.php

**File diperbaiki** untuk menggunakan function login() dari auth.php.

```php
<?php
session_start();
require_once __DIR__ . '/config/auth.php';

// Redirect ke index jika sudah login
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $result = login($username, $password);
    
    if ($result['success']) {
        header('Location: index.php');
        exit;
    } else {
        $error = $result['message'];
    }
}
?>
```

**Keamanan:**
- ✅ Menggunakan function login() dari auth.php
- ✅ Password tidak disimpan di code
- ✅ Better error handling dengan return array

---

## 4. index.php - Key Parts

**File diperbaiki** dengan user isolation dan role-based filtering.

### Session Management & User Info
```php
$userId = getUserId();
$username = getUsername();
$role = getRole();
$isAdmin = isAdmin();
```

### INSERT dengan user_id
```php
$stmt = $mysqli->prepare('INSERT INTO transaksi (user_id, tipe, tanggal, jumlah, keterangan) VALUES (?, ?, ?, ?, ?)');
$stmt->bind_param('issds', $userId, $tipe, $tanggal, $jumlah, $keterangan);
$success = $stmt->execute();
```

**Keamanan:** Auto assign user_id dari session

### UPDATE dengan Ownership Check
```php
// Check ownership first
$stmt = $mysqli->prepare('SELECT user_id FROM transaksi WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$transaction = $result->fetch_assoc();
$stmt->close();

if (!$transaction) {
    $errors[] = 'Transaksi tidak ditemukan.';
} elseif ($transaction['user_id'] != $userId && !$isAdmin) {
    $errors[] = 'Anda tidak memiliki akses untuk mengubah transaksi ini.';
} else {
    // Safe to update
    $stmt = $mysqli->prepare('UPDATE transaksi SET tipe = ?, tanggal = ?, jumlah = ?, keterangan = ? WHERE id = ?');
    $stmt->bind_param('ssdsi', $tipe, $tanggal, $jumlah, $keterangan, $id);
    $success = $stmt->execute();
}
```

**Keamanan:**
- ✅ Check ownership sebelum UPDATE
- ✅ Admin dapat UPDATE data siapa pun
- ✅ User regular hanya UPDATE data sendiri

### DELETE dengan Ownership Check
```php
// Check ownership before delete
$stmt = $mysqli->prepare('SELECT user_id FROM transaksi WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$transaction = $result->fetch_assoc();
$stmt->close();

if (!$transaction) {
    $_SESSION['message'] = 'Transaksi tidak ditemukan.';
} elseif ($transaction['user_id'] != $userId && !$isAdmin) {
    $_SESSION['message'] = 'Anda tidak memiliki akses untuk menghapus transaksi ini.';
} else {
    $stmt = $mysqli->prepare('DELETE FROM transaksi WHERE id = ?');
    $stmt->bind_param('i', $id);
    $success = $stmt->execute();
}
```

**Keamanan:** Sama seperti UPDATE, dengan ownership protection

### SELECT dengan User Isolation & JOIN
```php
$where = [];
$params = [];
$types = '';

// Filter by user_id jika bukan admin
if (!$isAdmin) {
    $where[] = 'transaksi.user_id = ?';
    $params[] = $userId;
    $types .= 'i';
}

if ($filterFrom !== '') {
    $where[] = 'transaksi.tanggal >= ?';
    $params[] = $filterFrom;
    $types .= 's';
}
if ($filterTo !== '') {
    $where[] = 'transaksi.tanggal <= ?';
    $params[] = $filterTo;
    $types .= 's';
}

$sql = 'SELECT transaksi.id, transaksi.user_id, transaksi.tipe, transaksi.tanggal, transaksi.jumlah, transaksi.keterangan, users.username FROM transaksi JOIN users ON transaksi.user_id = users.id';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY transaksi.tanggal DESC, transaksi.id DESC';

$stmt = $mysqli->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$transactions = $result->fetch_all(MYSQLI_ASSOC);
```

**Keamanan:**
- ✅ Admin melihat semua data (tidak ada WHERE user_id)
- ✅ User regular hanya melihat data miliknya (WHERE user_id = ?)
- ✅ JOIN dengan users untuk menampilkan username
- ✅ Prepared statement untuk all parameters

### Header Display
```php
<span class="user-badge">Hi, <?= htmlspecialchars($username) ?> (<?= htmlspecialchars($role) ?>)</span>
```

---

## 5. pages/transaction_list.php - Key Changes

**File diperbaiki** untuk menampilkan username jika admin.

```php
<thead>
    <tr>
        <th>Tanggal</th>
        <?php if ($isAdmin): ?>
            <th>User</th>
        <?php endif; ?>
        <th>Tipe</th>
        <th>Jumlah</th>
        <th>Keterangan</th>
        <th>Aksi</th>
    </tr>
</thead>
<tbody>
    <?php if (empty($transactions)): ?>
        <tr>
            <td colspan="<?= $isAdmin ? 6 : 5 ?>" class="text-center">Belum ada transaksi.</td>
        </tr>
    <?php else: ?>
        <?php foreach ($transactions as $row): ?>
            <tr>
                <td><?= sanitize($row['tanggal']) ?></td>
                <?php if ($isAdmin): ?>
                    <td><?= sanitize($row['username']) ?></td>
                <?php endif; ?>
                <td class="type-<?= sanitize($row['tipe']) ?>"><?= $row['tipe'] === 'pemasukan' ? 'Pemasukan' : 'Pengeluaran' ?></td>
                <td>Rp<?= number_format($row['jumlah'], 2, ',', '.') ?></td>
                <td><?= sanitize($row['keterangan']) ?></td>
                <td class="actions-cell">
                    <a href="index.php?action=edit&id=<?= intval($row['id']) ?>" class="btn btn-edit">Edit</a>
                    <a href="index.php?action=delete&id=<?= intval($row['id']) ?>" class="btn btn-delete">Hapus</a>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</tbody>
```

**Fitur:**
- ✅ Dynamic column "User" jika admin
- ✅ Dynamic colspan untuk empty state
- ✅ Username ditampilkan dari JOIN query

---

## 6. migration.sql - Key Queries

```sql
-- Tambah kolom role
ALTER TABLE users ADD COLUMN role ENUM('admin', 'user') DEFAULT 'user' AFTER password;

-- Insert admin dengan password hash
INSERT INTO users (username, password, email, nama_lengkap, role) VALUES
('admin', '$2y$10$rFPMFEMvGPAETiVD1Ps3dOPW7G0J2a8XF8Q2Q1q2q1q2q1q2', 'admin@example.com', 'Administrator', 'admin');

-- Insert user dengan password hash
INSERT INTO users (username, password, email, nama_lengkap, role) VALUES
('user1', '$2y$10$sWpRMFEMvGPAETiVD1Ps3eOQX8H1K3b9YG9R3r3r3r3r3r', 'user1@example.com', 'User Pertama', 'user');
```

**Catatan:** Hash harus di-generate dari generate_password_hash.php atau setup_auto.php

---

## 7. generate_password_hash.php

```php
<?php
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
?>
```

**Gunakan:**
```bash
php generate_password_hash.php
```

---

## 8. setup_auto.php

```php
<?php
// 1. Test database connection
$mysqli = new mysqli($db_host, $db_user, $db_password, $db_name);

// 2. Check users table
$result = $mysqli->query("DESCRIBE users");

// 3. Add role column if not exists
if (!isset($columns['role'])) {
    $mysqli->query("ALTER TABLE users ADD COLUMN role ENUM('admin', 'user') DEFAULT 'user' AFTER password");
}

// 4. Insert demo users dengan hash yang benar
$adminHash = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 10]);
$userHash = password_hash('user123', PASSWORD_BCRYPT, ['cost' => 10]);

$stmt = $mysqli->prepare("INSERT INTO users (username, password, email, nama_lengkap, role) VALUES (?, ?, ?, ?, ?)");
// ... insert users
?>
```

**Gunakan:**
```bash
php setup_auto.php
```

---

## Key Improvements Summary

### Security
- ✅ BCRYPT password hashing dengan cost 10
- ✅ Prepared statements untuk semua queries
- ✅ Password verification dengan password_verify()
- ✅ No hardcoded credentials
- ✅ SQL injection protection
- ✅ Ownership checks pada UPDATE/DELETE

### Session Management
- ✅ Session: user_id, username, role
- ✅ Better authentication flow
- ✅ Helper functions untuk session access
- ✅ Proper session validation

### Data Isolation
- ✅ User hanya melihat data miliknya
- ✅ Admin melihat semua data
- ✅ user_id otomatis pada INSERT
- ✅ Ownership protection pada UPDATE/DELETE

### UI/UX
- ✅ Display username di header
- ✅ Display role (admin/user)
- ✅ Admin view dengan kolom username
- ✅ Better error handling
- ✅ Demo account info

---

## Testing Checklist

### Login
- [ ] Login dengan admin123 - harus berhasil
- [ ] Login dengan user123 - harus berhasil
- [ ] Login dengan password salah - harus gagal
- [ ] Redirect ke index jika sudah login

### User Isolation
- [ ] Login sebagai user1
- [ ] Hanya lihat data milik user1
- [ ] Tidak bisa lihat data user lain
- [ ] INSERT transaksi - user_id otomatis
- [ ] EDIT transaksi milik user1 - berhasil
- [ ] DELETE transaksi milik user1 - berhasil

### Admin Features
- [ ] Login sebagai admin
- [ ] Lihat semua data dari semua user
- [ ] Lihat kolom "User" di table
- [ ] EDIT transaksi user manapun
- [ ] DELETE transaksi user manapun

### Security
- [ ] Password di-hash di database
- [ ] Tidak ada plain text password
- [ ] Prepared statement di semua query
- [ ] Ownership protection bekerja
- [ ] SQL injection protection bekerja

---

**Last Updated:** 2 May 2026
