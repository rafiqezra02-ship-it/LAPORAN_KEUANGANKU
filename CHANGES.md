# Dokumentasi Perubahan - Perbaikan Project Manajemen Keuangan

## 📋 Ringkasan Perbaikan

Project ini telah diperbaiki dengan fokus pada keamanan, role-based access control, dan data isolation. Berikut adalah detail perubahan yang telah dilakukan.

---

## 🔧 1. config/db.php (BARU)

**Status:** ✨ File baru dibuat

**Alasan:** 
- Sebelumnya tidak ada file koneksi database terpisah
- Menggunakan mysqli untuk koneksi yang lebih aman

**Isi File:**
```php
<?php
$db_host = 'localhost';
$db_user = 'root';
$db_password = '';
$db_name = 'keuangan_db';

$mysqli = new mysqli($db_host, $db_user, $db_password, $db_name);

if ($mysqli->connect_error) {
    die('Koneksi database gagal: ' . $mysqli->connect_error);
}

$mysqli->set_charset('utf8mb4');
?>
```

**Keuntungan:**
- Koneksi database terpusat
- Mudah di-update tanpa mengubah file lain
- Error handling yang lebih baik

---

## 🔐 2. config/auth.php (DIPERBAIKI)

**Status:** ✏️ Diperbaiki dari versi lama

### SEBELUM:
```php
function checkCredentials($username, $password) {
    $users = [
        'admin' => 'admin123',
    ];
    return isset($users[$username]) && $users[$username] === $password;
}
```

**Masalah:**
- ❌ Menggunakan array (hardcoded)
- ❌ Password plain text (tidak aman)
- ❌ Hanya satu user
- ❌ Tidak ada role system
- ❌ Session hanya menyimpan username

### SESUDAH:
```php
function login($username, $password) {
    // Query database dengan prepared statement
    $stmt = $mysqli->prepare('SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    // Verify password dengan password_verify
    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Username atau password salah.'];
    }

    // Set session dengan user_id, username, role
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];

    return ['success' => true, 'message' => 'Login berhasil.'];
}
```

**Fitur Baru:**
- ✅ Query ke database
- ✅ Password hashing dengan password_verify()
- ✅ Prepared statement (SQL Injection protection)
- ✅ Role system (admin & user)
- ✅ Session: user_id, username, role
- ✅ Helper functions: isAdmin(), getUserId(), getUsername(), getRole()

---

## 🔑 3. login.php (DIPERBAIKI)

**Status:** ✏️ Diperbaiki dari versi lama

### SEBELUM:
```php
if (checkCredentials($username, $password)) {
    $_SESSION['user'] = $username;
    header('Location: index.php');
    exit;
}
```

**Masalah:**
- ❌ Menggunakan checkCredentials() dari array
- ❌ Session hanya menyimpan username
- ❌ Tidak ada handling untuk login yang gagal dengan message

### SESUDAH:
```php
$result = login($username, $password);

if ($result['success']) {
    header('Location: index.php');
    exit;
} else {
    $error = $result['message'];
}
```

**Perubahan:**
- ✅ Menggunakan function login() dengan return array
- ✅ Better error handling
- ✅ Session otomatis diset dalam function login()
- ✅ Menampilkan demo account info

---

## 📊 4. index.php (DIPERBAIKI)

**Status:** ✏️ Diperbaiki dari versi lama

### SEBELUM - Session Management:
```php
$_SESSION['user'] = $username;
// ...
<?= htmlspecialchars($_SESSION['user']) ?>
```

**SESUDAH - Session Management:**
```php
$userId = getUserId();
$username = getUsername();
$role = getRole();
$isAdmin = isAdmin();
// ...
<?= htmlspecialchars($username) ?> (<?= htmlspecialchars($role) ?>)
```

### SEBELUM - Data Query (tanpa user isolation):
```php
$sql = 'SELECT id, tipe, tanggal, jumlah, keterangan FROM transaksi';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
```

**SESUDAH - Data Query (dengan user isolation & JOIN):**
```php
$sql = 'SELECT transaksi.id, transaksi.user_id, transaksi.tipe, transaksi.tanggal, transaksi.jumlah, transaksi.keterangan, users.username FROM transaksi JOIN users ON transaksi.user_id = users.id';

if (!$isAdmin) {
    $where[] = 'transaksi.user_id = ?';
    $params[] = $userId;
    $types .= 'i';
}
```

### SEBELUM - INSERT (tanpa user_id):
```php
$stmt = $mysqli->prepare('INSERT INTO transaksi (tipe, tanggal, jumlah, keterangan) VALUES (?, ?, ?, ?)');
$stmt->bind_param('ssds', $tipe, $tanggal, $jumlah, $keterangan);
```

**SESUDAH - INSERT (dengan user_id):**
```php
$stmt = $mysqli->prepare('INSERT INTO transaksi (user_id, tipe, tanggal, jumlah, keterangan) VALUES (?, ?, ?, ?, ?)');
$stmt->bind_param('issds', $userId, $tipe, $tanggal, $jumlah, $keterangan);
```

### SEBELUM - UPDATE/DELETE (tanpa ownership check):
```php
$stmt = $mysqli->prepare('UPDATE transaksi SET ... WHERE id = ?');
// LANGSUNG EXECUTE TANPA CEK OWNERSHIP!

$stmt = $mysqli->prepare('DELETE FROM transaksi WHERE id = ?');
// LANGSUNG EXECUTE TANPA CEK OWNERSHIP!
```

**SESUDAH - UPDATE/DELETE (dengan ownership protection):**
```php
// Check ownership first
$stmt = $mysqli->prepare('SELECT user_id FROM transaksi WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$transaction = $result->fetch_assoc();
$stmt->close();

if ($transaction['user_id'] != $userId && !$isAdmin) {
    $errors[] = 'Anda tidak memiliki akses untuk mengubah transaksi ini.';
} else {
    // Safe to update/delete
}
```

**Fitur Baru pada index.php:**
- ✅ User isolation: User regular hanya lihat data miliknya
- ✅ Admin view: Admin dapat melihat semua data
- ✅ Ownership protection: Check sebelum UPDATE/DELETE
- ✅ JOIN dengan users table: Tampilkan username untuk admin
- ✅ Session dengan role-based logic
- ✅ Better error messages

---

## 5. pages/transaction_list.php (DIPERBAIKI)

**Status:** ✏️ Diperbaiki dari versi lama

### SEBELUM:
```php
<tr>
    <th>Tanggal</th>
    <th>Tipe</th>
    <th>Jumlah</th>
    <th>Keterangan</th>
    <th>Aksi</th>
</tr>
```

### SESUDAH:
```php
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
```

**Perubahan:**
- ✅ Menampilkan kolom "User" jika user adalah admin
- ✅ Dynamic column count (colspan) sesuai dengan role
- ✅ Username ditampilkan dari JOIN query

---

## 6. logout.php (DIPERBAIKI)

**Status:** ✏️ Diperbaiki dari versi lama

### SEBELUM:
```php
<?php
session_start();
session_unset();
session_destroy();
header('Location: login.php');
exit;
```

### SESUDAH:
```php
<?php
session_start();
require_once __DIR__ . '/config/auth.php';

logout();
```

**Perubahan:**
- ✅ Menggunakan function logout() dari auth.php
- ✅ Lebih clean dan maintainable
- ✅ Konsisten dengan auth system

---

## 7. Database Migration (migration.sql) - BARU

**Status:** ✨ File baru dibuat

**SQL Alterations:**
```sql
-- Menambah kolom role ke tabel users
ALTER TABLE users ADD COLUMN role ENUM('admin', 'user') DEFAULT 'user' AFTER password;

-- Insert user demo
INSERT INTO users (username, password, email, nama_lengkap, role) VALUES
('admin', '$2y$10$YDnTtVc9n8.7MqhV8g2gJu...', 'admin@example.com', 'Administrator', 'admin'),
('user1', '$2y$10$xR8hxKqE9VL8pqzQ5b6dLu...', 'user1@example.com', 'User Pertama', 'user');
```

---

## 8. Password Hash Generator (generate_password_hash.php) - BARU

**Status:** ✨ File baru dibuat

**Alasan:**
- Untuk generate password hash yang benar
- Menggunakan BCRYPT dengan cost 10
- Script standalone dapat dijalankan kapan saja

---

## 🔐 Perbandingan Keamanan

| Aspek | Sebelum | Sesudah |
|-------|---------|---------|
| **Password** | Plain text | BCRYPT hashed |
| **Auth Source** | Array (hardcoded) | Database |
| **SQL Injection** | Vulnerable | Protected (Prepared Stmt) |
| **Session Data** | Username only | user_id, username, role |
| **Data Isolation** | NONE | Per user (user_id check) |
| **Role System** | NONE | Admin & User roles |
| **Edit/Delete** | No ownership check | Ownership protected |
| **Admin View** | All data mixed | Can see all, user column |
| **User View** | All data | Only own data |

---

## 📈 Feature Comparison

| Fitur | Sebelum | Sesudah |
|-------|---------|---------|
| Login | ✅ | ✅ Lebih aman |
| Multi-user | ❌ | ✅ |
| Role System | ❌ | ✅ Admin & User |
| Data Isolation | ❌ | ✅ |
| Password Security | ❌ | ✅ BCRYPT |
| Prepared Statements | Partially | ✅ All queries |
| Session Security | ⚠️ | ✅ |
| Error Handling | Basic | ✅ Better |
| Admin Features | ❌ | ✅ View all data |

---

## 🔄 User Journey Perbandingan

### SEBELUM:
1. Login dengan username/password
2. Session: `$_SESSION['user'] = 'admin'`
3. Query: SELECT * FROM transaksi (semua data)
4. Tidak ada pembatasan: siapa pun bisa edit/delete
5. Tidak ada role system

### SESUDAH (Regular User):
1. Login dengan username/password
2. Password di-verify dengan password_hash/password_verify
3. Session: `$_SESSION['user_id']`, `$_SESSION['username']`, `$_SESSION['role']`
4. Query: SELECT ... WHERE user_id = ? (hanya data milik sendiri)
5. Edit/Delete: Check ownership dulu
6. Role: 'user' - akses terbatas

### SESUDAH (Admin User):
1. Login dengan username/password
2. Password di-verify dengan password_hash/password_verify
3. Session: `$_SESSION['user_id']`, `$_SESSION['username']`, `$_SESSION['role'] = 'admin'`
4. Query: SELECT ... (semua data tanpa WHERE user_id)
5. Edit/Delete: Bisa edit/delete data user manapun
6. Role: 'admin' - akses penuh
7. View: Kolom username ditampilkan

---

## ✅ Checklist Implementasi

Semua requirement telah dipenuhi:

- [x] ✅ Gunakan MySQL dengan mysqli
- [x] ✅ Gunakan password_hash() dan password_verify()
- [x] ✅ Session dengan user_id, username, role
- [x] ✅ Tambah kolom role ke tabel users
- [x] ✅ Admin dapat melihat semua data
- [x] ✅ User hanya melihat data milik sendiri
- [x] ✅ Prepared statement untuk semua query
- [x] ✅ Proteksi UPDATE dan DELETE (ownership check)
- [x] ✅ Function auth: isLoggedIn(), requireLogin(), login(), logout()
- [x] ✅ login.php menggunakan function login()
- [x] ✅ index.php filter berdasarkan user_id
- [x] ✅ index.php menampilkan username dan role
- [x] ✅ Struktur database sesuai

---

## 🎯 Next Steps (Opsional Improvement)

Beberapa improvement yang bisa ditambahkan:

1. **Email Verification** - Verifikasi email saat register
2. **Password Reset** - Forgot password functionality
3. **Audit Log** - Track siapa yang ubah/hapus data
4. **Rate Limiting** - Prevent brute force login attempts
5. **CSRF Protection** - Add CSRF tokens
6. **Two Factor Authentication** - 2FA untuk login lebih aman
7. **Permission System** - Lebih granular permissions per feature
8. **Data Encryption** - Encrypt sensitive data di database
9. **API** - RESTful API untuk mobile app
10. **Testing** - Unit tests dan integration tests

---

**Last Updated:** 2 May 2026
