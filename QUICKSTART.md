# QUICK START - Setup dalam 5 Langkah

Panduan cepat setup aplikasi manajemen keuangan.

---

## 🚀 Langkah 1: Setup Database

Jalankan di terminal:

```bash
mysql -u root < database.sql
```

Output yang diharapkan: Database dan tabel berhasil dibuat.

---

## 🚀 Langkah 2: Automatic Setup (RECOMMENDED)

Jalankan di terminal dari folder project:

```bash
php setup_auto.php
```

Script ini akan:
- ✅ Test koneksi database
- ✅ Add kolom role ke tabel users
- ✅ Insert admin dan user1 dengan password hash yang benar
- ✅ Show summary dan credentials

**DONE!** Aplikasi sudah siap. Skip ke Langkah 4.

---

## 🚀 Langkah 2b: Manual Setup (Jika tidak menggunakan setup_auto.php)

### Step 2b-1: Generate Password Hash
```bash
php generate_password_hash.php
```

**Output:** Copy hash untuk admin dan user1

### Step 2b-2: Update migration.sql
Edit file `migration.sql`, ganti hash contoh dengan hash dari Step 2b-1

### Step 2b-3: Jalankan Migration
```bash
mysql -u root keuangan_db < migration.sql
```

---

## 🚀 Langkah 3: Update config/db.php (Jika diperlukan)

Edit file `config/db.php` jika MySQL credentials berbeda:

```php
$db_host = 'localhost';      // Sesuaikan jika berbeda
$db_user = 'root';           // Sesuaikan jika berbeda
$db_password = '';           // Sesuaikan jika berbeda
$db_name = 'keuangan_db';    // Sudah benar
```

---

## 🚀 Langkah 4: Test Login

Buka browser dan akses:
```
http://localhost/LAPORAN_KEUANGANKU/
```

Anda akan diarahkan ke login page.

### Login sebagai Admin
- **Username:** `admin`
- **Password:** `admin123`

Jika berhasil, Anda akan melihat:
- Dashboard dengan saldo dan total transaksi
- Header menampilkan: "Hi, admin (admin)"
- Table dengan kolom "User" (untuk melihat siapa yang membuat transaksi)

### Login sebagai Regular User
- **Username:** `user1`
- **Password:** `user123`

Jika berhasil, Anda akan melihat:
- Dashboard dengan saldo dan total transaksi
- Header menampilkan: "Hi, user1 (user)"
- Table TANPA kolom "User" (hanya lihat data milik sendiri)

---

## ✅ Verification Checklist

Setelah login, verifikasi bahwa semuanya bekerja:

### Jika login sebagai admin:
- [ ] Bisa lihat dashboard
- [ ] Header menunjukkan "Hi, admin (admin)"
- [ ] Table punya kolom "User"
- [ ] Bisa tambah transaksi
- [ ] Bisa edit transaksi apapun
- [ ] Bisa hapus transaksi apapun

### Jika login sebagai user1:
- [ ] Bisa lihat dashboard
- [ ] Header menunjukkan "Hi, user1 (user)"
- [ ] Table TIDAK punya kolom "User"
- [ ] Bisa tambah transaksi
- [ ] Transaksi otomatis punya user_id = 2 (user1)
- [ ] Tidak bisa edit/hapus transaksi user lain

---

## 🔧 Troubleshooting

### ❌ "Error: Database connection failed"
**Solusi:**
1. Pastikan MySQL server sudah berjalan
2. Update config/db.php dengan credentials yang benar
3. Pastikan database `keuangan_db` sudah dibuat

### ❌ "Error: Username atau password salah"
**Solusi:**
1. Pastikan setup_auto.php sudah dijalankan
2. Atau pastikan migration.sql sudah dijalankan dengan hash yang benar
3. Coba login dengan: admin / admin123 atau user1 / user123

### ❌ "Error: Table 'users' tidak ditemukan"
**Solusi:**
1. Jalankan: `mysql -u root < database.sql`
2. Kemudian jalankan: `php setup_auto.php`

### ❌ Login berhasil tapi halaman blank
**Solusi:**
1. Check browser console untuk JavaScript error
2. Check PHP error log
3. Pastikan file pages/transaction_form.php dan pages/transaction_list.php ada

---

## 📋 File yang Penting

| File | Kegunaan |
|------|----------|
| `config/db.php` | Koneksi database |
| `config/auth.php` | Authentication functions |
| `login.php` | Login page |
| `index.php` | Dashboard |
| `migration.sql` | Database migration |
| `setup_auto.php` | Automatic setup |
| `generate_password_hash.php` | Generate password hash |

---

## 📚 Dokumentasi Lengkap

Untuk detail lebih lengkap, baca:

1. **SETUP.md** - Panduan setup lengkap dengan penjelasan
2. **CHANGES.md** - Detail perubahan sebelum/sesudah
3. **CODE_REFERENCE.md** - Ringkasan kode penting setiap file
4. **SUMMARY.md** - Ringkasan file dan checklist

---

## ✨ Fitur Utama

- ✅ **Secure Login** - Password hashing dengan BCRYPT
- ✅ **Role System** - Admin & User roles
- ✅ **User Isolation** - User hanya lihat data sendiri
- ✅ **Admin View** - Admin lihat semua data
- ✅ **SQL Injection Protection** - Prepared statements
- ✅ **Ownership Protection** - Check before UPDATE/DELETE
- ✅ **Session Management** - user_id, username, role

---

## 🎯 Next Steps (Optional)

1. **Setup Selesai** ✅
2. **Test Login** ✅
3. **Test CRUD** (Create, Read, Update, Delete)
4. Customize styles di `assets/styles.css`
5. Add lebih banyak users di admin panel
6. Backup database Anda

---

## 🆘 Perlu Bantuan?

Jika setup gagal:
1. Cek apakah MySQL server berjalan
2. Cek apakah database `keuangan_db` sudah dibuat
3. Cek error message di terminal
4. Baca file SETUP.md untuk troubleshooting
5. Cek PHP error log

---

**Status:** ✅ Siap Digunakan
**Last Updated:** 2 May 2026

```
    ______  __      ______  ______  __  ______  __
   / ____/ / /     / ____/ / ____/ / / / ____/ / /
  / / __ / /     / /__   / /     / / / / ___  / /
 / / / / / /___  / /__  / / _   / / / / /__ / /
/ /__/ / / /___/  / __ \__/ /_/  \_/ \_____//_/

Aplikasi Manajemen Keuangan
Ready for Production!
```
