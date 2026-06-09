<?php
$pageTitle = "Admin Dashboard";
$additionalCSS = "admin.css";
require_once '../config/database.php';
require_once '../includes/auth_check.php';

requireRole('admin');

$db = getDB();

// Get Statistics
$stats = [];

// Total Users
$stmt = $db->query("SELECT COUNT(*) as total FROM users");
$stats['total_users'] = $stmt->fetch()['total'];

// Total Tutors
$stmt = $db->query("SELECT COUNT(*) as total FROM tutors");
$stats['total_tutors'] = $stmt->fetch()['total'];

// Pending Tutors
$stmt = $db->query("SELECT COUNT(*) as total FROM tutors WHERE status = 'pending'");
$stats['pending_tutors'] = $stmt->fetch()['total'];

// Total Students
$stmt = $db->query("SELECT COUNT(*) as total FROM students");
$stats['total_students'] = $stmt->fetch()['total'];

// Total Bookings
$stmt = $db->query("SELECT COUNT(*) as total FROM bookings");
$stats['total_bookings'] = $stmt->fetch()['total'];

// Total Revenue
$stmt = $db->query("SELECT SUM(total_biaya) as total FROM bookings WHERE status IN ('confirmed', 'selesai')");
$stats['total_revenue'] = $stmt->fetch()['total'] ?? 0;

// Recent Activities
$stmt = $db->prepare("
    SELECT b.*, s.nama_lengkap as student_name, t.nama_lengkap as tutor_name
    FROM bookings b
    JOIN students s ON b.student_id = s.id
    JOIN tutors t ON b.tutor_id = t.id
    ORDER BY b.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recentBookings = $stmt->fetchAll();

// Monthly Statistics for Chart
$stmt = $db->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as total
    FROM bookings
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month
");
$monthlyStats = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="container-fluid mt-5 pt-4">
    <div class="row">
        <div class="col-12">
            <h2 class="mb-4"><i class="bi bi-speedometer2"></i> Admin Dashboard</h2>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="stat-card primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="counter" data-target="<?php echo $stats['total_users']; ?>">0</h3>
                        <p>Total Users</p>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-people-fill fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="stat-card success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="counter" data-target="<?php echo $stats['total_tutors']; ?>">0</h3>
                        <p>Total Tutors</p>
                        <?php if($stats['pending_tutors'] > 0): ?>
                            <small><?php echo $stats['pending_tutors']; ?> pending</small>
                        <?php endif; ?>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-person-workspace fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="stat-card warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="counter" data-target="<?php echo $stats['total_students']; ?>">0</h3>
                        <p>Total Students</p>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-mortarboard-fill fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="stat-card danger">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="counter" data-target="<?php echo $stats['total_bookings']; ?>">0</h3>
                        <p>Total Bookings</p>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-calendar-check-fill fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Revenue Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h4><i class="bi bi-cash-coin text-success"></i> Total Revenue</h4>
                            <h2 class="text-success"><?php echo formatRupiah($stats['total_revenue']); ?></h2>
                            <p class="text-muted mb-0">Dari semua booking yang confirmed & selesai</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <a href="<?php echo SITE_URL; ?>/admin/report.php" class="btn btn-primary">
                                <i class="bi bi-file-earmark-pdf"></i> Generate Report
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Monthly Bookings Chart -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-graph-up"></i> Booking Statistics (Last 6 Months)</h5>
                </div>
                <div class="card-body">
                    <canvas id="bookingChart" height="80"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-clipboard-check"></i> Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="<?php echo SITE_URL; ?>/admin/tutors.php" class="btn btn-outline-primary">
                            <i class="bi bi-person-check"></i> Manage Tutors
                            <?php if($stats['pending_tutors'] > 0): ?>
                                <span class="badge bg-danger"><?php echo $stats['pending_tutors']; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?php echo SITE_URL; ?>/admin/users.php" class="btn btn-outline-secondary">
                            <i class="bi bi-people"></i> Manage Users
                        </a>
                        <a href="<?php echo SITE_URL; ?>/admin/report.php" class="btn btn-outline-success">
                            <i class="bi bi-file-earmark-text"></i> View Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Bookings -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Bookings</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Student</th>
                                    <th>Tutor</th>
                                    <th>Subject</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recentBookings as $booking): ?>
                                    <tr>
                                        <td>#<?php echo $booking['id']; ?></td>
                                        <td><?php echo htmlspecialchars($booking['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['tutor_name']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['mata_pelajaran']); ?></td>
                                        <td><?php echo formatTanggal($booking['tanggal_booking']); ?></td>
                                        <td><?php echo date('H:i', strtotime($booking['jam'])); ?></td>
                                        <td><?php echo formatRupiah($booking['total_biaya']); ?></td>
                                        <td><?php echo getStatusBadge($booking['status']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Booking Chart
const ctx = document.getElementById('bookingChart').getContext('2d');
const bookingChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($monthlyStats, 'month')); ?>,
        datasets: [{
            label: 'Total Bookings',
            data: <?php echo json_encode(array_column($monthlyStats, 'total')); ?>,
            backgroundColor: 'rgba(42, 110, 187, 0.1)',
            borderColor: 'rgba(42, 110, 187, 1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
