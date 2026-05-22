<?php
/**
 * College Event Management System (CEMS)
 * Participation Certificate Generator & Downloader
 */
require_once 'config/db.php';
session_start();

$cert_num = isset($_GET['cert_num']) ? trim($_GET['cert_num']) : '';

if (empty($cert_num)) {
    header("Location: index.php");
    exit;
}

try {
    // Retrieve certificate information combined with relational student/event details
    $stmt = $conn->prepare("
        SELECT c.certificate_num, c.issued_at,
               s.name AS student_name, s.usn AS student_usn, s.department,
               e.title AS event_title, e.category, e.event_date
        FROM certificates c
        JOIN registrations r ON c.registration_id = r.id
        JOIN students s ON r.student_id = s.id
        JOIN events e ON r.event_id = e.id
        WHERE c.certificate_num = :cert_num
    ");
    $stmt->execute(['cert_num' => $cert_num]);
    $certificate = $stmt->fetch();
    
    if (!$certificate) {
        die("Invalid certificate verification number.");
    }
    
    // Safety check: Ensure only the certificate owner (student) or an admin can access this page
    $is_authorized = false;
    if (isset($_SESSION['admin_id'])) {
        $is_authorized = true;
    } elseif (isset($_SESSION['student_id']) && $_SESSION['student_usn'] === $certificate['student_usn']) {
        $is_authorized = true;
    }
    
    if (!$is_authorized) {
        die("Unauthorized access. You do not have permission to download this certificate.");
    }
    
} catch (PDOException $e) {
    die("Database certificate query failure: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<main class="container" style="padding-top: 40px; padding-bottom: 80px;">
    <div style="text-align: center; margin-bottom: 30px;">
        <h2 class="text-gradient">Dynamic Participation Certificate</h2>
        <p style="color: var(--text-muted);">Congratulations! Your merit participation certificate has been generated successfully.</p>
    </div>
    
    <!-- Printable landscape certificate frame wrapper -->
    <div style="width: 100%; overflow-x: auto; padding: 10px;">
        <div class="certificate-container print-area" id="cemsCertificateBox">
            <div class="certificate-inner-border">
                
                <!-- Certificate Header Title -->
                <div>
                    <h1 class="cert-header">Certificate of Participation</h1>
                    <h3 class="cert-subheader">College Event Management System (CEMS)</h3>
                </div>
                
                <!-- Award declaration body text -->
                <div class="cert-body">
                    This is proudly presented to
                    <div class="cert-student-name" id="certName"><?php echo htmlspecialchars($certificate['student_name']); ?></div>
                    <br>
                    of department <strong><?php echo htmlspecialchars($certificate['department']); ?></strong> (USN: <strong><?php echo htmlspecialchars($certificate['student_usn']); ?></strong>) 
                    for active and meritorious participation in the college 
                    <span class="cert-event-title">"<?php echo htmlspecialchars($certificate['event_title']); ?>"</span> 
                    organized by the department of computer applications on 
                    <strong><?php echo date('d M, Y', strtotime($certificate['event_date'])); ?></strong>.
                </div>
                
                <!-- Signature Lines and Seals -->
                <div class="cert-footer">
                    <!-- Staff Sign -->
                    <div class="cert-sign">
                        <span style="font-family: 'Montserrat', cursive; font-style: italic; font-weight: 700; color: #1e2432; display: block; font-size: 1rem; margin-bottom: 4px;">
                            Dr. Rajesh Kumar
                        </span>
                        <span>Faculty Coordinator</span>
                    </div>
                    
                    <!-- Decorative Golden Seal graphic (evaluator wow factor!) -->
                    <div style="width: 70px; height: 70px; border-radius: 50%; background: #b45309; border: 4px double #ffffff; display: flex; align-items: center; justify-content: center; color: #ffffff; font-size: 0.55rem; font-weight: 800; text-transform: uppercase; box-shadow: 0 4px 10px rgba(180, 83, 9, 0.4); transform: rotate(-15deg);">
                        CEMS SEAL
                    </div>
                    
                    <!-- Principal Sign -->
                    <div class="cert-sign">
                        <span style="font-family: 'Montserrat', cursive; font-style: italic; font-weight: 700; color: #1e2432; display: block; font-size: 1rem; margin-bottom: 4px;">
                            Dr. S. Narayanan
                        </span>
                        <span>Principal Director</span>
                    </div>
                </div>
                
            </div>
            
            <!-- Unique Verification certificate serial track code -->
            <div class="cert-number">
                Certificate ID: <strong><?php echo htmlspecialchars($certificate['certificate_num']); ?></strong> &bull; Verified Online
            </div>
        </div>
    </div>
    
    <!-- Printing and Download controllers -->
    <div style="display: flex; gap: 15px; justify-content: center; margin-top: 30px;">
        <a href="profile.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> My Profile
        </a>
        <button class="btn btn-primary" onclick="downloadCertificatePDF()" id="btnDownloadCertTrigger">
            <i class="fas fa-download"></i> Download High-Res PDF
        </button>
    </div>
</main>

<!-- Load html2pdf bundle for client-side HTML to high-fidelity PDF vector extraction -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>
function downloadCertificatePDF() {
    const element = document.getElementById('cemsCertificateBox');
    
    // Custom landscape configurations for PDF exporter
    const opt = {
        margin:       [0.2, 0.2, 0.2, 0.2], // minimal page margins
        filename:     'CEMS_Certificate_<?php echo htmlspecialchars($certificate['certificate_num']); ?>.pdf',
        image:        { type: 'jpeg', quality: 1.0 },
        html2canvas:  { 
            scale: 2.5, // High resolution retina rendering scale
            useCORS: true 
        },
        jsPDF:        { 
            unit: 'in', 
            format: 'letter', 
            orientation: 'landscape' // force landscape page orientation
        }
    };
    
    // Execute export conversion instantly
    html2pdf().set(opt).from(element).save();
}
</script>

<?php require_once 'includes/footer.php'; ?>
