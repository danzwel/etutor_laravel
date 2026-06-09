<?php
$pageTitle = "Student Dashboard";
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
    header("Location: " . SITE_URL . "/logout.php");
    exit();
}

$studentId = $student['id'];

// Get statistics
$stats = [];

// Total bookings
$stmt = $db->prepare("SELECT COUNT(*) as total FROM bookings WHERE student_id = ?");
$stmt->execute([$studentId]);
$stats['total_bookings'] = $stmt->fetch()['total'];

// Upcoming bookings
$stmt = $db->prepare("
    SELECT COUNT(*) as total FROM bookings 
    WHERE student_id = ? AND status IN ('pending', 'confirmed') 
    AND tanggal_booking >= CURDATE()
");
$stmt->execute([$studentId]);
$stats['upcoming_bookings'] = $stmt->fetch()['total'];

// Completed bookings
$stmt = $db->prepare("SELECT COUNT(*) as total FROM bookings WHERE student_id = ? AND status = 'selesai'");
$stmt->execute([$studentId]);
$stats['completed_bookings'] = $stmt->fetch()['total'];

// Get upcoming bookings
$stmt = $db->prepare("
    SELECT b.*, t.nama_lengkap as tutor_name, t.universitas 
    FROM bookings b 
    JOIN tutors t ON b.tutor_id = t.id 
    WHERE b.student_id = ? AND b.status IN ('pending', 'confirmed') 
    AND b.tanggal_booking >= CURDATE()
    ORDER BY b.tanggal_booking ASC, b.jam ASC 
    LIMIT 5
");
$stmt->execute([$studentId]);
$upcomingBookings = $stmt->fetchAll();

// Get recommended tutors (approved dengan rating tinggi)
$stmt = $db->prepare("
    SELECT t.* FROM tutors t 
    WHERE t.status = 'approved' 
    ORDER BY t.rating_avg DESC 
    LIMIT 4
");
$stmt->execute();
$recommendedTutors = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="container mt-5 pt-4">
    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-gradient-primary text-white" style="background: linear-gradient(135deg, var(--primary-color), #1e5a99);">
                <div class="card-body p-4">
                    <h2><i class="bi bi-hand-wave-fill"></i> Selamat Datang, <?php echo htmlspecialchars($student['nama_lengkap']); ?>!</h2>
                    <p class="mb-0">Siap untuk belajar hari ini? Temukan tutor terbaik untuk kebutuhan belajar Anda.</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="stat-card primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="counter" data-target="<?php echo $stats['total_bookings']; ?>">0</h3>
                        <p class="mb-0">Total Bookings</p>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-calendar-check-fill fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="stat-card warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="counter" data-target="<?php echo $stats['upcoming_bookings']; ?>">0</h3>
                        <p class="mb-0">Upcoming Bookings</p>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-clock-fill fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="stat-card success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="counter" data-target="<?php echo $stats['completed_bookings']; ?>">0</h3>
                        <p class="mb-0">Completed Bookings</p>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-check-circle-fill fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-lightning-fill text-warning"></i> Quick Actions</h5>
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <a href="<?php echo SITE_URL; ?>/student/find_tutor.php" class="btn btn-primary w-100">
                                <i class="bi bi-search"></i> Cari Tutor
                            </a>
                        </div>
                        <div class="col-md-4 mb-2">
                            <a href="<?php echo SITE_URL; ?>/student/my_bookings.php" class="btn btn-outline-primary w-100">
                                <i class="bi bi-calendar-week"></i> My Bookings
                            </a>
                        </div>
                        <div class="col-md-4 mb-2">
                            <a href="<?php echo SITE_URL; ?>/student/my_bookings.php?status=pending" class="btn btn-outline-warning w-100">
                                <i class="bi bi-hourglass-split"></i> Pending Bookings
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Upcoming Bookings -->
        <div class="col-md-8 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-calendar-event"></i> Upcoming Bookings</h5>
                </div>
                <div class="card-body">
                    <?php if(count($upcomingBookings) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Jam</th>
                                        <th>Tutor</th>
                                        <th>Mata Pelajaran</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($upcomingBookings as $booking): ?>
                                        <tr>
                                            <td><?php echo formatTanggal($booking['tanggal_booking']); ?></td>
                                            <td><?php echo date('H:i', strtotime($booking['jam'])); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($booking['tutor_name']); ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($booking['universitas']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($booking['mata_pelajaran']); ?></td>
                                            <td><?php echo getStatusBadge($booking['status']); ?></td>
                                            <td>
                                                <a href="<?php echo SITE_URL; ?>/student/my_bookings.php" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-calendar-x fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Belum ada booking mendatang</p>
                            <a href="<?php echo SITE_URL; ?>/student/find_tutor.php" class="btn btn-primary">
                                <i class="bi bi-search"></i> Cari Tutor Sekarang
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Student Info -->
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-person-circle"></i> Profil Saya</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless small">
                        <tr>
                            <th width="40%">Nama:</th>
                            <td><?php echo htmlspecialchars($student['nama_lengkap']); ?></td>
                        </tr>
                        <tr>
                            <th>Sekolah:</th>
                            <td><?php echo htmlspecialchars($student['sekolah'] ?? '-'); ?></td>
                        </tr>
                        <tr>
                            <th>Kelas:</th>
                            <td><?php echo htmlspecialchars($student['kelas'] ?? '-'); ?></td>
                        </tr>
                        <tr>
                            <th>Mata Pelajaran:</th>
                            <td><?php echo htmlspecialchars($student['mata_pelajaran_dibutuhkan'] ?? '-'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recommended Tutors -->
    <div class="row">
        <div class="col-12">
            <h4 class="mb-3"><i class="bi bi-star-fill text-warning"></i> Recommended Tutors</h4>
        </div>
        <?php foreach($recommendedTutors as $tutor): ?>
            <div class="col-md-3 mb-4">
                <div class="card tutor-card h-100">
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
                         class="card-img-top" alt="<?php echo htmlspecialchars($tutor['nama_lengkap']); ?>">
                    <span class="tutor-badge">
                        <i class="bi bi-patch-check-fill"></i> Verified
                    </span>
                    <div class="card-body">
                        <h6 class="card-title"><?php echo htmlspecialchars($tutor['nama_lengkap']); ?></h6>
                        <p class="text-muted small mb-2">
                            <i class="bi bi-mortarboard"></i> <?php echo htmlspecialchars($tutor['universitas']); ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <?php if($tutor['rating_avg'] > 0): ?>
                                    <span class="rating-stars small">
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                            <?php if($i <= round($tutor['rating_avg'])): ?>
                                                <i class="bi bi-star-fill"></i>
                                            <?php else: ?>
                                                <i class="bi bi-star"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">No rating</span>
                                <?php endif; ?>
                            </div>
                            <div class="text-primary fw-bold small">
                                <?php echo formatRupiah($tutor['harga_per_jam']); ?>/jam
                            </div>
                        </div>
                        <a href="<?php echo SITE_URL; ?>/student/booking.php?tutor_id=<?php echo $tutor['id']; ?>" 
                           class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-calendar-plus"></i> Book Now
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
