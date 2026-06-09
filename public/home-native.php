<?php
$pageTitle = "Home";
require_once 'config/database.php';
require_once 'includes/auth_check.php';

// Get featured tutors (approved tutors dengan rating tertinggi)
$db = getDB();
$stmt = $db->prepare("
    SELECT t.*, u.username 
    FROM tutors t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.status = 'approved' 
    ORDER BY t.rating_avg DESC 
    LIMIT 6
");
$stmt->execute();
$featuredTutors = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 hero-content">
                <h1 class="hero-title">Mengubah Pengangguran Jadi Pengajar</h1>
                <p class="hero-subtitle">
                    Platform bimbingan belajar yang menghubungkan mahasiswa & fresh graduate 
                    sebagai tutor dengan siswa SD-SMA. Akses pendidikan berkualitas jadi lebih mudah!
                </p>
                <div class="mt-4">
                    <?php if(!isLoggedIn()): ?>
                        <a href="<?php echo SITE_URL; ?>/register.php?role=tutor" class="btn btn-light btn-lg me-3">
                            <i class="bi bi-person-plus"></i> Daftar Sebagai Tutor
                        </a>
                        <a href="<?php echo SITE_URL; ?>/register.php?role=siswa" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-search"></i> Cari Tutor
                        </a>
                    <?php else: ?>
                        <?php if(hasRole('siswa')): ?>
                            <a href="<?php echo SITE_URL; ?>/student/find_tutor.php" class="btn btn-light btn-lg">
                                <i class="bi bi-search"></i> Cari Tutor Sekarang
                            </a>
                        <?php else: ?>
                            <a href="<?php echo SITE_URL; ?>/<?php echo $_SESSION['role']; ?>/dashboard.php" class="btn btn-light btn-lg">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6 text-center d-none d-lg-block">
                <img src="<?php echo SITE_URL; ?>/assets/images/etutor-hero.png" 
                     alt="ETutor Platform" class="img-fluid" style="border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="section-padding">
    <div class="container">
        <h2 class="section-title">Mengapa Memilih ETutor?</h2>
        
        <div class="row">
            <div class="col-md-4 mb-4 fade-in-scroll">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <h3 class="feature-title">Tutor Terverifikasi</h3>
                    <p>Semua tutor adalah mahasiswa dan fresh graduate yang telah diverifikasi 
                       dengan latar belakang pendidikan yang jelas.</p>
                </div>
            </div>
            
            <div class="col-md-4 mb-4 fade-in-scroll">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                    <h3 class="feature-title">Harga Terjangkau</h3>
                    <p>Dapatkan bimbingan belajar berkualitas dengan harga yang ramah 
                       di kantong mulai dari Rp 50.000/jam.</p>
                </div>
            </div>
            
            <div class="col-md-4 mb-4 fade-in-scroll">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <h3 class="feature-title">Jadwal Fleksibel</h3>
                    <p>Atur jadwal belajar sesuai kebutuhan Anda. Booking kapan saja, 
                       di mana saja dengan sistem yang mudah.</p>
                </div>
            </div>
            
            <div class="col-md-4 mb-4 fade-in-scroll">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <h3 class="feature-title">Rating & Review</h3>
                    <p>Lihat rating dan review dari siswa lain untuk memilih tutor 
                       terbaik sesuai kebutuhan Anda.</p>
                </div>
            </div>
            
            <div class="col-md-4 mb-4 fade-in-scroll">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-laptop"></i>
                    </div>
                    <h3 class="feature-title">Online & Offline</h3>
                    <p>Pilih metode belajar yang sesuai dengan kenyamanan Anda, 
                       baik online maupun tatap muka langsung.</p>
                </div>
            </div>
            
            <div class="col-md-4 mb-4 fade-in-scroll">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h3 class="feature-title">Aman & Terpercaya</h3>
                    <p>Platform kami menjamin keamanan data dan transaksi Anda 
                       dengan sistem yang terpercaya.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Tutors Section -->
<?php if(count($featuredTutors) > 0): ?>
<section class="section-padding bg-white">
    <div class="container">
        <h2 class="section-title">Tutor Terverifikasi Kami</h2>
        
        <div class="row">
            <?php foreach($featuredTutors as $tutor): ?>
                <div class="col-md-4 mb-4 fade-in-scroll">
                    <div class="card tutor-card">
                        <?php
                        // Generate photo filename based on tutor name
                        $photoName = strtolower(str_replace(' ', '_', $tutor['nama_lengkap'])) . '.png';
                        $photoPath = __DIR__ . '/assets/images/' . $photoName;
                        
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
                            <h5 class="card-title"><?php echo htmlspecialchars($tutor['nama_lengkap']); ?></h5>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-mortarboard"></i> 
                                <?php echo htmlspecialchars($tutor['universitas']); ?>
                            </p>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-book"></i> 
                                <?php echo htmlspecialchars($tutor['jurusan']); ?>
                            </p>
                            <p class="mb-2">
                                <strong>Mata Pelajaran:</strong><br>
                                <span class="text-muted small">
                                    <?php 
                                    $subjects = explode(',', $tutor['mata_pelajaran']);
                                    echo implode(' • ', array_slice($subjects, 0, 3));
                                    ?>
                                </span>
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <?php if($tutor['rating_avg'] > 0): ?>
                                        <span class="rating-stars">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <?php if($i <= round($tutor['rating_avg'])): ?>
                                                    <i class="bi bi-star-fill"></i>
                                                <?php else: ?>
                                                    <i class="bi bi-star"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </span>
                                        <span class="small">(<?php echo number_format($tutor['rating_avg'], 1); ?>)</span>
                                    <?php else: ?>
                                        <span class="text-muted small">Belum ada rating</span>
                                    <?php endif; ?>
                                </div>
                                <div class="price-tag">
                                    <?php echo formatRupiah($tutor['harga_per_jam']); ?>/jam
                                </div>
                            </div>
                            <?php if(isLoggedIn() && hasRole('siswa')): ?>
                                <a href="<?php echo SITE_URL; ?>/student/booking.php?tutor_id=<?php echo $tutor['id']; ?>" 
                                   class="btn btn-primary btn-sm w-100 mt-3">
                                    <i class="bi bi-calendar-plus"></i> Booking Sekarang
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if(isLoggedIn() && hasRole('siswa')): ?>
            <div class="text-center mt-4">
                <a href="<?php echo SITE_URL; ?>/student/find_tutor.php" class="btn btn-primary btn-lg">
                    Lihat Semua Tutor <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<!-- CTA Section -->
<section class="section-padding" style="background: linear-gradient(135deg, var(--secondary-color), #e66d00); color: white;">
    <div class="container text-center">
        <h2 class="mb-4">Siap Memulai Perjalanan Belajar Anda?</h2>
        <p class="lead mb-4">
            Bergabunglah dengan ribuan siswa dan tutor yang telah merasakan manfaat ETutor
        </p>
        <?php if(!isLoggedIn()): ?>
            <a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-light btn-lg">
                <i class="bi bi-rocket-takeoff"></i> Daftar Sekarang Gratis!
            </a>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
