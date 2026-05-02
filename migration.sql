-- Migration script untuk menambah kolom role dan data user
-- Jalankan script ini setelah membuat database dengan database.sql

-- LANGKAH 1: Generate password hash
-- ================================
-- Buka terminal dan jalankan command:
-- php generate_password_hash.php
-- 
-- Catat hash yang dihasilkan untuk admin dan user1

-- LANGKAH 2: Tambah kolom role ke tabel users
-- ================================
ALTER TABLE users ADD COLUMN role ENUM('admin', 'user') DEFAULT 'user' AFTER password;

-- LANGKAH 3: Hapus data user lama jika ada (OPTIONAL)
-- ================================
DELETE FROM users;

-- LANGKAH 4: Insert user demo dengan password yang sudah di-hash
-- ================================
-- PENTING: Ganti hash di bawah dengan output dari generate_password_hash.php
-- 
-- Contoh jika generate_password_hash.php menghasilkan:
-- Admin hash: $2y$10$rFPMFEMvGPAETiVD1Ps3dOPW7G0J2a8XF8Q2Q1q2q1q2q1q2
-- User1 hash: $2y$10$sWpRMFEMvGPAETiVD1Ps3eOQX8H1K3b9YG9R3r3r3r3r3r
-- 
-- Maka gunakan INSERT di bawah dengan hash yang benar:

INSERT INTO users (username, password, email, nama_lengkap, role) VALUES
('admin', '$2y$10$rFPMFEMvGPAETiVD1Ps3dOPW7G0J2a8XF8Q2Q1q2q1q2q1q2', 'admin@example.com', 'Administrator', 'admin'),
('user1', '$2y$10$sWpRMFEMvGPAETiVD1Ps3eOQX8H1K3b9YG9R3r3r3r3r3r', 'user1@example.com', 'User Pertama', 'user');

-- LANGKAH 5: Verifikasi
-- ================================
-- Jalankan query berikut untuk verifikasi:
-- SELECT username, role FROM users;
-- 
-- Harusnya output:
-- +----------+-------+
-- | username | role  |
-- +----------+-------+
-- | admin    | admin |
-- | user1    | user  |
-- +----------+-------+

-- LANGKAH 6: Test Login
-- ================================
-- Akses aplikasi: http://localhost/LAPORAN_KEUANGANKU/
-- Login dengan:
-- - Username: admin, Password: admin123 (role: admin)
-- - Username: user1, Password: user123 (role: user)

-- ============================================
-- TROUBLESHOOTING
-- ============================================
-- Jika login gagal dengan "Username atau password salah":
-- 1. Pastikan hash sudah benar (jalankan generate_password_hash.php lagi)
-- 2. Pastikan password yang digunakan sudah sesuai
-- 3. Debug dengan menjalankan password verify di PHP:
--    php -r "echo password_verify('admin123', '\$2y\$10\$...');"
-- 4. Jika FALSE, berarti hash tidak sesuai dengan password
-- 5. Generate hash baru dan update users table

-- ============================================
-- NOTES
-- ============================================
-- - Password hash harus di-generate SEBELUM INSERT ke database
-- - Setiap kali generate, hash BERBEDA karena salt yang random
-- - Tidak bisa manual copy-paste hash dari example lain
-- - Harus jalankan generate_password_hash.php di server lokal
-- - Database charset sudah UTF8MB4 (lihat database.sql)

