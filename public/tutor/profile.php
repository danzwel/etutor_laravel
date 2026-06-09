<?php
$pageTitle = "Edit Profile";
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireRole('tutor');
$db = getDB();
$userId = $_SESSION['user_id'];
$stmt = $db->prepare("SELECT * FROM tutors WHERE user_id = ?");
$stmt->execute([$userId]);
$tutor = $stmt->fetch();

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaLengkap = cleanInput($_POST['nama_lengkap'] ?? '');
    $universitas = cleanInput($_POST['universitas'] ?? '');
    $jurusan = cleanInput($_POST['jurusan'] ?? '');
    $semester = (int)($_POST['semester'] ?? 1);
    $mataPelajaran = cleanInput($_POST['mata_pelajaran'] ?? '');
    $hargaPerJam = (float)($_POST['harga_per_jam'] ?? 0);
    
    $stmt = $db->prepare("
        UPDATE tutors 
        SET nama_lengkap = ?, universitas = ?, jurusan = ?, semester = ?, 
            mata_pelajaran = ?, harga_per_jam = ? 
        WHERE user_id = ?
    ");
    $stmt->execute([$namaLengkap, $universitas, $jurusan, $semester, $mataPelajaran, $hargaPerJam, $userId]);
    
    $_SESSION['success'] = "Profile updated successfully";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

require_once '../includes/header.php';
?>
<div class="container mt-5 pt-4">
    <h2>Edit Profile</h2>
    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-control" name="nama_lengkap" 
                           value="<?php echo htmlspecialchars($tutor['nama_lengkap']); ?>" required>
                </div>
                <div class="row mb-3">
                    <div class="col-md-8">
                        <label class="form-label">Universitas</label>
                        <input type="text" class="form-control" name="universitas" 
                               value="<?php echo htmlspecialchars($tutor['universitas']); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Semester</label>
                        <input type="number" class="form-control" name="semester" 
                               value="<?php echo $tutor['semester']; ?>" min="1" max="14">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Jurusan</label>
                    <input type="text" class="form-control" name="jurusan" 
                           value="<?php echo htmlspecialchars($tutor['jurusan']); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Mata Pelajaran</label>
                    <input type="text" class="form-control" name="mata_pelajaran" 
                           value="<?php echo htmlspecialchars($tutor['mata_pelajaran']); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Harga per Jam (Rp)</label>
                    <input type="number" class="form-control" name="harga_per_jam" 
                           value="<?php echo $tutor['harga_per_jam']; ?>" min="0">
                </div>
                <button type="submit" class="btn btn-primary">Update Profile</button>
            </form>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
