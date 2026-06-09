<?php
/**
 * Authentication Check
 * Validasi session dan role-based access control
 */

session_start();

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

// Check user role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['error'] = "Silakan login terlebih dahulu";
        header("Location: " . SITE_URL . "/login.php");
        exit();
    }
}

// Require specific role
function requireRole($role) {
    requireLogin();
    
    if (!hasRole($role)) {
        $_SESSION['error'] = "Akses ditolak. Anda tidak memiliki izin untuk halaman ini.";
        header("Location: " . SITE_URL . "/index.php");
        exit();
    }
}

// Get current user data
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    require_once __DIR__ . '/../config/database.php';
    $db = getDB();
    
    try {
        $stmt = $db->prepare("SELECT id, username, email, role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        return null;
    }
}

// Redirect based on role
function redirectToDashboard() {
    if (!isLoggedIn()) {
        header("Location: " . SITE_URL . "/login.php");
        exit();
    }
    
    $role = $_SESSION['role'];
    
    switch($role) {
        case 'admin':
            header("Location: " . SITE_URL . "/admin/dashboard.php");
            break;
        case 'tutor':
            header("Location: " . SITE_URL . "/tutor/dashboard.php");
            break;
        case 'siswa':
            header("Location: " . SITE_URL . "/student/dashboard.php");
            break;
        default:
            header("Location: " . SITE_URL . "/index.php");
    }
    exit();
}

// Sanitize input
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Format currency
function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// Format date
function formatTanggal($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $split = explode('-', $tanggal);
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

// Get status badge
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge bg-warning">Pending</span>',
        'confirmed' => '<span class="badge bg-info">Confirmed</span>',
        'selesai' => '<span class="badge bg-success">Selesai</span>',
        'batal' => '<span class="badge bg-danger">Batal</span>',
        'approved' => '<span class="badge bg-success">Approved</span>',
        'rejected' => '<span class="badge bg-danger">Rejected</span>',
        'verified' => '<span class="badge bg-success">Verified</span>',
    ];
    
    return $badges[$status] ?? '<span class="badge bg-secondary">' . $status . '</span>';
}
?>
