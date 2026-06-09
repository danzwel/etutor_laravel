<?php
$pageTitle = "My Bookings";
$additionalCSS = "tutor.css";
require_once '../config/database.php';
require_once '../includes/auth_check.php';

requireRole('tutor');

$db = getDB();
$userId = $_SESSION['user_id'];

// Get tutor data
$stmt = $db->prepare("SELECT * FROM tutors WHERE user_id = ?");
$stmt->execute([$userId]);
$tutor = $stmt->fetch();
$tutorId = $tutor['id'];

// Handle actions
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    
    try {
        if($action === 'confirm') {
            $stmt = $db->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ? AND tutor_id = ?");
            $stmt->execute([$bookingId, $tutorId]);
            $_SESSION['success'] = "Booking dikonfirmasi";
            
        } elseif($action === 'complete') {
            $stmt = $db->prepare("UPDATE bookings SET status = 'selesai' WHERE id = ? AND tutor_id = ?");
            $stmt->execute([$bookingId, $tutorId]);
            $_SESSION['success'] = "Booking selesai";
            
        } elseif($action === 'cancel') {
            $stmt = $db->prepare("UPDATE bookings SET status = 'batal' WHERE id = ? AND tutor_id = ?");
            $stmt->execute([$bookingId, $tutorId]);
            $_SESSION['success'] = "Booking dibatalkan";
        }
        
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Gagal melakukan aksi";
    }
}

// Get filter
$filterStatus = $_GET['status'] ?? 'all';

// Build query
$query = "
    SELECT b.*, s.nama_lengkap as student_name, s.sekolah
    FROM bookings b 
    JOIN students s ON b.student_id = s.id 
    WHERE b.tutor_id = :tutor_id
";

$params = [':tutor_id' => $tutorId];

if($filterStatus !== 'all') {
    $query .= " AND b.status = :status";
    $params[':status'] = $filterStatus;
}

$query .= " ORDER BY b.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="container mt-5 pt-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="bi bi-calendar-check"></i> My Bookings</h2>
        </div>
        <div class="col-md-6 text-end">
            <div class="btn-group" role="group">
                <a href="?status=all" class="btn btn-sm <?php echo $filterStatus === 'all' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                    Semua
                </a>
                <a href="?status=pending" class="btn btn-sm <?php echo $filterStatus === 'pending' ? 'btn-warning' : 'btn-outline-warning'; ?>">
                    Pending
                </a>
                <a href="?status=confirmed" class="btn btn-sm <?php echo $filterStatus === 'confirmed' ? 'btn-info' : 'btn-outline-info'; ?>">
                    Confirmed
                </a>
                <a href="?status=selesai" class="btn btn-sm <?php echo $filterStatus === 'selesai' ? 'btn-success' : 'btn-outline-success'; ?>">
                    Selesai
                </a>
                <a href="?status=batal" class="btn btn-sm <?php echo $filterStatus === 'batal' ? 'btn-danger' : 'btn-outline-danger'; ?>">
                    Batal
                </a>
            </div>
        </div>
    </div>
    
    <?php if(count($bookings) > 0): ?>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Mata Pelajaran</th>
                                <th>Tanggal</th>
                                <th>Jam</th>
                                <th>Durasi</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($bookings as $booking): ?>
                                <tr>
                                    <td>#<?php echo $booking['id']; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo SITE_URL; ?>/assets/images/default.jpg" 
                                                 alt="<?php echo htmlspecialchars($booking['student_name']); ?>" 
                                                 class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover;">
                                            <div>
                                                <div><?php echo htmlspecialchars($booking['student_name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($booking['sekolah']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($booking['mata_pelajaran']); ?></td>
                                    <td><?php echo formatTanggal($booking['tanggal_booking']); ?></td>
                                    <td><?php echo date('H:i', strtotime($booking['jam'])); ?></td>
                                    <td><?php echo $booking['durasi']; ?> jam</td>
                                    <td><?php echo formatRupiah($booking['total_biaya']); ?></td>
                                    <td><?php echo getStatusBadge($booking['status']); ?></td>
                                    <td>
                                        <button class="btn btn-info btn-sm" data-bs-toggle="modal" 
                                                data-bs-target="#detailModal<?php echo $booking['id']; ?>"
                                                title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        
                                        <?php if($booking['status'] === 'pending'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="confirm">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <button type="submit" class="btn btn-success btn-sm" title="Konfirmasi">
                                                    <i class="bi bi-check-circle"></i>
                                                </button>
                                            </form>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Batalkan booking ini?');">
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" title="Batalkan">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        <?php elseif($booking['status'] === 'confirmed'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="complete">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <button type="submit" class="btn btn-primary btn-sm" title="Selesai">
                                                    <i class="bi bi-check-all"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Modals placed outside the table -->
        <?php foreach($bookings as $booking): ?>
            <!-- Detail Modal -->
            <div class="modal fade" id="detailModal<?php echo $booking['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Detail Booking #<?php echo $booking['id']; ?></h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">Student:</th>
                                    <td><?php echo htmlspecialchars($booking['student_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Sekolah:</th>
                                    <td><?php echo htmlspecialchars($booking['sekolah']); ?></td>
                                </tr>
                                <tr>
                                    <th>Mata Pelajaran:</th>
                                    <td><?php echo htmlspecialchars($booking['mata_pelajaran']); ?></td>
                                </tr>
                                <tr>
                                    <th>Tanggal:</th>
                                    <td><?php echo formatTanggal($booking['tanggal_booking']); ?></td>
                                </tr>
                                <tr>
                                    <th>Jam:</th>
                                    <td><?php echo date('H:i', strtotime($booking['jam'])); ?></td>
                                </tr>
                                <tr>
                                    <th>Durasi:</th>
                                    <td><?php echo $booking['durasi']; ?> jam</td>
                                </tr>
                                <tr>
                                    <th>Total Biaya:</th>
                                    <td><strong><?php echo formatRupiah($booking['total_biaya']); ?></strong></td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td><?php echo getStatusBadge($booking['status']); ?></td>
                                </tr>
                                <tr>
                                    <th>Dibuat:</th>
                                    <td><?php echo date('d/m/Y H:i', strtotime($booking['created_at'])); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        
    <?php else: ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-calendar-x fs-1 text-muted"></i>
                <h4 class="mt-3">Belum Ada Booking</h4>
                <p class="text-muted">Belum ada siswa yang membooking Anda.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
