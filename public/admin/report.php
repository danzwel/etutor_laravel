<?php
$pageTitle = "Generate Report";
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireRole('admin');
$db = getDB();

// Get report data
$stmt = $db->query("
    SELECT t.nama_lengkap, t.universitas, t.rating_avg,
           COUNT(b.id) as total_bookings,
           SUM(CASE WHEN b.status IN ('confirmed', 'selesai') THEN b.total_biaya ELSE 0 END) as total_revenue
    FROM tutors t
    LEFT JOIN bookings b ON t.id = b.tutor_id
    WHERE t.status = 'approved'
    GROUP BY t.id
    ORDER BY total_revenue DESC
");
$tutors = $stmt->fetchAll();

if(isset($_POST['generate_pdf'])) {
    require_once '../vendor/fpdf/fpdf.php';
    
    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, 'ETutor - Tutor Report', 0, 1, 'C');
    $pdf->Ln(5);
    
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(0, 10, 'Generated on: ' . date('d F Y H:i'), 0, 1);
    $pdf->Ln(5);
    
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(60, 7, 'Tutor Name', 1);
    $pdf->Cell(50, 7, 'University', 1);
    $pdf->Cell(20, 7, 'Rating', 1);
    $pdf->Cell(30, 7, 'Bookings', 1);
    $pdf->Cell(30, 7, 'Revenue', 1);
    $pdf->Ln();
    
    $pdf->SetFont('Arial', '', 9);
    $totalRevenue = 0;
    foreach($tutors as $tutor) {
        $pdf->Cell(60, 6, substr($tutor['nama_lengkap'], 0, 30), 1);
        $pdf->Cell(50, 6, substr($tutor['universitas'], 0, 25), 1);
        $pdf->Cell(20, 6, number_format($tutor['rating_avg'], 1), 1, 0, 'C');
        $pdf->Cell(30, 6, $tutor['total_bookings'], 1, 0, 'C');
        $pdf->Cell(30, 6, 'Rp ' . number_format($tutor['total_revenue'], 0), 1);
        $pdf->Ln();
        $totalRevenue += $tutor['total_revenue'];
    }
    
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(160, 7, 'TOTAL REVENUE', 1);
    $pdf->Cell(30, 7, 'Rp ' . number_format($totalRevenue, 0), 1);
    
    $pdf->Output('D', 'etutor_report_' . date('Ymd') . '.pdf');
    exit();
}

require_once '../includes/header.php';
?>
<div class="container-fluid mt-5 pt-4">
    <h2><i class="bi bi-file-earmark-pdf"></i> Generate Report</h2>
    <div class="card">
        <div class="card-body">
            <form method="POST">
                <button type="submit" name="generate_pdf" class="btn btn-primary mb-3">
                    <i class="bi bi-download"></i> Generate PDF Report
                </button>
            </form>
            
            <h5>Preview</h5>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Tutor Name</th>
                            <th>University</th>
                            <th>Rating</th>
                            <th>Total Bookings</th>
                            <th>Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $totalRevenue = 0;
                        foreach($tutors as $tutor):
                            $totalRevenue += $tutor['total_revenue'];
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($tutor['nama_lengkap']); ?></td>
                                <td><?php echo htmlspecialchars($tutor['universitas']); ?></td>
                                <td><?php echo number_format($tutor['rating_avg'], 2); ?></td>
                                <td><?php echo $tutor['total_bookings']; ?></td>
                                <td><?php echo formatRupiah($tutor['total_revenue']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-success">
                            <td colspan="4" class="text-end"><strong>TOTAL</strong></td>
                            <td><strong><?php echo formatRupiah($totalRevenue); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
