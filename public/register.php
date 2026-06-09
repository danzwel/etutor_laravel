<?php
$pageTitle = "Register";
require_once 'config/database.php';
require_once 'includes/auth_check.php';

// Redirect if already logged in
if(isLoggedIn()) {
    redirectToDashboard();
}

$error = '';
$success = '';
$defaultRole = $_GET['role'] ?? 'siswa';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = cleanInput($_POST['role'] ?? 'siswa');
    $username = cleanInput($_POST['username'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $namaLengkap = cleanInput($_POST['nama_lengkap'] ?? '');
    
    // Validation
    if(empty($username) || empty($email) || empty($password) || empty($namaLengkap)) {
        $error = "Semua field wajib diisi";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid";
    } elseif(strlen($password) < 6) {
        $error = "Password minimal 6 karakter";
    } elseif($password !== $confirmPassword) {
        $error = "Konfirmasi password tidak cocok";
    } else {
        $db = getDB();
        
        try {
            // Check if username or email already exists
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if($stmt->fetch()) {
                $error = "Username atau email sudah terdaftar";
            } else {
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Begin transaction
                $db->beginTransaction();
                
                // Insert user
                $stmt = $db->prepare("INSERT INTO users (username, email, password, role, status_verifikasi) VALUES (?, ?, ?, ?, 'verified')");
                $stmt->execute([$username, $email, $hashedPassword, $role]);
                $userId = $db->lastInsertId();
                
                // Insert role-specific data
                if($role === 'tutor') {
                    $universitas = cleanInput($_POST['universitas'] ?? '');
                    $jurusan = cleanInput($_POST['jurusan'] ?? '');
                    $semester = (int)($_POST['semester'] ?? 1);
                    $mataPelajaran = cleanInput($_POST['mata_pelajaran'] ?? '');
                    $hargaPerJam = (float)($_POST['harga_per_jam'] ?? 0);
                    
                    // Handle foto upload
                    $fotoName = null; // Will be generated based on nama_lengkap
                    if(isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                        $maxSize = 2 * 1024 * 1024; // 2MB
                        
                        if(in_array($_FILES['foto']['type'], $allowedTypes) && $_FILES['foto']['size'] <= $maxSize) {
                            // Generate filename based on nama_lengkap
                            $fotoName = strtolower(str_replace(' ', '_', $namaLengkap)) . '.png';
                            $uploadPath = __DIR__ . '/assets/images/' . $fotoName;
                            
                            if(!move_uploaded_file($_FILES['foto']['tmp_name'], $uploadPath)) {
                                $fotoName = null;
                            }
                        }
                    }
                    
                    // If no photo uploaded, generate default filename based on name
                    if(!$fotoName) {
                        $fotoName = strtolower(str_replace(' ', '_', $namaLengkap)) . '.png';
                    }
                    
                    $stmt = $db->prepare("
                        INSERT INTO tutors (user_id, nama_lengkap, universitas, jurusan, semester, mata_pelajaran, harga_per_jam, foto, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
                    ");
                    $stmt->execute([$userId, $namaLengkap, $universitas, $jurusan, $semester, $mataPelajaran, $hargaPerJam, $fotoName]);
                    
                } elseif($role === 'siswa') {
                    $sekolah = cleanInput($_POST['sekolah'] ?? '');
                    $kelas = cleanInput($_POST['kelas'] ?? '');
                    $mataPelajaranDibutuhkan = cleanInput($_POST['mata_pelajaran_dibutuhkan'] ?? '');
                    
                    $stmt = $db->prepare("
                        INSERT INTO students (user_id, nama_lengkap, sekolah, kelas, mata_pelajaran_dibutuhkan) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$userId, $namaLengkap, $sekolah, $kelas, $mataPelajaranDibutuhkan]);
                }
                
                $db->commit();
                
                $_SESSION['success'] = "Registrasi berhasil! Silakan login.";
                header("Location: " . SITE_URL . "/login.php");
                exit();
            }
        } catch(PDOException $e) {
            $db->rollBack();
            $error = "Terjadi kesalahan. Silakan coba lagi.";
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container mt-5 pt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card shadow-lg">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <h2 class="fw-bold text-gradient">Daftar ETutor</h2>
                        <p class="text-muted">Buat akun baru Anda</p>
                    </div>
                    
                    <?php if($error): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-circle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" id="registerForm" enctype="multipart/form-data">
                        <!-- Role Selection -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Daftar Sebagai:</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="role" id="roleSiswa" value="siswa" 
                                       <?php echo $defaultRole === 'siswa' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-primary" for="roleSiswa">
                                    <i class="bi bi-person"></i> Siswa
                                </label>
                                
                                <input type="radio" class="btn-check" name="role" id="roleTutor" value="tutor"
                                       <?php echo $defaultRole === 'tutor' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-primary" for="roleTutor">
                                    <i class="bi bi-person-workspace"></i> Tutor
                                </label>
                            </div>
                        </div>
                        
                        <hr class="mb-4">
                        
                        <!-- Common Fields -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo $_POST['username'] ?? ''; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo $_POST['email'] ?? ''; ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="nama_lengkap" class="form-label">Nama Lengkap *</label>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" 
                                   value="<?php echo $_POST['nama_lengkap'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       minlength="6" required>
                                <small class="text-muted">Minimal 6 karakter</small>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label">Konfirmasi Password *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                        </div>
                        
                        <!-- Siswa Specific Fields -->
                        <div id="siswaFields" style="display: <?php echo $defaultRole === 'siswa' ? 'block' : 'none'; ?>;">
                            <h5 class="mb-3 text-primary">Informasi Siswa</h5>
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label for="sekolah" class="form-label">Sekolah</label>
                                    <input type="text" class="form-control" id="sekolah" name="sekolah" 
                                           value="<?php echo $_POST['sekolah'] ?? ''; ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="kelas" class="form-label">Kelas</label>
                                    <input type="text" class="form-control" id="kelas" name="kelas" 
                                           placeholder="contoh: 12 IPA" value="<?php echo $_POST['kelas'] ?? ''; ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="mata_pelajaran_dibutuhkan" class="form-label">Mata Pelajaran yang Dibutuhkan</label>
                                <input type="text" class="form-control" id="mata_pelajaran_dibutuhkan" 
                                       name="mata_pelajaran_dibutuhkan" 
                                       placeholder="Contoh: Matematika, Fisika, Kimia"
                                       value="<?php echo $_POST['mata_pelajaran_dibutuhkan'] ?? ''; ?>">
                            </div>
                        </div>
                        
                        <!-- Tutor Specific Fields -->
                        <div id="tutorFields" style="display: <?php echo $defaultRole === 'tutor' ? 'block' : 'none'; ?>;">
                            <h5 class="mb-3 text-primary">Informasi Tutor</h5>
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label for="universitas" class="form-label">Universitas</label>
                                    <input type="text" class="form-control" id="universitas" name="universitas" 
                                           value="<?php echo $_POST['universitas'] ?? ''; ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="semester" class="form-label">Semester</label>
                                    <input type="number" class="form-control" id="semester" name="semester" 
                                           min="1" max="14" value="<?php echo $_POST['semester'] ?? '1'; ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="jurusan" class="form-label">Jurusan</label>
                                <input type="text" class="form-control" id="jurusan" name="jurusan" 
                                       value="<?php echo $_POST['jurusan'] ?? ''; ?>">
                            </div>
                            <div class="mb-3">
                                <label for="mata_pelajaran" class="form-label">Mata Pelajaran yang Diajarkan</label>
                                <input type="text" class="form-control" id="mata_pelajaran" name="mata_pelajaran" 
                                       placeholder="Contoh: Matematika, Fisika, Kimia"
                                       value="<?php echo $_POST['mata_pelajaran'] ?? ''; ?>">
                            </div>
                            <div class="mb-3">
                                <label for="harga_per_jam" class="form-label">Harga per Jam (Rp)</label>
                                <input type="number" class="form-control" id="harga_per_jam" name="harga_per_jam" 
                                       min="0" step="1000" placeholder="50000" 
                                       value="<?php echo $_POST['harga_per_jam'] ?? ''; ?>">
                            </div>
                            <div class="mb-3">
                                <label for="foto" class="form-label">Foto Profil (Opsional)</label>
                                <input type="file" class="form-control" id="foto" name="foto" 
                                       accept="image/jpeg,image/jpg,image/png">
                                <small class="text-muted">Format: JPG, JPEG, PNG. Maksimal 2MB</small>
                                <div id="fotoPreview" class="mt-2" style="display: none;">
                                    <img id="previewImg" src="" alt="Preview" style="max-width: 200px; max-height: 200px; border-radius: 10px;">
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 mt-3">
                            <i class="bi bi-person-plus"></i> Daftar Sekarang
                        </button>
                        
                        <div class="text-center mt-3">
                            <p class="mb-0">Sudah punya akun? 
                                <a href="<?php echo SITE_URL; ?>/login.php" class="text-primary fw-bold">
                                    Login
                                </a>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle role-specific fields
document.querySelectorAll('input[name="role"]').forEach(radio => {
    radio.addEventListener('change', function() {
        if(this.value === 'siswa') {
            document.getElementById('siswaFields').style.display = 'block';
            document.getElementById('tutorFields').style.display = 'none';
        } else {
            document.getElementById('siswaFields').style.display = 'none';
            document.getElementById('tutorFields').style.display = 'block';
        }
    });
});

// Photo preview
document.getElementById('foto').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if(file) {
        // Check file size (2MB)
        if(file.size > 2 * 1024 * 1024) {
            alert('Ukuran file maksimal 2MB');
            this.value = '';
            document.getElementById('fotoPreview').style.display = 'none';
            return;
        }
        
        // Check file type
        if(!['image/jpeg', 'image/jpg', 'image/png'].includes(file.type)) {
            alert('Format file harus JPG, JPEG, atau PNG');
            this.value = '';
            document.getElementById('fotoPreview').style.display = 'none';
            return;
        }
        
        // Show preview
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('fotoPreview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        document.getElementById('fotoPreview').style.display = 'none';
    }
});

// Form validation
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if(password !== confirmPassword) {
        e.preventDefault();
        showToast('Konfirmasi password tidak cocok', 'error');
        return false;
    }
    
    if(password.length < 6) {
        e.preventDefault();
        showToast('Password minimal 6 karakter', 'error');
        return false;
    }
    
    showLoading();
});
</script>

<?php require_once 'includes/footer.php'; ?>
