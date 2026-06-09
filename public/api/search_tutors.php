<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

// Check if user is logged in and is a student
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'siswa') {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$db = getDB();

// Get filters
$search = $_GET['search'] ?? '';
$subject = $_GET['subject'] ?? '';
$university = $_GET['university'] ?? '';
$maxPrice = (float)($_GET['price'] ?? 999999);
$minRating = (float)($_GET['rating'] ?? 0);
$sortBy = $_GET['sort'] ?? 'rating';

// Build query
$query = "
    SELECT t.*, 
           (SELECT COUNT(*) FROM bookings b WHERE b.tutor_id = t.id) as total_bookings
    FROM tutors t 
    WHERE t.status = 'approved'
";

$params = [];

if($search) {
    $query .= " AND (t.nama_lengkap LIKE :search OR t.mata_pelajaran LIKE :search2)";
    $params[':search'] = "%$search%";
    $params[':search2'] = "%$search%";
}

if($subject) {
    $query .= " AND t.mata_pelajaran LIKE :subject";
    $params[':subject'] = "%$subject%";
}

if($university) {
    $query .= " AND t.universitas = :university";
    $params[':university'] = $university;
}

$query .= " AND t.harga_per_jam <= :maxPrice";
$params[':maxPrice'] = $maxPrice;

if($minRating > 0) {
    $query .= " AND t.rating_avg >= :minRating";
    $params[':minRating'] = $minRating;
}

// Sorting
switch($sortBy) {
    case 'price_asc':
        $query .= " ORDER BY t.harga_per_jam ASC";
        break;
    case 'price_desc':
        $query .= " ORDER BY t.harga_per_jam DESC";
        break;
    case 'name':
        $query .= " ORDER BY t.nama_lengkap ASC";
        break;
    case 'rating':
    default:
        $query .= " ORDER BY t.rating_avg DESC, total_bookings DESC";
        break;
}

try {
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $tutors = $stmt->fetchAll();
    
    // Format data
    foreach($tutors as $tutor) {
        $subjects = explode(',', $tutor['mata_pelajaran']);
        
        // Generate photo filename based on tutor name
        $photoName = strtolower(str_replace(' ', '_', $tutor['nama_lengkap'])) . '.png';
        $photoPath = __DIR__ . '/../assets/images/' . $photoName;
        
        // Check if photo exists, otherwise use default
        if(file_exists($photoPath)) {
            $displayPhoto = $photoName;
        } else {
            $displayPhoto = $tutor['foto'] ?? 'default.jpg';
        }
        
        $result[] = [
            'id' => $tutor['id'],
            'nama_lengkap' => $tutor['nama_lengkap'],
            'universitas' => $tutor['universitas'],
            'jurusan' => $tutor['jurusan'],
            'mata_pelajaran' => array_map('trim', $subjects),
            'harga_per_jam' => (float)$tutor['harga_per_jam'],
            'rating_avg' => (float)$tutor['rating_avg'],
            'foto' => $displayPhoto,
            'total_bookings' => (int)$tutor['total_bookings']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'count' => count($result),
        'tutors' => $result
    ]);
    
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error'
    ]);
}
?>
