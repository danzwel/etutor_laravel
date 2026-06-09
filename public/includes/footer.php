    </div> <!-- End main-content -->
    
    <!-- Footer -->
    <footer class="footer mt-5 py-4 bg-dark text-white">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <h5 class="fw-bold"><i class="bi bi-mortarboard-fill"></i> ETutor</h5>
                    <p class="small">Platform bimbingan belajar yang menghubungkan mahasiswa dan fresh graduate dengan siswa untuk pengalaman belajar yang lebih baik.</p>
                </div>
                
                <div class="col-md-4 mb-3">
                    <h6 class="fw-bold">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo SITE_URL; ?>/index.php" class="text-white-50 text-decoration-none">Home</a></li>
                        <?php if(isLoggedIn()): ?>
                            <?php if(hasRole('siswa')): ?>
                                <li><a href="<?php echo SITE_URL; ?>/student/find_tutor.php" class="text-white-50 text-decoration-none">Cari Tutor</a></li>
                            <?php endif; ?>
                        <?php else: ?>
                            <li><a href="<?php echo SITE_URL; ?>/register.php" class="text-white-50 text-decoration-none">Daftar Sebagai Tutor</a></li>
                            <li><a href="<?php echo SITE_URL; ?>/login.php" class="text-white-50 text-decoration-none">Login</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div class="col-md-4 mb-3">
                    <h6 class="fw-bold">Kontak</h6>
                    <ul class="list-unstyled small">
                        <li><i class="bi bi-envelope"></i> info@etutor.com</li>
                        <li><i class="bi bi-telephone"></i> +62 812-3456-7890</li>
                        <li><i class="bi bi-geo-alt"></i> Bandung, Indonesia</li>
                    </ul>
                    <div class="mt-3">
                        <a href="#" class="text-white me-3"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="text-white me-3"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="text-white me-3"><i class="bi bi-twitter"></i></a>
                        <a href="#" class="text-white"><i class="bi bi-linkedin"></i></a>
                    </div>
                </div>
            </div>
            
            <hr class="bg-white">
            
            <div class="row">
                <div class="col-md-12 text-center">
                    <p class="small mb-0">&copy; 2026 ETutor. All rights reserved. | Developed with <i class="bi bi-heart-fill text-danger"></i></p>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Loading Spinner -->
    <div id="loadingSpinner" class="loading-spinner">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
    <?php if(isset($additionalJS)): ?>
        <script src="<?php echo SITE_URL; ?>/assets/js/<?php echo $additionalJS; ?>"></script>
    <?php endif; ?>
    
</body>
</html>
