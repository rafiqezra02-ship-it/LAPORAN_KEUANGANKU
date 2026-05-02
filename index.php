<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
requireLogin();

$message = '';
$errors = [];
$editData = null;
$filterFrom = $_GET['from'] ?? '';
$filterTo = $_GET['to'] ?? '';
$userId = getUserId();
$username = getUsername();
$role = getRole();
$isAdmin = isAdmin();

if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

function sanitize($value)
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

// Handle POST request (INSERT/UPDATE transaksi)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $tipe = $_POST['tipe'] ?? '';
    $tanggal = $_POST['tanggal'] ?? '';
    $jumlah = $_POST['jumlah'] ?? '';
    $keterangan = trim($_POST['keterangan'] ?? '');

    if (!in_array($tipe, ['pemasukan', 'pengeluaran'], true)) {
        $errors[] = 'Pilih jenis transaksi yang valid.';
    }
    if ($tanggal === '') {
        $errors[] = 'Tanggal harus diisi.';
    }
    if ($jumlah === '' || !is_numeric($jumlah) || floatval($jumlah) <= 0) {
        $errors[] = 'Jumlah harus berupa angka lebih dari 0.';
    }
    if ($keterangan === '') {
        $errors[] = 'Keterangan harus diisi.';
    }

    if (empty($errors)) {
        if ($id > 0) {
            // UPDATE - Check if user owns this transaction or is admin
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
                $stmt->close();
                $_SESSION['message'] = $success ? 'Transaksi berhasil diperbarui.' : 'Gagal memperbarui transaksi.';
            }
        } else {
            // INSERT - Set user_id
            $stmt = $mysqli->prepare('INSERT INTO transaksi (user_id, tipe, tanggal, jumlah, keterangan) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('issds', $userId, $tipe, $tanggal, $jumlah, $keterangan);
            $success = $stmt->execute();
            $stmt->close();
            $_SESSION['message'] = $success ? 'Transaksi berhasil disimpan.' : 'Gagal menyimpan transaksi.';
        }

        if (empty($errors)) {
            header('Location: index.php');
            exit;
        }
    }
}

// Handle GET request (DELETE/EDIT)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($action === 'delete' && $id > 0) {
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
            $stmt->close();
            $_SESSION['message'] = $success ? 'Transaksi berhasil dihapus.' : 'Gagal menghapus transaksi.';
        }

        header('Location: index.php');
        exit;
    }

    if ($action === 'edit' && $id > 0) {
        $stmt = $mysqli->prepare('SELECT id, user_id, tipe, tanggal, jumlah, keterangan FROM transaksi WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $editData = $result->fetch_assoc();
        $stmt->close();

        // Check ownership
        if ($editData && $editData['user_id'] != $userId && !$isAdmin) {
            $_SESSION['message'] = 'Anda tidak memiliki akses untuk mengubah transaksi ini.';
            header('Location: index.php');
            exit;
        }
    }
}

// Build WHERE clause based on user role and filters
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
if ($stmt === false) {
    die('Query gagal: ' . $mysqli->error);
}
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$transactions = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate totals
$totals = ['pemasukan' => 0.00, 'pengeluaran' => 0.00];
foreach ($transactions as $row) {
    if ($row['tipe'] === 'pemasukan') {
        $totals['pemasukan'] += floatval($row['jumlah']);
    } else {
        $totals['pengeluaran'] += floatval($row['jumlah']);
    }
}
$saldo = $totals['pemasukan'] - $totals['pengeluaran'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard Keuangan</title>
    <link rel="stylesheet" href="assets/styles.css" />
</head>
<body>
    <div class="app-shell">
        <header class="app-header">
            <div>
                <h1>Manajemen Keuangan</h1>
                <p>Kelola pemasukan dan pengeluaran pribadi Anda.</p>
            </div>
            <div class="nav-actions">
                <span class="user-badge">Hi, <?= htmlspecialchars($username) ?> (<?= htmlspecialchars($role) ?>)</span>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </header>

        <?php if ($message): ?>
            <div class="alert alert-success" id="toast" data-message="<?= sanitize($message) ?>"><?= sanitize($message) ?></div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" id="toast" data-message="<?= sanitize(implode(' ', $errors)) ?>">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= sanitize($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php include __DIR__ . '/pages/transaction_form.php'; ?>
        <?php include __DIR__ . '/pages/transaction_list.php'; ?>
    </div>

    <script src="assets/app.js"></script>
</body>
</html>
