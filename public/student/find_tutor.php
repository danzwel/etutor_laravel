<?php
$pageTitle = "Cari Tutor";
$additionalCSS = "student.css";
$additionalJS = "find_tutor.js";
require_once '../config/database.php';
require_once '../includes/auth_check.php';

requireRole('siswa');

$db = getDB();

// Get unique subjects and universities for filters
$subjects = $db->query("
    SELECT DISTINCT mata_pelajaran FROM tutors WHERE status = 'approved'
")->fetchAll(PDO::FETCH_COLUMN);

$allSubjects = [];
foreach($subjects as $subjectList) {
    $list = explode(',', $subjectList);
    foreach($list as $subject) {
        $subject = trim($subject);
        if($subject && !in_array($subject, $allSubjects)) {
            $allSubjects[] = $subject;
        }
    }
}
sort($allSubjects);

$universities = $db->query("
    SELECT DISTINCT universitas FROM tutors WHERE status = 'approved' ORDER BY universitas
")->fetchAll(PDO::FETCH_COLUMN);

require_once '../includes/header.php';
?>

<div class="container-fluid mt-5 pt-4">
    <h2 class="mb-4"><i class="bi bi-search"></i> Cari Tutor</h2>
    
    <div class="row">
        <!-- Filters Sidebar -->
        <div class="col-md-3">
            <div class="search-filters">
                <h5 class="mb-3"><i class="bi bi-funnel"></i> Filter</h5>
                
                <form id="filterForm">
                    <!-- Search -->
                    <div class="mb-3">
                        <label class="form-label">Cari</label>
                        <input type="text" class="form-control" id="searchQuery" 
                               placeholder="Nama atau mata pelajaran...">
                    </div>
                    
                    <!-- Subject Filter -->
                    <div class="mb-3">
                        <label class="form-label">Mata Pelajaran</label>
                        <select class="form-select" id="filterSubject">
                            <option value="">Semua</option>
                            <?php foreach($allSubjects as $subject): ?>
                                <option value="<?php echo htmlspecialchars($subject); ?>">
                                    <?php echo htmlspecialchars($subject); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- University Filter -->
                    <div class="mb-3">
                        <label class="form-label">Universitas</label>
                        <select class="form-select" id="filterUniversity">
                            <option value="">Semua</option>
                            <?php foreach($universities as $univ): ?>
                                <option value="<?php echo htmlspecialchars($univ); ?>">
                                    <?php echo htmlspecialchars($univ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Price Range -->
                    <div class="mb-3">
                        <label class="form-label">Harga Maksimal</label>
                        <input type="range" class="form-range" id="filterPrice" 
                               min="50000" max="200000" step="10000" value="200000">
                        <div class="price-value text-center mt-2">
                            <span id="priceValue">Rp 200.000</span>
                        </div>
                    </div>
                    
                    <!-- Minimum Rating -->
                    <div class="mb-3">
                        <label class="form-label">Rating Minimal</label>
                        <select class="form-select" id="filterRating">
                            <option value="0">Semua</option>
                            <option value="4">4+ <i class="bi bi-star-fill"></i></option>
                            <option value="4.5">4.5+ <i class="bi bi-star-fill"></i></option>
                        </select>
                    </div>
                    
                    <button type="button" class="btn btn-outline-secondary w-100" 
                            onclick="resetFilters()">
                        <i class="bi bi-arrow-clockwise"></i> Reset Filter
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Tutors Grid -->
        <div class="col-md-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <span id="resultCount">0</span> tutor ditemukan
                </div>
                <div>
                    <select class="form-select form-select-sm" id="sortBy">
                        <option value="rating">Rating Tertinggi</option>
                        <option value="price_asc">Harga Terendah</option>
                        <option value="price_desc">Harga Tertinggi</option>
                        <option value="name">Nama A-Z</option>
                    </select>
                </div>
            </div>
            
            <!-- Loading Spinner -->
            <div id="loadingResults" class="text-center py-5" style="display: none;">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2 text-muted">Mencari tutor...</p>
            </div>
            
            <!-- Tutors Grid Container -->
            <div id="tutorsContainer" class="tutor-grid">
                <!-- Will be filled by AJAX -->
            </div>
            
            <!-- No Results -->
            <div id="noResults" class="no-results" style="display: none;">
                <i class="bi bi-search"></i>
                <h4 class="mt-3">Tidak ada tutor ditemukan</h4>
                <p>Coba ubah filter pencarian Anda</p>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
