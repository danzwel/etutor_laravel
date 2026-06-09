<?php
$pageTitle = "Manage Tutors";
$additionalCSS = "admin.css";
require_once '../config/database.php';
require_once '../includes/auth_check.php';

requireRole('admin');

$db = getDB();

// Handle Actions
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $tutorId = (int)($_POST['tutor_id'] ?? 0);
    
    try {
        if($action === 'approve') {
            $stmt = $db->prepare("UPDATE tutors SET status = 'approved' WHERE id = ?");
            $stmt->execute([$tutorId]);
            $_SESSION['success'] = "Tutor berhasil disetujui";
            
        } elseif($action === 'reject') {
            $stmt = $db->prepare("UPDATE tutors SET status = 'rejected' WHERE id = ?");
            $stmt->execute([$tutorId]);
            $_SESSION['success'] = "Tutor ditolak";
            
        } elseif($action === 'delete') {
            // Start transaction
            $db->beginTransaction();
            
            // Delete reviews related to bookings of this tutor
            $stmt = $db->prepare("
                DELETE r FROM reviews r
                INNER JOIN bookings b ON r.booking_id = b.id
                WHERE b.tutor_id = ?
            ");
            $stmt->execute([$tutorId]);
            
            // Delete bookings of this tutor
            $stmt = $db->prepare("DELETE FROM bookings WHERE tutor_id = ?");
            $stmt->execute([$tutorId]);
            
            // Delete the tutor
            $stmt = $db->prepare("DELETE FROM tutors WHERE id = ?");
            $stmt->execute([$tutorId]);
            
            // Commit transaction
            $db->commit();
            
            $_SESSION['success'] = "Tutor berhasil dihapus beserta semua booking terkait";
        }
        
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        // Rollback if error
        if($db->inTransaction()) {
            $db->rollBack();
        }
        $_SESSION['error'] = "Gagal melakukan aksi: " . $e->getMessage();
    }
}

// Get filter
$filterStatus = $_GET['status'] ?? 'all';

// Build query
$query = "
    SELECT t.*, u.username, u.email 
    FROM tutors t 
    JOIN users u ON t.user_id = u.id
";

if($filterStatus !== 'all') {
    $query .= " WHERE t.status = :status";
}

$query .= " ORDER BY t.id DESC";

$stmt = $db->prepare($query);

if($filterStatus !== 'all') {
    $stmt->bindParam(':status', $filterStatus);
}

$stmt->execute();
$tutors = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="container-fluid mt-5 pt-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="bi bi-person-workspace"></i> Manage Tutors</h2>
        </div>
        <div class="col-md-6 text-end">
            <div class="filter-buttons">
                <a href="?status=all" class="btn btn-sm <?php echo $filterStatus === 'all' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                    All
                </a>
                <a href="?status=pending" class="btn btn-sm <?php echo $filterStatus === 'pending' ? 'btn-warning' : 'btn-outline-warning'; ?>">
                    Pending
                </a>
                <a href="?status=approved" class="btn btn-sm <?php echo $filterStatus === 'approved' ? 'btn-success' : 'btn-outline-success'; ?>">
                    Approved
                </a>
                <a href="?status=rejected" class="btn btn-sm <?php echo $filterStatus === 'rejected' ? 'btn-danger' : 'btn-outline-danger'; ?>">
                    Rejected
                </a>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="tutorsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Foto</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Universitas</th>
                            <th>Jurusan</th>
                            <th>Mata Pelajaran</th>
                            <th>Harga/Jam</th>
                            <th>Rating</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($tutors as $tutor): ?>
                            <tr>
                                <td>#<?php echo $tutor['id']; ?></td>
                                <td>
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
                                         style="width: 50px; height: 50px; object-fit: cover; border-radius: 50%;">
                                </td>
                                <td><?php echo htmlspecialchars($tutor['nama_lengkap']); ?></td>
                                <td><?php echo htmlspecialchars($tutor['email']); ?></td>
                                <td><?php echo htmlspecialchars($tutor['universitas']); ?></td>
                                <td><?php echo htmlspecialchars($tutor['jurusan']); ?></td>
                                <td>
                                    <small><?php echo htmlspecialchars(substr($tutor['mata_pelajaran'], 0, 30)); ?>...</small>
                                </td>
                                <td><?php echo formatRupiah($tutor['harga_per_jam']); ?></td>
                                <td>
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
                                        <small>(<?php echo number_format($tutor['rating_avg'], 1); ?>)</small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo getStatusBadge($tutor['status']); ?></td>
                                <td>
                                    <button type="button" class="btn btn-info btn-action" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#detailModal<?php echo $tutor['id']; ?>"
                                            title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    
                                    <?php if($tutor['status'] === 'pending'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="tutor_id" value="<?php echo $tutor['id']; ?>">
                                            <button type="submit" class="btn btn-success btn-action" 
                                                    title="Approve">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="tutor_id" value="<?php echo $tutor['id']; ?>">
                                            <button type="submit" class="btn btn-warning btn-action" 
                                                    title="Reject">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <form method="POST" style="display: inline;" 
                                          onsubmit="return confirm('Hapus tutor ini?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="tutor_id" value="<?php echo $tutor['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-action" 
                                                title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Modals placed outside the table -->
    <?php foreach($tutors as $tutor): ?>
        <!-- Detail Modal -->
        <div class="modal fade" id="detailModal<?php echo $tutor['id']; ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Detail Tutor - <?php echo htmlspecialchars($tutor['nama_lengkap']); ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-4 text-center">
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
                                     class="img-fluid rounded mb-3" style="max-height: 200px;">
                                <?php echo getStatusBadge($tutor['status']); ?>
                            </div>
                            <div class="col-md-8">
                                <table class="table table-borderless">
                                    <tr>
                                        <th width="40%">Nama Lengkap:</th>
                                        <td><?php echo htmlspecialchars($tutor['nama_lengkap']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Username:</th>
                                        <td><?php echo htmlspecialchars($tutor['username']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Email:</th>
                                        <td><?php echo htmlspecialchars($tutor['email']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Universitas:</th>
                                        <td><?php echo htmlspecialchars($tutor['universitas']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Jurusan:</th>
                                        <td><?php echo htmlspecialchars($tutor['jurusan']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Semester:</th>
                                        <td><?php echo $tutor['semester']; ?></td>
                                    </tr>
                                    <tr>
                                        <th>Mata Pelajaran:</th>
                                        <td><?php echo htmlspecialchars($tutor['mata_pelajaran']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Harga per Jam:</th>
                                        <td><strong class="text-primary"><?php echo formatRupiah($tutor['harga_per_jam']); ?></strong></td>
                                    </tr>
                                    <tr>
                                        <th>Rating:</th>
                                        <td>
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
                                                (<?php echo number_format($tutor['rating_avg'], 2); ?>)
                                            <?php else: ?>
                                                <span class="text-muted">Belum ada rating</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    $('#tutorsTable').DataTable({
        "language": {
            "search": "Cari:",
            "lengthMenu": "Tampilkan _MENU_ data per halaman",
            "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            "paginate": {
                "previous": "Sebelumnya",
                "next": "Selanjutnya"
            }
        },
        "pageLength": 10,
        "order": [[0, "desc"]]
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
