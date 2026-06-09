<?php
$pageTitle = "Booking Tutor";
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

if(!$student) {
    $_SESSION['error'] = "Data siswa tidak ditemukan";
    header("Location: " . SITE_URL . "/student/dashboard.php");
    exit();
}

$studentId = $student['id'];

// Get tutor ID from URL
$tutorId = (int)($_GET['tutor_id'] ?? 0);

if(!$tutorId) {
    $_SESSION['error'] = "Tutor tidak ditemukan";
    header("Location: " . SITE_URL . "/student/find_tutor.php");
    exit();
}

// Get tutor data
$stmt = $db->prepare("SELECT * FROM tutors WHERE id = ? AND status = 'approved'");
$stmt->execute([$tutorId]);
$tutor = $stmt->fetch();

if(!$tutor) {
    $_SESSION['error'] = "Tutor tidak tersedia";
    header("Location: " . SITE_URL . "/student/find_tutor.php");
    exit();
}

// Process booking form
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mataPelajaran = cleanInput($_POST['mata_pelajaran'] ?? '');
    $tanggalBooking = $_POST['tanggal_booking'] ?? '';
    $jam = $_POST['jam'] ?? '';
    $durasi = (int)($_POST['durasi'] ?? 1);
    
    if(empty($mataPelajaran) || empty($tanggalBooking) || empty($jam) || $durasi < 1) {
        $_SESSION['error'] = "Semua field wajib diisi";
    } else {
        $totalBiaya = $tutor['harga_per_jam'] * $durasi;
        
        try {
            $stmt = $db->prepare("
                INSERT INTO bookings (student_id, tutor_id, mata_pelajaran, tanggal_booking, jam, durasi, total_biaya, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([$studentId, $tutorId, $mataPelajaran, $tanggalBooking, $jam, $durasi, $totalBiaya]);
            
            $_SESSION['success'] = "Booking berhasil dibuat! Menunggu konfirmasi tutor.";
            header("Location: " . SITE_URL . "/student/my_bookings.php");
            exit();
        } catch(PDOException $e) {
            $_SESSION['error'] = "Gagal membuat booking: " . $e->getMessage();
        }
    }
}

// Get tutor's subjects
$subjects = array_map('trim', explode(',', $tutor['mata_pelajaran']));

require_once '../includes/header.php';
?>

<div class="container mt-5 pt-4 mb-5">
    <h2 class="mb-4"><i class="bi bi-calendar-plus"></i> Booking Tutor</h2>
    
    <div class="row">
        <!-- Booking Form -->
        <div class="col-md-7">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Form Booking</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="bookingForm">
                        <div class="mb-3">
                            <label class="form-label">Mata Pelajaran *</label>
                            <select class="form-select" name="mata_pelajaran" id="mata_pelajaran" required>
                                <option value="">Pilih mata pelajaran...</option>
                                <?php foreach($subjects as $subject): ?>
                                    <option value="<?php echo htmlspecialchars($subject); ?>">
                                        <?php echo htmlspecialchars($subject); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Tanggal *</label>
                                <input type="date" class="form-control" name="tanggal_booking" 
                                       id="tanggal_booking" min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Jam *</label>
                                <input type="time" class="form-control" name="jam" id="jam" required>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Durasi *</label>
                            <select class="form-select" name="durasi" id="durasi" required>
                                <option value="1">1 Jam</option>
                                <option value="2">2 Jam</option>
                                <option value="3">3 Jam</option>
                                <option value="4">4 Jam</option>
                            </select>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> 
                            <strong>Catatan:</strong> Booking Anda akan menunggu konfirmasi dari tutor. 
                            Status booking akan berubah menjadi "Confirmed" setelah disetujui.
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-lg"></i> Buat Booking
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Booking Summary -->
        <div class="col-md-5">
            <!-- Tutor Info -->
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex">
                        <?php
                        // Generate photo filename based on tutor name
                        $photoName = strtolower(str_replace(' ', '_', $tutor['nama_lengkap'])) . '.png';
                        $photoPath = __DIR__ . '/../assets/images/' . $photoName;
                        
                        // Check if photo exists, otherwise use default
                        if(file_exists($photoPath)) {
                            $displayPhoto = $photoName;
                        } else {
                            $displayPhoto = $tutor['foto'] ?? 'default.jpg';
                        }
                        ?>
                        <img src="<?php echo SITE_URL; ?>/assets/images/<?php echo $displayPhoto; ?>" 
                             alt="<?php echo htmlspecialchars($tutor['nama_lengkap']); ?>" 
                             class="rounded" style="width: 80px; height: 80px; object-fit: cover;">
                        <div class="ms-3">
                            <h5 class="mb-1"><?php echo htmlspecialchars($tutor['nama_lengkap']); ?></h5>
                            <p class="text-muted small mb-1">
                                <i class="bi bi-mortarboard"></i> <?php echo htmlspecialchars($tutor['universitas']); ?>
                            </p>
                            <p class="text-muted small mb-0">
                                <i class="bi bi-book"></i> <?php echo htmlspecialchars($tutor['jurusan']); ?>
                            </p>
                            <?php if($tutor['rating_avg'] > 0): ?>
                                <div class="rating-stars small mt-1">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <?php if($i <= round($tutor['rating_avg'])): ?>
                                            <i class="bi bi-star-fill"></i>
                                        <?php else: ?>
                                            <i class="bi bi-star"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                    <span class="ms-1">(<?php echo number_format($tutor['rating_avg'], 1); ?>)</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Price Summary -->
            <div class="booking-summary">
                <h5 class="mb-3"><i class="bi bi-receipt"></i> Ringkasan Biaya</h5>
                <div class="booking-summary-item">
                    <span>Harga per Jam:</span>
                    <span id="pricePerHour"><?php echo formatRupiah($tutor['harga_per_jam']); ?></span>
                </div>
                <div class="booking-summary-item">
                    <span>Durasi:</span>
                    <span id="durationDisplay">1 Jam</span>
                </div>
                <div class="booking-summary-item">
                    <span>Total Biaya:</span>
                    <span id="totalPrice"><?php echo formatRupiah($tutor['harga_per_jam']); ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const pricePerHour = <?php echo $tutor['harga_per_jam']; ?>;

// Update total price when duration changes
document.getElementById('durasi').addEventListener('change', function() {
    const duration = parseInt(this.value);
    const total = pricePerHour * duration;
    
    document.getElementById('durationDisplay').textContent = duration + ' Jam';
    document.getElementById('totalPrice').textContent = formatRupiah(total);
});

// Form validation
document.getElementById('bookingForm').addEventListener('submit', function(e) {
    const tanggal = new Date(document.getElementById('tanggal_booking').value);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    
    if(tanggal < today) {
        e.preventDefault();
        showToast('Tanggal booking tidak boleh di masa lalu', 'error');
        return false;
    }
    
    showLoading();
});
</script>

<?php require_once '../includes/footer.php'; ?>
