<?php
$pageTitle = "Tutor Dashboard";
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireRole('tutor');
$db = getDB();
$userId = $_SESSION['user_id'];
$stmt = $db->prepare("SELECT * FROM tutors WHERE user_id = ?");
$stmt->execute([$userId]);
$tutor = $stmt->fetch();
$tutorId = $tutor['id'];
$stmt = $db->prepare("SELECT COUNT(*) as total FROM bookings WHERE tutor_id = ?");
$stmt->execute([$tutorId]);
$totalBookings = $stmt->fetch()['total'];
require_once '../includes/header.php';
?>
<div class="container mt-5 pt-4">
    <h2>Tutor Dashboard</h2>
    <p>Welcome, <?php echo htmlspecialchars($tutor['nama_lengkap']); ?>!</p>
    <p>Total Bookings: <?php echo $totalBookings; ?></p>
    <p>Status: <?php echo getStatusBadge($tutor['status']); ?></p>
</div>
<?php require_once '../includes/footer.php'; ?>
