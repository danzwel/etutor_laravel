<?php
$pageTitle = "My Bookings";
$additionalCSS = "student.css";
require_once '../config/database.php';
require_once '../includes/auth_check.php';

requireRole('siswa');

$db = getDB();
$userId = $_SESSION['user_id'];

// Get student data
$stmt = $db->prepare("SELECT * FROM students WHERE user_id = ?");
$stmt->execute([$userId]);
$student = $stmt->fetch();
$studentId = $student['id'];

// Handle actions
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    
    try {
        if($action === 'cancel') {
            $stmt = $db->prepare("UPDATE bookings SET status = 'batal' WHERE id = ? AND student_id = ?");
            $stmt->execute([$bookingId, $studentId]);
            $_SESSION['success'] = "Booking berhasil dibatalkan";
            
        } elseif($action === 'review') {
            $rating = (int)($_POST['rating'] ?? 0);
            $komentar = cleanInput($_POST['komentar'] ?? '');
            
            if($rating >= 1 && $rating <= 5) {
                // Insert review
                $stmt = $db->prepare("INSERT INTO reviews (booking_id, rating, komentar) VALUES (?, ?, ?)");
                $stmt->execute([$bookingId, $rating, $komentar]);
                
                // Update tutor rating average
                $stmt = $db->prepare("
                    SELECT tutor_id FROM bookings WHERE id = ?
                ");
                $stmt->execute([$bookingId]);
                $tutorId = $stmt->fetchColumn();
                
                $stmt = $db->prepare("
                    UPDATE tutors SET rating_avg = (
                        SELECT AVG(r.rating) 
                        FROM reviews r 
                        JOIN bookings b ON r.booking_id = b.id 
                        WHERE b.tutor_id = ?
                    ) WHERE id = ?
                ");
                $stmt->execute([$tutorId, $tutorId]);
                
                $_SESSION['success'] = "Review berhasil dikirim";
            }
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
    SELECT b.*, t.nama_lengkap as tutor_name, t.universitas, t.foto,
           (SELECT COUNT(*) FROM reviews WHERE booking_id = b.id) as has_review
    FROM bookings b 
    JOIN tutors t ON b.tutor_id = t.id 
    WHERE b.student_id = :student_id
";

$params = [':student_id' => $studentId];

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
            <h2><i class="bi bi-calendar-week"></i> My Bookings</h2>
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
                                <th>Tutor</th>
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
                                            <img src="<?php echo SITE_URL; ?>/assets/images/<?php echo $booking['foto']; ?>" 
                                                 alt="<?php echo htmlspecialchars($booking['tutor_name']); ?>" 
                                                 class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover;">
                                            <div>
                                                <div><?php echo htmlspecialchars($booking['tutor_name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($booking['universitas']); ?></small>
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
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Batalkan booking ini?');">
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" title="Batalkan">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <?php if($booking['status'] === 'selesai' && $booking['has_review'] == 0): ?>
                                            <button class="btn btn-warning btn-sm" data-bs-toggle="modal" 
                                                    data-bs-target="#reviewModal<?php echo $booking['id']; ?>"
                                                    title="Beri Review">
                                                <i class="bi bi-star"></i>
                                            </button>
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
                                    <th width="40%">Tutor:</th>
                                    <td><?php echo htmlspecialchars($booking['tutor_name']); ?></td>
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
            
            <!-- Review Modal -->
            <?php if($booking['status'] === 'selesai' && $booking['has_review'] == 0): ?>
                <div class="modal fade" id="reviewModal<?php echo $booking['id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST">
                                <div class="modal-header">
                                    <h5 class="modal-title">Beri Review</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="action" value="review">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                    <input type="hidden" name="rating" id="rating<?php echo $booking['id']; ?>" value="5">
                                    
                                    <div class="mb-3 text-center">
                                        <label class="form-label">Rating</label>
                                        <div class="review-stars" data-booking="<?php echo $booking['id']; ?>">
                                            <i class="bi bi-star-fill active" data-rating="1"></i>
                                            <i class="bi bi-star-fill active" data-rating="2"></i>
                                            <i class="bi bi-star-fill active" data-rating="3"></i>
                                            <i class="bi bi-star-fill active" data-rating="4"></i>
                                            <i class="bi bi-star-fill active" data-rating="5"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Komentar</label>
                                        <textarea class="form-control" name="komentar" rows="4" 
                                                  placeholder="Bagikan pengalaman Anda..." required></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">Kirim Review</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        
    <?php else: ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-calendar-x fs-1 text-muted"></i>
                <h4 class="mt-3">Belum Ada Booking</h4>
                <p class="text-muted">Mulai cari tutor dan buat booking pertama Anda!</p>
                <a href="<?php echo SITE_URL; ?>/student/find_tutor.php" class="btn btn-primary">
                    <i class="bi bi-search"></i> Cari Tutor
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Review stars interaction
document.querySelectorAll('.review-stars').forEach(starsDiv => {
    const bookingId = starsDiv.dataset.booking;
    const stars = starsDiv.querySelectorAll('i');
    const ratingInput = document.getElementById('rating' + bookingId);
    
    stars.forEach(star => {
        star.addEventListener('click', function() {
            const rating = parseInt(this.dataset.rating);
            ratingInput.value = rating;
            
            stars.forEach((s, index) => {
                if(index < rating) {
                    s.classList.add('active');
                    s.classList.remove('bi-star');
                    s.classList.add('bi-star-fill');
                } else {
                    s.classList.remove('active');
                    s.classList.remove('bi-star-fill');
                    s.classList.add('bi-star');
                }
            });
        });
        
        star.addEventListener('mouseenter', function() {
            const rating = parseInt(this.dataset.rating);
            stars.forEach((s, index) => {
                if(index < rating) {
                    s.classList.add('bi-star-fill');
                    s.classList.remove('bi-star');
                }
            });
        });
    });
    
    starsDiv.addEventListener('mouseleave', function() {
        const currentRating = parseInt(ratingInput.value);
        stars.forEach((s, index) => {
            if(index < currentRating) {
                s.classList.add('bi-star-fill');
                s.classList.remove('bi-star');
            } else {
                s.classList.remove('bi-star-fill');
                s.classList.add('bi-star');
            }
        });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
