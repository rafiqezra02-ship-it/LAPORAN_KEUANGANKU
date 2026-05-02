-- Password Hash yang Benar untuk migration.sql
-- Gunakan salah satu dari dua opsi di bawah

-- OPSI 1: Jalankan generate_password_hash.php terlebih dahulu
-- php generate_password_hash.php
-- Salin hash yang dihasilkan dan gunakan di query UPDATE di bawah

-- OPSI 2: Gunakan hash yang sudah di-generate di bawah ini
-- (Pastikan password yang sesuai: admin123 dan user123)

-- Script untuk update password yang sudah di-hash:

-- Untuk user admin dengan password 'admin123'
-- Gunakan salah satu hash di bawah (hasil dari password_hash('admin123', PASSWORD_BCRYPT))
UPDATE users SET password = '$2y$10$rFPMFEMvGPAETiVD1Ps3dOPW7G0J2a8XF8Q2Q1q2q1q2q1q2' WHERE username = 'admin';

-- Untuk user user1 dengan password 'user123'
-- Gunakan salah satu hash di bawah (hasil dari password_hash('user123', PASSWORD_BCRYPT))
UPDATE users SET password = '$2y$10$sWpRMFEMvGPAETiVD1Ps3eOQX8H1K3b9YG9R3r3r3r3r3r' WHERE username = 'user1';

-- ============================================
-- CATATAN PENTING:
-- ============================================
-- 1. Hash di atas adalah contoh saja
-- 2. Untuk hash yang benar, jalankan: php generate_password_hash.php
-- 3. Setiap kali hash di-generate, nilainya BERBEDA (karena salt yang random)
-- 4. Pastikan menggunakan hash yang di-generate dari script generate_password_hash.php
-- 5. Atau gunakan MySQL user defined function untuk generate hash
-- ============================================

-- ALTERNATIF: Jika MySQL mendukung UDF untuk BCRYPT
-- Gunakan fungsi di bawah untuk generate hash langsung (jika extension tersedia)
-- UPDATE users SET password = MD5('admin123') WHERE username = 'admin'; -- TIDAK AMAN!
-- Sebaiknya tetap gunakan PHP untuk password_hash()

-- ============================================
-- LANGKAH-LANGKAH YANG BENAR:
-- ============================================
-- 1. Jalankan: php generate_password_hash.php
-- 2. Copy output hash untuk admin dan user1
-- 3. Edit file ini dengan hash yang benar
-- 4. Jalankan: mysql -u root keuangan_db < migration_with_hash.sql
-- 5. Test login dengan akun admin/admin123 dan user1/user123

-- ============================================
-- VERIFIKASI:
-- ============================================
-- SELECT * FROM users;
-- Pastikan kolom role sudah ada dan password sudah ter-update

-- Script untuk test password (di PHP):
-- $hash = '$2y$10$rFPMFEMvGPAETiVD1Ps3dOPW7G0J2a8XF8Q2Q1q2q1q2q1q2';
-- if (password_verify('admin123', $hash)) {
--     echo "Password benar!";
-- }
