<?php
$pageTitle = "Manage Users";
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireRole('admin');
$db = getDB();

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);
    
    try {
        if($action === 'delete') {
            // Start transaction
            $db->beginTransaction();
            
            // Get student_id and tutor_id if exists
            $stmt = $db->prepare("SELECT id FROM students WHERE user_id = ?");
            $stmt->execute([$userId]);
            $student = $stmt->fetch();
            
            $stmt = $db->prepare("SELECT id FROM tutors WHERE user_id = ?");
            $stmt->execute([$userId]);
            $tutor = $stmt->fetch();
            
            // If user is a student, delete related data
            if($student) {
                $studentId = $student['id'];
                
                // Delete reviews related to student's bookings
                $stmt = $db->prepare("
                    DELETE r FROM reviews r
                    INNER JOIN bookings b ON r.booking_id = b.id
                    WHERE b.student_id = ?
                ");
                $stmt->execute([$studentId]);
                
                // Delete student's bookings
                $stmt = $db->prepare("DELETE FROM bookings WHERE student_id = ?");
                $stmt->execute([$studentId]);
                
                // Delete student record
                $stmt = $db->prepare("DELETE FROM students WHERE id = ?");
                $stmt->execute([$studentId]);
            }
            
            // If user is a tutor, delete related data
            if($tutor) {
                $tutorId = $tutor['id'];
                
                // Delete reviews related to tutor's bookings
                $stmt = $db->prepare("
                    DELETE r FROM reviews r
                    INNER JOIN bookings b ON r.booking_id = b.id
                    WHERE b.tutor_id = ?
                ");
                $stmt->execute([$tutorId]);
                
                // Delete tutor's bookings
                $stmt = $db->prepare("DELETE FROM bookings WHERE tutor_id = ?");
                $stmt->execute([$tutorId]);
                
                // Delete tutor record
                $stmt = $db->prepare("DELETE FROM tutors WHERE id = ?");
                $stmt->execute([$tutorId]);
            }
            
            // Delete admin record if exists
            $stmt = $db->prepare("DELETE FROM admins WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Finally delete the user
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            
            // Commit transaction
            $db->commit();
            
            $_SESSION['success'] = "User berhasil dihapus beserta semua data terkait";
        }
        
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        // Rollback if error
        if($db->inTransaction()) {
            $db->rollBack();
        }
        $_SESSION['error'] = "Gagal menghapus user: " . $e->getMessage();
    }
}

$stmt = $db->query("SELECT * FROM users ORDER BY id DESC");
$users = $stmt->fetchAll();

require_once '../includes/header.php';
?>
<div class="container-fluid mt-5 pt-4">
    <h2>Manage Users</h2>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="usersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $user): ?>
                            <tr>
                                <td>#<?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><span class="badge bg-primary"><?php echo $user['role']; ?></span></td>
                                <td><?php echo getStatusBadge($user['status_verifikasi']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <?php if($user['role'] !== 'admin'): ?>
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Delete this user?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    $('#usersTable').DataTable({
        "pageLength": 10,
        "order": [[0, "desc"]]
    });
});
</script>
<?php require_once '../includes/footer.php'; ?>
