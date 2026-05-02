# Setup Instruksi - Aplikasi Manajemen Keuangan

## ✅ Versi yang Sudah Diperbaiki

Project ini telah diperbaiki dengan fitur keamanan dan role-based access control. Berikut adalah file-file yang sudah diupdate:

### File Konfigurasi
- **config/db.php** ✨ [BARU] - Koneksi database MySQL menggunakan mysqli
- **config/auth.php** ✏️ [DIPERBAIKI] - Authentication functions dengan password hashing

### File Utama
- **login.php** ✏️ [DIPERBAIKI] - Login dengan password hashing dan session yang aman
- **index.php** ✏️ [DIPERBAIKI] - Dashboard dengan user isolation dan role-based filtering
- **logout.php** ✏️ [DIPERBAIKI] - Logout menggunakan function auth
- **pages/transaction_list.php** ✏️ [DIPERBAIKI] - Menampilkan username untuk admin

### File Migrasi Database
- **migration.sql** ✨ [BARU] - Menambah kolom role ke tabel users
- **generate_password_hash.php** ✨ [BARU] - Script untuk generate password hash

---

## 🚀 Langkah Setup

### 1. Setup Database

```bash
# Jalankan script database awal
mysql -u root < database.sql

# Kemudian jalankan migration script
mysql -u root keuangan_db < migration.sql
```

### 2. Generate Password Hash

Buka terminal dan jalankan:

```bash
php generate_password_hash.php
```

Salin hash yang dihasilkan ke migration.sql, lalu jalankan ulang migration.sql dengan hash yang benar.

Atau update langsung via MySQL:

```sql
UPDATE users SET password = '$2y$10$...' WHERE username = 'admin';
UPDATE users SET password = '$2y$10$...' WHERE username = 'user1';
```

### 3. Update Konfigurasi Database

Edit **config/db.php** sesuai dengan setting MySQL Anda:

```php
$db_host = 'localhost';      // Host database
$db_user = 'root';           // Username MySQL
$db_password = '';           // Password MySQL
$db_name = 'keuangan_db';    // Nama database
```

### 4. Jalankan Aplikasi

Akses aplikasi di browser:

```
http://localhost/LAPORAN_KEUANGANKU/
```

---

## 🔐 Demo Account

Setelah menjalankan migration.sql, gunakan akun berikut untuk login:

### Admin Account
- **Username:** `admin`
- **Password:** `admin123`
- **Role:** Admin (dapat melihat semua data transaksi semua user)

### User Account
- **Username:** `user1`
- **Password:** `user123`
- **Role:** User (hanya dapat melihat data transaksi milik sendiri)

---

## 🔒 Fitur Keamanan

### 1. Password Hashing
- Menggunakan `password_hash()` dengan algoritma BCRYPT
- Verifikasi dengan `password_verify()`
- Cost factor: 10

### 2. Session Management
- Session menyimpan: `user_id`, `username`, `role`
- Bukan menyimpan password atau data sensitif lainnya
- Session validation pada setiap page

### 3. Prepared Statements
- Semua query menggunakan prepared statement
- Proteksi terhadap SQL Injection
- Parameter binding dengan `bind_param()`

### 4. User Isolation
- User regular hanya dapat melihat transaksi miliknya sendiri
- User regular tidak dapat edit/delete transaksi user lain
- Admin dapat melihat semua data

### 5. Access Control
- `isLoggedIn()` - Cek apakah user sudah login
- `requireLogin()` - Redirect ke login jika belum login
- `isAdmin()` - Cek apakah user adalah admin
- `getUserId()` - Get user ID dari session
- `getUsername()` - Get username dari session
- `getRole()` - Get role dari session

---

## 📊 Struktur Database

### Tabel users
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Tabel transaksi
```sql
CREATE TABLE transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    kategori_id INT DEFAULT NULL,
    tipe ENUM('pemasukan', 'pengeluaran') NOT NULL,
    tanggal DATE NOT NULL,
    jumlah DECIMAL(15,2) NOT NULL,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

---

## 🔄 Alur Login

1. User mengakses login.php
2. User memasukkan username dan password
3. System query database untuk mencari user berdasarkan username
4. System verifikasi password menggunakan `password_verify()`
5. Jika valid:
   - Set session: `user_id`, `username`, `role`
   - Redirect ke index.php
6. Jika tidak valid:
   - Tampilkan error message
   - Kembali ke form login

---

## 🔄 Alur Data Transaksi (User)

1. User login sebagai user regular (role='user')
2. Di index.php, sistem menambahkan WHERE clause: `transaksi.user_id = ?`
3. User hanya bisa melihat transaksi miliknya sendiri
4. Insert transaksi: automatically set user_id = current user id
5. Edit transaksi: check ownership sebelum allow update
6. Delete transaksi: check ownership sebelum allow delete

---

## 🔄 Alur Data Transaksi (Admin)

1. User login sebagai admin (role='admin')
2. Di index.php, sistem NOT menambahkan WHERE clause untuk user_id
3. Admin dapat melihat semua transaksi dari semua user
4. Table menampilkan kolom Username untuk identifikasi user
5. Admin dapat edit/delete transaksi dari user manapun

---

## 📝 Fungsi-Fungsi Auth

```php
// Cek apakah user sudah login
isLoggedIn()

// Require login, jika belum redirect ke login.php
requireLogin()

// Login user (return array dengan success dan message)
login($username, $password)

// Logout user
logout()

// Cek apakah user adalah admin
isAdmin()

// Get user ID dari session
getUserId()

// Get username dari session
getUsername()

// Get role dari session
getRole()
```

---

## 🐛 Troubleshooting

### 1. Error: "Koneksi database gagal"
- Pastikan MySQL server sudah berjalan
- Cek username dan password database di config/db.php
- Pastikan database `keuangan_db` sudah dibuat

### 2. Error: "Username atau password salah"
- Pastikan user sudah di-insert ke tabel users
- Verifikasi password hash dengan generate_password_hash.php
- Gunakan password yang benar (admin123 atau user123)

### 3. User tidak bisa melihat transaksi
- Pastikan user_id di transaksi sesuai dengan user yang login
- Cek migration.sql sudah dijalankan (untuk kolom role)
- Debug: cek nilai `$userId` di index.php

### 4. Admin tidak bisa melihat semua transaksi
- Cek role user di database (harus 'admin')
- Verifikasi fungsi `isAdmin()` return true
- Debug: cek nilai `$isAdmin` di index.php

---

## 📋 Checklist Implementasi

- [x] Gunakan MySQL dengan mysqli
- [x] Gunakan password_hash() dan password_verify()
- [x] Session dengan user_id, username, role
- [x] Tambah kolom role ke tabel users
- [x] Admin dapat melihat semua data
- [x] User hanya melihat data milik sendiri
- [x] Prepared statement untuk semua query
- [x] Proteksi UPDATE dan DELETE
- [x] Function isLoggedIn(), requireLogin(), login(), logout()
- [x] Login.php menggunakan function login()
- [x] Index.php filter berdasarkan user_id
- [x] Index.php menampilkan username dan role
- [x] Struktur database sesuai

---

## 📞 Support

Jika ada pertanyaan atau masalah, silakan periksa:
1. config/db.php - sudah di-setup dengan benar
2. migration.sql - sudah dijalankan
3. generate_password_hash.php - password hash sudah benar
4. Browser console - ada error JavaScript
5. Server logs - ada error PHP

---

**Last Updated:** 2 May 2026
