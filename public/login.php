<?php
$pageTitle = "Login";
require_once 'config/database.php';
require_once 'includes/auth_check.php';

// Redirect if already logged in
if(isLoggedIn()) {
    redirectToDashboard();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = cleanInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if(empty($username) || empty($password)) {
        $error = "Username dan password harus diisi";
    } else {
        $db = getDB();
        
        try {
            // Check by username or email
            $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if($user && password_verify($password, $user['password'])) {
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                // Set cookie if remember me
                if($remember) {
                    setcookie('remember_user', $user['username'], time() + (86400 * 30), "/");
                }
                
                $_SESSION['success'] = "Login berhasil! Selamat datang, " . $user['username'];
                redirectToDashboard();
            } else {
                $error = "Username atau password salah";
            }
        } catch(PDOException $e) {
            $error = "Terjadi kesalahan. Silakan coba lagi.";
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container mt-5 pt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-lg">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <h2 class="fw-bold text-gradient">Login ETutor</h2>
                        <p class="text-muted">Masuk ke akun Anda</p>
                    </div>
                    
                    <?php if($error): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-circle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" id="loginForm">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username atau Email</label>
                            <input type="text" class="form-control" id="username" name="username" 
                                   value="<?php echo $_POST['username'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label class="form-check-label" for="remember">
                                Ingat saya
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 mb-3">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </button>
                        
                        <div class="text-center">
                            <p class="mb-0">Belum punya akun? 
                                <a href="<?php echo SITE_URL; ?>/register.php" class="text-primary fw-bold">
                                    Daftar Sekarang
                                </a>
                            </p>
                        </div>
                    </form>
                    
                    <hr class="my-4">
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('loginForm').addEventListener('submit', function(e) {
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;
    
    if(!username || !password) {
        e.preventDefault();
        showToast('Username dan password harus diisi', 'error');
        return false;
    }
    
    showLoading();
});
</script>

<?php require_once 'includes/footer.php'; ?>
